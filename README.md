# WCVentilation – WC Lüftung

IP-Symcon-Modul für die zeitgesteuerte Kopplung eines Auslösers (Lichtaktor, Schalter oder Binäreingang) und eines Gebläses. Unterstützt Shelly und xComfort über einen lesbaren Boolean-Eingang und einen separat schaltbaren Boolean-Ausgang. Der Eingang benötigt keine Variablenaktion.

## Installation
ZIP entpacken und den enthaltenen Library-Inhalt als lokales Modul in IP-Symcon bereitstellen. Instanz „WC Lüftung“ hinzufügen. Im Konfigurationsformular die tatsächliche Boolean-Statusvariable des Auslösers und die schaltbare Boolean-Variable des Gebläses auswählen. Einstellungen übernehmen.

Im WebFront stehen Einschaltverzögerung (Standard 0 min), Nachlaufzeit (Standard 5 min), Gebläsezustand, Status und Restzeit (Sekunden) zur Verfügung. Zeiten sind in 0,5-Minuten-Schritten von 0 bis 1440 einstellbar. Für mehrere WCs jeweils eine eigene Instanz erstellen.

Siehe docs/Konfiguration.md.

Der Watchdog arbeitet ereignisgesteuert und aktiviert seinen Timer nur bei einer Abweichung. Der Ablauf-Timer läuft nur während einer aktiven Verzögerung oder eines Nachlaufs.

Bei einem gemeinsamen Shelly Eingang und Relais entkoppeln (Detached), Eingang als Schalter konfigurieren. Bei xComfort darf der Binäreingang das Gebläse nicht direkt schalten. Optional lässt sich die Eingangslogik invertieren.
