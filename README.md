# LoxBerry-Plugin: Volkswagen ID

Bindet **Volkswagen-Fahrzeuge** über das Volkswagen-Konto an Loxone an:
Ladezustand, Reichweite, Kilometerstand, Verriegelung, Türen, Fenster, Licht,
Handbremse, Fahrzeugzustand, Klimatisierung, Scheibenheizung, Ladewerte,
Standort sowie Inspektions- und Ölservice-Fristen. Auf Wunsch lassen sich
Klimatisierung, Ladevorgang, Ladegrenze, Ladestrom und Scheibenheizung
schalten — und hinter einem zweiten Haken auch verriegeln, entriegeln,
hupen und blinken.

Gebaut für die **ID-Reihe** (ID.3, ID.4, ID.5, ID.7, ID.Buzz). Andere
vernetzte Volkswagen funktionieren ebenfalls — dann bleiben die rein
elektrischen Werte leer und die des Verbrenners sind belegt. Bei einem
Plug-in-Hybrid führt das Plugin beide.

> **Fassung 0.9.x — ungeprüft.** Das Plugin wurde ohne Volkswagen-Konto und
> ohne Fahrzeug gebaut. Ob die Anmeldung gelingt, ob ein bestimmtes Fahrzeug
> alle abgefragten Werte liefert und ob die schreibenden Befehle die erwartete
> Wirkung haben, ist **nicht** geprüft. Alles übrige ist es — und zwar nicht
> gegen Attrappen, sondern gegen **echte Objekte der Bibliothek**. Deshalb
> 0.9.x und nicht 1.0.0, und deshalb sind schreibende Befehle ab Werk gesperrt.

## Neu in 0.9.63

- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung nach einer Entwarnung bald wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wird eine Meldung eingeschaltet, während die Störung schon besteht, kommt sie nach der üblichen Wartezeit einmal; bisher blieb sie aus. Wer die Ansage ausschaltet, während eine Meldung noch auf das Ende der Sperre wartet, bekommt sie über SignalBot, sofern das eingeschaltet ist.
- **„Kabel vergessen“ nach dem Wiedereinschalten:** War die Warnung einige Zeit abgeschaltet und das Auto inzwischen unterwegs, blieb nach dem Einschalten die erste Warnung aus. Jetzt beginnt die Standzeit mit dem Einschalten neu.
- **„Kabel vergessen“ bei voller oder schreibgeschützter Speicherkarte:** Auch dann kommt die Warnung nur einmal und nicht jede Stunde.
- **Anmeldepause auch bei voller oder schreibgeschützter Speicherkarte:** Nach drei abgewiesenen Anmeldungen ruht die Anmeldung bei Volkswagen erst 15 Minuten, dann länger. Ließ sich der Datenordner nicht beschreiben, versuchte es das Plugin bisher ohne Pause weiter; das kann zu einer Kontosperre führen.
- **Ein Neustart verschluckt keine Meldung mehr und wiederholt keine:** Startete der Dienst während einer Störung neu, etwa nach einem Update oder einem Stromausfall, blieb eine Meldung aus, die noch bevorstand oder auf das Ende der Sperre wartete. Jetzt kommt sie, und was schon gemeldet war, kommt nicht noch einmal. Das gilt für ausbleibende Daten, offene oder unverriegelte Fahrzeuge, eingeschaltetes Licht und das Ende einer Ladung. Wer den Dienst selbst anhält, setzt die Meldungen zurück.
- **Meldungen an SignalBot, wenn der MQTT-Broker gerade nicht erreichbar ist:** Bisher ging eine solche Meldung verloren. Jetzt kommt sie nach, sobald der Broker wieder da ist und die Störung noch besteht. Das gilt auch für „Kabel vergessen“. Ist der LoxBerry so ausgelastet, dass eine Ansage oder Meldung nicht rechtzeitig fertig wird, holt das Plugin sie ebenfalls nach.
- **Anmeldepause bei beschädigter Merkdatei:** Ist die Datei, in der das Plugin die abgewiesenen Anmeldungen zählt, leer oder nicht lesbar, gilt die Pause. Bisher war sie damit aufgehoben.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.

## Neu in 0.9.62

- **Healthcheck in allen Plugins gleich:** Der Healthcheck läuft jetzt über ein gemeinsames Modul. Die Meldungen gibt es in Deutsch und Englisch, ein Fehler nennt den Namen des Plugins, und bricht die Selbstprüfung ab, steht das da statt eines Fragezeichens. Fehlende Haken im MQTT-Gateway V2 sind nur noch ein Hinweis, keine Warnung mehr.
- **Healthcheck erkennt mehr:** Beschädigte Einstellungen sind ein Fehler. Eine Warnung gibt es, wenn E-Mail oder Passwort fehlt, wenn Volkswagen die Anmeldung abweist und wenn eines von mehreren Fahrzeugen nicht mehr antwortet.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Lässt sich der Dienst nicht starten, meldet der Healthcheck das als Fehler und nicht als „angehalten“.
- Fehlende oder beschädigte Zugangsdaten holt die Seite des Plugins beim Öffnen aus der Zweitschrift zurück.
- Geänderte Zugangsdaten stehen sofort auch in der Zweitschrift, nicht erst nach dem nächsten Update.
- Ist die Datei mit den Einstellungen oder den Zugangsdaten beim Update leer oder beschädigt, bleibt die Zweitschrift erhalten und die Angaben kommen aus ihr zurück. Bisher überschrieb das Update die Zweitschrift mit der leeren oder beschädigten Datei.
- Der Healthcheck warnt jetzt auch dann, wenn der MQTT-Broker für die Themen aus dem Haus gar nicht erreichbar ist. Bisher warnte er nur, wenn der Broker die Anmeldung abwies.
- Während einer Aktualisierung fassen „Starten“ und „Neu starten“ den Dienst nicht an und sagen es. Die Installation startet ihn am Ende selbst, wenn er vorher lief; „Anhalten“ wirkt weiterhin und gilt auch danach.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück. Ein inzwischen angehaltener Dienst bleibt dabei aus.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 0.9.61

- **LoxBerry-Healthcheck:** Gelingt die Anmeldung, das Konto führt aber kein Fahrzeug, und war noch nie eines bekannt, meldet das Plugin eine Warnung mit genau diesem Grund. Bisher stand dort „kein gelungener Abruf“, und frühestens nach einer Stunde wurde daraus ein Fehler samt LoxBerry-Benachrichtigung. In diesem Fall verlangt der Healthcheck auch keine Haken im MQTT-Gateway V2. War schon ein Fahrzeug bekannt, bleibt es beim Fehler, und die Meldung nennt den Grund.

## Neu in 0.9.60

- **Berichtigt – verspätete Befehle:** Ein Befehl, der älter als fünf Minuten ist, wird nicht mehr ausgeführt, sondern mit Begründung abgelehnt. Bisher konnte ein Befehl liegen bleiben, solange die Anmeldung bei Volkswagen ruhte, und wurde danach noch ausgeführt – auch Stunden später.
- Solange die Anmeldung ruht, nimmt das Plugin keine Befehle an und nennt den Zeitpunkt, ab dem es wieder geht. Der Endpunkt antwortet mit dem Status 503 und `GRUND=ANMELDEPAUSE`.
- **Berichtigt – Entfernen eines anderen Plugins:** LoxBerry ruft beim Entfernen eines Plugins auch die Entfernungsskripte der Plugins auf, deren Name gleich beginnt. Dieses Plugin prüft jetzt, ob es selbst gemeint ist, und tut sonst nichts.
- Das Entfernungsskript und das Dienstskript erkennen das LoxBerry-Verzeichnis nur noch an, wenn darin `config/system/general.json` liegt.
- **Neu – Reiter Schaubild:** Er zeigt jedes Fahrzeug von oben mit Türen, Fenstern und Ladekabel, den Ladestand mit Ladegrenze und Reichweite und den Verlauf der letzten sieben Tage; die Ladegrenze lässt sich im Verlauf ziehen. Schalten aus dem Schaubild ist ab Werk aus, die Haken für schreibende und eingreifende Befehle gelten weiter; der Probelauf zeigt, was gesendet würde. Darunter stehen die letzten 20 Befehle mit Quelle und Ergebnis.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 0.9.59

- **Behoben – Dienst endet sofort:** Nach dem Anhalten blieb der Dienst stehen, bis ein Zeitgeber der Bibliothek ablief; *Dienst anhalten* dauerte deshalb bis zu zehn Sekunden und beendete ihn hart. Er wird jetzt mit abgebrochen.

## Neu in 0.9.58

- **Behoben – Reihenfolge der Befehle:** Warteten mehrere Befehle gleichzeitig, arbeitete der Dienst sie in zufälliger Reihenfolge ab; aus „aus“ und dann „ein“ konnte „aus“ als letzter Befehl werden. Jetzt gilt die Reihenfolge, in der sie kamen.

## Neu in 0.9.57

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.
- In der Oberfläche fehlte an einzelnen Stellen das Leerzeichen zwischen zwei Angaben, weil PHP den Zeilenumbruch hinter `?>` verschluckt (etwa „Zustandaus“ statt „Zustand aus“); berichtigt.

## Neu in 0.9.55

