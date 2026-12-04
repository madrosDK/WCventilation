# Changelog

## 1.3 – 2026-12-04
- Binäreingänge ausdrücklich als Auslöser dokumentiert und im Formular bezeichnet; vorhandene Unterstützung lesbarer Boolean-Variablen bleibt erhalten.
- Option zur Invertierung des Auslösers.
- Bei Erstinitialisierung wird die Einschaltverzögerung auch bei bereits aktivem Ausgang eingehalten.
- Anleitung zur Entkopplung von Eingang und Ausgang bei Shelly und xComfort.
- Bestehende IDs und Zeitwerte bleiben unverändert.

## 1.2 – 2026-12-04
- Einschaltverzögerung und Nachlauf in 0,5-Minuten-Schritten mit einer Nachkommastelle.
- Bestehende Zeitwerte werden übernommen; bisherige Integer-Variablen bleiben ausgeblendet erhalten, einschließlich Archiv. Neue Float-Variablen erhalten neue IDs.
- Zeitberechnung in ganzzahligen Sekunden; Watchdog unverändert.

## 1.1 – 2026-12-04
- Separater Watchdog-Timer, nur bei Soll-/Ist-Abweichung aktiv.
- Sofortige Deaktivierung bei bestätigtem Sollzustand; erneute Aktivierung durch Aktorereignisse.
- Ablauf-Timer nur während Einschaltverzögerung oder Nachlauf aktiv.
- Sofortiger neuer Schaltversuch bei Wechsel des Sollzustands.
- Bestehende Instanzen, Zeitwerte und IDs bleiben erhalten.

## 1.0 – 2026-12-04
- Erste Version mit Einschaltverzögerung, Nachlauf, Status und Restzeit.
- Native Variablenaktionen für Shelly und xComfort.
- Persistenter Ablaufzustand, erneute Schaltversuche und Konfigurationsvalidierung.
