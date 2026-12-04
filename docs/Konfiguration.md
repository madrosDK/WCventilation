# Konfiguration und Verhalten

- Auslöser: Boolean-Statusvariable eines Lichtaktors, Schalters oder Binäreingangs. Die Variable darf schreibgeschützt sein.
- Gebläse: Boolean-Variable mit funktionierender Standard- oder benutzerdefinierter Variablenaktion. Nicht dieselbe Variable wie der Auslöser.
- Das Modul schaltet ausschließlich das Gebläse, niemals den Auslöser.
- Bei Auslöser AUS vor Ablauf der Einschaltverzögerung wird der Start verworfen; kein Nachlauf.
- Bei Auslöser AUS nach Gebläsestart beginnt der Nachlauf. Bei erneutem Auslöser EIN während des Nachlaufs bleibt das Gebläse eingeschaltet. Beim nächsten AUS beginnt der Nachlauf erneut.
- Änderungen an Zeitwerten werden auch auf laufende Verzögerungen angewendet, bezogen auf deren ursprünglichen Startzeitpunkt.
- Der Zustand bleibt bei unveränderter Konfiguration über einen Neustart erhalten. Während eines Serverausfalls können Schaltvorgänge nicht erfasst werden; nach Neustart wird der aktuelle Auslöserzustand ausgewertet.
- Bei erstmaliger Einrichtung mit Auslöser AUS wird das Gebläse ausgeschaltet. Das Modul übernimmt die alleinige Steuerung des Gebläses; externe Schaltbefehle werden entsprechend dem Sollzustand korrigiert.
- Bei Änderung der Aktorzuordnung wird der vorherige Aktor nicht mehr angesteuert; gegebenenfalls vorher manuell ausschalten.
- Shelly und xComfort benötigen keine getrennte Auswahl, sofern die gewählte Variable über RequestAction schaltbar ist. Geräte mit abweichenden Variablentypen sind nicht unterstützt.
- Schaltbestätigung wird anhand des gemeldeten Istzustands geprüft; erneute Versuche frühestens nach fünf Sekunden.
- Watchdog: Prüfung im Sekundentakt ausschließlich bei Soll-/Ist-Abweichung; bei Übereinstimmung sofortige Deaktivierung. Änderungen der Aktorvariable lösen über VM_UPDATE eine erneute Prüfung aus.
- Ablauf-Timer: ausschließlich während Einschaltverzögerung und Nachlauf aktiv. Im stabilen Zustand sind beide Timer deaktiviert.
- Die Überwachung setzt eine zuverlässige Zustandsrückmeldung des Aktors voraus und erkennt keinen mechanischen Motordefekt.
- PHP-Syntax geprüft; ein Test an einer laufenden IP-Symcon-Installation mit realen Aktoren steht noch aus.

- Zeitwerte: 0 bis 1440 Minuten in Schritten von 0,5 Minuten (30 Sekunden), Anzeige mit einer Nachkommastelle.
- Update von 1.0/1.1: Zeitwerte werden in neue Float-Variablen übernommen. Alte Integer-Variablen bleiben ausgeblendet und ohne Standardaktion erhalten. Manuelle WebFront-/IPSView-Verknüpfungen auf die alten IDs müssen auf die neuen Variablen umgestellt werden.

## Schalter am selben Gerät wie das Gebläse
- Shelly: Eingang als rastenden Schalter konfigurieren, Relais auf Detached stellen. Eingangszustand und Relaiszustand separat in IP-Symcon auswählen.
- xComfort: Binäreingang und Schaltaktor separat in IP-Symcon einbinden; direkte Verknüpfungen, die das Gebläse unabhängig schalten, deaktivieren.
- Optional: Auslöser invertieren, falls der Eingang bei Anforderung false meldet.
- Reine Tasterereignisse ohne dauerhaften Boolean-Zustand werden nicht unterstützt.
- Bei erstmaliger Einrichtung startet eine aktive Anforderung mit der eingestellten Einschaltverzögerung, auch wenn der Ausgang bereits eingeschaltet ist.
- Bei Ausfall von IP-Symcon ist die Zeitsteuerung nicht verfügbar.