- **Reiter Test: Liefert das Portal Fahrzeugdaten? (zugesagt in Issue #1):** Mit der Datenquelle Portal steht eine neue Zeile unter *Sind Fahrzeuge erkannt?*. Das Portal nennt ein Fahrzeug schon, wenn nur die Anmeldung steht; Werte liefert es erst, wenn dort für das Fahrzeug ein fortlaufender Datenabruf (Datenpaket) eingerichtet ist. Bis dahin kam nur die Fahrgestellnummer an, und die übrigen Werte blieben ohne Erklärung leer. Jetzt zeigt die Zeile in diesem Fall ein rotes Kreuz und den Hinweis auf die Einrichtung im Portal; der erste Datensatz kommt etwa 15 Minuten danach. Erkannt wird der Fall daran, dass die Bibliothek für das Fahrzeug noch keine Messzeit eines Datensatzes führt (`captured_at`, Bibliothek 0.3.5). Der Vermerk steht nur im Abbild für die Oberfläche; MQTT-Themen und Endpunktfelder bleiben unverändert. Bis der Dienst nach der Aktualisierung einmal abgerufen hat, ist die Zeile grau.
- Gemessen mit einem Prüfstand auf dem Arbeitsrechner; an einem echten Portal-Konto ohne Datenabruf nicht gemessen.

## Neu in 0.9.54

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php` bzw. `haus_bereiche.py` im Dienst.
- **Meldungen an SignalBot über das gemeinsame Modul (Entscheidung des Hausherrn 24.11.2026):** Die Haken unter *Meldungen an SignalBot* bleiben, wie sie gespeichert sind. Die Nachricht geht jetzt unter `haus/meldung/volkswagenid` an SignalBot (Dienst → Brücke `bin/vw_ansage.php` → `meldung.php`) und nicht mehr über `<präfix>/befehl/plugin/volkswagenid`. Nötig ist SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“; nach einem Update schaltet SignalBot das selbst ein, wenn dort schon ein Plugin freigegeben ist. Das Feld *MQTT-Thema von SignalBot* entfällt. Je Ereignis und Fahrzeug höchstens eine Meldung je Stunde, insgesamt höchstens 10 je Stunde, darüber eine Sammelzeile. Die Testmeldung läuft über das Modul. Dabei berichtigt: die Erklärung nannte bisher den Ordner `volkswagenconnect`; er heißt `volkswagenid`.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 0.9.53

- **Neu – weitere Marken am EU-Data-Act-Portal (Issue #3):** Im Reiter *Einstellungen*, Abschnitt *Datenquelle*, bietet die Auswahl *Portal: Marke der Anmeldung* jetzt neben *Volkswagen Pkw* und *Volkswagen Nutzfahrzeuge* auch *Audi*, *Cupra*, *SEAT* und *Škoda* an. Das sind die Marken, die die Bibliothek `carconnectivity-connector-vw-eu-data-act` 0.3.5 kennt (nachgelesen in ihrem Quelltext, `brands.py`; Bentley ist nicht aufgenommen). Die Vorgabe bleibt *Volkswagen Pkw*; für bestehende Installationen ändert sich nichts. Gespeichert wird der Wert `audi`, `cupra`, `seat` oder `skoda` unter `portal_marke`; er geht in *Einstellungen sichern* mit und wird beim Zurückspielen geprüft wie im Formular.
  - **Nur lesend, wie bisher beim Portal:** Klima, Laden und alle anderen Befehle gehen über das Portal nicht – auch nicht für die neuen Marken. Steuern lässt sich ein Cupra, Audi, SEAT oder Škoda mit diesem Plugin nicht.
  - **Nicht gemessen:** An einem Fahrzeug dieser vier Marken ist nichts gemessen. Welche Werte das Portal für sie liefert, ist nicht bekannt; die Zuordnung der Felder ist auf die Datei eines Volkswagen gebaut. Für SEAT und Cupra nutzt die Bibliothek dieselbe Anmeldekennung; ihr Autor bezeichnet sie für SEAT als nicht geprüft. Angemeldet wird mit den Zugangsdaten, mit denen man sich im Portal unter dieser Marke anmeldet.
- **Verhalten geändert – Leerraum am Rand wird abgewiesen, nicht mehr abgeschnitten:** Ein gespeicherter Wert (in `vw.json` oder in einer zurückgespielten Sicherung), der mit einem Leerzeichen oder Tabulator beginnt oder endet, galt bis 0.9.52 still als der beschnittene Wert (`"pkw "` als `pkw`). Jetzt wird er abgewiesen und gemeldet („beginnt oder endet mit Leerraum“), wie jeder andere ungültige Wert; es gilt dann die Vorgabe, und in einer Sicherung führt er zur Beanstandung. Oberfläche und Dienst prüfen gleich. Die Eingabefelder für Zahlen und einige Textfelder im Reiter *Einstellungen* schneiden Leerraum weiterhin vor der Prüfung ab; daran ändert diese Fassung nichts. Gemessen unter PHP 7.4 und 8.4 und mit Python, vier Stellen einzeln zurückgebaut.
- Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4 und mit Python (Auswahl in der Oberfläche, Prüfung der Werte in Oberfläche und Dienst, Marke in der Konfiguration der Bibliothek, Vorgabe, Sprachdateien); jede der vier Stellen einzeln zurückgebaut, jede ergab mindestens einen roten Fall. Am Gerät und mit einem echten Konto nicht gemessen.
- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).
- Die Warnung „Kabel vergessen“ am Morgen kommt an Nicht-Schultagen erst nach dem späteren Ende der Nachtruhe und wird bis dahin nicht verbraucht. Die Regeln für heute fragt das Plugin nur am Vormittag und nur, wenn es sonst warnen würde (über die Brücke bin/vw_ansage.php und das Sprachmodul).

## Neu in 0.9.52

- **Geändert – Fahrzeugname unter `haus/fahrzeug/` nach der gemeinsamen Namensregel (Entscheidung des Hausherrn 22.11.2026):** Der Name entsteht jetzt wie in allen Plugins: klein, Umlaute ausgeschrieben, jede Folge anderer Zeichen außer a–z, 0–9, `_` und `-` wird ein einziges `_`, ein `_` am Anfang und am Ende fällt weg, höchstens 40 Zeichen. Bisher wurde jedes Zeichen einzeln ersetzt. **Ein Fahrzeugname mit mehreren Leer- oder Sonderzeichen hintereinander oder mit solchen Zeichen am Anfang oder Ende ändert sich deshalb** (Beispiel: „Mein Auto (2)“ war `mein_auto__2_`, ist jetzt `mein_auto_2`); ein `-` bleibt wie bisher stehen. Nach dem Update leert das Plugin einmal die zurückbehaltenen Themen unter dem alten Namen (nicht, wenn dort der Zähler einer anderen Linie läuft). Wer den Namen in einem anderen Plugin (Abfahrts-Assistent, Marstek Venus, Dashboard) oder in Loxone eingetragen hat, trägt den neuen ein. Gemessen auf dem Arbeitsrechner; am Gerät nicht gemessen.

## Neu in 0.9.51

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 0.9.50

- **Neu – Anmeldebremse, ab Werk an:** Weist Volkswagen die Anmeldung dreimal in Folge ab, ruht die Anmeldung 15 Minuten; jede weitere Abweisung danach verlängert die Pause auf eine Stunde und dann auf höchstens sechs Stunden. Gilt für die App-Schnittstelle und für das EU-Data-Act-Portal. Gezählt werden nur Abweisungen der Anmeldung, nicht Netzstörungen, vorübergehende Störungen des Anmeldedienstes oder fehlende Zugangsdaten. Zurückgesetzt wird die Bremse nach dem nächsten gelungenen Abruf und wenn im Reiter *Einstellungen* ein Passwort eingetragen und gespeichert wird (auch dasselbe, etwa nachdem im Browser Nutzungsbedingungen angenommen wurden) oder sich ein Benutzername ändert; *Zugangsdaten löschen* entfernt sie ebenfalls. Liegt eine Bremse vor, zeigt der Reiter *Test* den Knopf *Pause aufheben*; er wirkt nur mit dem Haken *Ja, die Pause aufheben*, entfernt `anmeldebremse.json` und schreibt die Protokollzeile „Anmeldebremse: Pause von Hand aufgehoben“. Weist Volkswagen danach erneut dreimal ab, beginnt die Bremse von vorn. Der Zustand steht in `anmeldebremse.json` im Datenordner (Rechte 0600) und gilt nur für die Datenquelle, unter der er entstand. Während der Pause läuft der Dienst weiter (Lebenszeichen, Befehlswarteschlange, MQTT) und meldet `ok=0` mit dem Grund `ANMELDUNG` und dem Ende der Pause; ins Protokoll kommt eine Zeile je Stufenwechsel und eine, wenn die Anmeldung wieder gelingt, keine je Takt. Der Reiter *Test* zeigt die Lage in der neuen Zeile *Darf sich der Dienst anmelden (Anmeldebremse)?*.
  - **Warum ab Werk an, abweichend von der Regel „neue Funktionen sind ab Werk aus“:** Es ist eine Schutzfunktion, kein neues Verhalten gegenüber der Anlage. Bis 0.9.49 versuchte der Dienst es ohne Pause wieder: mit der App-Schnittstelle scheitert schon das Einrichten der Bibliothek, der Dienst endete, und der Wächter startete ihn jede Minute neu – jeder Start eine Anmeldung, bis zu rund 1 440 am Tag (Schluss aus dem Minutentakt des Wächters, am Gerät nicht gemessen). Viele abgewiesene Anmeldungen können ein Konto sperren lassen. Die gestufte Wartezeit der Portal-Bibliothek greift im Plugin nicht, weil es den Abruf selbst anstößt. Einen Schalter zum Abschalten gibt es nicht.
  - **Was sich für den Anwender ändert:** Nach einer Störung, die nur in seinem Konto lag (etwa offene Nutzungsbedingungen), wartet der Dienst bis zum Ende der Pause – im ungünstigsten Fall sechs Stunden –, wenn weder das Passwort neu eingetragen noch die Pause mit dem Knopf aufgehoben wird.
  - **Taktverlängerung nur noch für andere Fehler:** Die bisherige Verlängerung des Abruftakts nach drei Fehlversuchen in Folge (bis 3 600 s) gilt für Anmeldefehler nicht mehr; dort ersetzt sie die Bremse. Für alle anderen Fehler (etwa Netz oder Antworten des Portals mit HTTP 503) bleibt sie. Gemessen mit dem Portal und Takt 900 s: vor dem vierten Durchgang nach drei Abweisungen 900 s Wartezeit (vorher 2 700 s), bei drei HTTP-503-Antworten weiter 2 700 s.
- **Geändert – Grund `ANMELDUNG` auch für das Portal:** Ein Anmeldefehler des EU-Data-Act-Portals ergab bis 0.9.49 den Grund `UNBEKANNT`, jetzt `ANMELDUNG` – mit derselben Bedeutung wie bisher bei der App-Anmeldung (Abbild `loxone.json`, Endpunkt `GRUND=…`, ohne Abbild 503 `GRUND=ANMELDUNG`). `UNBEKANNT` bleibt für alles, was keiner Art zugeordnet ist. In MQTT und in den Loxone-Vorlagen kommt der Grund nicht vor; dort ändert sich nichts.
- **Neu – Reiter Test vergleicht die Portal-Bibliothek mit der festgelegten Fassung:** `postinstall.sh` legt die festgenagelten Fassungen (carconnectivity, Volkswagen-Connector, Portal-Bibliothek) in `bibliothek_soll.json` im Datenordner ab. Ist die installierte Portal-Bibliothek älter, ist die Zeile *Ist die Bibliothek für das EU-Data-Act-Portal geladen?* rot mit dem Hinweis, das Plugin neu zu installieren – mit der Datenquelle WeConnect grau, weil die Bibliothek dort nicht gebraucht wird. Fehlt die Datei (vor der ersten Installation dieser Fassung), sagt die Zeile, dass nicht verglichen wurde.
- **Gemessen** auf dem Arbeitsrechner, ohne Netz: die Bremse für sich (Stufen, Schwelle, Datei 0600, Quelle, Uhr zurückgestellt, unlesbare Datei), im laufenden Dienst mit dem Portal und der echten Bibliothek 0.3.5 (acht Durchgänge: drei Abweisungen, Pause ohne Anmeldung, Stufen 2 und 3, Erfolg setzt zurück) und beim Einrichten mit der App-Schnittstelle (vierter Start meldet sich nicht an, der Dienst wartet lebend, endet auf Signal); das Zurücksetzen und die Zeilen im Reiter Test unter PHP 7.4 und 8.4, der Vergleich der Bibliothek unter PHP 8.3 in WSL; die Ablage der Sollfassungen aus `postinstall.sh`. **Nicht gemessen:** am Gerät, mit einem echten Konto, und ob Volkswagen ein Konto nach einer bestimmten Zahl abgewiesener Anmeldungen sperrt (die Stufen sind eine Annahme, keine Angabe von Volkswagen).
- **Neu – Prüfzeile „Ist die Systemuhr synchron?“ (gemeinsames Uhrmodul):** Der Reiter „Test“ vergleicht die Systemuhr des LoxBerry mit der Kopfzeile Date der Antworten von der Volkswagen-Cloud und meldet nur: Haken bis 30 s Abweichung, gelber Punkt darüber, ohne Messung „nicht feststellbar“. `timedatectl` steht nur als Hinweis dabei. Die letzte Abweichung liegt in `data/plugins/volkswagenid/uhr.json`; dafür liest das Plugin bei den Anfragen der Bibliothek carconnectivity an vwgroup.io, cariad.digital und vwgroup-datahub.com (nur lesend mitgelesen) die Kopfzeile Date mit, am Abruf selbst ändert sich nichts. Ob eine falsche Uhr die Anmeldung bricht, ist nicht gemessen. Gemessen auf dem Arbeitsrechner: Selbsttest des Moduls unter PHP 7.4, 8.4 und 8.5 und mit Python, Kreuzprobe PHP/Python, Syntax aller geänderten Dateien; der Weg über die Bibliothek gegen einen Gegenserver in WSL (carconnectivity 0.11.10, Connector Volkswagen 0.10.6); die Messung gegen die echte Cloud und am Gerät ist nicht gemessen.

## Neu in 0.9.49

- **Behoben – Anmeldung am EU-Data-Act-Portal seit dem 16.11.2026 (Issue #1):** Volkswagen hat das Portal am 16.11.2026 von `eu-data-act.drivesomethinggreater.com` nach `eu-data-act.vwgroup-datahub.com` verlegt. Die bis 0.9.48 installierte Bibliothek `carconnectivity-connector-vw-eu-data-act` 0.3.4 kennt nur die alte Adresse und brach die Anmeldung mit „Login redirected to an unexpected location (https://eu-data-act.vwgroup-datahub.com)“ ab. `postinstall.sh` installiert jetzt 0.3.5 (PyPI, 16.11.2026; Bibliothek Issue #67, Pull Request #68), die die neue Adresse kennt; einem weiteren Umzug innerhalb der Domänen von Volkswagen folgt sie laut ihrem Quelltext von selbst (nicht gemessen). Beim Update zieht `postinstall.sh` von 0.3.4 auf 0.3.5 nach; lässt sich 0.3.5 nicht installieren, bleibt 0.3.4 stehen, und das Installationsprotokoll sagt mit drei Warnzeilen, dass die Anmeldung am Portal damit scheitert. Die übrigen Fassungen bleiben (carconnectivity 0.11.10, Volkswagen-Connector 0.10.6): 0.3.5 verlangt dasselbe wie 0.3.4 (`carconnectivity>=0.11.10`, `requests~=2.32`).
- **Geändert mit 0.3.5 – Platzhalter im Kilometerstand:** Liefert das Portal statt eines Messwerts den Platzhalter 4294967294 (laut Bibliothek seit Ende Oktober 2026 im Feld `mileage`), gilt er nicht mehr als Kilometerstand; `kilometerstand` bleibt dann leer statt über vier Milliarden Kilometer zu zeigen. Gemessen mit der Beispieldatei aus Issue #1, in der nur dieser Wert ersetzt war; mit 0.3.4 kam 4294967294 heraus, mit 0.3.5 kein Wert.
- **Behoben – irreführende Meldung bei abgewiesener App-Anmeldung (Issue #2):** Bis 0.9.48 hieß es „Benutzername oder Passwort stimmen nicht“. Volkswagen weist aber die Anmeldung der Bibliothek `carconnectivity-connector-volkswagen` (bis 0.10.6, der neuesten Fassung) seit Ende Mai 2026 grundsätzlich ab, unabhängig von den Zugangsdaten (tillsteinbach/CarConnectivity-connector-volkswagen#107, am 18.11.2026 offen). Die Meldung sagt das jetzt, sagt auch, dass sich daraus nicht erkennen lässt, ob die Zugangsdaten stimmen, nennt die Datenquelle *EU-Data-Act-Portal* im Reiter *Einstellungen* und hängt den Satz der Bibliothek an; eine E-Mail-Adresse darin wird als `x@x` geschrieben. Fehlen Benutzername oder Passwort, sagt sie das.
- **Neu – eigene Meldungen für die Anmeldung am Portal:** Bis 0.9.48 erschien ein Anmeldefehler des Portals als roher Satz der Bibliothek („AuthError: …“). Jetzt unterscheidet die Meldung drei Lagen: Weiterleitung an eine unbekannte Adresse (nennt die installierte Fassung der Bibliothek; Abhilfe ist eine neuere Fassung, nicht andere Zugangsdaten), vorübergehende Störung des Anmeldedienstes, und Abweisung (Zugangsdaten der Volkswagen ID im Reiter *Einstellungen* prüfen und sich einmal im Browser am Portal anmelden, falls dort Nutzungsbedingungen oder eine Zustimmung offen sind – das Plugin nimmt sie nicht an). Der Satz der Bibliothek steht jeweils dahinter. Das Kennwort der Statuszeile bleibt wie bisher.
- **Gemessen** auf dem Arbeitsrechner in WSL, in einer venv mit genau den Fassungen von `postinstall.sh`, ohne Netz: die Beispieldatei aus Issue #1 durch Bibliothek 0.3.5 und Plugin (Ladestand 51 %, Kilometerstand 122 300 km, Tank 69 %, Reichweiten 21/440/461 km; angefragt nur die neue Adresse), die Meldungen für alle genannten Fälle, eine nachgestellte Weiterleitung des Anmeldedienstes auf die neue Adresse (0.3.4: genau die Meldung aus Issue #1; 0.3.5: keine Ausnahme) und das Update von 0.3.4 auf 0.3.5 mit dem Portal-Block aus `postinstall.sh`. **Nicht gemessen:** eine echte Anmeldung am Portal und ein echter Abruf – dafür fehlt ein Konto; am Gerät nicht gemessen.

## Neu in 0.9.48

- **Behoben – Takt lief während des Updates:** Während einer Aktualisierung ruht jetzt der Minutentakt, bevor irgendetwas angelegt wird. Bis 0.9.47 lief er in der Lücke zwischen dem Löschen der alten Fassung und `postinstall.sh` und legte im Datenordner `befehle/` neu an. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Prüfung der Sprachausgabe über das gemeinsame Sprachmodul 1.4.4:** Die Einstellungen der Sprachausgabe in der Konfiguration prüft jetzt das gemeinsame Modul in einem Schritt. Unbekannte Einträge werden wie bisher verworfen und genannt. Ist die Einstellung der Sprachausgabe ungültig, wird sie wie bisher mit demselben Grund als abgewiesen genannt, die Sprachausgabe bleibt aber jetzt aus; bis 0.9.47 galt dann die Vorgabe (ab Werk an). Der Hinweis oben auf der Seite nennt verworfene Einträge mit dem Satz des Moduls, das Protokoll nennt die Lage einmal je Änderung, und der Reiter „Test“ nennt sie mit den gemeinsamen Sätzen und führt die Sprachausgabe nicht mehr unter den Einstellungen, für die die Voreinstellung gilt. Gemessen mit Handproben auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (gültiger Block, unbekannter Eintrag, ungültiger Wert, beides, ohne Block); am Gerät nicht gemessen.

## Neu in 0.9.47

- **Verhalten geändert – unbekannter Eintrag im Block der Sprachausgabe:** Steht in den gespeicherten Einstellungen im Block `tts` ein Eintrag, den diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), wird nur dieser Eintrag verworfen und mit seinem Namen gemeldet (oben auf der Seite und im Reiter „Test“ bei den unbekannten Schlüsseln), nie mit seinem Wert. Die übrigen Einstellungen der Sprachausgabe gelten weiter, und die hinterlegten Sprechtoken bleiben erhalten, auch beim Zurückspielen einer Sicherung. Bisher wurde in diesem Fall der ganze Block abgewiesen: Es galt die Vorgabe der Sprachausgabe, und nach dem Zurückspielen waren die Sprechtoken leer. Beim nächsten Speichern fällt der unbekannte Eintrag aus der Datei weg. Ein ungültiger Wert eines bekannten Eintrags weist den Block weiterhin als Ganzes ab. Steht ein solcher Wert in einer Sicherungsdatei, wird die ganze Datei abgewiesen, die Einstellungen bleiben unverändert, und die Meldung nennt den Eintrag und den Grund – wie bisher. Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4 an einer nachgestellten Konfiguration und Sicherung; am Gerät nicht gemessen.
- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 0.9.46

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.2:**
  - Eine Sicherungsdatei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird jetzt gelesen wie ohne sie. Bis 0.9.45 wurde sie als nicht lesbare Sicherung abgewiesen.
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 0.9.45 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 0.9.45

- **Verhalten geändert – Einstellungen sichern und zurückspielen nach der gemeinsamen Vorlage:** Die Knöpfe im Reiter *Einstellungen* arbeiten jetzt mit demselben Sicherungsmodul wie die übrigen Plugins dieser Reihe. Für den Anwender ändert sich:
  - Die Sicherungsdatei trägt im Kopf neu das Kennzeichen des Plugins (`_plugin` = `LoxBerry-Plugin-VolkswagenID`), dazu wie bisher `_hinweis`, `_fassung` und `_stand`. Eine Datei eines anderen Plugins und eine Datei ohne Kennzeichen werden als Ganzes abgewiesen; es ändert sich dann nichts. Bis 0.9.44 wurde eine solche Datei angenommen, sobald ihre Schlüssel passten.
  - Sicherungen dieses Plugins von 0.9.10 bis 0.9.44 tragen noch kein Kennzeichen. Sie werden an ihrem Kopf `_hinweis` erkannt und weiter angenommen, und die Meldung sagt das. Gemessen mit den Sicherungen aller 35 Vorfassungen 0.9.10 bis 0.9.44: alle angenommen.
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei, in den Blöcken Sprachausgabe (`tts`) und Regeln der Sprachausgabe (`ansage_regeln`) und im Teil Zugangsdaten (`zugang`). Die übrigen Einstellungen werden zurückgespielt. Bis 0.9.44 wies ein unbekannter Name an jeder dieser Stellen die ganze Datei ab.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Bisher galt das nur für das Aktionstoken und die Zugangsdaten.
  - Eine Beanstandung nennt nur noch den Namen der Einstellung, nicht mehr ihren Wert. Bis 0.9.44 stand ein unzulässiger Wert mit bis zu 40 Zeichen in der Meldung, beim Aktionstoken also das Token selbst.
  - Ein unzulässiger gespeicherter Wert, der in der Sicherung als Vorgabe steht, wird im Kopf unter `_vorgabe` genannt (bisher unter `_warnung`). `_warnung` sagt weiterhin, dass die eigene Sicherung beim Zurückspielen abgewiesen würde.
- Unverändert: Eine Datei mit einem unzulässigen Wert ändert gar nichts, und alle Beanstandungen werden genannt; jeder Wert wird mit derselben Liste geprüft wie im Formular. Aktionstoken und Zugangsdaten (auch die Anmeldung am Portal) gehören in die Datei, die Sprechtoken nicht; eine Datei mit Sprechtoken wird abgewiesen. Eine Sicherung aus einer Fassung vor 0.9.29, 0.9.33, 0.9.35 oder 0.9.44 kennt die späteren Einstellungen nicht; sie behalten ihren Wert, und die Meldung nennt sie. Nach dem Zurückspielen zieht die Zweitschrift mit, und die Meldung sagt, was mit dem Abrufdienst geschah.
- **Verhalten geändert – Zurückspielen nur mit Haken:** Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Haken, Text und die Prüfung der hochgeladenen Datei (über das Formular gekommen, höchstens 256 KB) kommen aus dem gemeinsamen Sicherungsmodul 1.1.0 und sind in allen Plugins dieser Reihe gleich. Die Grenze für die Datei lag bis 0.9.44 bei 64 KB.
- **Gemeinsames Sicherungsmodul 1.2.0:** Das Modul kann jetzt, was einzelne Plugins dieser Reihe bisher selbst darum herum gebaut haben (Entscheidung „Einheitlichkeit“). Die Prüfung „die Datei trägt ein Sprechtoken“ liest den Block der Datei jetzt über das Modul statt über eine eigene Umgehung; am Verhalten ändert sich nichts. Der Hinweis auf Werte, die beim Sichern durch ihre Vorgabe ersetzt wurden, steht jetzt im Kopf `_warnung` der Sicherungsdatei statt im eigenen Kopfschlüssel `_vorgabe`.
- **Gemeinsames Sicherungsmodul 1.2.1:** Ein Vermerk, der nie aus einer Sicherungsdatei kommt (etwa, dass ein Sprechtoken aus einem Nachbar-Plugin übernommen wurde), behält beim Zurückspielen seinen geltenden Wert. An diesem Plugin ändert sich dadurch nichts; es setzte den Vermerk schon bisher selbst wieder ein.
- **Gemeinsames Sicherungsmodul 1.2.2:** Fehlt eine Einstellung in der Sicherung und setzt das Plugin ihren Wert nach einer eigenen Übergangsregel (etwa aus einer verwandten Einstellung derselben Sicherung), bleibt dieser Wert beim Zurückspielen, und die Meldung nennt ihn als nach einer Übergangsregel abgeleitet – nicht als Werkseinstellung und nicht als bisherigen Wert. An diesem Plugin ändert sich dadurch nichts.
- Gemessen mit einem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt; am Gerät nicht gemessen.

## Neu in 0.9.44

- **Zweite Datenquelle: das EU-Data-Act-Portal von Volkswagen, ab Werk aus.** Im Reiter *Einstellungen* steht unter *Datenquelle* die Auswahl *Volkswagen-App (WeConnect)* – die Vorgabe, wie bisher – und *EU-Data-Act-Portal*. Wer nichts umstellt, merkt nichts: eine bestehende Konfiguration ohne den neuen Schlüssel `quelle` fährt weiter über die App-Schnittstelle. Anlass: Bei vielen Konten weist Volkswagen die Anmeldung der App-Schnittstelle für Drittanbieter ab (Issue #1).
- **Wie das Plugin an die Portaldaten kommt:** über die Bibliothek `carconnectivity-connector-vw-eu-data-act` 0.3.4 (PyPI, Quelltext bei `mikrohard/CarConnectivity-connector-vw-eu-data-act`, MIT). Sie meldet sich mit der Volkswagen ID am Portal `eu-data-act.drivesomethinggreater.com` an (OIDC über `identity.vwgroup.io`), fragt die Liste der bereitgestellten Datensätze ab und lädt den neuesten herunter (ein ZIP mit einer JSON-Datei, derselben Form wie die von Hand heruntergeladene). **Vorher muss im Portal von Hand ein fortlaufender Datenabruf alle 15 Minuten eingerichtet sein** – das Plugin kann ihn nicht anlegen. `postinstall.sh` installiert die Bibliothek zusätzlich. Scheitert das, bleibt die App-Schnittstelle unberührt; eine Bibliothek, die sich nicht laden lässt, wird wieder entfernt, weil carconnectivity beim Start jeden installierten Connector lädt.
- **Eigene Anmeldung:** Benutzername und Passwort für das Portal stehen in eigenen Feldern (meist dieselben wie für die App), in derselben Datei `zugang.json` mit den Rechten 0600, unter eigenen Schlüsseln `portal_email` und `portal_passwort`. Sie gehen in *Einstellungen sichern* mit und werden beim Zurückspielen geprüft wie im Formular; eine ältere Sicherung ohne sie lässt die gespeicherte Anmeldung stehen. Dazu die Marke der Anmeldung (*Volkswagen Pkw* oder *Volkswagen Nutzfahrzeuge*).
- **Dieselben Themen:** Die Werte des Portals gehen auf dieselben MQTT-Themen und Endpunktfelder, wenn sie dasselbe bedeuten – Ladestand `soc`, Tankfüllstand `tank_prozent`, Kilometerstand `kilometerstand`, Reichweiten, Außentemperatur, Verriegelung, Türen, Fenster, Licht, Handbremse, Ölstand, Inspektion und Ölservice. Was das Portal nicht liefert (zum Beispiel die Position), bleibt leer.
- **Messzeit daneben:** Ein Datensatz des Portals fasst Meldungen des Fahrzeugs zusammen, die Stunden alt sein können; das Alter des Abrufs (`ALTER`, `ts`) sagt darüber nichts. Neu sind deshalb, nur mit der Quelle Portal, die Themen `fahrzeugN/portal_messzeit` (Unix-Zeit) und `fahrzeugN/portal_alter_min` (Minuten beim Abruf), beide nicht zurückbehalten, -1 ohne Aussage; der Fahrzeugkasten oben auf der Seite zeigt Messzeit und Alter. Mit der Quelle WeConnect gehen sie nicht hinaus.
- **Nur lesend, Takt mindestens 900 s:** Das Portal nimmt keine Befehle an; jeder Befehl wird mit diesem Grund abgewiesen. Neue Daten gibt es höchstens alle 15 Minuten, deshalb arbeitet der Dienst mit der Quelle Portal mit dem größeren von eingestelltem Takt und 900 s; Endpunkt (`OK`), Reiter *Test* und die Abfragezeit der HTTP-Vorlagen rechnen mit demselben Takt.
- **Reiter Test:** neue Zeilen *Datenquelle*, *Bibliothek für das EU-Data-Act-Portal* und, wenn eingetragen oder gebraucht, Benutzername und Passwort für das Portal. Mit der Quelle Portal sind fehlende App-Zugangsdaten grau statt rot.
- **Nicht gemessen:** Die Anmeldung am Portal und ein Abruf mit einem echten Konto sind in dieser Fassung nicht erprobt. Gemessen ist der Weg ab dem heruntergeladenen Datensatz: die Beispieldatei aus Issue #1 (VW Passat GTE, Plug-in-Hybrid) durch die Bibliothek und die Abbildung des Plugins, auf dem Arbeitsrechner, ohne Netz. Land und Sprache der Anmeldung stehen fest auf `de`/`de` (die Bibliothek nähme `si`/`sl`); ob das eine Rolle spielt, ist ungemessen.

## Neu in 0.9.43

- **Vorprüfung der Sprachausgabe wie die Brücke:** Steht die Sprachausgabe in der Konfiguration als leere Liste (`"tts": []`), nimmt die Vorprüfung im Dienst sie jetzt wie die Brücke als „aus“. Bisher hielt der Dienst sie für „an“ und rief die Brücke auf, die dann mit „aus“ ablehnte. Gesprochen wurde in beiden Fassungen nichts; es entfallen nur der vergebliche Aufruf und seine Protokollzeile. Eine nicht leere Liste weist die Brücke ab und nimmt den Werksblock; dabei bleibt es. Gemessen im Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, am Gerät noch nicht.

## Neu in 0.9.42

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 0.9.41

- Sprachdateien: Die Texte stehen jetzt in der Reihenfolge, in der der Spracherzeuger sie schreibt. Schlüssel und Texte sind unverändert; an der Oberfläche ändert sich nichts.

## Neu in 0.9.40

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 0.9.39

- Heimatort: Unter dem Feld „Breitengrad“ steht ein Link zu einer Karte (mapatlas.eu). Dort die Adresse eingeben und die Zahlen unter „Dezimalgrad“ kopieren. Beide Zahlen dürfen auch zusammen ins Feld „Breitengrad“ kopiert werden („50.123, 8.456“, getrennt durch Komma, Semikolon, Schrägstrich oder Leerzeichen, Dezimalpunkt); das Plugin teilt sie beim Speichern auf, wenn das Feld Längengrad leer ist oder schon die zweite Zahl trägt. Eine einzelne Zahl mit Komma („51,3“) wird nicht aufgeteilt.

## Neu in 0.9.38

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.

## Neu in 0.9.37

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 0.9.36

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 0.9.35

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** Ladung beendet, Ladung abgebrochen, offen, Licht, Klimatisierung beendet, keine Daten mehr und Kabel vergessen, jeder Anlass mit eigenem Haken. Bisher galt „höchstens eine je Stunde“, jetzt einstellbar, ab Werk 30 Minuten.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.

Neu sind drei Dinge, keines davon braucht Loxone:

* **Sammelthemen, ab Werk an:** `haus/fahrzeug/<name>/soc`, `reichweite_km`, `kabel`, `laedt`, `zuhause` (retained, ohne Aussage `-`) und `zaehler` (je Minute, nie retained), damit andere Plugins und Loxone ein Fahrzeug lesen können, gleich welcher Marke. Kein Standort, keine Fahrgestellnummer. Ein Stand, der älter als 6 Stunden ist, gilt als „keine Aussage“. Ausschalten: Reiter *MQTT*; das räumt die Themen ab. Die Deinstallation räumt sie ebenfalls ab. Sendet unter demselben Namen noch eine andere Linie (fremder Zähler), warnt der Reiter *Test*, und die Themen dort bleiben stehen.
* **Kabel vergessen:** Steht das Auto zu Hause ohne Kabel und liegt der Akku unter 30 %, meldet es sich ab 20 Uhr, am Morgen nach der Nachtruhe oder vor einer Abfahrt über Ansage und (wenn eingeschaltet) SignalBot. In der Nachtruhe wartet es. Höchstens einmal je Standzeit und Tag. Unbekannte Werte warnen nie.
* **Vorklimatisierung mit Mindest-Akku:** Unter 20 % (einstellbar) unterbleibt sie, ohne einen Versuch zu verbrauchen; das Thema `vorklima` zeigt 5. Wahlweise nur mit gestecktem Kabel (ab Werk aus, Stand 6). Ist der Stand unbekannt, klimatisiert das Plugin wie bisher.

Geprüft ohne Fahrzeug und ohne Konto, mit einem Prüfbroker und der echten paho-Bibliothek; am Gerät nicht gemessen. Bei einem Verbrenner bleiben `kabel` und `laedt` ein Strich, wenn das Fahrzeug nichts dazu liefert.

## Neu in 0.9.34

Bilder der Einbindung erneuert: Die Seitenbilder zeigen jetzt die Musterprojekt-Seiten in der Hausform (MQTT-Gateway V2 und Befehlsbrücke statt der früheren HTTP-Vorlagen). Sonst keine Änderung gegen 0.9.33.

## Neu in 0.9.33

Hausform der LoxBerry-Plugins (Gruppe 41, wie AudiConnect 0.9.30 und Skoda-Connect-NG 0.9.34). Alles Neue
ist **ab Werk aus**; herstellerseitig nur mit Attrappen geprüft – weiter BETA.

- **MQTT-Gateway V2:** der Reiter *MQTT* zeigt die Datenpunkte zum Anhaken (Thema, Name in Loxone,
  *Noncached*); der Reiter *Test* prüft, ob alles angehakt ist. Die Liste kommt aus den Themen, nach denen
  der Dienst sendet – Texte, VIN, Kennzeichen, Adresse und Zeitstempel stehen absichtlich nicht darin.
- **Befehle aus Loxone über MQTT** (Befehlsbrücke 1.0.2): `volkswagen/befehl/laden`, `klima_an`,
  `klima_aus`, `zieltemperatur`, `ladegrenze`, `ladestrom`, `scheibe`, `wecken`, `auffrischen`,
  `einstellung_<name>`, `aussentemp` (Fahrzeug 2–9 unter `volkswagen/befehl/<n>/…`). Haken „Befehle über
  MQTT annehmen“, wirkt nur mit *Schreibende Befehle zulassen*. Eingreifende Befehle (`verriegeln`,
  `entriegeln`, `blinken`, `hupen`) nur mit einem zweiten Haken **und** *Eingreifende Befehle zulassen*;
  die S-PIN-Pflicht bleibt. Vorlage zum Import im Reiter *MQTT*.
- **HTTP-Endpunkt abschaltbar** (`endpunkt_ein`): wer die HTTP-Vorlage nutzt, ändert nichts – beim Update
  bleibt der Endpunkt an; eine Neuinstallation hat ihn aus.
- **Vorklimatisierung nach Hausregeln:** Minuten bis zur Abfahrt aus `haus/abfahrt` (Abfahrts-Assistent),
  höchstens zwei „Klima ein“ je Abfahrt (Senden – Abruf – Senden), erledigt erst, wenn Volkswagen den
  Auftrag angenommen hat; der Merker übersteht einen Neustart; das bisherige Thema gilt nur noch frisch
  (höchstens 5 Minuten). Wählbares Fahrzeug. Wahlweise nur, wenn jemand zu Hause ist, und nur bei Kälte
  oder Hitze (Außentemperatur aus Loxone).
- **Behaltene (retained) Werte gelten nicht mehr als frisch** – nach einem Neustart rechnete die
  Ladeempfehlung bis 0.9.32 mit einem beliebig alten Wert.
- **Abruf bei Ankunft** (Person oder BLE-Tag), **Ladekosten je Ladung** aus `haus/strompreis` (nie
  geschätzt: fehlt der Preis für mehr als 10 % der Energie, bleibt es -1; die Mitschrift einer laufenden
  Ladung übersteht einen Neustart des Dienstes), **Ladeempfehlung aus `haus/strompreis`** als zweite
  Quelle, **Meldungen an SignalBot** mit Testknopf.
- **LoxBerry-Healthcheck neu gefasst** (`bin/healthcheck`): läuft der Dienst (Prozess, nicht nur das
  Lebenszeichen), sind Lebenszeichen und letzter gelungener Abruf frisch, stehen MQTT-Gateway,
  Broker-Verbindung, Datenpunkte V2 und Befehlsbrücke; ohne Zugangsdaten „nicht eingerichtet“ (Hinweis,
  kein Fehler). Der Fehlertext des Herstellers geht nicht mehr in die Ausgabe.
- **Update mitten in einer Ladung:** die offene Mitschrift der Ladekosten, die Kosten der letzten
  Ladung, der Merker der Vorklimatisierung, die Wiederholsperre der Ansagen und die zum Abräumen
  vorgemerkten MQTT-Präfixe werden mitgerettet.
- Sprachausgabe: Modul 1.2.1, Sonos4Lox und SonoX wählbar, Sprechfrist 20 s.
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 20 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  0.9.32. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 0.9.32 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
- Kopfkachel MQTT in Hausform: groß, ob dieses Plugin veröffentlicht; klein Autostart und Fassung des
  Gateways.
- **Restminuten über MQTT:** `fahrzeug<n>/restzeit_min` (bis Ladeende) und `klima_restzeit_min` (bis
  Klima-Ende), ganze Minuten, je Minute nachgeführt; 0 nach dem Ende, −1 ohne Aussage – keine Formel mit
  Zeitzone mehr in Loxone.
- **−1-Regel:** ein Messwert (nicht zurückbehalten) ohne Aussage geht über MQTT als −1 hinaus statt gar
  nicht (Temperaturen −999); die MQTT-Vorlage trägt dafür MinVal −1/−999. Die HTTP-Antworten bleiben
  unverändert. Schaltsignale sind ausgenommen: die Ladeempfehlung `ladeempfehlung` geht ohne Aussage als 0
  hinaus (nie −1 – das hieße in Loxone „laden“).

## Neu in 0.9.32

Einbindung in Loxone in Vollausstattung: vier Seiten aus dem gemeinsamen Musterprojekt mit vier Bildern und
Schritt-für-Schritt-Anleitung; Befehlsvorlage mit eigenem Befehl „Klimatisierung aus“ und Platzhaltern mit festem
Format.

* **Reiter „Einbindung in Loxone“, Schritt 8:** Statt der bisherigen Liste mit 36 Zeilen stehen dort die vier
  Seiten des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt), je mit
  Kasten „So übernehmen Sie diese Seite“, Tabelle, Hinweisen und Bild: „VolkswagenID“ (32 Zeilen: Lebenszeichen
  über den Laufzähler `ZAEHLER` mit einer Analogwertvalidierung, Störmeldung nach 10 Minuten, Meldung bei knappem
  Ladestand oder knapper Reichweite ohne Ladekabel, Ladung beendet), „VolkswagenID Laden“ (36 Zeilen: Ladewerte,
  Ladebilanz, Ladegrenze, Ladestrom, Laden nach Empfehlung nur zu Hause oder von Hand), „VolkswagenID Klima und
  Befehle“ (29 Zeilen: „Klima jetzt“ und Vorklimatisieren Montag bis Freitag 06:40–07:00 nur bei Anwesenheit,
  „Klima aus“, Scheibenheizung, die drei Ja/Nein-Einstellungen, Wecken, Abruf) und „VolkswagenID Fahrzeug“
  (35 Zeilen: Türen, Fenster, Licht, Standort, Kilometer, Wartung; Meldungen „Fahrzeug offen“ nur am abgestellten
  Auto und „Service fällig“).
* **Wer die alte Liste gebaut hat:** Sie nannte zwei Eingänge, die keine Vorlage anlegt (`VW_1_KABEL` statt
  `VW_1_LD_KABEL`, `VW_1_INSPTAGE` statt `VW_1_WA_INSPTAGE`). Der Impulsgeber vor „Klima ein“ lief frei und gab
  dem analogen Klimabefehl einen Digitalimpuls statt einer Temperatur – die Vorheizung konnte nicht wirken.
  „Fahrzeug offen“ kam auch während jeder Fahrt, die Schwellwertschalter hingen direkt an den Benachrichtigungen
  (sie geben bei jeder Abfrage einen kurzen Impuls), der Tankwert 0 eines Elektroautos blockierte „Ladestand
  niedrig“, und ein stehender LoxBerry fiel nicht auf. Die neuen Seiten vermeiden das.
* **Befehlsvorlage:** „VW 1 Klimatisierung ein“ ist ein analoger Befehl ohne Aus-Befehl (`&temp=<v.1>`),
  „VW 1 Klimatisierung aus“ ein eigener Befehl; bis 0.9.31 waren beide ein gekoppelter Ausgang „Klimatisierung
  ein / Klimatisierung aus“. Die analogen Befehle tragen das Format im Platzhalter: `<v.1>` für die Temperatur,
  `<v.0>` für Ladegrenze, Ladestrom und die drei Ja/Nein-Einstellungen. Wer die neue Form nutzen will, liest die
  Befehlsvorlage neu ein; ein bestehender Ausgang arbeitet unverändert weiter (der Endpunkt ist gleich).
* **Vorlagentitel fest deutsch:** Behälter und Befehle heißen auch bei englischer Oberfläche „Volkswagen 1
  Laden“, „VW 1 Laden starten / Laden anhalten“ …, wie Liste, Bild und Musterprojekt. Suchtexte und Adressen
  bleiben, bestehende Projekte behalten ihre Bausteine; die Kommentare bleiben übersetzt.
* **Texte berichtigt:** Schritt 1 nennt HTTP als Weg des Musterprojekts (MQTT ist ab Werk aus), Schritt 4 vier
  weitere Eingänge samt Verbrauch, Schritt 5 die Platzhalter `<v.1>`/`<v.0>` und den eigenen Aus-Befehl, Schritt 7
  die Ausfallerkennung über den Laufzähler mit Tmc 3900 Sekunden statt einer Schwelle auf `ALTER`.
* Kein Verhalten des Dienstes oder des Endpunkts geändert. Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät
  angesehen.

## Neu in 0.9.31

Baustein-Liste in der Schreibweise des Leitungswerkzeugs, gemeinsame Sprachausgabe 1.1.2.

* **Baustein-Liste (Reiter Einbindung in Loxone):** Die Spalte „Eingänge verbinden mit“ nennt die
  Quellen in fester Form: `#5` statt „I ← #5“, `I1 = #13, I2 = #6` statt „I1 ← #13, I2 ← #6“.
  Was aus der eigenen Anlage kommt (Anwesenheitsmelder, Szene), bleibt in Worten. Gleiche Bausteine,
  gleiche Verbindungen.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.30

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen; die Warnkästen
  (zu altes Python, abgewiesene Einstellungen) stehen darunter.
* Die Statusübersicht über den Reitern gab es schon; sie bleibt, wie sie ist.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.29

Ansagen über die gemeinsame Sprachausgabe der Plugins dieses Hauses (Nr. 36). Gemessen unter PHP 7.4 und 8.5
gegen Attrappen (Music Server, Alexa-NG); nicht am Gerät, nicht an einem echten Lautsprecher.

* **Neu: das Plugin sagt einzelne Ereignisse an (ab Werk aus).** Reiter Einstellungen, Abschnitt
  „Sprachausgabe“: Loxone Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder
  Google-Lautsprecher (Chromecast 4 Lox NG). Anlässe, jeder einzeln abwählbar: Ladung beendet, Ladung unter
  der Ladegrenze beendet, Fahrzeug steht offen oder unverriegelt, Licht an, Klimatisierung beendet, keine
  Daten mehr. Angesagt wird nur ein Wechsel, derselbe Anlass je Fahrzeug höchstens einmal je Stunde; nach
  einem Neustart des Dienstes spricht die erste Abfrage nie. MQTT und Loxone bleiben unverändert.
* Adresse des Music Servers und Adressvorlage müssen im Heimnetz liegen.
* Testansage per Knopf im Reiter Test; die Zeile „Sprachausgabe“ zeigt Ausgabeart, letzte Ansage und die
  eingeschalteten Anlässe.
* Die Sprechtoken für Alexa-NG und Chromecast 4 Lox NG stehen nie in der Seite, im Protokoll oder in einer
  Sicherung; eine Sicherungsdatei, die eines trägt, wird abgewiesen. Eine Sicherung von 0.9.28 lässt sich
  weiter zurückspielen.

## Neu in 0.9.28

Ungültige gespeicherte Werte werden gemeldet statt still ersetzt (Verbesserungsliste VW-k1, Nr. 19).
Gemessen an der Attrappe `Werkzeuge/lb` mit
`rendern.py` unter PHP 7.4 und 8.5 (sieben Fälle); nicht am Gerät.

* **Ein ungültiger gespeicherter Wert wird genannt.** Steht in der Konfiguration ein Wert, den das Plugin nicht
  zulässt (von Hand geändert, aus einer älteren Fassung), gilt wie bisher die Vorgabe. Neu sagt der Reiter
  Einstellungen das gelb, je Feld mit Grund und Vorgabe, z. B. „Gespeicherter Wert für intervall ist ungültig (keine
  ganze Zahl von 180 bis 3600); es gilt die Vorgabe 300. Bitte neu speichern.“ Der gespeicherte Wert selbst wird nie
  angezeigt.
* Über allen Reitern steht dann nur noch ein kurzer Verweis: „Ein gespeicherter Wert ist ungültig – Einzelheiten im
  Reiter Einstellungen.“ Er nennt weder Feld noch Wert. Bisher stand dort der gespeicherte Rohwert.
* **Die Sicherung sagt es auch.** Sie trägt für so ein Feld die Vorgabe und meldet das im Kopf unter `_warnung` mit
  denselben Sätzen. Zurückspielen lässt sie sich trotzdem.
* Gründe, die genannt werden: ganze Zahl außerhalb der Grenzen, Kommazahl außerhalb der Grenzen, weder 0 noch 1, zu
  lang, passt nicht ins Muster, Mindesttemperatur über der Höchsttemperatur, kein einzelner Wert.
* Nach „Speichern“ im Reiter Einstellungen sollte die Vorgabe in der Datei stehen und die Warnung verschwinden. Das
  folgt daraus, dass das Formular die Vorgabe zeigt; gemessen ist es nicht.

**In Loxone:** Nichts zu ändern.

## Neu in 0.9.27

„Sichern“ warnt, Baustein-Liste nach A4 (Nachzug B, Bestand 02.10.).
Gemessen mit der gerenderten Oberfläche unter PHP 7.4 und 8.5; nicht am Gerät.

* **„Einstellungen sichern“ warnt jetzt,** wenn die eigene Sicherung beim Zurückspielen abgewiesen würde. Das betrifft etwa eine von Hand eingetragene S-PIN mit zwei Ziffern oder eine E-Mail ohne @ in `zugang.json`. Über dem Knopf erscheint dann ein gelber Kasten. Die Datei bekommt einen Kopf `_warnung`, der nur die Namen der beanstandeten Werte nennt, nie die Werte selbst. Geliefert wird die Sicherung trotzdem. Geprüft wird mit derselben Funktion wie beim Zurückspielen.
* **Baustein-Liste:** Die Meldung „Fahrzeug offen oder Licht an“ läuft über drei ODER (#14 bis #16), jeder Eingang trägt genau eine Quelle. Alle späteren Zeilen rücken um zwei (#15 → #17 … #34 → #36).

**In Loxone:** Eine nach der alten Liste gebaute Logik arbeitet unverändert weiter.

## Neu in 0.9.26

Durchgang mit vier Prüfern (Befunde: `Pruefung-Durchgang-2026-09-29/VolkswagenID_BEFUNDE_UND_VERBESSERUNGEN.md`, Entscheidungen 1, 4, 5, 8, 16, 19, 26).
Gemessen mit einer carconnectivity-Attrappe, Broker und Gateway unter PHP 7.4, 8.3 und 8.5 sowie im Installer-Prüfstand. Nicht gemessen sind ein echtes Volkswagen-Konto, ein Fahrzeug und das Gerät.

* **Richtiges Fahrzeug:** Schalten trifft dasselbe Fahrzeug wie das Lesen, über eine feste Nummer je VIN.
  * Bisher konnte bei mehreren Fahrzeugen das falsche Auto geschaltet werden, gemeldet mit `OK=1`.
  * Eine unbekannte Nummer ergibt 404.
  * Die Vorklimatisierung zur Abfahrt nimmt die kleinste feste Nummer.
* **Ehrliche Werte:**
  * `OK=0` ab dem Dreifachen des Abruftakts, je Fahrzeug.
  * Ein Zeitstempel aus der Zukunft gilt als ungültig.
  * Ein Neustart während einer Störung behält den letzten guten Stand.
  * Eine abgewiesene Anmeldung ergibt 503 `GRUND=ANMELDUNG`.
  * Ein fehlender Pflichtparameter ergibt 400.
* **Nie doppelt:**
  * Startsperre im Startskript und Einzelinstanz-Sperre im Dienst.
  * Ein Befehl wird nur ausgeführt, nachdem er aus der Warteschlange entnommen ist. Bisher kam ein Befehl bei einem Doppelstart zweimal am Fahrzeug an.
* **Speichern:**
  * PRG; bei einer Beanstandung wird nichts gespeichert, auch nicht die Zugangsdaten.
  * Die Eingaben kommen markiert zurück; kein stilles Entfernen von Zeichen.
  * Eine Liste statt Text ergibt kein Passwort „Array“ mehr.
  * „Einstellungen sichern“ enthält jetzt wirklich die Zugangsdaten, wie der Knopftext sagt.
  * Ein leeres Token in der Sicherung lässt das geltende stehen.
* **Update und Installation:**
  * Ein Update ohne Internet lässt die bisherige Python-Umgebung in Betrieb. Bisher war das Plugin danach ohne Dienst.
  * Anmeldemarken, Verlauf, Ladeprotokoll und Fortschreibung überstehen ein Update.
  * Eine Neuinstallation spielt keine Reste ein (`.alt` und Warnung).
  * `python3-venv` kommt über `dpkg/apt`.
  * Nebendateien werden mit Rechten vor dem Inhalt und fsync geschrieben.
* **MQTT:**
  * `-` für leer gewordene Texte, Positionen und entfernte Fahrzeuge.
  * `tag_kwh` und `ladeempfehlung` flüchtig.
  * Neu je Fahrzeug `fahrzeugN/ok` und `fahrzeugN/ts`.
  * Abräumen bei Präfixwechsel, „MQTT aus“ und „Werte behalten“ aus.
  * 5 ms Abstand zwischen Nachrichten.
  * Die Deinstallation räumt auch ohne paho ab.
* **In Loxone:** Die Ausfallerkennung auf `OK` prüfen; wer mehrere Fahrzeuge hat, die Nummern im Reiter Einbindung prüfen.

## Neu in 0.9.25

**Das Installationsprotokoll sagt nach einem Upgrade nur noch „nichts weiter
zu tun", wenn die Zugangsdaten wirklich da sind.** Bis 0.9.24 genügte dafür,
dass überhaupt eine Sicherung zurückgespielt wurde — auch eine mit leerer
E-Mail und leerem Passwort. Jetzt entscheidet der Inhalt von `zugang.json`
(E-Mail und Passwort nicht leer, dieselbe Bedingung, unter der der Dienst
anläuft); fehlt eines, erscheint die Anleitung samt Warnung, sonst
„Aktualisierung abgeschlossen, Einstellungen übernommen".

## Neu in 0.9.24

**Der LoxBerry-Wurzelordner wird jetzt gelesen, nicht geraten.** Acht Dateien
des Plugins rechneten sich den Wurzelordner aus einer festen Zahl von Ebenen
über ihrem eigenen Ablageort aus — `bin/dienst.sh`, `bin/vw.py`,
`bin/healthcheck`, `webfrontend/html/vw_lib.php` (an zwei Stellen),
`uninstall/uninstall`, `postinstall.sh`, `preupgrade.sh` und
`postupgrade.sh`. Solange alles am vorgesehenen Platz liegt, stimmt das; aus
einem ausgepackten Archiv, aus einem Prüfordner oder nach einem
abgebrochenen Einbau stimmt es nicht. Gemessen wurde (WSL Ubuntu,
24.09.2026, Prüfstände `messe_h1.sh` und `messe_haken.sh` unter
`Pruefung-VolkswagenID-0.9.24/`):

* `dienst.sh status` aus einem Prüfarchiv legte in der **laufenden**
  Installation `data/plugins/bin` und `log/plugins/bin` an;
* nach einem Upgrade, das den Datenordner abgeräumt hat, legte schon ein
  `status` ihn wieder an;
* in einem fremden Verzeichnisbaum startete `start` einen Dienst und
  `stop` löschte dort den Startmerker;
* `uninstall`, von der falschen Stelle aufgerufen, löschte in einem fremden
  Baum `config/plugins/<ordner>/vw.json` samt Zweitschriften;
* `preupgrade.sh` rechnete ohne fünftes Argument und ohne `$LBHOMEDIR` auf
  den Pfad `/data/plugins` — das Skript läuft am Gerät als `root`;
* der `healthcheck` meldete den Zustand eines fremden Baums als den der
  Anlage.

Jetzt gilt überall dieselbe Reihenfolge: erst `$LBHOMEDIR` (beim Installer
zusätzlich das fünfte Argument), dann eine Suche vom eigenen Ablageort
aufwärts nach einem Verzeichnis, das `config/plugins`, `data/plugins` **und**
`config/system/general.json` trägt. Die dritte Bedingung unterscheidet einen
LoxBerry von einem liegengebliebenen Prüfordner. Findet sich nichts, wird
**gewarnt statt vollzogen**: es wird nichts angelegt, nichts gestartet,
nichts angehalten und nichts gelöscht, und der Rückgabewert ist ungleich
null (`dienst.sh status` antwortet mit 4). Einen Rückfall auf feste Ebenen
oder auf einen fest verdrahteten Systempfad gibt es nicht mehr. Der
Ordnername kommt aus `$LBPPLUGINDIR`, sonst aus dem Ablageort. Angelegt wird
erst beim Start, nach der Prüfung der Upgrade-Marke — nicht mehr bei jedem
Aufruf.

**Was der Dienst über sich selbst sagt, bleibt nicht mehr im Broker stehen.**
Nach dem Hausstandard ist ein Zustand des Fahrzeugs zurückbehalten
(`retain`), damit Loxone nach einem Neustart sofort den letzten gültigen
Stand hat. `ok`, `fehler_folge`, `fehlertext` und `fahrzeugN/ausfalltext`
sind aber keine Zustände des Fahrzeugs, sondern Aussagen des **Dienstes über
sich selbst**. Zurückbehalten sagten sie nach dem Tod des Dienstes weiter
„alles in Ordnung“ — und beim Ausfalltext war es schlimmer: ein leerer Text
wird gar nicht gesendet, also blieb die letzte Fehlermeldung **für immer**
stehen, auch während der Dienst längst wieder maß. Diese vier Themen gehen
jetzt flüchtig hinaus.

Damit die alten Werte aus früheren Fassungen nicht ewig im Broker liegen
bleiben, räumt das Plugin sie **einmalig** ab: es sieht am Broker nach, was
dort wirklich zurückbehalten liegt, löscht es mit einer leeren Nutzlast,
**liest danach noch einmal nach** und setzt den Merker erst, wenn nichts
mehr dasteht. Der Weg geht direkt über den Broker (paho), nicht über den
UDP-Eingang des Gateways — der verwirft unter Last einen großen Teil der
Datagramme, und ein Merker, der nur am Absenden hängt, meldet dann
fälschlich „erledigt“. Der Merker trägt eine Kennung samt Themenpräfix; ein
Merker einer Vorfassung oder ein Wechsel des Präfixes lassen das Abräumen
erneut laufen. Der gültige Wert geht unmittelbar danach hinaus.

Die Tabelle im Reiter *MQTT* hat dafür eine neue Spalte **Zurückbehalten**,
und der Reiter *Test* hält sie gegen die Liste im Dienst — eine Tabelle, die
niemand nachmisst, läuft auseinander.

## Neu in 0.9.23

**Während einer Aktualisierung konnten Konto und Passwort verlorengehen.**
Zwischen dem Auspacken der neuen Fassung und dem Ende von `postinstall.sh`
ist die Konfiguration des Plugins gelöscht oder erst halb zurückgelegt, die
Oberfläche aber erreichbar. Wurde in dieser Zeit im Reiter *Einstellungen*
auf *Speichern* gedrückt — auch auf einer Seite, die schon vor der
Aktualisierung offen war —, entstand `zugang.json` mit leerem Passwort neu.
`postinstall.sh` hielt diese Datei für gewollt und spielte die Sicherung
nicht zurück: nach der Aktualisierung waren Passwort (und bei einer in der
Lücke geöffneten Seite auch das Konto) weg, und der Dienst lief nicht mehr
an. Außerdem startete der Knopf *Dienst starten* den Dienst, während
`postinstall.sh` noch die Bibliothek lud.

Beides ist in WSL Ubuntu mit dem nachgestellten Ablauf des Installers
gemessen (18.09.2026, Prüfstand `Pruefung-VolkswagenID-0.9.23/`). Der
minütliche Wächter allein startet in der Lücke nichts.

Jetzt legt `preupgrade.sh` als Erstes eine Marke
`data/plugins/<ordner>.upgrade_laeuft` mit der Uhrzeit an. Solange sie
jünger als eine Stunde ist,

* startet `bin/dienst.sh` keinen Dienst — weder über den Knopf noch über den
  Wächter; nur `postinstall.sh` darf den Dienst wieder anwerfen, der vor der
  Aktualisierung lief;
* zeigt die Oberfläche nur einen Hinweis auf die laufende Aktualisierung und
  nimmt kein Formular an.

Die Marke fällt in `postupgrade.sh`, **nach** dem Dienststart: zwei
gleichzeitige Starts legten in der Messung in 117 von 120 Durchgängen zwei
Dienste an; solange die Marke liegt, ist nur der eine Start aus
`postinstall.sh` offen (80 von 80 Durchgängen ein Dienst). Scheitert
`postinstall.sh`, fällt sie dort. Eine Marke, die älter als eine Stunde,
unlesbar oder mehr als fünf Minuten „voraus" ist, gilt nicht; ohne lesbare
Uhr gilt sie. Die fünf Minuten sind gemessen: springt die Uhr nach dem Setzen
ein Stück zurück (in der Messumgebung rund alle 30 s um 0,6 s), fiel die Marke
mit der strengeren Regel für einen Augenblick aus, und genau dann ging das
Passwort wieder verloren. Die Deinstallation
räumt sie weg; das Leeren der behaltenen MQTT-Themen bleibt unverändert. Der
Reiter *Test* nennt eine liegengebliebene Marke.

## Neu in 0.9.22

**Das Upgrade konnte einen fremden Prozess erschlagen.** `preupgrade.sh` las
die Nummer aus `data/plugins/<ordner>/dienst.pid` und schickte ihr zwei
Signale — erst `kill`, zwei Sekunden später `kill -9` —, **ohne zu prüfen, ob
die Nummer überhaupt zu diesem Plugin gehört**. Prozessnummern werden
wiederverwendet: eine PID-Datei, die einen Neustart überlebt hat, zeigt danach
auf irgendetwas. Die Lebendprüfung eine Zeile darüber setzte nur den Merker,
sie schützte nichts.

In WSL Ubuntu gemessen (18.09.2026, Prüfstand `Pruefung-VolkswagenID-0.9.22/`):
ein Köder `sleep 600`, dessen Nummer in der PID-Datei stand, war nach
`preupgrade.sh` tot — und das Installationsprotokoll sagte dazu „Laufender
Dienst angehalten."

Beim Nachsehen fanden sich fünf weitere Stellen derselben Bauart:

* **Ein Einmallauf ist kein Dienst.** `bin/dienst.sh`, `uninstall/uninstall`
  und `webfrontend/html/vw_lib.php` verglichen nur das erste und das zweite
  Argument der Befehlszeile. `vw.py --selbsttest`, `--einmal` und
  `--mqtt-leeren` führen dieselben zwei Argumente und ein drittes dazu; sie
  galten damit als laufender Dienst. Gemessen: `dienst.sh status` meldete
  „laeuft", `dienst.sh stop` beendete den Selbsttest, und die Deinstallation
  ebenfalls. Ein Treffer hat jetzt **genau zwei** Argumente.
* **Ein Dienst ohne PID-Datei blieb stehen.** `purge_installation` löscht
  `data/plugins/<ordner>/` bei jedem Upgrade; der minütliche Wächter kann in
  dieser Lücke einen zweiten Dienst starten, dessen PID-Datei gleich darauf
  verschwindet. `preupgrade.sh` und `dienst.sh stop` suchten nur über die
  PID-Datei und ließen ihn laufen — gemessen: nach `stop` lief noch einer.
  Gesucht wird jetzt zusätzlich argumentweise über `/proc`, und nur unter dem
  Benutzer, dem der Dienst gehört.
* **Vor jedem Signal wird geprüft, auch vor dem harten.** `uninstall` prüfte
  die Nummer einmal und schickte das `kill -9` bis zu zehn Sekunden später an
  dieselbe Zahl; in dieser Zeit kann der Prozess enden und die Nummer neu
  vergeben werden. Gesucht wird jetzt vor jedem Signal neu.
* **`dienst.sh start` legte einen zweiten Dienst an.** Fehlte die PID-Datei,
  erkannte `starten()` den laufenden Dienst nicht und startete einen weiteren
  — gemessen: „start: gestartet (PID …)", danach **zwei** Dienste. Erkannt
  wird jetzt argumentweise, und die PID-Datei wird mit der geprüften Nummer
  nachgezogen: „laeuft bereits (PID …)", danach einer.
* **`vw_dienst_pid()` entscheidet über zwei Wege, die Signale schicken:** nach
  dem Speichern im Reiter Einstellungen wird der Dienst neu gestartet, wenn
  die Funktion eine Nummer liefert, und der unangemeldete Endpunkt antwortet
  ohne sie mit HTTP 503. Sie zählt jetzt ebenfalls die Argumente.

Alle vier Dateien — `preupgrade.sh`, `bin/dienst.sh`, `uninstall/uninstall`
und `webfrontend/html/vw_lib.php` — tragen dieselbe Prüfung: argv[0] ist ein
Python, argv[1] ist genau der eigene Dienstpfad (bei relativem Start über
`/proc/<pid>/cwd` aufgelöst — ist der nicht lesbar, gilt der Prozess als
fremd), ein drittes Argument gibt es nicht, und der Prozess gehört dem
Dienstbenutzer.

**Am gewollten Verhalten ändert sich nichts:** ein echter Dienst wird
weiterhin beendet, mit und ohne PID-Datei; das Leeren der behaltenen
MQTT-Themen beim Deinstallieren läuft unverändert; eine Neuinstallation fängt
weiterhin bei null an. Gemessen wurden dreizehn Fälle, sechs davon als
Gegenprobe: der Stand vor der Korrektur siebenmal abweichend, danach
dreizehnmal wie erwartet. Jede
Korrektur wurde einzeln in einer Kopie zurückgebaut; der Prüfstand wird dann
an genau ihrem Fall rot.

## Neu in 0.9.20

Am 17.09.2026 wurde 0.9.19 auf einem LoxBerry 4.0.0.15 frisch installiert und
dort durchgemessen. Ein Volkswagen-Konto und ein Fahrzeug gab es dabei nicht;
alles, was hier steht, ist ohne sie messbar.

**Der Reiter Test meldete auf jeder neu eingerichteten Anlage zwei Kreuze, die
keine waren.**

* *Sind alle Texte da, die erst zur Laufzeit zusammengesetzt werden?* nannte
  `VW_BEF.ZIELTEMPERATUR_H` als fehlend. Der Text heißt `VW_BEF.ZIELTEMP_H`
  und war in beiden Sprachen vorhanden. Die Gegenprobe setzte den Namen aus
  dem Befehl zusammen statt aus dem Feld, das die Oberfläche benutzt.
* *Antwortet der eigene Endpunkt?* erwartete eine Zeile mit `VOLKSWAGEN;`.
  Solange noch kein Fahrzeug erkannt ist, antwortet der Endpunkt richtig mit
  `STATUS;OK=0;GRUND=FAHRZEUG_UNBEKANNT;N=0`. Das ist jetzt ein Haken. Kennt das
  Abbild Fahrzeuge, nur das gefragte nicht, bleibt es ein Kreuz.

**Eine abgewiesene Anmeldung am MQTT-Broker kam nur als Zahl an.** In der
virtuellen Umgebung liegt paho-mqtt 2.1.0, und dort heißt „nicht autorisiert“
135 statt 5. Die Klartexte gelten jetzt für beide Zählweisen. Betroffen sind
nur Ladeempfehlung und Vorklimatisierung, denn nur sie horchen am Broker.

**Ein Feld statt eines Werts wird am Endpunkt abgewiesen.** `?aktion[]=…`
wurde bisher still als `status` gelesen und `?fahrzeug[]=2` als Fahrzeug 1.
Beides antwortet jetzt mit `FEHLER;OK=0;GRUND=PARAMETER`. Für jede gültige
Adresse ändert sich nichts.

**Texte, die dem Plugin widersprachen.** Drei Stellen — die Hilfe, das
S-PIN-Feld und der Abschnitt *Schreibende Befehle* — sagten, Ver- und
Entriegeln sowie Hupe und Lichthupe gebe es nicht. Es gibt sie hinter dem
zweiten Haken. Der Volkswagen-Connector bietet diese Befehle an, ebenso einen
Schreibweg für die drei Ja/Nein-Eigenschaften (am 06.09.2026 an Fassung
0.10.6 nachgesehen); die Vorbehalte „konnte nicht gemessen werden“ sind
entsprechend berichtigt. Ungeprüft bleibt die Wirkung am Fahrzeug. Ebenso
berichtigt: „vier Eigenschaften“ (es sind drei), der Hinweis zu retain (am
LoxBerry gemessen), zwei Sätze im Reiter Test und die Kachel *MQTT* — sie
zeigt den Zustand des Gateways und heißt jetzt *MQTT-Gateway*.

**Nach einer Aktualisierung riet das Installationsprotokoll zur Ersteinrichtung.**
`postinstall.sh` läuft bei jedem Upgrade mit und endete immer mit „Zugangsdaten
eintragen und den Dienst starten“ — auch direkt unter „vw.json aus Sicherung
wiederhergestellt“. Hat es Einstellungen übernommen oder den Dienst wieder
gestartet, lautet das Schlusswort jetzt „Aktualisierung abgeschlossen“.

**Beim Deinstallieren werden die behaltenen MQTT-Themen geleert.** Mit
eingeschalteter MQTT-Ausgabe sendet der Dienst Zustände mit retain; bisher
blieben sie nach dem Entfernen im Broker stehen, und ein Miniserver bekam nach
einem Neustart den letzten Ladestand als frischen Wert. Geleert werden nur die
Themen, die dieser Dienst selbst sendet, und hinterher wird nachgesehen, ob
noch etwas behalten ist. Das Ergebnis steht im Deinstallationsprotokoll.

**Zwei Kommentare, die nicht mehr stimmten.** In `cron/cron.01min` stand der
Platzhalter für den Pfad auch in einem Kommentar, und der Installer ersetzte
ihn dort mit. In `uninstall` stimmten der beschriebene Ablageort und der
Rückfallpfad nicht; der Zweig wird im Normalfall nie erreicht.

## Neu in 0.9.18

**Das Installationsprotokoll behauptete, einen Dienst angehalten zu haben, der
gar nicht lief.** Die Meldung „Laufender Dienst angehalten." hing allein an der
Existenz der PID-Datei und widersprach damit dem Kommentar drei Zeilen
darüber, der genau das ausschließt: eine liegengebliebene PID-Datei ist
kein laufender Dienst. Sie steht jetzt **innerhalb** der Lebendprüfung, die es
darüber ohnehin schon gab; lag die Datei nur herum, heißt es „Der Dienst lief
nicht — es war nichts anzuhalten."

**Am Verhalten ändert sich nichts** — es wird nichts anders beendet, nur anders
gemeldet.

Geeicht am Gerät (LoxBerry 4.0.0.15), in beide Richtungen, gegen einen
Wegwerfbaum mit einer nachweislich toten Prozessnummer: 0.9.17 meldete dort
„Laufender Dienst angehalten.", 0.9.18 meldet „Der Dienst lief nicht". Ohne
PID-Datei kommt in beiden Fassungen keine Zeile.

### Zeilenenden

`plugin.cfg`, `release.cfg`, `prerelease.cfg`, beide `language_*.ini` und
`webfrontend/htmlauth/index.php` liegen jetzt als LF statt CRLF — Hausbrauch
seit 13.09.2026, umgestellt je Linie bei ihrer nächsten Veröffentlichung.
Diese Linie führt **keine** `.gitattributes`, der Wagenrücklauf lag also bis
0.9.17 wirklich im Tag-Archiv. Der **Inhalt** dieser Dateien ist unverändert:
rechnet man die Wagenrückläufe heraus, sind alt und neu byteweise gleich
(nachgemessen); `index.php` ist danach noch einmal einzeln gegen PHP 7.4.33
und 8.4.24 geprüft. Für bestehende Installationen ändert das nichts —
`plugininstall.pl` streift die Wagenrückläufe ohnehin ab, und
`Config::Simple` liest beide Stile.

## Neu in 0.9.16

- **Nur Schreibweise.** Die Sprachdateien führten für sichtbare Zeichen
  noch HTML-Entitäten (`&mdash;`, `&auml;`, `&bdquo;`); jetzt stehen dort die
  Zeichen selbst — in dieser Fassung **339** Stück. Das ist der Hausbeschluss
  vom 14.08.2026: mit direkten Zeichen darf `htmlspecialchars` folgenlos
  zweimal laufen, und die Doppelmaskierung fällt als Fehlerklasse weg.
  `&nbsp;` und `&shy;` bleiben Entität (unsichtbares Zeichen im Quelltext ist
  eine Wartungsfalle), ebenso die bedeutungstragenden `&amp;`, `&lt;`, `&gt;`,
  `&quot;` und `&apos;`. **Am Verhalten ändert sich nichts.**

## Neu in 0.9.15

### Der Dienst konnte sein Protokoll verlieren, ohne dass es auffiel

`log/plugins` liegt auf einer Ramdisk (`/dev/zram0`). Wird sie geleert — beim
Neustart, durch LoxBerrys `log_maint`, oder von Hand —, ist die Datei fort. Ein
`RotatingFileHandler`, der sie beim Start **einmal** geöffnet hat, schreibt
danach bis zum nächsten Neustart in einen gelöschten Inode: keine
Fehlermeldung, keine Datei, kein Hinweis. Auch die Rotation greift dann nicht
mehr.

Diese Fassung benutzt deshalb `WachsameRotation` in `bin/vw.py` — einen
umlaufenden Handler, der vor jeder Zeile Gerätenummer und Inode vergleicht und
nötigenfalls neu öffnet. Die Standardbibliothek hat für den einen Fall den
`WatchedFileHandler` und für den anderen den `RotatingFileHandler`, aber
nichts, was beides kann; deshalb die eigene Klasse.

Auf dem LoxBerry geeicht, vier Prüfungen und in beide Richtungen: schreiben,
nach dem Löschen weiterschreiben, Umlauf bei Überlänge, nach dem Umlauf erneut
löschen. Mit dem alten Handler ist die Zeile nach dem Löschen verloren und
bleibt es, mit dem neuen steht sie in der wieder angelegten Datei. Auf einem
Windows-Arbeitsplatz lässt sich das nicht messen — dort kann eine offene Datei
gar nicht gelöscht werden.

Aufgefallen ist die Bauart am Heimkino-Plugin, dessen Dienst sieben Stunden
ohne Protokolldatei lief, und am laufenden Gerät belegt: der
Midea2Lox-Dienst hielt `midea2lox.log (deleted)` offen, während unter
demselben Namen längst eine neue Datei fortgeschrieben wurde — von außen sah
das Plugin gesund aus. Elf Linien tragen dieselbe Bauart; alle elf sind am
06.09.2026 nachgezogen worden.

**Die zweite Hälfte gehört dem Startskript.** `bin/dienst.sh` hängte die
Ausgabe des Dienstes mit `nohup … >> "$LOGDATEI"` an **dieselbe** Datei, die
der Handler führt. Damit hält die Shell einen zweiten, anhängenden Deskriptor
darauf — und der bleibt auf der gelöschten Datei stehen, gleich wie gut das
Programm nachfasst. Am Gerät gemessen (06.09.2026): sieben laufende Dienste
hielten so eine gelöschte Protokolldatei offen. Die Ausgabe geht jetzt in
`vw_start.log`, das bei jedem Start geleert wird; das Protokoll gehört
allein dem Handler. Übernommen von AnkerSolix, das es seit 0.9.6 so macht.

Im Sandkasten am Gerät geprüft, in beide Richtungen: mit dem alten Skript
steht die Dienstausgabe im Protokoll und es gibt keine Startdatei, mit dem
neuen ist es umgekehrt — Start, Startdatei, unberührtes Protokoll und Stopp
je sechs von sechs.


## Neu in 0.9.14

### Die Sitzheizung wird nur noch gelesen

Bis 0.9.13 bot dieses Plugin vier Ja/Nein-Schalter an, darunter die
Sitzheizung. **Am Gerät gemessen** (06.09.2026, Volkswagen-Connector 0.10.6):
der Connector macht zwölf Fahrzeugattribute schreibbar, und `seat_heating` ist
nicht darunter. Es ist dort kein eigener Schalter, sondern ein *abgeleiteter*
Anzeigewert — wahr, sobald eine der vier Sitzzonen läuft. Ein Schaltversuch
lief in eine Fehlermeldung der Bibliothek
(`TypeError: … Attribute is not mutable`).

Seit 0.9.14 gilt:

* **Schaltbar sind drei**: Klimatisierung beim Entriegeln, Klimatisierung ohne
  Netz, Stecker automatisch entriegeln.
* **Die Sitzheizung wird weiterhin gelesen** — Thema
  `<präfix>/fahrzeugN/sitzheizung_ein` und Feld `SITZH` der Statusantwort
  bleiben unverändert.
* Wer die Schaltadresse im Miniserver eingetragen hat, bekommt keine
  Fehlermeldung „unbekannt", sondern **den Grund im Klartext**
  (`GRUND=NUR_LESEND`) und die Liste dessen, was schaltbar ist. Der Name
  verschwindet also nicht stillschweigend.

### Lange Werte werden nicht mehr abgeschnitten

Was das Plugin an den UDP-Eingang des MQTT-Gateways schickt, war auf **200
Zeichen** gekürzt. Die Zahl stammte aus einem Schwesterplugin und war im
Quelltext selbst als ungemessen gekennzeichnet. Sie traf Anschriften und
Ladesäulennamen: Wer eine lange Zieladresse gesetzt hatte, bekam sie in Loxone
abgeschnitten zu sehen.

Nachgemessen am 06.09.2026, auf beiden Wegen:

* **An der Quelle** — `sbin/mqttgateway.pl` des LoxBerry, Zeile 92:
  `my $udpMAXLEN = 10240;`. So groß ist der Puffer, mit dem der UDP-Eingang
  liest.
* **In der Wirkung** — Nutzlasten von 50, 200, 400, 900, 3 000 und 9 000 Byte
  kamen alle vollständig und ungekappt im Broker an.

Die neue Grenze ist **1024 Zeichen**, nicht 10 240: im selben Datagramm liegen
auch Befehlswort und Thema, und ein Zeichen kann in UTF-8 bis zu vier Byte
belegen — 1024 Zeichen sind damit höchstens rund 4 kB und bleiben deutlich
unter der Puffergrenze. Was Loxone selbst an einem Textbaustein annimmt, ist
hier **nicht** gemessen.

## Neu in 0.9.13

- **Der Reiter Test sagt jetzt, ob die MQTT-Veröffentlichung dieses Plugins
  eingeschaltet ist.** Bis 0.9.12 stand dort nur der Zustand des MQTT-Gateways
  von LoxBerry — das ist eine Aussage über den LoxBerry, nicht über dieses
  Plugin. Wer die Veröffentlichung ausgeschaltet hatte, sah trotzdem einen
  grünen Haken und konnte am Reiter nicht erkennen, dass nichts an den Broker
  geht. Die neue Zeile steht vor der Gateway-Zeile und ist **grau**, wenn
  ausgeschaltet — das ist eine Entscheidung, kein Fehler. Anlass: derselbe
  Befund an BatterieBMS 0.9.17, dort am Gerät gemessen (`Regeln/04`).

- **Das Auswahlfeld zeichnet seinen Pfeil selbst.** Bis 0.9.12 kam er von der
  Oberfläche des LoxBerry. Am 05.09.2026 am Gerät gemessen (LoxBerry 4.0.0.15,
  `system/css/components.css`): deren Regel `.lb-content select`
  gibt es erst seit der neuen Oberfläche, und jede eigene Feldregel mit der
  Kurzform `background:` löscht sie wieder. Darauf soll sich eine
  Plugin-Oberfläche nicht verlassen (`Regeln/04`). Sonst ist an dieser
  Fassung nichts geändert.

## Was 0.9.10 ändert

Die größte Fassung seit dem ersten Release: zwölf Befunde behoben und rund
sechzehn Erweiterungen. Alle Befunde sind an einem Prüfstand mit `php -S` und
einer LoxBerry-Attrappe **gemessen**, nicht aus dem Quelltext erschlossen.

### Behoben

**Formulare tragen jetzt ein Merkmal gegen fremde Absender.** `htmlauth`
schützt gegen den unangemeldeten Aufruf, nicht dagegen, dass der Browser eines
angemeldeten Bedieners ein Formular abschickt, das auf einer fremden Seite
steht. Gemessen: ein einziger fremder POST erzeugte ein neues Aktionstoken
(danach beantwortet der Endpunkt jeden Virtuellen Ausgang mit 403, und ein
Virtueller Ausgang wertet die Antwort nicht aus — der Ausfall bleibt still),
ein zweiter legte einen Klimabefehl in die Warteschlange, ein dritter löschte
die Volkswagen-Zugangsdaten samt Zweitschrift.

**Eine beschädigte Konfiguration reißt die Zweitschrift nicht mehr mit.** Die
Selbstheilung prüfte bisher nur auf leer und `{}`. Eine beim Schreiben
abgeschnittene Datei — Stromausfall — ist keins von beidem; es galt dann die
Werkseinstellung mit leerem Token, und das erste Öffnen der Oberfläche schrieb
ein neu erzeugtes Token über die intakte Zweitschrift. Gemessen gingen dabei
Takt, Thema, Steuerungshaken und alle Loxone-Adressen verloren. Die
Zweitschrift wird jetzt **gelesen**, nicht kopiert, und die beschädigte Datei
bleibt als `vw.json.kaputt` liegen.

**Nach dem Zurückspielen zeigt die Oberfläche den neuen Stand.** Der Handler
stand hinter dem Laden der Anzeigewerte: die Datei trug danach die neuen
Werte, die Seite zeigte neunzehnmal das alte Aktionstoken und jedes Feld auf
altem Stand. Wer daraufhin auf *Speichern* drückte, schrieb den alten Stand
zurück.

**Die Sicherungsdatei wird Wert für Wert geprüft**, nicht nur Schlüssel für
Schlüssel. Eine Datei mit elf bekannten Schlüsseln und elf unsinnigen Werten
wurde bisher mit „11 Werte übernommen" quittiert.

**Der unangemeldete Endpunkt schreibt nichts mehr.** Ein Aufruf ohne Token,
korrekt mit 403 beantwortet, hat bisher die Konfigurationsdatei aus der
Zweitschrift zurückgeschrieben.

**Ein Tippfehler in der Fahrgestellnummer schaltet nicht mehr das falsche
Auto.** `int("WVW…")` warf, und der Auffangzweig nahm Fahrzeug 1 — bei zwei
Fahrzeugen startete die Klimatisierung damit am falschen und meldete `OK=1`.

**Ein einziger fehlgeschlagener Abruf sperrt nicht mehr alle Schaltbefehle.**
Die Fahrzeugliste wurde bei jedem Durchgang geleert; nach einer Netzstörung
meldete jeder Befehl minutenlang „Es ist noch kein Fahrzeug bekannt".

**`"0"` als Zeichenkette öffnet das Schreibtor nicht mehr.** `bool("0")` ist in
Python wahr, `empty("0")` in PHP ebenfalls — ein solcher Wert in `vw.json` ließ
den Dienst schalten, während Oberfläche und Endpunkt „gesperrt" anzeigten.

**Der Schreibweg hat jetzt eine Zeitgrenze.** Ein Schreibbefehl ist keine
Zuweisung, sondern eine blockierende HTTP-Anfrage von bis zu neun Minuten.

**Keine Neustartschleife mehr** bei fehlenden Zugangsdaten oder vollem
Datenträger: der Sollmerker wird mitgenommen, und `dienst.sh` prüft die
Zugangsdatei auf Inhalt statt nur auf Vorhandensein.

**Der Selbsttest meldet MQTT nicht mehr als Fehler**, wenn MQTT ausgeschaltet
ist. **Die Ladegrenze** liest ihre Grenzen aus der Bibliothek, statt 10 bis 100
zu behaupten und den Anwender in ein rohes `ValueError` laufen zu lassen.

### Neu

* **Vorlagen für alles**: fünf Eingangsvorlagen (Status, Laden, Wartung,
  Position, Verbrauch), eine **Ausgangsvorlage** mit den schaltenden Befehlen
  und eine MQTT-Vorlage — je Fahrzeug. Bisher gab es genau eine.
  Die Ausgangsvorlage führt ab Werk **zwölf** der sechzehn Befehle; Ver- und
  Entriegeln, Hupe und Lichthupe kommen erst dazu, wenn der zweite Haken
  gesetzt ist. Seit 0.9.12 hat jeder Ja/Nein-Schalter einen eigenen Ausgang —
  vorher war nur die Sitzheizung verdrahtet. Seit 0.9.14 sind es **drei**
  Schalter, siehe unten.
* **Lebenszeichen**: ein umlaufender Zähler 0…999 in jeder Statuszeile und über
  MQTT, dazu `ts` und `FEHLFOLGE`. Anders als `ALTER` übersteht ein Zähler den
  Zeitsprung, den ein Raspberry ohne Echtzeituhr beim ersten Zeitabgleich macht.
* **Rund fünfzig neue Werte**, alle aus Daten, die der Dienst ohnehin las:
  Batterietemperatur, WLTP-Reichweite, AdBlue, Ladesäule mit Name und Betreiber,
  Einzeltüren und -fenster mit Namen, Standzeit, Höhe — dazu sechzehn Textthemen
  über MQTT.
* **Entfernung und *zuhause*** aus einem hinterlegten Heimatort.
* **Ladeprotokoll und Verbrauch** in einem eigenen Reiter *Verlauf*, mit
  Tagwahl. Aufbewahrt werden ab Werk **acht** Tage (Reiter *Einstellungen*,
  einstellbar von 1 bis 90); die Tagwahl zeigt höchstens vierzehn davon an.
* **Drosselung**: Mindestabstand für Sofortabrufe, Befehle je Stunde und eine
  Entprellung. Beim Überschussladen liefert Loxone denselben Sollwert im
  Sekundentakt — ohne Entprellung wären das dreitausend Schreibbefehle je Stunde.
* **Ver- und Entriegeln, Hupe und Lichthupe** hinter einem zweiten Haken.
* **Ladeempfehlung** aus einem fremden MQTT-Thema und **Vorklimatisierung** zur
  Abfahrt.
* **`retain`** für den MQTT-Weg, ein **Healthcheck** für das
  Benachrichtigungszentrum des LoxBerry und **neun neue Prüfzeilen** im Reiter
  Test — darunter ein echter HTTP-Aufruf des eigenen Endpunkts und ein Abgleich
  der Themenliste gegen den Sendecode.

## Was 0.9.8 ändert

Vier Korrekturen, alle aus einem Zeile-für-Zeile-Vergleich mit den
Schwesterplugins. Die erste verlangt **einen Handgriff in Loxone Config**;
die dritte schließt eine Lücke, in der bisher gar nicht geprüft wurde.

### Der Suchtext des Kilometerstands war zweideutig — bitte nachtragen

Der virtuelle Eingang für `KM` trug bisher den Suchtext `\iKM=\i\v`. Die
Antwort des Wartungs-Abrufs lautet aber

    WARTUNG;OK=1;INSPTAGE=…;INSPKM=15000;OELTAGE=…;OELKM=…;KM=48210;ALTER=…

und Loxone nimmt die **erste** Fundstelle: `INSPKM=`. Der Kilometerstand las
damit die Inspektionsvorgabe — im Beispiel 15 000 statt 48 210. Beide Zahlen
sehen aus wie ein Kilometerstand, der Fehler meldet sich nicht.

Alle Suchtexte tragen jetzt das Semikolon: `\i;KM=\i\v`. Sie entstehen dazu
an **einer** Stelle im Quelltext statt an fünf — genau diese Verdopplung hatte
die Regel auseinanderlaufen lassen.

> **Was Sie tun müssen:** Wer die Importdatei neu erzeugt, bekommt die
> berichtigten Suchtexte automatisch. Wer die Eingänge behalten will, ändert in
> Loxone Config bei den **drei Eingängen mit `KM` im Namen** (`INSPKM`, `OELKM`,
> `KM`) den Suchtext von `\iNAME=` auf `\i;NAME=`. Bei allen anderen Eingängen
> wirkt sich das Semikolon nicht aus — es schadet aber auch dort nicht, und der
> Reiter *Einbindung in Loxone* zeigt jetzt überall die Fassung mit Semikolon.

### Jede Eingangsvorlage hat ihren eigenen Namensraum

Bis 0.9.11 erzeugten die fünf Eingangsvorlagen zusammen 73 Eingänge unter nur
59 verschiedenen Namen: `VW_1_OK` und `VW_1_ALTER` standen in allen fünf,
`VW_1_SOC`, `VW_1_KM`, `VW_1_BATTTEMP`, `VW_1_ENTFERNUNG`, `VW_1_ZUHAUSE` und
`VW_1_VERBRAUCH` in je zweien. Wer zwei Vorlagen einlas, bekam gleichnamige
Befehlserkennungen, und die Baustein-Liste dieses Plugins konnte nicht sagen,
welche gemeint war.

Seit 0.9.12 trägt jede Vorlage außer der Statusvorlage ein Kürzel:
`VW_1_LD_SOC` (Laden), `VW_1_WA_KM` (Wartung), `VW_1_PO_ZUHAUSE` (Position),
`VW_1_VB_VERBRAUCH` (Verbrauch). **Die Statusvorlage behält alle bisherigen
Namen unverändert** — wer nur sie eingelesen hat, muss nichts nachziehen.
Wer eine der vier anderen Vorlagen neu einliest, bekommt die neuen Namen und
zieht die Verwendung in der Programmierung einmal nach.

### Nach einer Aktualisierung läuft der Dienst wieder

`preupgrade.sh` hält den Dienst an. Ein Merker **neben** dem
Konfigurationsordner sagt dem `postinstall.sh`, dass er lief, und der startet
ihn wieder — sofort und ohne Umweg. Der Merker wird nur gesetzt, wenn der
Vorgang wirklich lief, und in jedem Fall wieder entfernt.

> **Berichtigung vom 03.09.2026.** An dieser Stelle stand seit dem 20.08.2026,
> `purge_installation` laufe „ausschließlich beim Deinstallieren (`:233`)", der
> Sollmerker `soll_laufen` überlebe das Upgrade und der Cron-Wächter hole den
> Dienst von selbst zurück. **Das war falsch.** Nachgemessen an der Quelle
> selbst — `sbin/plugininstall.pl`, Zweig `master`, 2054 Zeilen:
>
> ```
> 233:	&purge_installation("all");     <- Deinstallation
> 886:		&purge_installation;        <- IM UPGRADE-ZWEIG
> ```
>
> Zeile 886 steht innerhalb von `if ($isupgrade) {` (`:858`), direkt nach den
> `preupgrade`-Skripten. Im Rumpf, unter `if ($pfolder)` und **ohne** Prüfung
> auf `"all"`, steht `rm -rf` auf `config/plugins/<ordner>/` **und**
> `data/plugins/<ordner>/`. Der Sollmerker überlebt das Upgrade also **nicht**,
> und der Wächter holt nichts zurück: der Merker neben dem Konfigurationsordner
> ist der einzige Weg, und er behebt sehr wohl einen Stillstand.

`preupgrade.sh` legt jetzt einen Merker **neben** dem Konfigurationsordner ab —
denn auch der wird ausgeräumt — und zwar nur dann, wenn der Vorgang wirklich
lief. `postinstall.sh` startet danach und entfernt den Merker in jedem Fall,
auch wenn der Start scheitert; ein liegengebliebener Merker hätte den Dienst
beim nächsten Upgrade ungefragt gestartet.

### Die Reiter werden jetzt geprüft — vorher tat es niemand

Die Reiterleiste entsteht in einer Schleife über `$vw_reiter_ids`. Das ist die
richtige Lösung: die Namen stehen nur einmal da. Nur sucht
`hausstandard_pruefen.py` die Reiter als wörtliche Zeichenketten im Quelltext
und findet in einer erzeugten Leiste keine — die Spalte `tab` blieb ein
**Strich**. Ein Strich liest sich wie „nichts zu beanstanden", er heißt aber
„nichts gemessen". Einen eigenen Test dafür gab es nicht.

Der Reiter *Test* prüft es jetzt selbst, am Quelltext der Oberfläche, und nennt
drei Fälle beim Namen: eine Fläche ohne Eintrag in der Liste (der Reiter ist
unerreichbar und die Seite springt nach jedem Absenden zurück), ein Eintrag
ohne Fläche (der Reiter bleibt leer) und ein Eintrag ohne Beschriftung. Die
Leiste selbst wird **nicht** verglichen, und das ist keine Lücke: sie entsteht
aus derselben Liste. Geeicht mit
`Werkzeuge/reiterpruefung_eichung.py` — alle drei Fälle werden rot, und zwar
mit dem richtigen Grund.

### Baustein #14 hatte vier Eingänge

Bei `UND` und `ODER` ist die Zahl der Eingänge eine Eigenschaft des Bausteins,
die Loxone Config selbst setzt. Wer einen dritten Eingang aufzieht, verliert
beim nächsten Öffnen der Datei **alle Verbindungen, die daran hingen** — ohne
Meldung. Die Baustein-Liste im Reiter *Einbindung in Loxone* nennt für #14
jetzt zwei Eingänge mit je zwei Quellen; an einem ODER werden mehrere Quellen
an einem Eingang ODER-verknüpft, das Ergebnis ist dasselbe. Bei #30 (ein UND)
hängt weiterhin genau eine Quelle je Eingang — dort wäre dieselbe Form falsch,
weil sie das UND still in ein ODER verwandelte.

## Was 0.9.1 ändert

**Der Plugin-Ordner wird ermittelt, nicht geraten.** `vw_paths()` fiel auf den
festen Namen `volkswagenid` zurück, sobald `config/plugins/<ordner>` noch
fehlte — etwa im Augenblick der Installation. Hängt LoxBerry bei einer
Zweitinstallation einen Zähler an (`volkswagenid_01`), zeigten deren Pfade
damit auf die **erste** Installation: gemeinsame Konfiguration — und darin
stehen Zugangsdaten und Anmeldemarken —, gemeinsame Warteschlange, gemeinsames
Protokoll. Maßgeblich ist jetzt `LBPPLUGINDIR`.

**Eine leere Befehlsdatei konnte in die Warteschlange geraten.**
`vw_befehl_senden()` schrieb `json_encode($befehl)` direkt weiter. Gibt
`json_encode` bei ungültigem UTF-8 `false` zurück, macht `file_put_contents`
daraus eine leere Zeichenkette, schreibt null Byte und meldet **Erfolg** — der
Rückgabewert ist `0`, nicht `false`, die Prüfung auf `=== false` greift also
nicht. `vw_config_write()` im selben Modul macht es seit jeher richtig.

**Im Kommentarkopf von `icons/icon.svg` stand „Skoda Connect"** — ein Rest aus
dem Schwesterplugin.
> Die Selbstaktualisierung zeigt auf dieses Repository; bei gleicher Fassung
> wird niemandem ein Update angeboten.

## Warum carconnectivity und nicht weconnect

Die ältere Bibliothek
[WeConnect-python](https://github.com/tillsteinbach/WeConnect-python) ist vom
eigenen Autor als **End of Life** angekündigt worden; die letzte Fassung
stammt vom 30.11.2025. Nachfolger desselben Autors ist
[carconnectivity](https://github.com/tillsteinbach/CarConnectivity) mit dem
[Volkswagen-Connector](https://github.com/tillsteinbach/CarConnectivity-connector-volkswagen).
Beide werden gepflegt (0.11.10 beziehungsweise 0.10.6, Stand 05.07.2026) und
decken neben Volkswagen weitere Marken ab.

Ein Plugin auf der abgekündigten Bibliothek zu bauen wäre derselbe Fehler
gewesen wie beim alten SkodaConnect-Plugin — nur mit Ansage.

## Zwei Grenzen

* **Europa.** Der Connector spricht mit dem europäischen Dienst
  (`emea.bff.cariad.digital`). Für Nordamerika gibt es einen
  [eigenen Connector](https://github.com/zackcornelius/CarConnectivity-connector-volkswagen-na),
  der hier **nicht** eingebaut ist.
* **Zwei-Faktor-Bestätigung.** Einzelne Konten verlangen sie beim Anmelden.
  Das lässt sich nicht automatisieren; wer betroffen ist, meldet sich einmal
  im Browser auf demselben Gerät an.

## Voraussetzungen

* **Python 3.9 oder neuer.** Das erfüllt jeder LoxBerry, den es heute gibt:
  Debian 12 (Bookworm) liefert 3.11, Debian 13 (Trixie) liefert 3.13. Anders
  als beim Skoda-Plugin gibt es hier also **keine** Hürde.
* **Internetverbindung bei der Installation.** Beide Pakete werden von PyPI
  geholt (festgenagelt auf 0.11.10 und 0.10.6; schlägt das fehl, werden die
  neuesten genommen und das ausdrücklich gemeldet). Ein Update übernimmt die
  vorhandene virtuelle Umgebung: passen dort die festgenagelten Fassungen,
  wird nichts aus dem Netz geholt, und scheitert das Nachladen, bleibt die
  Bibliothek der vorigen Fassung in Betrieb.
* **`python3-venv`.** Systemweites `pip3 install` scheitert auf Debian 12/13 an
  PEP 668 (`externally-managed-environment`); deshalb eine eigene venv unter
  `bin/plugins/volkswagenid/venv`. Das Paket zieht der Installer über
  `dpkg/apt` selbst nach.
* MQTT-Gateway eingeschaltet, wenn die Werte per MQTT kommen sollen. Es ist
  seit LoxBerry 3 Bestandteil des Systems und wird unter *System → MQTT
  Gateway* aktiviert, nicht nachinstalliert.
* **Erreichbarer Namensdienst.** Die Bibliothek fragt beim Start einen
  Zeitserver (`pool.ntp.org`), um vor einer falsch gestellten Systemuhr zu
  warnen. Sie fängt dabei nur NTP-eigene Fehler ab — ein DNS-Fehler bringt
  den Konstruktor sonst zum Absturz. Das Plugin kapselt diesen Aufruf und
  vermerkt den Ausfall im Protokoll, statt daran zu sterben.

## Abholtakt: mindestens 180 Sekunden

Das ist die Untergrenze der Bibliothek, keine Vorsicht dieses Plugins: der
Connector wirft darunter beim Anlegen einen `ValueError`. Das Plugin weist
kleinere Werte deshalb schon in der Oberfläche ab. Fünf Minuten sind ein guter
Anfang.

## Aufbau

    bin/vw.py                 Abrufdienst (Python, eigene venv)
    bin/dienst.sh             Start, Stopp, Wächter
    cron/cron.01min           minütlicher Wächter
    webfrontend/htmlauth/     Bedienoberfläche (fünf Reiter)
    webfrontend/html/         Endpunkt für den Miniserver + gemeinsame Bibliothek

Drei Aufgaben, drei Dateien: Die Oberfläche bedient, der Dienst ruft ab, der
Endpunkt bedient den Miniserver. Weder Oberfläche noch Endpunkt sprechen je
selbst mit Volkswagen — sie lesen den Zwischenspeicher und legen Befehle in
einer Warteschlange ab, die der Dienst im Sekundentakt abarbeitet.

## Zugangsdaten

Die Zugangsdaten des **Volkswagen-Kontos** liegen in
`config/plugins/volkswagenid/zugang.json` mit den Rechten 0600, nicht in der
Konfiguration, die die Oberfläche anzeigt, und nie in der Loxone-Projektdatei.

Nach der ersten Anmeldung legt die Bibliothek Anmeldemarken in
`data/plugins/volkswagenid/token.json` ab (ebenfalls 0600, vom Dienst nach
jedem Schreibvorgang nachgesetzt) und meldet sich damit an, statt jedes Mal
das Passwort zu senden. Nach einem Passwortwechsel sind sie wertlos — dafür
gibt es den Knopf *Anmeldung neu erzwingen*.

Das S-PIN-Feld wird nur für Ver- und Entriegeln gebraucht, und das steht
hinter dem zweiten Haken (siehe oben). Wer diese Befehle nicht nutzt, lässt
es leer.

## Einbindung in Loxone

Der Reiter *Einbindung in Loxone* führt in neun Schritten durch die Einbindung über HTTP, mit allen Vorlagen
zum Einlesen und in Schritt 8 den **Baustein-Listen** der vier Seiten zum Nachbauen. Fertig verbunden stehen die
Bausteine auf den Seiten „VolkswagenID“, „VolkswagenID Laden“, „VolkswagenID Klima und Befehle“ und
„VolkswagenID Fahrzeug“ im [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) –
die ganze Projektdatei mit allen Plugin-Seiten und Vorlagen.

## Endpunkte für Loxone

Alle Aufrufe brauchen das Token aus dem Reiter *Einbindung in Loxone*.
Statt der laufenden Nummer darf überall auch die Fahrgestellnummer stehen
(`fahrzeug=WVW…`).

| Aufruf | Zweck |
|---|---|
| `?token=T&aktion=status&fahrzeug=N` | `VOLKSWAGEN;OK=..;SOC=..;TANK=..;REICHW=..;KM=..;VERR=..;TUEREN=..;FENSTER=..;LICHT=..;HANDBR=..;KLIMA=..;ZIELTEMP=..;AUSSEN=..;SCHEIBE=..;ZUSTAND=..;ERREICH=..;ALTER=..` |
| `?token=T&aktion=laden&fahrzeug=N` | `LADEN;OK=..;SOC=..;LAEDT=..;LADEKW=..;TEMPO=..;LADEGR=..;LADESTROM=..;KABEL=..;STECKER=..;REICHWBAT=..;FERTIGMIN=..;ALTER=..` |
| `?token=T&aktion=wartung&fahrzeug=N` | `WARTUNG;OK=..;INSPTAGE=..;INSPKM=..;OELTAGE=..;OELKM=..;KM=..;ALTER=..` |
| `?token=T&aktion=position&fahrzeug=N` | `POSITION;OK=..;BREITE=..;LAENGE=..;ALTER=..` plus Anschrift in einer zweiten Zeile |
| `?token=T&aktion=fahrzeuge` | Liste der erkannten Fahrzeuge |
| `?token=T&aktion=roh` | vollständiges Abbild als JSON |
| `?token=T&aktion=klima_start&temp=21` | Klimatisierung starten |
| `?token=T&aktion=klima_stop` | Klimatisierung anhalten |
| `?token=T&aktion=zieltemperatur&temp=21` | Zieltemperatur setzen |
| `?token=T&aktion=laden_start` / `laden_stop` | Ladevorgang starten/anhalten |
| `?token=T&aktion=ladegrenze&prozent=80` | Ladegrenze setzen (10–100) |
| `?token=T&aktion=ladestrom&ampere=16` | Ladestrom setzen (5, 6, 10, 13, 16 oder 32) |
| `?token=T&aktion=scheibe_ein` / `scheibe_aus` | Scheibenheizung |
| `?token=T&aktion=wecken` | Fahrzeug aus dem Ruhezustand holen |
| `?token=T&aktion=abruf` | sofort abrufen statt auf den Takt zu warten |

`ZUSTAND` ist eine Stufe: `0` offline, `1` geparkt, `2` Zündung an, `3` fährt.

**Ein Strich als Wert** heißt: dieser Wert liegt nicht vor. Es wird bewusst
keine 0 gesendet — eine 0 wäre eine stille Falschaussage. Loxone behält dann
den letzten gültigen Wert; deshalb gehören `ALTER` und `OK` immer mit
ausgewertet.

Schaltende Aufrufe antworten mit `SET;OK=…`: `1` angenommen, `0` abgelehnt (mit
Grund), `2` eingereiht, aber innerhalb der Wartezeit ohne Antwort — also
Ergebnis unbekannt.

**Was `OK=1` nicht heißt.** Der Volkswagen-Server hat den Auftrag mit HTTP 200
entgegengenommen. Ob das Fahrzeug ihn ausgeführt hat, zeigt erst der nächste
Abruf. Wer sicher sein will, wertet den zurückgelesenen Zustand aus und nicht
die Antwort auf den Befehl.

## Einheiten

Alle Werte werden in feste Einheiten umgerechnet, bevor sie den Endpunkt
verlassen: Kilometer, Grad Celsius, Kilowatt, km/h, Prozent, Ampere. Die
Bibliothek liefert je nach Kontoeinstellung auch Meilen und Fahrenheit — wer
das nicht umrechnet, sendet irgendwann Meilen an einen Baustein, der Kilometer
erwartet, und niemand sieht es, weil die Zahl plausibel bleibt.

## Was das Plugin nicht kann

* **Ver- und Entriegeln, Hupe und Lichthupe.** Der Connector böte es an, es
  verlangt die S-PIN. Bewusst weggelassen: ohne Fahrzeug lässt es sich nicht
  verantwortungsvoll erproben.
* **Warnleuchten.** Die Bibliothek führt dafür kein Feld.
* **Nordamerikanische Fahrzeuge.** Siehe oben.

## Datenschutz

Es sind keine persönlichen Daten im Plugin enthalten. Zugangsdaten und alle
Einstellungen liegen ausschließlich in der lokalen Konfiguration. Verbindungen
gibt es nur zum Volkswagen-Dienst, zu einem Zeitserver und, bei der
Installation, zu PyPI.

## Fassung 0.9.1 — nachgemessen und korrigiert

Dreizehn Punkte aus einer Durchsicht. Sechs trafen zu, drei teilweise, vier
nicht. Alles wurde am Code nachgestellt, bevor etwas geändert wurde.

### `fetch_all()` konnte den Dienst unbegrenzt anhalten

Trifft zu — und der naheliegende Weg dagegen wirkt nicht. Gemessen gegen ein
Gegenstück, das die Verbindung annimmt und danach schweigt:

| | Dauer |
|---|---|
| `requests.get()` ohne `timeout` | hängt unbegrenzt (nach 8 s von außen abgebrochen) |
| dasselbe mit `socket.setdefaulttimeout(2)` | **hängt ebenfalls unbegrenzt** |
| dasselbe mit `signal.alarm(2)` | 2,0 s, sauberer `ReadTimeout` |

`setdefaulttimeout` greift nicht, weil urllib3 beim Verbindungsaufbau eine
eigene Zeitgrenze angibt und die Vorgabe des Sockets damit überschreibt. Der
Wecker greift — und das Angenehme daran: `requests` deutet den unterbrochenen
Lesevorgang selbst und räumt seine Verbindung ab, die Fehlerbehandlung der
Bibliothek läuft also wie bei jeder anderen Störung.

Der Abruf ist jetzt in eine Klasse `Zeitgrenze` gefasst (180 s). Gegenprobe:
hängender Aufruf nach 2,0 s abgebrochen, kurzer Aufruf ungestört, und nach
dem Block schlägt kein verspäteter Wecker mehr zu.

### Die Prozessprüfung war zu weich — aber anders, als beschrieben

Der Einwand war, `grep -qa "vw.py"` bzw. `strpos($cmd, 'vw.py')` durchsuche
die ganze Kommandozeile und finde deshalb fremde Prozesse. Der Rahmen war
allerdings schon richtig: geprüft wird **nur** die Nummer aus der eigenen
PID-Datei, es wird nichts gesucht. Die Prüfung dient gegen
Nummernwiederverwendung — und dafür war sie zu weich. Nachgestellt:

| Prozess mit der recycelten Nummer | bisher | argumentweise | jetzt |
|---|---|---|---|
| der Dienst selbst | Dienst | Dienst | Dienst |
| `nano /pfad/vw.py` | **Dienst** | **Dienst** | fremd |
| `tail -f /var/log/vw.py.log` | **Dienst** | fremd | fremd |
| zweites Plugin-Exemplar | **Dienst** | fremd | fremd |

Der vorgeschlagene argumentweise Vergleich allein reicht also nicht: ein
Editor führt den vollen Pfad ebenfalls als zweites Argument. Geprüft werden
jetzt **zwei** Dinge — argv[1] ist genau unser Skript, und argv[0] ist ein
Python.

### Weitere zutreffende Punkte

**Antwortdateien** wurden nach dem Lesen nicht gelöscht — `unlink` ergänzt.

**Kein Häkchen zum Löschen der Zugangsdaten.** Es gibt jetzt eines, und es
löscht mehr als das Passwortfeld: `zugang.json`, die Sicherungskopie neben dem
Konfigordner **und** `token.json`. Die Anmeldemarken sind auch ohne Passwort
ein gültiger Zugang zum Konto — ein Löschen, das sie stehen lässt, ist keines.
Gegenprobe: Passwort danach in 0 Dateien auffindbar.

**`vw.json` ohne eigene Rechte.** Jetzt 0600. Darin stehen zwar keine
Passwörter, aber das Token des unangemeldeten Endpunkts — wer es lesen kann,
kann über HTTP das Fahrzeug schalten.

**Protokoll ganz eingelesen.** Der Speicherhinweis war berechtigt, `tail` ist
aber der langsamste der drei Wege (rund 1,9 ms gegen 0,05 ms beim
Rückwärtslesen mit `fseek`). Umgestellt auf `fseek`.

**Sicherungsort beim Upgrade.** Die Sorge war, LoxBerry lösche die
Sicherungen mit dem Konfigordner. Das trifft nicht zu — gelöscht wird
`config/plugins/<ordner>/`, also das *Verzeichnis*, und
`<ordner>.backup.vw.json` liegt daneben. Genau deshalb übersteht die Sicherung
ein Update. *(Berichtigt im Durchgang 02.10.2026: hier stand, sie überstehe auch
eine Neuinstallation, und das sei ihr Zweck. Nach Entscheidung 1 spielt eine
Neuinstallation nichts mehr ein — Zweitschriften, Startmerker, Fahrzeugnummern
und die Rettung einer früheren Installation gehen nach `<name>.alt`, mit einer
Warnung im Installationsprotokoll; die Deinstallation räumt sie ab.)*

Beim Prüfen fiel aber etwas Schwereres auf: **es gab kein Uninstall-Skript.**
Die Sicherung mit E-Mail, Passwort und S-PIN des Volkswagen-Kontos wäre nach
dem Deinstallieren für immer auf der Karte liegen geblieben — die Datei ist
nicht umsonst mit 0600 angelegt. `uninstall/uninstall` gibt es jetzt.

### Nebenbefund: `postinstall.sh` lief bei jedem Upgrade zweimal

`postupgrade.sh` rief `postinstall.sh` auf, obwohl der Installer
`postinstall` ohnehin ohne Bedingung ausführt und `postupgrade` erst danach.
`postinstall.sh` legt die virtuelle Umgebung an und holt `carconnectivity`
samt Volkswagen-Connector über pip aus dem Netz — auf einem Raspberry Pi
Minuten, und das doppelt.

### Was nicht zutraf

**`UnboundLocalError` bei `cc.shutdown()`.** Die Zeile
`cc = CarConnectivity(...)` steht in einem **eigenen** `try`, dessen `except`
mit `return 1` endet; das `try` mit dem `finally` beginnt erst danach. Am
Syntaxbaum nachgeprüft: Zuweisung in Zeile 964, `try` mit `finally` ab Zeile
979, Zuweisung liegt davor, eigener `except`-Zweig mit `return`. `cc` kann
nicht ungebunden sein — und `cc.shutdown()` ist im `finally` zusätzlich in
ein eigenes `try` gefasst.

**Zu schwache URL-Prüfung für `miniserver_url`.** Dieses Plugin hat weder ein
Feld `miniserver_url` noch den genannten Ausdruck `#^https?://\S{3,300}$#`.
Der Punkt stammt sichtbar aus der Durchsicht eines anderen Plugins — er nennt
sogar dessen Variablennamen `$sp_url`.

**Komma bei `temp` im Webhook.** Wird bereits ersetzt, in
`webfrontend/html/index.php`:
`$vw_befehl['temp'] = str_replace(',', '.', $vw_temp);`

**Nicht atomares Schreiben der Statusdateien in Python.** Alle JSON-Schreib­vorgänge
in `vw.py` laufen über `json_schreiben()`, und das schreibt seit jeher in eine
`.tmp` und ruft `os.replace`. Nachgeprüft für jede Schreibstelle. Die eine
Datei, die *nicht* atomar geschrieben wurde, liegt auf der **PHP**-Seite:
`vw_zugang_speichern()`. Die schreibt jetzt ebenfalls über temp und `rename` —
und setzt die Rechte 0600 auf der temporären Datei, nicht danach, damit die
Datei mit dem Passwort darin nicht einen Augenblick lang mit 0644 dasteht.

### Zur Docker-Gruppe

Nicht umgesetzt. Der Vorschlag beginnt mit „falls der Dienst oder
Abhängigkeiten zukünftig lokal in Container-Umgebungen ausgeführt werden
sollen" — das tun sie nicht. Dieses Plugin startet keinen Container und
spricht mit keinem Docker-Dienst; es baut eine virtuelle Python-Umgebung und
redet über HTTPS mit Volkswagen. Wer in der Gruppe `docker` ist, kann
Container mit beliebigen Rechten starten und damit faktisch alles auf dem
Gerät tun. Diese Rechte auf Vorrat zu vergeben, für einen Fall, den es nicht
gibt, wäre der falsche Tausch.

## Lizenz

MIT — siehe [LICENSE](LICENSE). Die Anbindung nutzt
[carconnectivity](https://github.com/tillsteinbach/CarConnectivity) und den
[Volkswagen-Connector](https://github.com/tillsteinbach/CarConnectivity-connector-volkswagen)
(ebenfalls MIT). Das ist keine amtliche Volkswagen-Schnittstelle: Volkswagen
kann sie ohne Ankündigung ändern, womit dieses Plugin unbrauchbar würde. Das
Projekt ist weder mit der Volkswagen AG verbunden noch von dort unterstützt.
