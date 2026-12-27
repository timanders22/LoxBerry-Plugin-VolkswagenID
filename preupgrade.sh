#!/bin/bash
# Volkswagen ID - preupgrade
# command <TEMPFOLDER> <NAME> <FOLDER> <VERSION> <BASEFOLDER>
#
# Vor dem Upgrade: laufenden Dienst anhalten und die Konfiguration ausserhalb
# des Plugin-Ordners sichern. Die Zugangsdaten liegen in einer eigenen Datei
# und werden getrennt gesichert (Rechte 0600 bleiben erhalten).
# [upgrade_daten] Argumente des Installers festhalten - unten sichert der gemeinsame Baustein
# [upgrade_daten] upgrade_daten.sh (neben diesem Skript) den ganzen Datenordner.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] || { echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - das Paket ist unvollstaendig, nichts angefasst."; exit 2; }
# [upgrade_daten] Einstellungen und Dienstmerker festhalten; nach einem abgebrochenen Update zuerst dessen Stand herstellen.
. "$(dirname "$0")/upgrade_daten.sh" && upgrade_daten_anfang "$UPGD_ORDNER" "$UPGD_WURZEL" "$(dirname "$0")"

ARGV3=$3
ARGV5=$5
PFOLDER="${ARGV3:-volkswagenid}"
# 05.11.2026: ein Ordnername mit "/" oder "." waere ein Pfad hinaus (dieselbe Formel wie MGiSmart und Govee).
case "$PFOLDER" in
    ''|.|..|*/*) echo "<FAIL> Unbrauchbarer Ordnername '$PFOLDER' - nichts angefasst."; exit 2 ;;
esac
BASE="${ARGV5:-$LBHOMEDIR}"

# ---------- Die Wurzel: GELESEN, nicht geraten ----------
#
# Bis 0.9.23 stand hier NUR die Zeile darueber - ohne Rueckfall und ohne
# Pruefung. Bleibt $5 leer und ist $LBHOMEDIR nicht gesetzt, dann ist $BASE
# leer, und die naechste Zeile lautete "mkdir -p /data/plugins": ein
# absoluter Pfad ausserhalb jedes LoxBerry, und dieses Skript laeuft am
# Geraet als root. In WSL gemessen (Pruefung-VolkswagenID-0.9.24, Fall K7).
#
# Gesucht wird aufwaerts nach config/plugins, data/plugins UND
# config/system/general.json (Regeln/06); ohne Wurzel wird gewarnt statt
# vollzogen - ohne Marke laeuft die Aktualisierung weiter, nur mit dem alten
# Risiko.
vw_wurzel_suchen() {
    vw_v=$(cd "$1" 2>/dev/null && pwd -P) || return 1
    vw_i=0
    while [ -n "$vw_v" ] && [ "$vw_v" != "/" ] && [ "$vw_i" -lt 8 ]; do
        if [ -d "$vw_v/config/plugins" ] && [ -d "$vw_v/data/plugins" ] \
           && [ -f "$vw_v/config/system/general.json" ]; then
            echo "$vw_v"
            return 0
        fi
        vw_v=$(dirname "$vw_v")
        vw_i=$((vw_i + 1))
    done
    return 1
}
SELF=$(cd "$(dirname "$0")" && pwd)
if [ -z "$BASE" ] || [ ! -d "$BASE/config/plugins" ] || [ ! -d "$BASE/data/plugins" ]; then
    BASE=$(vw_wurzel_suchen "$SELF") || BASE=""
fi
if [ -z "$BASE" ]; then
    echo "<WARNING> Es wurde kein LoxBerry-Wurzelverzeichnis gefunden: weder als"
    echo "<WARNING> fuenftes Argument noch in \$LBHOMEDIR, und oberhalb von $SELF"
    echo "<WARNING> traegt kein Verzeichnis config/plugins, data/plugins und"
    echo "<WARNING> config/system/general.json. Es wurde nichts angelegt, nichts"
    echo "<WARNING> gesichert und kein Dienst angehalten."
    exit 2
fi

# ---------- Die Upgrade-Marke, als ERSTES ----------
#
# Zwischen dem Kopieren der neuen Dateien und postinstall.sh liegt fast eine
# Minute (Regeln/06, am Geraet gemessen), und postinstall.sh selbst steht
# danach Minuten im pip-Lauf. In dieser Zeit sind config/plugins/<ordner>/
# und data/plugins/<ordner>/ geloescht oder erst halb zurueckgelegt, die
# Oberflaeche ist aber erreichbar.
#
# Fuer DIESE Linie am 18.09.2026 in WSL gemessen
# (Pruefung-VolkswagenID-0.9.23/Pruefstaende/messe_luecke.sh):
#   ui_post      Oberflaeche in der Luecke, Formular "Einstellungen"
#                unveraendert abgesendet: zugang.json entstand als
#                {"email":"","passwort":"","spin":""}. postinstall.sh spielt
#                die Zweitschrift nur zurueck, wenn die Datei leer oder "{}"
#                ist - Konto und Passwort waren nach der Aktualisierung weg.
#   ui_post_alt  dasselbe mit einer Seite, die VOR dem Upgrade geoeffnet
#                war: das Passwort war weg.
#   pip_fenster  der Knopf "Dienst starten" (direkt und ueber die
#                Oberflaeche) startete den Dienst, waehrend postinstall.sh
#                noch die Bibliothek lud.
# Der Minutentakt allein startet in der Luecke nichts (soll_laufen liegt im
# geloeschten Datenordner) - die Einstufung "Vorsorge" stimmte nur fuer ihn.
#
# Die Marke liegt NEBEN dem Datenordner - purge_installation loescht
# data/plugins/<ordner>/, den Nachbarn mit dem Punkt trifft es nicht. Sie
# traegt die Unixzeit; bin/dienst.sh und die Oberflaeche achten sie, solange
# sie juenger als 3600 s ist. postupgrade.sh raeumt sie weg (das letzte
# Hakenskript dieser Linie), uninstall ebenfalls, postinstall.sh bei einem
# Abbruch.
MARKE="$BASE/data/plugins/$PFOLDER.upgrade_laeuft"
mkdir -p "$BASE/data/plugins" 2>/dev/null
if date +%s > "$MARKE" 2>/dev/null && grep -qE '^[0-9]+$' "$MARKE" 2>/dev/null; then
    echo "<OK> Aktualisierung angemeldet - Dienststart und Oberflaeche halten still."
else
    # Die Wirkung pruefen, nicht den Rueckgabewert (Kernschicht 2). Ohne
    # Marke laeuft die Aktualisierung weiter, nur mit dem alten Risiko.
    rm -f "$MARKE" 2>/dev/null
    # 05.11.2026: ohne Marke haelt die Installation das Update fuer eine Neuinstallation und legt die Einstellungen beiseite; bis hierher nur eine Warnung.
    echo "<FAIL> Die Marke $MARKE liess sich nicht anlegen - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt unveraendert installiert."
    exit 2
fi
# ---------- Update-Schutz (05.11.2026, Bauart Govee 0.9.34) ----------
# plugininstall.pl bricht nur bei Rueckgabewert >1 vor purge_installation ab. Die Kopie entsteht als <Ziel>.neu.<pid>, traegt 0600,
# BEVOR Inhalt hineinkommt, wird mit cmp verglichen und erst dann per mv an ihren Platz gestellt: eine heile Sicherung bleibt heil.
ZS_FEHL=""
zs_hinlegen() {   # $1 Quelle, $2 Ziel
    [ -d "$2" ] && return 1
    zs_neu="$2.neu.$$"
    rm -f "$zs_neu" 2>/dev/null
    if { : > "$zs_neu"; } 2>/dev/null && chmod 600 "$zs_neu" 2>/dev/null \
       && cp "$1" "$zs_neu" 2>/dev/null && cmp -s "$1" "$zs_neu" \
       && mv -f "$zs_neu" "$2" 2>/dev/null; then
        return 0
    fi
    rm -f "$zs_neu" 2>/dev/null
    return 1
}
zs_sichere() {   # $1 Quelle, $2 Ziel: fehlt die Datei oder ist sie leer, ist ein Fehlschlag keiner
    [ -f "$1" ] || return 0
    zs_hinlegen "$1" "$2" && return 0
    [ -s "$1" ] || return 1
    echo "<WARNING> $(basename "$1") liess sich nicht sichern ($2)."
    ZS_FEHL="$ZS_FEHL $(basename "$1")"
    return 1
}
zs_schluss() {   # Fehlschlag gesammelt: Marke weg, Abbruch vor purge_installation
    [ -n "$ZS_FEHL" ] || return 0
    echo "<FAIL> Nicht gesichert:$ZS_FEHL - die Aktualisierung wird abgebrochen, damit der Purge die Originale nicht loescht."
    echo "<FAIL> Die bisherige Fassung bleibt installiert. Bitte Platz und Rechte unter config/plugins und data/plugins pruefen."
    rm -f "$MARKE" 2>/dev/null
    # Die Python-Umgebung liegt beiseite (weiter unten); die bisherige Fassung braucht sie.
    [ -d "$VENV_ABLAGE" ] && [ ! -e "$VENV_JETZT" ] && mv -f "$VENV_ABLAGE" "$VENV_JETZT" 2>/dev/null
    [ ! -f "$BASE/data/plugins/$PFOLDER/soll_laufen" ] || rm -f "$MERKER"
    exit 2
}

# Gruppe 41 (0.9.33, Bauvorschrift G2): die Befehlsbruecke anhalten, bevor der bin-Ordner ersetzt wird.
# Ihr Waechter in cron.01min startet sie nach dem Update wieder - nur mit dem Haken "Befehle ueber MQTT
# annehmen", und nicht, solange die Marke oben liegt (sie liest dieselbe Datei).
BBSH="$BASE/bin/plugins/$PFOLDER/befehlsbruecke.sh"
if [ -f "$BBSH" ]; then
    if bash "$BBSH" stop >/dev/null 2>&1; then
        echo "<INFO> Befehlsbruecke angehalten (der Waechter startet sie nach dem Update, wenn der Haken gesetzt ist)."
    else
        echo "<INFO> Befehlsbruecke: stop meldete einen Fehler - sie lief vermutlich nicht."
    fi
else
    echo "<INFO> Keine Befehlsbruecke installiert (Fassung vor 0.9.33) - nichts anzuhalten."
fi

# Der Merker sagt dem postinstall, dass der Dienst LIEF.
#
# BERICHTIGT am 03.09.2026, und diesmal an der Primaerquelle gemessen.
#
# Hier stand seit dem 20.08.2026, purge_installation laufe "ausschliesslich
# im Deinstallations-Zweig (:233)" und der Sollmerker ueberlebe das Upgrade.
# Das war falsch. Nachgemessen an sbin/plugininstall.pl (Zweig master, 2054
# Zeilen, selbst geholt am 03.09.2026):
#
#   233:	&purge_installation("all");   <- Deinstallation
#   886:		&purge_installation;      <- IM UPGRADE-ZWEIG
#
# Zeile 886 steht innerhalb von "if ($isupgrade) {" (:858), unmittelbar nach
# den preupgrade-Skripten, unter dem Kommentar "# Purge old installation".
# Im Rumpf der Subroutine, unter "if ($pfolder)" und OHNE jede Pruefung auf
# "all", steht rm -rf auf config/plugins/<ordner>/ UND
# data/plugins/<ordner>/. Das "all" an :233 schaltet nur zusaetzlich die
# Crontab-Datei und das uninstall-Skript frei.
#
# Was daraus folgt: der Sollmerker data/plugins/<ordner>/soll_laufen
# UEBERLEBT DAS UPGRADE NICHT. Der Cron-Waechter holt den Dienst also
# NICHT von selbst zurueck - dieser Merker hier ist der einzige Weg, und
# er behebt sehr wohl einen Stillstand. Er liegt deshalb neben dem
# Konfigordner (Dateiname mit Punkt), wo der Loeschblock ihn nicht
# erwischt.
MERKER="$BASE/config/plugins/$PFOLDER.lief_vorher"
# Ein Merker aus einem FRUEHEREN Update bleibt liegen (I2, Durchgang
# 02.10.2026): er faellt erst, wenn postinstall.sh den Dienst wirklich
# gestartet hat. Bis 0.9.26 wurde er hier geloescht - nach einem Update ohne
# Netz (Dienst tot, Merker liegen geblieben) startete das naechste Update
# mit Netz den Dienst deshalb nicht mehr (gemessen, Installerbericht O1b).
if [ -f "$MERKER" ] && [ -n "${upgd_heil:-}" ] && [ ! -f "$BASE/data/plugins/$PFOLDER/soll_laufen" ]; then
    rm -f "$MERKER"
    echo "<INFO> Der Dienst wurde seit dem abgebrochenen Update angehalten - er bleibt aus."
elif [ -f "$MERKER" ]; then
    echo "<INFO> Ein frueheres Update hat den Dienst nicht wieder gestartet - er wird"
    echo "<INFO> nach diesem Update gestartet."
fi

PIDDATEI="$BASE/data/plugins/$PFOLDER/dienst.pid"

# ---------- Die eigenen Prozesse erkennen ----------
#
# Argumentweise (Regeln/03, "Prozesse argumentweise erkennen"), gleichlautend
# mit uninstall/uninstall und bin/dienst.sh dieser Fassung.
#
# Bis 0.9.22 stand hier die Nummer aus der PID-Datei ganz ohne Pruefung vor
# BEIDEN Signalen: "kill $(cat PID)", zwei Sekunden warten, dann bedingungslos
# "kill -9 $(cat PID)". Das kill -0 darueber setzte nur den Merker. In WSL
# gemessen (Pruefung-VolkswagenID-0.9.22, FALL 1): ein Koeder "sleep 600",
# dessen Nummer in der PID-Datei stand, war nach preupgrade.sh tot -
# "<INFO> Laufender Dienst angehalten." bei einem Vorgang, der mit diesem
# Plugin nichts zu tun hat. Prozessnummern werden wiederverwendet; eine
# liegengebliebene PID-Datei zeigt nach einem Neustart auf irgendetwas.
#
# Ein Treffer hat GENAU zwei Argumente: argv[0] ist ein Python, argv[1] ist
# genau der eigene Dienstpfad. Das dritte Argument schliesst die Einmallaeufe
# aus (--selbsttest, --einmal, --mqtt-leeren; bin/vw.py:2888-2896) - sie sind
# eigene Prozesse, aber nicht der Dauerlaeufer und duerfen hier nicht
# mitgehen. Gemessen (FALL 4): bis 0.9.22 starb ein --selbsttest, dessen
# Nummer in der PID-Datei stand.
#
# Wurde der Dienst mit einem relativen Pfad gestartet, wird er ueber das
# Arbeitsverzeichnis des PROZESSES aufgeloest, nicht ueber das eigene -
# readlink -f auf "vw.py" bezoege sich sonst auf den falschen Ordner. Ist
# /proc/<pid>/cwd nicht lesbar, faellt die Pruefung geschlossen aus: dann
# gilt der Prozess als fremd und wird nicht angefasst.
VW_SKRIPT="$BASE/bin/plugins/$PFOLDER/vw.py"
VW_SKRIPT_R=$(readlink -f "$VW_SKRIPT" 2>/dev/null)
[ -n "$VW_SKRIPT_R" ] || VW_SKRIPT_R="$VW_SKRIPT"
# Der Dienst laeuft als loxberry; wo es den Benutzer nicht gibt, als der
# eigene. Die Suche ueber /proc sieht nur dessen Prozesse an.
VW_UID=$(id -u loxberry 2>/dev/null || id -u)

ist_unser_dienst() {
    [ -r "/proc/$1/cmdline" ] || return 1
    {
        IFS= read -r -d '' vw_a0 || return 1
        IFS= read -r -d '' vw_a1 || return 1
        case "${vw_a0##*/}" in python|python3|python3.*) ;; *) return 1 ;; esac
        if [ "$vw_a1" != "$VW_SKRIPT" ]; then
            case "$vw_a1" in
                /*) vw_voll="$vw_a1" ;;
                *)  vw_cwd=$(readlink -f "/proc/$1/cwd" 2>/dev/null)
                    [ -n "$vw_cwd" ] || return 1
                    vw_voll="$vw_cwd/$vw_a1" ;;
            esac
            [ "$(readlink -f "$vw_voll" 2>/dev/null)" = "$VW_SKRIPT_R" ] || return 1
        fi
        IFS= read -r -d '' vw_a2 && return 1
        return 0
    } < "/proc/$1/cmdline"
}

# Alle eigenen Dienste, aufsteigend und ohne Dubletten.
#
# Zwei Quellen, weil keine allein reicht:
#   - die Suche ueber /proc findet auch einen Dienst OHNE PID-Datei.
#     purge_installation raeumt data/plugins/<ordner>/ bei jedem Upgrade ab
#     (Regeln/06); der Minutentakt kann in der Luecke einen zweiten starten.
#     In WSL gemessen (FALL 3): ohne diesen Schritt lief ein Dienst ohne
#     PID-Datei durch das ganze Upgrade weiter.
#   - die PID-Datei findet auch einen Dienst, der einem anderen Benutzer
#     gehoert (von Hand als root gestartet) und deshalb durch den
#     Benutzerfilter faellt.
vw_dienste() {
    {
        for vw_d in /proc/[0-9]*; do
            ist_unser_dienst "${vw_d#/proc/}" || continue
            [ "$(stat -c %u "$vw_d" 2>/dev/null)" = "$VW_UID" ] || continue
            echo "${vw_d#/proc/}"
        done
        vw_p=""
        [ -f "$PIDDATEI" ] && IFS= read -r vw_p < "$PIDDATEI" 2>/dev/null
        case "$vw_p" in
            ''|*[!0-9]*) ;;
            *) ist_unser_dienst "$vw_p" && echo "$vw_p" ;;
        esac
    } | sort -un
}

# Beendet sie: freundlich, bis zu zehn Sekunden Zeit, dann hart - und vor
# JEDEM Signal wird neu gesucht, auch vor dem kill -9. Zwischen den beiden
# Signalen kann ein Prozess enden und seine Nummer neu vergeben werden; die
# Liste von vorhin wird deshalb nicht wiederverwendet. Zehn Sekunden statt
# zwei: der Dienst haelt eine offene HTTP-Sitzung zur Volkswagen-Cloud und
# schreibt seine Dateien ueber os.replace().
# Gibt die Nummern aus, die beim ersten Signal gemeint waren.
vw_dienste_beenden() {
    vw_ziel=$(vw_dienste)
    [ -n "$vw_ziel" ] || return 0
    kill $vw_ziel 2>/dev/null
    vw_i=0
    while [ $vw_i -lt 10 ] && [ -n "$(vw_dienste)" ]; do
        sleep 1
        vw_i=$((vw_i + 1))
    done
    vw_rest=$(vw_dienste)
    [ -n "$vw_rest" ] && kill -9 $vw_rest 2>/dev/null
    echo $vw_ziel
}

# Eine Nummer, die NICHT dem Abrufdienst gehoert, wird GENANNT, nicht beendet.
# Sonst sieht der Betreiber im Installationsprotokoll "Laufender Dienst
# angehalten." und weiss nicht, dass etwas anderes erschlagen wurde. "Nicht
# der Abrufdienst" heisst hier beides: ein voellig fremder Vorgang, der die
# wiederverwendete Nummer bekommen hat, oder ein Einmallauf dieses Plugins.
if [ -f "$PIDDATEI" ]; then
    VW_P=$(cat "$PIDDATEI" 2>/dev/null)
    if [ -n "$VW_P" ] && kill -0 "$VW_P" 2>/dev/null && ! ist_unser_dienst "$VW_P"; then
        echo "<INFO> Die Nummer $VW_P aus der PID-Datei gehoert nicht dem"
        echo "<INFO> Abrufdienst - es wurde nichts beendet, die Datei wird entfernt."
    fi
fi

# Der Merker sagt dem postinstall, dass der Dienst LIEF - und er entsteht nur,
# wenn wirklich einer beendet wurde. Eine liegengebliebene PID-Datei ist kein
# laufender Dienst und darf nach dem Upgrade keinen Start ausloesen, den
# niemand gewollt hat.
VW_BEENDET=$(vw_dienste_beenden)
if [ -n "$VW_BEENDET" ]; then
    : > "$MERKER"
    echo "<INFO> Der Dienst lief - er wird nach dem Upgrade wieder gestartet."
    echo "<INFO> Laufender Dienst angehalten (PID $VW_BEENDET)."
else
    echo "<INFO> Der Dienst lief nicht - es war nichts anzuhalten."
fi
rm -f "$PIDDATEI"

# Die Zuordnung Fahrgestellnummer -> Fahrzeugnummer liegt bereits NEBEN dem
# Datenordner und ueberlebt damit den Loeschblock. Hier wird sie nur
# gesichert, falls eine aeltere Fassung sie noch DARIN abgelegt hat.
ALTNR="$BASE/data/plugins/$PFOLDER/nummern.json"
NEUNR="$BASE/data/plugins/$PFOLDER.nummern.json"
if [ -f "$ALTNR" ] && [ ! -f "$NEUNR" ]; then
    zs_sichere "$ALTNR" "$NEUNR" && echo "<INFO> Fahrzeugnummern gesichert."
fi

# ---------- Rettung des Datenordners (I3, Durchgang 02.10.2026) ----------
#
# purge_installation loescht data/plugins/<ordner>/ bei jedem Upgrade. Bis
# 0.9.26 waren danach Anmeldemarken (token.json), Verlauf, Ladeprotokoll und
# die Fortschreibung eines laufenden Ladevorgangs fort (gemessen,
# Installerbericht U1). Sie gehen NEBEN den Ordner: unter .neu gebaut, mit tar
# (Zeitstempel bleiben), gezaehlt, erst dann umbenannt (Regeln/06). Eine
# Rettung aus einem frueheren, abgebrochenen Lauf wird nicht wiederverwendet,
# sondern nach .alt gelegt (Entscheidung 1).
PDATA_ALT="$BASE/data/plugins/$PFOLDER"
RETTUNG="$BASE/data/plugins/$PFOLDER.rettung"
if [ -e "$RETTUNG" ] || [ -L "$RETTUNG" ]; then
    if [ -L "$RETTUNG.alt" ] || [ -f "$RETTUNG.alt" ]; then
        rm -f "$RETTUNG.alt"
    elif [ -d "$RETTUNG.alt" ]; then
        rm -rf "${RETTUNG:?}.alt"
    fi
    if mv -f "$RETTUNG" "$RETTUNG.alt" 2>/dev/null; then
        echo "<WARNING> Eine Rettung aus einem frueheren, abgebrochenen Update wurde nicht wiederverwendet, sondern beiseitegelegt: $RETTUNG.alt"
    else
        echo "<WARNING> Eine Rettung aus einem frueheren Update liess sich nicht beiseitelegen: $RETTUNG"
    fi
fi
VW_LISTE=""
# ladung_mitschrift.json (offene Ladung, Ladekosten) und vorklima.json (Merker der Vorklimatisierung
# und der Ankunft) seit dem Nachtrag 29.10.2026 - ohne sie bekam eine Ladung, ueber die ein Update
# lief, -1 "mitschrift_fehlt".
# Nachtrag 3 (29.10.2026, Bestandsaufnahme aller Laufzeitdateien): ladekosten.json (Kosten und Preis
# der letzten Ladung je Fahrzeug - ohne sie stand nach einem Update bis zur naechsten Ladung -1 im
# retained Thema), ansage_sperre.json (Wiederholsperre der Ansagen und Signal-Nachrichten, soll einen
# Neustart ueberstehen) und mqtt_praefixe.json (die zum Abraeumen vorgemerkten Praefixe - ohne sie
# blieben Werte unter einem frueheren Praefix fuer immer im Broker). Bewusst NICHT: loxone.json,
# zustand.json, cache.json, bibliothek_cache.json (entstehen beim naechsten Abruf), lebenszeichen,
# dienst.pid, dienst.sperre, .verlauf_ts_*, soll_laufen (dafuer der Merker .lief_vorher),
# retain_dienstzustand_geraeumt (das einmalige Abraeumen laeuft nach einem Update bewusst noch
# einmal), befehle/ und antworten/ (ein Befehl von vor dem Update soll danach nicht mehr laufen),
# aussentemp.json (kommt mit dem naechsten Wert ueber die Bruecke), einmalmeldung.json,
# .endpunkt_probe.json, *_letzte.json.
for f in token.json verlauf ladungen.csv fortschreibung.json ladung_mitschrift.json vorklima.json \
         ladekosten.json ansage_sperre.json mqtt_praefixe.json; do
    [ -e "$PDATA_ALT/$f" ] && [ ! -L "$PDATA_ALT/$f" ] && VW_LISTE="$VW_LISTE $f"
done
if [ -n "$VW_LISTE" ] && [ ! -e "$RETTUNG" ]; then
    rm -rf "${RETTUNG:?}.neu"
    if mkdir -p "$RETTUNG.neu" && chmod 700 "$RETTUNG.neu" \
       && (cd "$PDATA_ALT" && tar cf - $VW_LISTE) | (cd "$RETTUNG.neu" && tar xpf -); then
        VW_FEHLT=""
        for f in $VW_LISTE; do
            [ -e "$RETTUNG.neu/$f" ] || VW_FEHLT="$VW_FEHLT $f"
        done
        if [ -z "$VW_FEHLT" ] && mv -f "$RETTUNG.neu" "$RETTUNG"; then
            [ -f "$RETTUNG/token.json" ] && chmod 600 "$RETTUNG/token.json"
            echo "<OK> Gerettet:$VW_LISTE (Verlauf: $(ls "$RETTUNG/verlauf" 2>/dev/null | wc -l) Dateien)."
        else
            rm -rf "${RETTUNG:?}.neu"
            echo "<WARNING> Die Rettung ist unvollstaendig (fehlt:$VW_FEHLT) - nichts gerettet."
            ZS_FEHL="$ZS_FEHL Rettung"
        fi
    else
        rm -rf "${RETTUNG:?}.neu"
        echo "<WARNING> Verlauf, Ladeprotokoll und Anmeldemarken liessen sich nicht retten."
        ZS_FEHL="$ZS_FEHL Rettung"
    fi
fi

# ---------- Die virtuelle Umgebung (I2, Durchgang 02.10.2026) ----------
#
# purge_installation loescht bin/plugins/<ordner>/ samt venv. Sie geht neben
# den Ordner (bin/plugins/<ordner>.venv); postinstall.sh legt sie an denselben
# Pfad zurueck und holt nur dann etwas aus dem Netz, wenn die festgenagelten
# Fassungen nicht passen. Bis 0.9.26 war ein Update ohne Internet das Ende des
# Dienstes (gemessen, Installerbericht O1). Eine alte Ablage weicht einer
# vorhandenen Umgebung; nach einem abgebrochenen Update ist sie die einzige und bleibt.
VENV_JETZT="$BASE/bin/plugins/$PFOLDER/venv"
VENV_ABLAGE="$BASE/bin/plugins/$PFOLDER.venv"
[ ! -L "$VENV_ABLAGE" ] || rm -f "$VENV_ABLAGE"
if [ -d "$VENV_JETZT" ] && [ ! -L "$VENV_JETZT" ]; then
    rm -rf "${VENV_ABLAGE:?}"
    if mv -f "$VENV_JETZT" "$VENV_ABLAGE"; then
        echo "<OK> Virtuelle Umgebung beiseitegelegt: $VENV_ABLAGE"
    else
        echo "<INFO> Die virtuelle Umgebung liess sich nicht beiseitelegen - sie wird neu angelegt."
    fi
fi

CFGDIR="$BASE/config/plugins/$PFOLDER"
vw_ohne_inhalt() {   # 0: fehlt, leer, {} oder [], kein lesbares JSON
    command -v php >/dev/null 2>&1 || return 1
    php -r '$d = json_decode((string) @file_get_contents($argv[1]), true); exit(is_array($d) && $d ? 1 : 0);' -- "$1" >/dev/null 2>&1
}
for f in vw.json zugang.json; do
    if [ -f "$CFGDIR/$f" ]; then
        if vw_ohne_inhalt "$CFGDIR/$f" && ! vw_ohne_inhalt "$BASE/config/plugins/$PFOLDER.backup.$f"; then
            echo "<WARNING> $f ist leer oder beschaedigt - die Zweitschrift bleibt und kommt nach dem Update zurueck."
            continue
        fi
        zs_sichere "$CFGDIR/$f" "$BASE/config/plugins/$PFOLDER.backup.$f"
    fi
done
# BEIDE Zweitschriften auf 0600. cp -p uebernimmt zwar den Quellmodus, aber
# in vw.json steht das Aktionstoken des unangemeldeten Endpunkts, und aus
# einer aelteren Fassung kann die Datei noch mit 0644 dastehen.
chmod 600 "$BASE/config/plugins/$PFOLDER.backup.zugang.json" 2>/dev/null || true
chmod 600 "$BASE/config/plugins/$PFOLDER.backup.vw.json" 2>/dev/null || true
zs_schluss
echo "<OK> preupgrade abgeschlossen."
# befehle/ und antworten/ ueberleben das Update bewusst nicht: die Befehlsbruecke legt befehle/ samt
# Optionsdatei beim Start neu an, postinstall.sh beide Ordner leer (Regeln/06, Entscheidung des Hausherrn
# 15.11.2026). Alles andere im Datenordner traegt der Baustein unten ueber das Update.
UPGD_OHNE="befehle antworten"
# Fehlerweg fuer den gemeinsamen Baustein (unten): misslingt das Sichern des Datenordners, bricht das Update
# mit Rueckgabe 2 ab und die bisherige Fassung bleibt. Ihre Python-Umgebung liegt dann noch beiseite; wie im
# eigenen Fehlerweg zs_schluss kommt sie zurueck, und der Minutenwaechter startet den Dienst (soll_laufen liegt).
upgd_bei_fehler() {
    [ ! -f "$BASE/data/plugins/$PFOLDER/soll_laufen" ] || rm -f "$MERKER"
    [ -d "$VENV_ABLAGE" ] && [ ! -L "$VENV_ABLAGE" ] && [ ! -e "$VENV_JETZT" ] || return 0
    if mv -f "$VENV_ABLAGE" "$VENV_JETZT" 2>/dev/null; then
        echo "<INFO> Die beiseitegelegte Python-Umgebung ist wieder an ihrem Platz."
        return 0
    fi
    echo "<WARNING> Die Python-Umgebung liegt weiter unter $VENV_ABLAGE - der Dienst startet so nicht."
    return 1
}
# [upgrade_daten] Gemeinsamer Baustein (Werkzeuge/gemeinsam/upgrade_daten.sh): den ganzen Datenordner
# [upgrade_daten] neben den Ordner sichern; misslingt das, bricht die Aktualisierung mit Rueckgabe 2 ab.
if [ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"; then
    upgrade_daten_sichern "$UPGD_ORDNER" "$UPGD_WURZEL" || exit 2
else
    echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt installiert."
    exit 2
fi
exit 0
