<?php
class WCVentilation extends IPSModule
{
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyInteger('TriggerID', 0);
        $this->RegisterPropertyInteger('FanID', 0);
        $this->RegisterPropertyBoolean('InvertTrigger', false);
        $this->RegisterAttributeInteger('BoundTrigger', 0);
        $this->RegisterAttributeInteger('BoundFan', 0);
        $this->RegisterAttributeInteger('Phase', 0); // 0 off, 1 delay, 2 running, 3 overrun
        $this->RegisterAttributeInteger('Since', 0);
        $this->RegisterAttributeBoolean('LastTrigger', false);
        $this->RegisterAttributeBoolean('Initialized', false);
        $this->RegisterAttributeInteger('LastCommand', 0);
        $this->RegisterTimer('Control', 0, 'WCV_Tick($_IPS["TARGET"]);');
        $this->RegisterTimer('Watchdog', 0, 'WCV_Tick($_IPS["TARGET"]);');
        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
        if (!IPS_VariableProfileExists('WCV.MinutesFloat')) {
            IPS_CreateVariableProfile('WCV.MinutesFloat', 2);
        }
        IPS_SetVariableProfileValues('WCV.MinutesFloat', 0, 1440, 0.5);
        IPS_SetVariableProfileDigits('WCV.MinutesFloat', 1);
        IPS_SetVariableProfileText('WCV.MinutesFloat', '', ' min');
        if (!IPS_VariableProfileExists('WCV.Seconds')) {
            IPS_CreateVariableProfile('WCV.Seconds', 1);
            IPS_SetVariableProfileText('WCV.Seconds', '', ' s');
        }
        $this->RegisterMinuteSetting('StartDelay', 'Einschaltverzögerung', 10, 0.0);
        $this->RegisterMinuteSetting('Overrun', 'Nachlaufzeit', 20, 5.0);
        $this->RegisterVariableBoolean('FanState', 'Gebläse', '~Switch', 30);
        $this->RegisterVariableString('State', 'Status', '', 40);
        $this->RegisterVariableInteger('Remaining', 'Restzeit', 'WCV.Seconds', 50);
        $this->EnableAction('StartDelay');
        $this->EnableAction('Overrun');
    }

    private function RegisterMinuteSetting(string $ident, string $name, int $position, float $default): void
    {
        $id = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($id && IPS_GetVariable($id)['VariableType'] === 1) {
            // Preserve the original object and its archive; migrate the value.
            $default = (float)GetValue($id);
            $this->DisableAction($ident);
            IPS_SetIdent($id, $ident . 'Legacy');
            IPS_SetHidden($id, true);
        } elseif (!$id) {
            $legacy = @IPS_GetObjectIDByIdent($ident . 'Legacy', $this->InstanceID);
            if ($legacy) $default = (float)GetValue($legacy);
        }
        $this->RegisterVariableFloat($ident, $name, 'WCV.MinutesFloat', $position);
        if (!$id || IPS_GetVariable($id)['VariableType'] === 1) $this->SetValue($ident, $default);
    }

    public function ApplyChanges()
    {
        parent::ApplyChanges();
        $this->SetTimerInterval('Control', 0);
        $this->SetTimerInterval('Watchdog', 0);
        $old = $this->ReadAttributeInteger('BoundTrigger');
        $oldFan = $this->ReadAttributeInteger('BoundFan');
        foreach (array_unique([$old, $oldFan]) as $id) {
            if ($id > 0) $this->UnregisterMessage($id, VM_UPDATE);
        }
        $trigger = $this->ReadPropertyInteger('TriggerID');
        $fan = $this->ReadPropertyInteger('FanID');
        if ($trigger !== $old || $fan !== $oldFan) {
            $this->WriteAttributeBoolean('Initialized', false);
            $this->WriteAttributeInteger('Phase', 0);
            $this->WriteAttributeInteger('LastCommand', 0);
        }
        $this->WriteAttributeInteger('BoundTrigger', $trigger);
        $this->WriteAttributeInteger('BoundFan', $fan);
        if (!$this->Valid()) {
            $this->SetTimerInterval('Control', 0);
            $this->SetStatus(201);
            $this->SetValue('State', 'Konfiguration prüfen');
            $this->SetValue('Remaining', 0);
            return;
        }
        $this->RegisterMessage($trigger, VM_UPDATE);
        $this->RegisterMessage($fan, VM_UPDATE);
        $this->SetStatus(102);
        if (IPS_GetKernelRunlevel() === KR_READY) $this->Tick();
    }

    private function Valid(): bool
    {
        $t = $this->ReadPropertyInteger('TriggerID');
        $f = $this->ReadPropertyInteger('FanID');
        if ($t <= 0 || $f <= 0 || $t === $f || !IPS_VariableExists($t) || !IPS_VariableExists($f)) return false;
        if (IPS_GetParent($t) === $this->InstanceID || IPS_GetParent($f) === $this->InstanceID) return false;
        $v = IPS_GetVariable($f);
        return IPS_GetVariable($t)['VariableType'] === 0 && $v['VariableType'] === 0 && ($v['VariableAction'] > 0 || $v['VariableCustomAction'] > 0);
    }

    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        if ($Message === IPS_KERNELMESSAGE && IPS_GetKernelRunlevel() === KR_READY) $this->ApplyChanges();
        if ($Message === VM_UPDATE && ($Data[1] ?? false)) $this->Tick();
    }

    public function RequestAction($Ident, $Value)
    {
        if (!in_array($Ident, ['StartDelay', 'Overrun'], true)) throw new Exception('Ungültige Aktion');
        if (!is_numeric($Value) || !is_finite((float)$Value) || $Value < 0 || $Value > 1440 || abs((float)$Value * 2 - round((float)$Value * 2)) > 0.000001) throw new Exception('0 bis 1440 Minuten in 0,5-Minuten-Schritten erforderlich');
        $this->SetValue($Ident, round((float)$Value * 2) / 2.0);
        $this->Tick();
    }

    public function Tick()
    {
        if (IPS_GetKernelRunlevel() !== KR_READY) return;
        $lock = 'WCV_' . $this->InstanceID;
        if (!IPS_SemaphoreEnter($lock, 5000)) {
            $this->SetTimerInterval('Watchdog', 1000);
            return;
        }
        try { $this->Control(); } finally { IPS_SemaphoreLeave($lock); }
    }

    private function Control()
    {
        if (!$this->Valid()) {
            $this->SetTimerInterval('Control', 0);
            $this->SetTimerInterval('Watchdog', 0);
            $this->SetStatus(201);
            $this->SetValue('State', 'Konfiguration prüfen');
            $this->SetValue('Remaining', 0);
            return;
        }
        $now = time();
        // A maintained binary input is read only; no action is required.
        $trigger = GetValueBoolean($this->ReadPropertyInteger('TriggerID')) !== $this->ReadPropertyBoolean('InvertTrigger');
        $fanID = $this->ReadPropertyInteger('FanID');
        $actual = GetValueBoolean($fanID);
        $phase = $this->ReadAttributeInteger('Phase');
        $previousDesired = $phase === 2 || $phase === 3;
        $since = $this->ReadAttributeInteger('Since');
        $last = $this->ReadAttributeBoolean('LastTrigger');
        if (!$this->ReadAttributeBoolean('Initialized')) {
            $phase = $trigger ? 1 : 0;
            $since = $now;
            $this->WriteAttributeBoolean('Initialized', true);
        } elseif ($trigger !== $last) {
            if ($trigger) $phase = ($phase === 3 || $phase === 2) ? 2 : 1;
            else $phase = ($phase === 2) ? 3 : 0;
            $since = $now;
        }
        $remaining = 0;
        if ($phase === 1) {
            $remaining = max(0, $since + (int)round(60 * $this->GetValue('StartDelay')) - $now);
            if ($remaining === 0) $phase = 2;
        }
        if ($phase === 3) {
            $remaining = max(0, $since + (int)round(60 * $this->GetValue('Overrun')) - $now);
            if ($remaining === 0) $phase = 0;
        }
        $desired = $phase === 2 || $phase === 3;
        if ($desired !== $previousDesired) $this->WriteAttributeInteger('LastCommand', 0);
        $this->WriteAttributeInteger('Phase', $phase);
        $this->WriteAttributeInteger('Since', $since);
        $this->WriteAttributeBoolean('LastTrigger', $trigger);
        $label = ['Aus', 'Einschaltverzögerung', 'In Betrieb', 'Nachlauf'][$phase];
        $this->SetTimerInterval('Control', ($phase === 1 || $phase === 3) ? 1000 : 0);
        if ($actual !== $desired) {
            $this->SetTimerInterval('Watchdog', 1000);
            if ($now - $this->ReadAttributeInteger('LastCommand') >= 5) {
                $this->WriteAttributeInteger('LastCommand', $now);
                try {
                    if (RequestAction($fanID, $desired) === false) throw new Exception('Schaltaktion fehlgeschlagen');
                } catch (Throwable $e) {
                    $this->SendDebug('Schaltfehler', $e->getMessage(), 0);
                }
            }
            $actual = GetValueBoolean($fanID);
        }
        if ($actual === $desired) {
            $this->WriteAttributeInteger('LastCommand', 0);
            $this->SetTimerInterval('Watchdog', 0);
        }
        $this->SetStatus($actual === $desired ? 102 : 202);
        $this->SetValue('FanState', $actual);
        $this->SetValue('State', $label . ($actual !== $desired ? ' – warte auf Schaltbestätigung' : ''));
        $this->SetValue('Remaining', $remaining);
    }
}
