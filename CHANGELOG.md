# Changelog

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
