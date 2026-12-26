<?php
/**
 * Volkswagen ID - gemeinsame Bibliothek
 *
 * Liegt bewusst unter webfrontend/html/, weil der Miniserver-Endpunkt sie
 * ebenso braucht wie die Oberflaeche. Nur so gibt es EINE Datei statt zweier
 * Kopien, die auseinanderlaufen. Die Oberflaeche unter htmlauth/ laedt sie von
 * hier (drei Kandidatenpfade: installiert und im Archiv).
 *
 * Die Bibliothek spricht NIE mit der Volkswagen-Schnittstelle. Sie liest den
 * Zwischenspeicher, den bin/vw.py schreibt, und legt Schreibbefehle in
 * einer Warteschlange ab. Ein Plugin, das den Datenabruf in der Oberflaeche
 * oder im Endpunkt erledigt, ist falsch gebaut - auch wenn es funktioniert.
 *
 * Praefix 'vw_', weil LBWeb::lbheader() SDK-Globale setzt und gleichnamige
 * Plugin-Variablen ueberschreiben wuerde.
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 */

if (!function_exists('vw_e')) {
    function vw_e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

/* Gemeinsame Sprachausgabe (Abschrift von Werkzeuge/gemeinsam/sprachausgabe.php, Nr. 36 b, seit
 * 0.9.29; seit 0.9.33 Stamm 1.2.1 mit weiteren Ausgabezielen, vw_mit_zielen(), Welle Mehrfach-Ziele).
 * Liegt neben dieser Datei; sie schuetzt sich selbst gegen doppeltes Laden. */
require_once __DIR__ . '/sprachausgabe.php';
require_once __DIR__ . '/meldung.php';     // Statusmeldungen an SignalBot (seit 0.9.54)
/* 0.9.45: Das gemeinsame Sicherungsmodul (Abschrift von Werkzeuge/gemeinsam/sicherung.php, Auftrag des
 * Hausherrn 12.11.2026): Einstellungen sichern und zurueckspielen nach denselben Regeln wie in den
 * anderen Linien. Die Beschreibung dieser Linie steht in vw_sicherung_beschreibung(). */
require_once __DIR__ . '/sicherung.php';
require_once __DIR__ . '/schaubild.php';
require_once __DIR__ . '/haus_bereiche.php';     // gemeinsame Bereiche unter haus/ (seit 0.9.54, Regeln/07)
require_once __DIR__ . '/uhrabgleich.php';   // gemeinsames Uhrmodul (Frage 95), Abschrift von Werkzeuge/gemeinsam/uhrabgleich.php


/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen.
 *
 * Vom eigenen Ablageort aufwaerts, bis ein Verzeichnis gefunden ist, das
 * config/plugins, data/plugins UND config/system/general.json traegt. Das
 * trifft die uebliche Installation genauso wie eine an einem anderen Ort -
 * und es trifft auch den Fall, dass das Plugin noch als entpacktes Archiv
 * daliegt (dann findet es nichts und gibt einen Leerstring zurueck, was der
 * Aufrufer ohnehin abfangen muss).
 *
 * Die dritte Bedingung ist seit 0.9.24 da und ist die entscheidende. Bis
 * dahin genuegten config/plugins und webfrontend - und genau diese beiden
 * Ordner hinterlaesst ein Pruefstand auf einem Arbeitsrechner. Am 05.09.2026
 * hat eine solche Suche dort C:\ als "LoxBerry" erkannt und Daten geloescht
 * (Regeln/06). Ein LoxBerry hat immer config/system/general.json; ein
 * solcher Rest hat sie nie.
 *
 * Der Name traegt kein Plugin-Kuerzel und ist deshalb abgesichert: zwei
 * Bibliotheken landen nie im selben Prozess, aber die Pruefung kostet nichts.
 */
if (!function_exists('lb_wurzel_ermitteln')) {
    function lb_wurzel_ermitteln()
    {
        $d = __DIR__;
        for ($i = 0; $i < 8; $i++) {
            if (is_dir($d . '/config/plugins') && is_dir($d . '/data/plugins')
                && is_file($d . '/config/system/general.json')) {
                return $d;
            }
            $eltern = dirname($d);
            if ($eltern === $d) { break; }
            $d = $eltern;
        }
        return '';
    }
}

/* Die Wurzel in der Reihenfolge, die Regeln/03 vorgibt: erst die Umgebung,
 * dann die Suche - und DANACH NICHTS MEHR.
 *
 * Bis 0.9.23 stand hier als dritte Stufe ein fest verdrahteter Systempfad
 * (das Heimatverzeichnis des Benutzers loxberry). Er macht jede Suche
 * wirkungslos und trifft auf einem anders installierten LoxBerry die
 * falsche Anlage; dieselbe Stelle wurde am 19.09.2026 in ZendureSolarFlow
 * 0.9.25 (zd_lbhome) und Weissware 0.9.29 (ww_lbhome) entfernt.
 *
 * Ein gesetztes LBHOMEDIR gilt mit config/plugins UND data/plugins darunter -
 * general.json wird hier nicht verlangt, damit Attrappen ohne sie
 * (Werkzeuge/lb) weiter tragen. Rueckgabe '' heisst "keine Wurzel"; jeder
 * Aufrufer muss das abfangen.
 */
if (!function_exists('vw_lbhome')) {
    function vw_lbhome()
    {
        $h = getenv('LBHOMEDIR');
        if ($h && is_dir($h . '/config/plugins') && is_dir($h . '/data/plugins')) {
            return rtrim($h, '/');
        }
        return lb_wurzel_ermitteln();
    }
}

function vw_paths()
{
    static $p = null;
    if ($p !== null) {
        return $p;
    }
    $home = vw_lbhome();
    // Der Pluginordner ergibt sich aus dem Ablageort dieser Datei. Der
    // MD5-Schluessel aus der plugindatabase.json wird bewusst NICHT benutzt -
    // er wird aus Autorenname, E-Mail und Plugin-Name gebildet und aendert
    // sich bei jedem Fork.
    $dir = basename(dirname(__FILE__));
    /* Frueher wurde hier auf den festen Namen "volkswagenid" zurueckgefallen,
     * sobald config/plugins/<ordner> noch fehlte - etwa im Augenblick der
     * Installation. Haengt LoxBerry bei einer Zweitinstallation einen Zaehler
     * an (volkswagenid_01, weil der Name schon belegt war), zeigten deren
     * Pfade damit auf die ERSTE Installation: gemeinsame Konfiguration - und
     * darin stehen Zugangsdaten und Anmeldemarken -, gemeinsame
     * Warteschlange, gemeinsames Protokoll.
     *
     * LBPPLUGINDIR ist die Auskunft von LoxBerry selbst und bleibt deshalb.
     * Der feste Name greift nur noch dort, wo der ermittelte nachweislich kein
     * Plugin-Ordner sein kann: aus dem ausgepackten Archiv heraus heisst er
     * "html". */
    $lbp = basename(rtrim((string) getenv('LBPPLUGINDIR'), '/'));
    if ($lbp !== '' && !in_array($lbp, array('.', '/', 'html', 'bin', 'plugins'), true)) {
        $dir = $lbp;
    } elseif ($dir === '' || $dir === '.' || $dir === '/' || $dir === 'html'
              || $dir === 'bin' || $dir === 'plugins') {
        $dir = 'volkswagenid';
    }
    if ($home) {
        $p = array(
            'home'      => $home,
            'plugin'    => $dir,
            'configdir' => $home . '/config/plugins/' . $dir,
            'config'    => $home . '/config/plugins/' . $dir . '/vw.json',
            'zugang'    => $home . '/config/plugins/' . $dir . '/zugang.json',
            'sicherung' => $home . '/config/plugins/' . $dir . '.backup.vw.json',
            'zugang_sicherung' => $home . '/config/plugins/' . $dir . '.backup.zugang.json',
            'datadir'   => $home . '/data/plugins/' . $dir,
            'bindir'    => $home . '/bin/plugins/' . $dir,
            'logdir'    => $home . '/log/plugins/' . $dir,
            'log'       => $home . '/log/plugins/' . $dir . '/vw.log',
            'ladungen'  => $home . '/data/plugins/' . $dir . '/ladungen.csv',
        );
    } else {
        // Nicht installiert (Entwicklung, Attrappe): neben dem Plugin arbeiten.
        $basis = dirname(dirname(__DIR__));
        $p = array(
            'home'      => '',
            'plugin'    => $dir,
            'configdir' => $basis . '/config',
            'config'    => $basis . '/config/vw.json',
            'zugang'    => $basis . '/config/zugang.json',
            'sicherung' => $basis . '/config/vw.backup.json',
            'zugang_sicherung' => $basis . '/config/zugang.backup.json',
            'datadir'   => $basis . '/data',
            'bindir'    => $basis . '/bin',
            'logdir'    => $basis . '/log',
            'log'       => $basis . '/log/vw.log',
            'ladungen'  => $basis . '/data/ladungen.csv',
        );
    }
    return $p;
}

/**
 * Voreinstellungen. Muessen zu VORGABEN in bin/vw.py passen.
 *
 * Die beiden Schluessel 'aktionstoken' und 'wartezeit' kennt nur die
 * Oberflaeche - der Dienst braucht sie nicht. Alle uebrigen stehen in beiden
 * Dateien mit demselben Wert; vw_pruefen.py zaehlt das nach.
 *
 * Diese Liste ist zugleich die Positivliste der Sicherungsdatei: was hier
 * nicht steht, wird beim Zurueckspielen als fremd beanstandet.
 */
function vw_vorgaben()
{
    return array(
        'intervall'         => 300,
        'takt_wartung'      => 12,
        'mqtt_ein'          => 0,
        'mqtt_topic'        => 'volkswagen',
        'mqtt_retain'       => 1,
        'steuerung_ein'     => 0,
        'eingreifend_ein'   => 0,
        'temp_min'          => 16,
        'temp_max'          => 29,
        'verlauf_tage'      => 8,
        'zugriff_erzwingen' => 0,
        'heim_breite'       => '',
        'heim_laenge'       => '',
        'heim_radius'       => 150,
        'abstand_abruf'     => 120,
        'befehle_stunde'    => 30,
        'entprellung'       => 20,
        'empf_thema'        => '',
        'empf_grenze'       => '',
        'empf_kleiner'      => 1,
        'abfahrt_ein'       => 0,
        'abfahrt_thema'     => '',
        'abfahrt_vorlauf'   => 20,
        'abfahrt_temp'      => 21,
        // Nr. 36 b (seit 0.9.29): Ansageanlaesse, je einzeln abwaehlbar. Gesprochen wird erst,
        // wenn unter tts eine Ausgabeart gewaehlt ist - ab Werk 'aus'.
        'ansage_laden_fertig'  => 1,
        'ansage_laden_abbruch' => 1,
        'ansage_offen'         => 1,
        'ansage_licht'         => 1,
        'ansage_klima'         => 1,
        'ansage_ausfall'       => 1,
        /* Gruppe 41 (0.9.33): Hausform - dieselben Werte wie VORGABEN in bin/vw.py, alles ab Werk aus.
         * endpunkt_ein: neue Anlagen 0 (Gateway V2 und Befehlsbruecke); beim Update setzt postinstall.sh 1,
         * wenn der Schluessel fehlt (Bestand nutzt den HTTP-Weg). befehle_mqtt_steuern ist der zweite
         * Haken fuer eingreifende Befehle ueber MQTT (wirkt nur mit eingreifend_ein, E5). */
        'befehle_mqtt_ein'      => 0,
        'befehle_mqtt_steuern'  => 0,
        'endpunkt_ein'          => 0,
        // B5: Fahrzeug fuer die Vorklimatisierung (bis 0.9.32 die kleinste feste Nummer im Konto).
        'abfahrt_fahrzeug'      => 1,
        'haus_abfahrt_ein'      => 0,
        'vorklima_anwesend_ein' => 0,
        'vorklima_wetter_ein'   => 0,
        'vorklima_kalt_unter'   => 5,
        'vorklima_heiss_ueber'  => 25,
        'ankunft_ein'           => 0,
        'ankunft_quelle'        => '',
        'haus_strompreis_ein'   => 0,
        // Zweite Quelle der Ladeempfehlung: thema (wie bisher, empf_thema) oder haus (haus/strompreis/aktuell).
        'ladeempf_quelle'       => 'thema',
        // Meldungen an SignalBot (E9): Hauptschalter aus, je Ereignis abwaehlbar.
        'signal_ein'            => 0,
        'signal_praefix'        => 'signalbot',
        'signal_laden_fertig'   => 1,
        'signal_laden_abbruch'  => 1,
        'signal_offen'          => 1,
        'signal_ausfall'        => 1,
        'signal_vorklima'       => 1,
        // Sammelthemen und Kabel-Warnung (0.9.35, Regeln/07): dieselben Werte wie VORGABEN im Dienst.
        'haus_fahrzeug_ein'      => 1,
        'kabel_soc'              => 30,
        'kabel_uhr'              => '20:00',
        'kabel_abfahrt_min'      => 60,
        'signal_kabel'           => 1,
        'vorklima_min_soc'       => 20,
        'vorklima_nur_kabel'     => 0,
        'ansage_kabel_vergessen' => 1,
        /* 0.9.44: Datenquelle. 'weconnect' (Volkswagen-App, bisheriger Weg) bleibt die Vorgabe;
         * 'portal' liest das EU-Data-Act-Portal von Volkswagen (nur lesend). Dieselben Werte wie
         * VORGABEN in bin/vw.py. portal_marke: 'pkw' oder 'nutzfahrzeuge' (Anmeldung am Portal), seit 0.9.53
         * auch 'audi', 'cupra', 'seat', 'skoda' (PORTAL_MARKEN in bin/vw.py). */
        'quelle'                 => 'weconnect',
        'portal_marke'           => 'pkw',
        'tts'               => ansage_werk_block(),     // Stamm 1.3.2: ab Werk an, nur fuer einen nie gespeicherten Block
        'ansage_regeln' => ansage_regeln_vorgaben(),
        'ansage_token_herkunft' => array(),
        'schaubild'         => schaubild_vorgaben(),
        'aktionstoken'      => '',
        'wartezeit'         => 8,
        'wartezeit_endpunkt' => 3,
    );
}

/**
 * Die zulaessigen Werte je Einstellung - an EINER Stelle.
 *
 * Drei Verbraucher lesen daraus: das Formular beim Speichern, die
 * Sicherungsdatei beim Zurueckspielen und der Endpunkt. Eine zweite Wahrheit
 * ueber zulaessige Werte gibt es nicht; sonst laesst die eine Stelle durch,
 * was die andere abweist, und niemand merkt es.
 *
 * Form: 'schluessel' => array(art, ...)
 *   ganz:   array('ganz', min, max)
 *   schalt: array('schalt')                 0 oder 1
 *   text:   array('text', muster, maxlaenge)
 *   zahl:   array('zahl', min, max)         Kommazahl, '' erlaubt
 */
function vw_regeln()
{
    return array(
        'intervall'          => array('ganz', 180, 3600),
        'takt_wartung'       => array('ganz', 1, 240),
        'mqtt_ein'           => array('schalt'),
        'mqtt_topic'         => array('text', '#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)*$#', 64),
        'mqtt_retain'        => array('schalt'),
        'steuerung_ein'      => array('schalt'),
        'eingreifend_ein'    => array('schalt'),
        'temp_min'           => array('ganz', 10, 30),
        'temp_max'           => array('ganz', 10, 30),
        'verlauf_tage'       => array('ganz', 1, 90),
        'zugriff_erzwingen'  => array('schalt'),
        'heim_breite'        => array('zahl', -90, 90),
        'heim_laenge'        => array('zahl', -180, 180),
        'heim_radius'        => array('ganz', 10, 5000),
        'abstand_abruf'      => array('ganz', 0, 3600),
        'befehle_stunde'     => array('ganz', 1, 240),
        'entprellung'        => array('ganz', 0, 600),
        'empf_thema'         => array('text', '#^[A-Za-z0-9_\-/]*$#', 128),
        'empf_grenze'        => array('zahl', -100000, 100000),
        'empf_kleiner'       => array('schalt'),
        'abfahrt_ein'        => array('schalt'),
        'abfahrt_thema'      => array('text', '#^[A-Za-z0-9_\-/]*$#', 128),
        'abfahrt_vorlauf'    => array('ganz', 5, 180),
        'abfahrt_temp'       => array('ganz', 10, 30),
        'ansage_laden_fertig'  => array('schalt'),
        'ansage_laden_abbruch' => array('schalt'),
        'ansage_offen'         => array('schalt'),
        'ansage_licht'         => array('schalt'),
        'ansage_klima'         => array('schalt'),
        'ansage_ausfall'       => array('schalt'),
        /* 'tts' steht hier nicht: der Block wird mit den Regeln des gemeinsamen Moduls geprueft
         * (ansage_wert_pruefen(), vw_config_lesen(), vw_sicherung_lesen()). */
        /* Das Aktionstoken: bewusst WEIT gefasst.
         *
         * vw_token_erzeugen() bildet nur Kleinbuchstaben und Ziffern - aber
         * ein Token kann von Hand gesetzt, aus einer aelteren Fassung
         * uebernommen oder von einem Pruefstand vorgegeben sein. Beim ersten
         * Messen dieser Fassung stand hier '#^[a-z0-9]{0,64}$#', und der
         * Pruefstand mit dem Token 'PRUEFTOKEN1234' fiel durch: der Wert wurde
         * abgewiesen, die Vorgabe (leer) trat an seine Stelle, und vw_token()
         * erzeugte ein neues. Auf einer echten Anlage haette das JEDE im
         * Miniserver eingetragene Adresse ungueltig gemacht - stumm, denn ein
         * Virtueller Ausgang wertet die 403-Antwort nicht aus.
         *
         * Zugelassen ist deshalb alles, was ohne Kodierung in eine Adresse
         * passt. Abgewiesen wird, was dort Schaden anrichtet. */
        /* {0,64} - die Laenge 0 bleibt ZULAESSIG, und das ist Absicht.
         *
         * Beim Bau von 0.9.12 stand hier zuerst {16,64}, dann {1,64}. Beides
         * war falsch, und der Pruefstand hat es gefunden: sicherung_wirkung.py
         * baut seine gueltige Probe aus vw_vorgaben(), und dort ist das Token
         * leer - die Probe wurde abgelehnt, "gueltig:ROT" an einer Funktion,
         * die richtig arbeitet. Ein leeres Token in einer SICHERUNGSDATEI
         * heisst "kein Token gesichert" und ist kein unzulaessiger Wert.
         *
         * Ein zu enges Muster waere ausserdem der Vorfall vom 27.08.2026 noch
         * einmal: es verwirft ein gueltiges, von Hand gesetztes Token, und
         * der Schaden ist derselbe wie bei einem verlorenen.
         *
         * Die Frage "fehlt hier ein Token, obwohl schon eine Konfiguration
         * besteht?" gehoert nicht in die Wertepruefung, sondern in vw_token()
         * - dort wird sie seit 0.9.12 gestellt und protokolliert. Und wie
         * stark das Token ist, meldet der Reiter Test. */
        // Gruppe 41 (0.9.33)
        'befehle_mqtt_ein'      => array('schalt'),
        'befehle_mqtt_steuern'  => array('schalt'),
        'endpunkt_ein'          => array('schalt'),
        'abfahrt_fahrzeug'      => array('ganz', 1, 99),
        'haus_abfahrt_ein'      => array('schalt'),
        'vorklima_anwesend_ein' => array('schalt'),
        'vorklima_wetter_ein'   => array('schalt'),
        'vorklima_kalt_unter'   => array('ganz', -30, 45),
        'vorklima_heiss_ueber'  => array('ganz', -30, 45),
        'ankunft_ein'           => array('schalt'),
        'ankunft_quelle'        => array('text', '#^((tag|person):[A-Za-z0-9_-]{1,40}(,(tag|person):[A-Za-z0-9_-]{1,40}){0,3})?$#', 200),
        'haus_strompreis_ein'   => array('schalt'),
        'ladeempf_quelle'       => array('text', '#^(thema|haus)$#', 5),
        'signal_ein'            => array('schalt'),
        'signal_praefix'        => array('text', '#^[A-Za-z0-9_-]{1,40}$#', 40),
        'signal_laden_fertig'   => array('schalt'),
        'signal_laden_abbruch'  => array('schalt'),
        'signal_offen'          => array('schalt'),
        'signal_ausfall'        => array('schalt'),
        'signal_vorklima'       => array('schalt'),
        /* 0.9.35: Sammelthemen, Kabel-Warnung, Mindest-Akku */
        'haus_fahrzeug_ein'      => array('schalt'),
        'kabel_soc'              => array('ganz', 1, 100),
        'kabel_uhr'              => array('text', '#^([01][0-9]|2[0-3]):[0-5][0-9]$#', 5),
        'kabel_abfahrt_min'      => array('ganz', 0, 720),
        'signal_kabel'           => array('schalt'),
        'vorklima_min_soc'       => array('ganz', 0, 100),
        'vorklima_nur_kabel'     => array('schalt'),
        'ansage_kabel_vergessen' => array('schalt'),
        /* 0.9.44 */
        'quelle'                 => array('text', '#^(weconnect|portal)$#', 9),
        'portal_marke'           => array('text', '#^(pkw|nutzfahrzeuge|audi|cupra|seat|skoda)$#', 13),
        'aktionstoken'       => array('text', '#^[A-Za-z0-9_.\-]{0,64}$#', 64),
        'wartezeit'          => array('ganz', 0, 30),
        'wartezeit_endpunkt' => array('ganz', 0, 15),
    );
}

/**
 * Taugt der Wert ueberhaupt fuer eine Zeile dieser Konfiguration?
 *
 * Die erste von zwei Wachen. Sie fragt nicht, ob der Wert zur Einstellung
 * passt, sondern ob er ueberhaupt ein Wert ist: kein Feld, kein Objekt,
 * kein Steuerzeichen, nicht endlos lang. Ein Feld im Tokenfeld hat am
 * Endpunkt eine PHP-Warnung erzeugt und "Array" als Token verglichen -
 * gemessen am 27.08.2026.
 */
function vw_wert_taugt($v)
{
    if (is_array($v) || is_object($v) || is_null($v)) {
        return false;
    }
    if (is_bool($v)) {
        return false;
    }
    $s = (string) $v;
    if (strlen($s) > 4096) {
        return false;
    }
    return preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $s) !== 1;
}

/**
 * Ist der Wert fuer DIESE Einstellung zulaessig?
 *
 * Die zweite Wache, gegen vw_regeln(). Rueckgabe: array(ok, bereinigter Wert).
 * Bereinigt heisst hier ausschliesslich: die Zahl als int oder float statt als
 * Zeichenkette. Es wird nichts gekappt und nichts zurechtgebogen - ein still
 * veraenderter Sollwert fuehrt zu einem Fahrzeug, das etwas anderes tut als
 * angezeigt. Das gilt seit 0.9.53 auch fuer Leerraum am Rand (Leerzeichen,
 * Tabulator): ein solcher Text wird abgewiesen (Grund RAND). Bis 0.9.52 schnitt
 * trim() ihn still ab und der beschnittene Wert galt ("pkw " -> "pkw"), entgegen
 * dem Satz davor (gemessen 22.11.2026). Gegenstueck im Dienst: _als_text().
 */
function vw_wert_pruefen($schluessel, $wert)
{
    $regeln = vw_regeln();
    if (!isset($regeln[$schluessel])) {
        return array(false, null);
    }
    if (!vw_wert_taugt($wert)) {
        return array(false, null);
    }
    $r = $regeln[$schluessel];
    $s = (string) $wert;
    if ($s !== trim($s)) {
        return array(false, null);   // 0.9.53: Leerraum am Rand abweisen, nicht abschneiden
    }
    switch ($r[0]) {
        case 'ganz':
            if (!preg_match('/^-?[0-9]+$/', $s)) {
                return array(false, null);
            }
            $n = (int) $s;
            return ($n >= $r[1] && $n <= $r[2]) ? array(true, $n) : array(false, null);
        case 'schalt':
            // Genau 0 oder 1. Die Zeichenkette "0" ist in PHP leer, in Python
            // aber wahr - ein solcher Wert oeffnete das Schreibtor, waehrend
            // die Oberflaeche "gesperrt" anzeigt. Gemessen am 27.08.2026.
            return ($s === '0' || $s === '1') ? array(true, (int) $s) : array(false, null);
        case 'text':
            if (strlen($s) > $r[2]) {
                return array(false, null);
            }
            return preg_match($r[1], $s) ? array(true, $s) : array(false, null);
        case 'zahl':
            /* OHNE EXPONENT (O14, Durchgang 02.10.2026). Bis 0.9.26 wurde der
             * Wert als float gespeichert: aus 0.00005 wurde in der Datei 5.0e-5,
             * und beim naechsten Lesen fiel "5.0E-5" durch das Muster - das
             * Feld war leer, der Geofence aus, und ein unveraendertes Speichern
             * wurde abgewiesen (gemessen F12). Jetzt wird die Zahl als
             * Dezimaltext gefuehrt; eine Zahl aus einer aelteren Datei wird mit
             * acht Nachkommastellen ausgeschrieben. */
            if (is_float($wert) || is_int($wert)) {
                $s = rtrim(rtrim(sprintf('%.8F', (float) $wert), '0'), '.');
                if ($s === '-0') {
                    $s = '0';
                }
            }
            if ($s === '') {
                return array(true, '');
            }
            if (!preg_match('/^-?[0-9]+([.,][0-9]+)?$/', $s)) {
                return array(false, null);
            }
            $f = (float) str_replace(',', '.', $s);
            return ($f >= $r[1] && $f <= $r[2]) ? array(true, str_replace(',', '.', $s))
                                                 : array(false, null);
    }
    return array(false, null);
}

/**
 * Warum faellt ein gespeicherter Wert durch? (K1, 02.10.2026, Nr. 19)
 *
 * Rueckgabe: ein Kennwort mit den Grenzen der Regel, z. B. array('GANZ', 180,
 * 3600). Der Wert selbst steht NIE darin - unter den Schluesseln ist das
 * Aktionstoken. vw_abgewiesen_saetze() macht daraus den Satz.
 */
function vw_wert_grund($schluessel, $wert)
{
    $regeln = vw_regeln();
    if (!isset($regeln[$schluessel]) || !vw_wert_taugt($wert)) {
        return array('FORM');
    }
    if ((string) $wert !== trim((string) $wert)) {
        return array('RAND');   // 0.9.53
    }
    $r = $regeln[$schluessel];
    switch ($r[0]) {
        case 'ganz':
            return array('GANZ', $r[1], $r[2]);
        case 'schalt':
            return array('SCHALT');
        case 'text':
            return strlen(trim((string) $wert)) > $r[2] ? array('LAENGE', $r[2]) : array('MUSTER');
        case 'zahl':
            return array('ZAHL', $r[1], $r[2]);
    }
    return array('FORM');
}

/**
 * Die Saetze zu den abgewiesenen gespeicherten Werten (K1, 02.10.2026, Nr. 19):
 * "Gespeicherter Wert fuer <Feld> ist ungueltig (<Grund>); es gilt die
 * Vorgabe <Wert>. Bitte neu speichern." - fuer den Reiter Einstellungen und
 * den Kopf der Sicherung. $lage ist die Rueckgabe von vw_config_lesen().
 * Genannt werden Feld, Grund und Vorgabe, nie der gespeicherte Wert.
 */
function vw_abgewiesen_saetze($lage)
{
    $aus = array();
    if (!is_array($lage) || empty($lage['abgewiesen']) || !is_array($lage['abgewiesen'])) {
        return $aus;
    }
    $vorgaben = vw_vorgaben();
    $gruende = (isset($lage['gruende']) && is_array($lage['gruende'])) ? $lage['gruende'] : array();
    foreach (array_keys($lage['abgewiesen']) as $k) {
        $g = isset($gruende[$k]) && is_array($gruende[$k]) ? $gruende[$k] : array('FORM');
        switch ($g[0]) {
            case 'GANZ':
                $grund = sprintf(vw_t('EINST.GRUND_GANZ'), $g[1], $g[2]);
                break;
            case 'ZAHL':
                $grund = sprintf(vw_t('EINST.GRUND_ZAHL'), $g[1], $g[2]);
                break;
            case 'SCHALT':
                $grund = vw_t('EINST.GRUND_SCHALT');
                break;
            case 'LAENGE':
                $grund = sprintf(vw_t('EINST.GRUND_LAENGE'), $g[1]);
                break;
            case 'MUSTER':
                $grund = vw_t('EINST.GRUND_MUSTER');
                break;
            case 'RAND':
                $grund = vw_t('EINST.GRUND_RAND');   // 0.9.53
                break;
            case 'TEMP':
                $grund = vw_t('EINST.GRUND_TEMP');
                break;
            case 'SCHAUBILD':
                $grund = rtrim(implode(' ', array_map(function ($x) { return schaubild_t($x, array('t' => 'vw_t')); }, $g[1])), '.');
                break;
            case 'TTS':
                $grund = ansage_kennung_text(isset($g[1]) ? (string) $g[1] : '', vw_ansage_k());
                break;
            default:
                $grund = vw_t('EINST.GRUND_FORM');
        }
        $v = !array_key_exists($k, $vorgaben) ? ''
           : (is_array($vorgaben[$k]) ? vw_t('EINST.VORGABE_TTS') : (string) $vorgaben[$k]);
        $aus[] = sprintf(vw_t('EINST.WERT_UNGUELTIG'), $k, $grund,
                         $v === '' ? vw_t('EINST.VORGABE_LEER') : $v);
    }
    return $aus;
}

function vw_json_lesen($pfad)
{
    if (!is_file($pfad)) {
        return array();
    }
    $d = json_decode((string) @file_get_contents($pfad), true);
    return is_array($d) ? $d : array();
}

/**
 * Die Konfiguration - vollstaendig, geprueft, und mit einer Auskunft darueber,
 * in welchem Zustand sie vorgefunden wurde.
 *
 * $erzeugen = false schaltet JEDES Schreiben ab. Der unangemeldete Endpunkt
 * ruft so auf: bis 0.9.9 hat ein einziger Aufruf OHNE Token - korrekt mit 403
 * beantwortet - die Konfigurationsdatei aus der Zweitschrift zurueckgeschrieben
 * (gemessen am 27.08.2026). Wer sich nicht ausweisen kann, legt nichts an,
 * auch nichts Harmloses.
 *
 * Vier Zustaende, und jeder hat seinen Satz:
 *   ok               die Datei war da und lesbar
 *   leer             sie fehlte oder war leer
 *   kaputt           sie enthielt kein gueltiges JSON
 *   aus_zweitschrift der Stand kommt aus der Kopie neben dem Konfigordner
 *
 * Bis 0.9.9 pruefte die Selbstheilung auf '' und '{}'. Eine beim Schreiben
 * abgeschnittene Datei - Stromausfall - ist keins von beidem, ergibt
 * json_decode() === null und damit die Werkseinstellung mit LEEREM Token.
 * vw_token() erzeugte daraufhin ein neues und schrieb es ueber die
 * Zweitschrift: gemessen gingen dabei Takt, Thema, Steuerungshaken und alle
 * Loxone-Adressen verloren, und die Rettung gleich mit.
 *
 * Deshalb: die Zweitschrift wird GELESEN, nicht kopiert, die beschaedigte
 * Datei bleibt als .kaputt liegen, und erst nach einem gelungenen Lesen wird
 * zurueckgeschrieben.
 */
function vw_config($erzeugen = true)
{
    $lage = vw_config_lesen($erzeugen);
    return $lage['cfg'];
}

/* Fragen 55-59 (Entscheidung des Hausherrn 18.11.2026): unbekannte Eintraege im Block tts verwerfen, den Block pruefen
 * und melden - mit dem Sprachmodul ab 1.4.4 (ansage_block_pruefen(), ansage_block_meldungen()). Bis dahin stand das
 * Verwerfen wortgleich in sieben Linien. Frage 81: nach der Modulregel nur mit function_exists(); ist in diesem Prozess
 * zuerst eine aeltere Abschrift geladen, wird nur der ganze Block geprueft (ohne Verwerfen, ohne die Saetze des Moduls). */

/** Den Block tts pruefen; Rueckgabe in der Form von ansage_block_pruefen(). $pruefen: Pruefung der Linie fuer einen Teilblock. */
function vw_tts_block_pruefen($tts, $pruefen = null)
{
    if (function_exists('ansage_block_pruefen')) {
        return ansage_block_pruefen($tts, vw_ansage_modi(), $pruefen);
    }
    $g = is_array($tts) ? '' : 'KEIN_FELD';
    $p = null;
    if (is_array($tts)) {
        if ($pruefen !== null) {
            $g = (string) call_user_func($pruefen, $tts);
            $p = $g === '' ? $tts : null;
        } else {
            $p = ansage_wert_pruefen($tts, $g, vw_ansage_modi());
        }
    }
    $b = null;
    if ($p !== null) { list($b) = ansage_vervollstaendigen($p, 'aus'); }
    return array('block' => $b, 'roh' => $p !== null ? $tts : null, 'verworfen' => array(),
                 'ungueltig' => $p !== null ? array() : array('tts' => $g), 'grund' => $p !== null ? '' : $g);
}

/** Die Saetze zur Lage (Frage 59), unmaskiert: aus dem Sprachmodul; mit einer aelteren Abschrift nur die Namen. */
function vw_tts_saetze(array $e, array $opt = array())
{
    if (function_exists('ansage_block_meldungen')) {
        return ansage_block_meldungen($e, array('t' => function ($s) { return vw_t($s); }), $opt);
    }
    $n = array_merge(isset($e['verworfen']) && is_array($e['verworfen']) ? $e['verworfen'] : array(),
                     isset($e['ungueltig']) && is_array($e['ungueltig']) ? array_keys($e['ungueltig']) : array());
    return $n ? array('tts: ' . implode(', ', $n)) : array();
}

/** Fragen 58, 59, 77: die Lage einmal je Aenderung ins Protokoll. Der Merker ansage_block_lage.txt im Datenordner traegt
 *  nur das Kennzeichen (keine Namen, keine Werte) und entsteht nur in einem schon vorhandenen Ordner. */
function vw_tts_melden(array $e)
{
    if (!function_exists('ansage_block_kennzeichen')) { return; }
    $d = vw_paths()['datadir'];
    if (!@is_dir($d)) { return; }
    $merk = $d . '/ansage_block_lage.txt';
    $kz = ansage_block_kennzeichen($e);
    $alt = is_file($merk) ? trim((string) @file_get_contents($merk)) : '';
    if ($alt === $kz) { return; }
    if ($kz !== '') { vw_log('Ansage: ' . implode(' ', vw_tts_saetze($e))); }
    @file_put_contents($merk, $kz);
}

/**
 * Wie vw_config(), gibt aber den ganzen Befund zurueck.
 *
 * array('cfg' => ..., 'lage' => 'ok|leer|kaputt|aus_zweitschrift',
 *       'abgewiesen' => array(schluessel => rohwert), 'fremd' => array(schluessel))
 *       'tts_lage' (Frage 59, Sprachmodul 1.4.4): die Lage des Blocks tts in der Form von ansage_block_pruefen()
 *
 * 'abgewiesen' nennt die Werte, die gegen vw_regeln() durchgefallen sind und
 * durch die Vorgabe ersetzt wurden. Sie stehen dort, weil eine Datei von Hand
 * geschrieben, aus einer Sicherung zurueckgespielt oder aus einer aelteren
 * Fassung uebernommen sein kann - geprueft wird an beiden Enden.
 */
function vw_config_lesen($erzeugen = true)
{
    /* Der Zwischenspeicher liegt in einem Global, nicht in einer statischen
     * Variablen: er muss nach jedem Schreiben im selben Seitenaufbau
     * verworfen werden koennen, und eine Statik laesst sich von aussen nicht
     * zuruecksetzen. */
    if (!isset($GLOBALS['vw_cfg_speicher']) || !is_array($GLOBALS['vw_cfg_speicher'])) {
        $GLOBALS['vw_cfg_speicher'] = array();
    }
    $schluessel = $erzeugen ? 'j' : 'n';
    if (isset($GLOBALS['vw_cfg_speicher'][$schluessel])) {
        return $GLOBALS['vw_cfg_speicher'][$schluessel];
    }
    $p = vw_paths();
    $roh = is_file($p['config']) ? trim((string) @file_get_contents($p['config'])) : '';
    $lage = 'ok';
    $cfg = null;

    if ($roh === '' || $roh === '{}') {
        $lage = 'leer';
    } else {
        $d = json_decode($roh, true);
        if (is_array($d)) {
            $cfg = $d;
        } else {
            $lage = 'kaputt';
        }
    }

    /* Die urspruengliche Lage MERKEN, bevor die Zweitschrift sie ueberschreibt.
     *
     * Sonst geht der Beleg fuer den Vorfall verloren: greift die Zweitschrift,
     * steht die Lage auf 'aus_zweitschrift', und der Zweig, der die
     * beschaedigte Datei als .kaputt sichert, laeuft nicht mehr an. Genau das
     * ist beim ersten Messen dieser Fassung passiert - die Wiederherstellung
     * war richtig, nur der Beleg fehlte. */
    $war_kaputt = ($lage === 'kaputt');

    if ($cfg === null) {
        // Die Zweitschrift LESEN. Ein copy() wuerde eine kaputte Datei durch
        // eine heile ersetzen und dabei den einzigen Beleg vernichten.
        $sroh = is_file($p['sicherung']) ? trim((string) @file_get_contents($p['sicherung'])) : '';
        $ds = $sroh !== '' ? json_decode($sroh, true) : null;
        if (is_array($ds) && $ds) {
            $cfg = $ds;
            $lage = 'aus_zweitschrift';
        } else {
            $cfg = array();
        }
    }

    // ---- Jeden Wert gegen vw_regeln() halten ----
    $vorgaben = vw_vorgaben();
    $fertig = $vorgaben;
    $abgewiesen = array();
    $gruende = array();     // K1: je Schluessel der Grund, nie der Wert
    $fremd = array();
    $vw_tts_lage = array();     // Frage 59
    foreach ($cfg as $k => $v) {
        if (!array_key_exists($k, $vorgaben)) {
            $fremd[] = $k;
            continue;
        }
        /* Stamm 1.3.2: die Regeln nach dem Stamm, der Vermerk als Liste. */
        if ($k === 'ansage_regeln') {
            $s4_g = '';
            $s4_r = ansage_regeln_wert($v, $s4_g);
            if ($s4_r !== null) { $fertig['ansage_regeln'] = $s4_r; } else { $abgewiesen['ansage_regeln'] = gettype($v); $gruende['ansage_regeln'] = array('TTS', $s4_g); }
            continue;
        }
        if ($k === 'schaubild') {
            list($fertig['schaubild'], $vw_sbf) = schaubild_block($v);
            if ($vw_sbf) { $abgewiesen['schaubild'] = gettype($v); $gruende['schaubild'] = array('SCHAUBILD', $vw_sbf); }
            continue;
        }
        if ($k === 'ansage_token_herkunft') {
            $fertig['ansage_token_herkunft'] = is_array($v) ? $v : array();
            continue;
        }
        if ($k === 'tts') {
            /* Nr. 36 b (seit 0.9.29): der Block der Sprachausgabe nach den Regeln des Moduls
             * (Heimnetz, Token-Form, Ausgabearten ohne audioserver). Fehlende Eintraege bekommen
             * ihre Vorgabe. Ein unzulaessiger Block wird gemeldet wie jeder andere Wert - nie
             * mit seinem Inhalt (er kann Sprechtoken tragen). */
            /* Frage 46 (Entscheidung des Hausherrn 18.11.2026): ein unbekannter Unterschluessel wird vorher verworfen
             * und genannt (nur der Name, er bleibt unbeachtet); der Block bleibt samt Sprechtoken. Fragen 55/59: seit
             * Sprachmodul 1.4.4 in einem Aufruf (vw_tts_block_pruefen()); die Lage steht unter 'tts_lage'. Frage 76: ein
             * ungueltiger Block gilt als aus - bis 0.9.47 galt die Vorgabe, also ab Werk an. */
            $vw_tts_lage = vw_tts_block_pruefen($v);
            if ($vw_tts_lage['block'] !== null) {
                $fertig['tts'] = $vw_tts_lage['block'];
            } else {
                $abgewiesen['tts'] = gettype($v);
                $gruende['tts'] = array('TTS', $vw_tts_lage['grund']);
                $fertig['tts'] = ansage_block_oder_aus(null);
            }
            continue;
        }
        list($ok, $rein) = vw_wert_pruefen($k, $v);
        if ($ok) {
            $fertig[$k] = $rein;
        } else {
            $abgewiesen[$k] = is_scalar($v) ? (string) $v : gettype($v);
            $gruende[$k] = vw_wert_grund($k, $v);
        }
    }
    /* temp_min > temp_max: beide fuer sich zulaessig, zusammen nicht. Bis 0.9.26
     * wurden sie hier still getauscht (Nr. 19), waehrend das Formular dieselbe
     * Lage beanstandete. Seit dem Durchgang 02.10.2026 (C7) eine Beanstandung an
     * beiden Enden - hier und in bin/vw.py config(): beide gelten als
     * unzulaessig, es gilt die Voreinstellung. */
    if ($fertig['temp_min'] > $fertig['temp_max']) {
        $abgewiesen['temp_min'] = (string) $fertig['temp_min'];
        $abgewiesen['temp_max'] = (string) $fertig['temp_max'];
        $gruende['temp_min'] = array('TEMP');
        $gruende['temp_max'] = array('TEMP');
        $fertig['temp_min'] = $vorgaben['temp_min'];
        $fertig['temp_max'] = $vorgaben['temp_max'];
    }

    /* FEHLENDE SCHLUESSEL (O13, Durchgang 02.10.2026). Eine lesbare Datei, der
     * Schluessel fehlen, wird einmal vervollstaendigt - mit der Voreinstellung,
     * mit Protokollzeile, ohne die vorhandenen Werte anzufassen (auch keinen
     * unzulaessigen: der bleibt als Beleg stehen und wird oben gemeldet).
     * Bis 0.9.26 blieb eine Datei mit 2 von 27 Schluesseln so liegen, und
     * die Testzeile zeigte trotzdem einen Haken (gemessen R3). */
    $fehlend = array();
    if ($lage === 'ok') {
        foreach ($vorgaben as $k => $v) {
            if (!array_key_exists($k, $cfg)) {
                $fehlend[] = $k;
            }
        }
    }
    if ($erzeugen && $fehlend) {
        $voll = $cfg;
        foreach ($fehlend as $k) {
            $voll[$k] = $vorgaben[$k];
        }
        if (vw_config_schreiben($voll, false)) {
            vw_log_zeile('Konfiguration vervollstaendigt: ' . count($fehlend) . ' von '
                       . count($vorgaben) . ' Schluesseln fehlten und wurden mit der '
                       . 'Voreinstellung eingetragen (' . implode(', ', $fehlend) . ').');
        }
    }

    // ---- Zurueckschreiben, aber nur wo Schreiben erlaubt ist ----
    if ($erzeugen && $lage !== 'ok') {
        /* Die beschaedigte Datei bleibt liegen - EINMAL. Ein zweites
         * Ueberschreiben wuerde den ersten Beleg durch den zweiten ersetzen,
         * und der erste ist der interessante. */
        if ($war_kaputt && $roh !== '' && !is_file($p['config'] . '.kaputt')) {
            @copy($p['config'], $p['config'] . '.kaputt');
            @chmod($p['config'] . '.kaputt', 0600);
        }
        if ($lage === 'aus_zweitschrift' || $lage === 'leer' || $war_kaputt) {
            vw_config_schreiben($fertig, false);   // Zweitschrift NICHT anfassen
        }
    }

    vw_tts_melden($vw_tts_lage);     // Frage 77: einmal je Aenderung ins Protokoll
    $GLOBALS['vw_cfg_speicher'][$schluessel] =
        array('cfg' => $fertig, 'lage' => $lage,
              'abgewiesen' => $abgewiesen, 'gruende' => $gruende, 'fremd' => $fremd, 'tts_lage' => $vw_tts_lage,
              'fehlend' => $fehlend, 'anzahl' => count($vorgaben));
    /* Die ERSTE Lage dieses Seitenaufbaus bleibt erhalten (O8, Durchgang
     * 02.10.2026). Bis 0.9.26 ging sie verloren: vw_token() schrieb nach dem
     * Heilen ein neues Token, leerte den Zwischenspeicher, und das zweite
     * Lesen meldete "ok" - die Testzeile "Ist die Konfiguration heil?"
     * zeigte einen Haken ueber einer beschaedigten Datei (gemessen K1, K3). */
    if ($erzeugen && !isset($GLOBALS['vw_lage_erst'])) {
        $GLOBALS['vw_lage_erst'] = $GLOBALS['vw_cfg_speicher'][$schluessel];
    }
    return $GLOBALS['vw_cfg_speicher'][$schluessel];
}

/** Die Lage beim ERSTEN Lesen in diesem Seitenaufbau (O8). */
function vw_config_lage_erst()
{
    if (!isset($GLOBALS['vw_lage_erst'])) {
        vw_config_lesen(true);
    }
    return isset($GLOBALS['vw_lage_erst']) ? $GLOBALS['vw_lage_erst'] : vw_config_lesen(true);
}

/**
 * Schreibt die Konfigurationsdatei. $zweitschrift = false laesst die Kopie
 * neben dem Konfigordner unberuehrt.
 *
 * Ueber eine Nebendatei mit rename(): dann gibt es nur zwei Zustaende, alte
 * Datei oder neue. Eine halb geschriebene kann nicht mehr entstehen - genau
 * die hat den Befund von oben verursacht.
 *
 * Rechte 0600, und zwar auf der TEMPORAEREN Datei: in vw.json steht das
 * Aktionstoken des unangemeldeten Endpunkts.
 */
function vw_config_schreiben($cfg, $zweitschrift = true)
{
    $p = vw_paths();
    if (!is_dir($p['configdir'])) {
        @mkdir($p['configdir'], 0775, true);
    }
    $json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // json_encode liefert bei ungueltigem UTF-8 false, und file_put_contents
    // schriebe dann eine Datei mit NULL Bytes - und meldete das als Erfolg.
    if ($json === false) {
        return false;
    }
    $tmp = $p['config'] . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $json) !== strlen($json)) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $p['config'])) {
        @unlink($tmp);
        return false;
    }
    if ($zweitschrift) {
        $stmp = $p['sicherung'] . '.tmp.' . getmypid();
        if (@file_put_contents($stmp, $json) === strlen($json)) {
            @chmod($stmp, 0600);
            if (!@rename($stmp, $p['sicherung'])) {
                @unlink($stmp);
            }
        } else {
            @unlink($stmp);
        }
    }
    return true;
}

/** Beibehaltener Name. Schreibt Konfiguration UND Zweitschrift. */
function vw_config_speichern($cfg)
{
    $ok = vw_config_schreiben($cfg, true);
    if ($ok) {
        vw_config_zwischenspeicher_leeren();
    }
    return $ok;
}

/**
 * Den Zwischenspeicher von vw_config_lesen() verwerfen.
 *
 * Noetig nach jedem Schreiben im selben Seitenaufbau. Bis 0.9.9 stand der
 * Handler fuer das Zurueckspielen NACH dem Laden der Anzeigewerte: die
 * Konfigurationsdatei trug danach die neuen Werte, die Seite zeigte aber
 * neunzehnmal das alte Aktionstoken und jedes Feld auf altem Stand
 * (gemessen am 27.08.2026). Wer daraufhin auf Speichern drueckte, schrieb
 * den alten Stand zurueck.
 */
function vw_config_zwischenspeicher_leeren()
{
    $GLOBALS['vw_cfg_speicher'] = array();
}

/**
 * Zugangsdaten.
 *
 * Eigene Datei mit Rechten 0600, nicht in der Konfiguration, die die
 * Oberflaeche anzeigt. Passwort und S-PIN werden nie zurueckgegeben - nur
 * ihre Laenge.
 */
function vw_zugang()
{
    $z = vw_json_lesen(vw_paths()['zugang']);
    return array(
        'email'       => isset($z['email']) ? (string) $z['email'] : '',
        'laenge'      => isset($z['passwort']) ? strlen((string) $z['passwort']) : 0,
        'spin_laenge' => isset($z['spin']) ? strlen((string) $z['spin']) : 0,
        /* 0.9.44: Anmeldung am EU-Data-Act-Portal - dieselbe 0600-Datei, eigene Schluessel. */
        'portal_email'  => isset($z['portal_email']) ? (string) $z['portal_email'] : '',
        'portal_laenge' => isset($z['portal_passwort']) ? strlen((string) $z['portal_passwort']) : 0,
    );
}

/**
 * Speichert die Zugangsdaten.
 *
 * Ein leer zurueckgegebenes Passwortfeld loescht nichts: sonst stuende
 * irgendwann ein leeres Passwort in der Datei, ohne dass es jemand merkt.
 * Genau dieser Fehler hat im ACTi-Plugin 21 vergebliche Anmeldeversuche
 * verursacht.
 */
function vw_zugang_speichern($email, $passwort, $spin, $portal_email = null, $portal_passwort = null)
{
    $p = vw_paths();
    if (!is_dir($p['configdir'])) {
        @mkdir($p['configdir'], 0775, true);
    }
    $alt = vw_json_lesen($p['zugang']);
    $neu = array(
        'email'    => $email !== null ? $email : (isset($alt['email']) ? $alt['email'] : ''),
        'passwort' => ($passwort !== null && $passwort !== '')
                      ? $passwort
                      : (isset($alt['passwort']) ? $alt['passwort'] : ''),
        'spin'     => ($spin !== null && $spin !== '')
                      ? $spin
                      : (isset($alt['spin']) ? $alt['spin'] : ''),
    );
    /* 0.9.44: die Anmeldung am Portal. null heisst "nicht angegeben" (behalten) - so
     * bleiben sie bei jedem Aufrufer, der sie nicht kennt, unveraendert stehen; ein
     * leeres Passwortfeld loescht auch hier nichts. Bis 0.9.43 schrieb diese
     * Funktion nur drei Schluessel; ein vierter waere beim naechsten Speichern
     * verschwunden. */
    $pe = $portal_email !== null ? $portal_email
        : (isset($alt['portal_email']) ? $alt['portal_email'] : '');
    $pp = ($portal_passwort !== null && $portal_passwort !== '') ? $portal_passwort
        : (isset($alt['portal_passwort']) ? $alt['portal_passwort'] : '');
    if ($pe !== '' || $pp !== '') {
        $neu['portal_email'] = $pe;
        $neu['portal_passwort'] = $pp;
    }
    $json = json_encode($neu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // json_encode liefert bei ungueltigem UTF-8 false - dann darf nichts
    // geschrieben werden, sonst stuenden hier LEERE Zugangsdaten.
    if ($json === false) {
        return false;
    }
    /* Erst daneben schreiben, dann umbenennen. Ein einfaches
     * file_put_contents kuerzt die Datei und fuellt sie neu; der Dienst liest
     * dieselbe Datei beim Start und nach jeder Aenderung. Die Rechte werden
     * auf der TEMPORAEREN Datei gesetzt, nicht danach - sonst laege die Datei
     * einen Augenblick lang mit 0644 da, und in ihr steht ein Passwort. */
    $tmp = $p['zugang'] . '.tmp.' . getmypid();
    /* Die geschriebene LAENGE wird geprueft, nicht nur false (C10, Durchgang
     * 02.10.2026). Bis 0.9.26 galt eine bei voller Karte gekuerzte Schreibung
     * als Erfolg und wurde per rename ueber zugang.json gelegt - Konto und
     * Passwort waeren durch ein halbes JSON ersetzt (Codebericht Nr. 12;
     * vw_config_schreiben() prueft das seit jeher). */
    if (@file_put_contents($tmp, $json) !== strlen($json)) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $p['zugang'])) {
        @unlink($tmp);
        return false;
    }
    /* 0.9.50: neue Zugangsdaten setzen die Anmeldebremse des Dienstes zurueck
     * (bin/vw.py, bremse_*). Neu heisst: ein Passwort ist eingetragen - auch
     * dasselbe wie vorher, etwa nachdem im Browser Bedingungen angenommen
     * wurden - oder ein Benutzername hat sich geaendert. Ein Speichern der
     * Einstellungen mit leerem Passwortfeld setzt nichts zurueck. */
    $alt_email = isset($alt['email']) ? (string) $alt['email'] : '';
    $alt_pe = isset($alt['portal_email']) ? (string) $alt['portal_email'] : '';
    if (($passwort !== null && $passwort !== '') || ($portal_passwort !== null && $portal_passwort !== '')
        || (string) $neu['email'] !== $alt_email || (string) $pe !== $alt_pe) {
        vw_anmeldebremse_loeschen();
    }
    return true;
}

/** 0.9.50: Pfad der Datei, in der der Dienst seine Anmeldebremse fuehrt (0600). */
function vw_anmeldebremse_datei()
{
    return vw_paths()['datadir'] . '/anmeldebremse.json';
}

/**
 * 0.9.50: Stand der Anmeldebremse fuer den Reiter Test, oder null ohne Datei.
 * Rueckgabe array('lesbar' => bool, 'quelle', 'folge', 'stufe', 'stufen', 'bis').
 * Gedeutet wird nur zur Anzeige; ob angemeldet wird, entscheidet der Dienst.
 */
function vw_anmeldebremse()
{
    $f = vw_anmeldebremse_datei();
    if (!is_file($f)) {
        return null;
    }
    $d = vw_json_lesen($f);
    $zahl = function ($k) use ($d) {
        return (isset($d[$k]) && is_int($d[$k]) && $d[$k] >= 0) ? $d[$k] : -1;
    };
    $erg = array('lesbar' => true, 'quelle' => isset($d['quelle']) ? (string) $d['quelle'] : '',
                 'folge' => $zahl('folge'), 'stufe' => $zahl('stufe'), 'stufen' => $zahl('stufen'),
                 'bis' => $zahl('bis'));
    if (!in_array($erg['quelle'], array('weconnect', 'portal'), true) || $erg['folge'] < 0
        || $erg['stufe'] < 0 || $erg['stufen'] < 1 || $erg['bis'] < 0) {
        $erg['lesbar'] = false;
    }
    return $erg;
}

/** Bis wann die Anmeldung ruht (Unixzeit), 0 = sie ruht nicht. In der Pause fuehrt der Dienst keine Befehle aus. */
function vw_anmeldepause_bis()
{
    $b = vw_anmeldebremse();
    $cfg = vw_config(false);
    $quelle = (isset($cfg['quelle']) && $cfg['quelle'] === 'portal') ? 'portal' : 'weconnect';
    if ($b === null || !$b['lesbar'] || $b['quelle'] !== $quelle || $b['stufe'] < 1 || $b['bis'] <= time()) {
        return 0;
    }
    return $b['bis'];
}

/** 0.9.50: die Anmeldebremse zuruecksetzen (Datei weg). */
function vw_anmeldebremse_loeschen()
{
    $f = vw_anmeldebremse_datei();
    return !is_file($f) || @unlink($f);
}

/**
 * Loescht E-Mail, Passwort und S-PIN restlos.
 *
 * Warum das ein eigenes Haekchen braucht: vw_zugang_speichern() behaelt ein
 * leeres Passwortfeld absichtlich bei - sonst stuende irgendwann ein leeres
 * Passwort in der Datei, ohne dass es jemand merkt. Genau diese Vorsicht
 * macht den umgekehrten Weg unmoeglich; wer sich vertippt hat oder das Konto
 * aus der Hand gibt, kam bis 0.9.0 ueber die Oberflaeche nicht mehr heran.
 *
 * MIT WEG MUSS DIE SICHERUNG. preupgrade.sh legt eine Kopie NEBEN dem
 * Konfigordner ab, und postinstall.sh spielt sie zurueck, wenn die richtige
 * Datei fehlt oder leer ist. Wuerde hier nur zugang.json geloescht, stuende
 * das Passwort weiterhin auf der Karte und waere bei der naechsten
 * Neuinstallation wieder da. Ein Loeschen, das nicht loescht, ist schlimmer
 * als keines.
 *
 * Die Anmeldemarken der Bibliothek gehen ebenfalls: in token.json steht ein
 * gueltiger Zugang zum Konto, auch ohne Passwort.
 */
function vw_zugang_loeschen()
{
    $p = vw_paths();
    $ok = true;
    $dateien = array($p['zugang'], $p['zugang_sicherung'],
                     $p['datadir'] . '/token.json');
    vw_anmeldebremse_loeschen();   // 0.9.50: ohne Zugangsdaten keine Bremse
    foreach ($dateien as $f) {
        if (!is_file($f)) {
            continue;
        }
        // Ueberschreiben, dann entfernen: nur unlink liesse den Inhalt auf
        // der Karte stehen, bis der Platz neu vergeben wird.
        // filesize() liest aus dem stat-Zwischenspeicher. In der
        // Weboberflaeche ist er je Aufruf frisch, der Fehler waere hier also
        // latent - die Klasse wird trotzdem geschlossen, sie kostet nichts.
        clearstatcache(true, $f);
        $laenge = (int) @filesize($f);
        if ($laenge > 0) {
            @file_put_contents($f, str_repeat('0', $laenge));
        }
        $ok = @unlink($f) && $ok;
    }
    return $ok;
}

/**
 * Die letzten $anzahl Zeilen einer Datei, neueste zuerst.
 *
 * Bis 0.9.0 las die Oberflaeche das ganze Protokoll mit file() ein und warf
 * fast alles wieder weg. Der Hinweis auf den Speicher war berechtigt - der
 * vorgeschlagene Weg ueber exec("tail") ist aber der langsamste der drei.
 * An einer Datei an der Rotationsgrenze gemessen, PHP 7.4 und 8.1:
 *
 *   file() + array_reverse   rund 0,3 ms   Spitze rund 1,4 MB
 *   exec("tail -n 400")      rund 1,9 ms   Spitze rund  75 kB
 *   rueckwaerts mit fseek    rund 0,05 ms  Spitze rund 125 kB
 *
 * Ein Prozessstart kostet mehr, als das Einlesen je gespart hat.
 */
function vw_log_ende($datei, $anzahl = 400, $block = 8192)
{
    $fp = @fopen($datei, 'rb');
    if ($fp === false) {
        return array();
    }
    fseek($fp, 0, SEEK_END);
    $pos = ftell($fp);
    $puffer = '';
    $zeilen = array();
    while ($pos > 0 && count($zeilen) <= $anzahl) {
        $lese = (int) min($block, $pos);
        $pos -= $lese;
        fseek($fp, $pos, SEEK_SET);
        $puffer = fread($fp, $lese) . $puffer;
        $zeilen = explode("\n", $puffer);
    }
    fclose($fp);
    $zeilen = array_values(array_filter(array_map('rtrim', $zeilen), 'strlen'));
    return array_slice(array_reverse($zeilen), 0, $anzahl);
}

/** Zufallstoken fuer den unangemeldeten Endpunkt. */
function vw_token_erzeugen($laenge = 24)
{
    $zeichen = 'abcdefghijkmnpqrstuvwxyz23456789';
    $t = '';
    for ($i = 0; $i < $laenge; $i++) {
        $t .= $zeichen[random_int(0, strlen($zeichen) - 1)];
    }
    return $t;
}

/**
 * Sorgt dafuer, dass ein Token vorhanden ist, und gibt es zurueck.
 *
 * Nur die ANGEMELDETE Oberflaeche ruft das auf. Der Endpunkt liest den Wert
 * unmittelbar und meldet KEIN_TOKEN_GESETZT, wenn keiner dasteht - wer sich
 * nicht ausweisen kann, loest kein Erzeugen aus.
 */
function vw_token()
{
    $lage = vw_config_lesen(true);
    $cfg = $lage['cfg'];
    if (trim((string) $cfg['aktionstoken']) === '') {
        /* Ein neues Token macht JEDE im Miniserver eingetragene Adresse
         * ungueltig. Wenn hier eines entsteht, weil das alte gegen vw_regeln()
         * durchgefallen ist, muss das im Protokoll stehen - sonst sucht der
         * Anwender einen Fehler in Loxone, den es dort nicht gibt. */
        /* Zwei Faelle, und nur der zweite ist harmlos:
         *
         *   - Es GAB ein Token, und es ist weg. Dann muss das ins Protokoll,
         *     sonst sucht der Betreiber den Fehler in Loxone, wo keiner ist.
         *   - Es gab noch nie eines (Neuinstallation). Dann ist das Entstehen
         *     der Normalfall und keine Meldung wert.
         *
         * Unterschieden wird an der Zweitschrift und an der Lage: eine
         * bestehende Anlage hat eine Konfiguration, eine frische nicht.
         * Bis 0.9.11 haing die Meldung allein an $lage['abgewiesen'] - ein
         * LEERES Token kam dort nie an, weil die Regel die Laenge 0 zuliess
         * (behoben, siehe vw_regeln). Damit blieb genau der Fall stumm, fuer
         * den diese Zeilen geschrieben wurden. */
        if (isset($lage['abgewiesen']['aktionstoken'])) {
            vw_log_zeile('Das hinterlegte Aktionstoken war unzulaessig und wurde durch '
                       . 'ein neues ersetzt. ALLE im Miniserver eingetragenen Adressen '
                       . 'muessen nachgezogen werden - Reiter Einbindung in Loxone.');
        } elseif ($lage['lage'] !== 'leer') {
            vw_log_zeile('Es war kein Aktionstoken hinterlegt, obwohl bereits eine '
                       . 'Konfiguration bestand - es wurde ein neues erzeugt. ALLE im '
                       . 'Miniserver eingetragenen Adressen muessen nachgezogen werden '
                       . '- Reiter Einbindung in Loxone. Haeufigste Ursache: eine '
                       . 'zurueckgespielte Sicherung ohne Token.');
        }
        $cfg['aktionstoken'] = vw_token_erzeugen();
        vw_config_speichern($cfg);
        // Die Seite sagt es (O8): ein neues Token macht alle Adressen ungueltig.
        $GLOBALS['vw_token_erzeugt'] = true;
        $cfg = vw_config();
    }
    return (string) $cfg['aktionstoken'];
}

/**
 * Eine Zeile in die Logdatei des Plugins.
 *
 * Die Oberflaeche schreibt sonst nichts ins Protokoll - hier aber muss sie es:
 * ein neu erzeugtes Aktionstoken ist ein Vorgang, den man in einer Woche noch
 * nachlesen koennen muss.
 */
function vw_log_zeile($text)
{
    $p = vw_paths();
    if ($p['logdir'] === '') {
        return;
    }
    if (!is_dir($p['logdir'])) {
        @mkdir($p['logdir'], 0775, true);
    }
    @file_put_contents($p['log'], '[' . date('Y-m-d H:i:s') . '] WARNING '
        . str_replace(array("\r", "\n"), ' ', (string) $text) . "\n", FILE_APPEND);
}

/* ==================================================================
 * Wachposten - das Merkmal gegen fremde Absender
 *
 * htmlauth schuetzt gegen den unangemeldeten Aufruf - nicht dagegen, dass der
 * Browser eines angemeldeten Bedieners ein Formular abschickt, das auf einer
 * fremden Seite steht. Bis 0.9.9 fehlte das Merkmal ganz, obwohl ein Kommentar
 * in der Oberflaeche es beschrieb. Am Pruefstand mit php -S gemessen
 * (27.08.2026), drei Wirkungen eines einzigen fremden POST:
 *
 *   token_neu=1                  neues Aktionstoken - danach beantwortet der
 *                                Endpunkt jeden Virtuellen Ausgang mit 403,
 *                                und ein Virtueller Ausgang wertet die Antwort
 *                                nicht aus: der Ausfall bleibt still
 *   test=klima_start&temp=28     der Befehl lag in der Warteschlange, der
 *                                laufende Dienst arbeitet sie im Sekundentakt ab
 *   speichern=1&zugang_loeschen=1  Zugangsdaten UND Zweitschrift weg
 *
 * Das Merkmal wird aus dem Aktionstoken ABGELEITET, nicht gespeichert - sonst
 * hat die Konfiguration einen Schluessel mehr, den ein Speichern-Handler
 * vergessen kann.
 *
 * Fail closed: ohne hinterlegtes Token gibt es nichts zu vergleichen, und
 * hash_equals('', '') waere wahr.
 * ================================================================== */

function vw_formtoken($cfg = null)
{
    if ($cfg === null) {
        $cfg = vw_config();
    }
    $t = trim((string) (isset($cfg['aktionstoken']) ? $cfg['aktionstoken'] : ''));
    if ($t === '') {
        return '';
    }
    return hash_hmac('sha256', 'formular-v1', $t);
}

/** Das versteckte Feld fuer jedes Formular. */
function vw_formfeld($cfg = null)
{
    return '<input data-role="none" type="hidden" name="formtoken" value="'
         . vw_e(vw_formtoken($cfg)) . '">';
}

/**
 * Traegt dieser POST das gueltige Merkmal?
 *
 * Gelesen wird aus $_POST, nie aus $_REQUEST: sonst genuegte ein Anhaengsel
 * an der Adresse.
 */
function vw_formtoken_ok($cfg = null)
{
    $soll = vw_formtoken($cfg);
    if ($soll === '') {
        return false;
    }
    $ist = isset($_POST['formtoken']) && is_string($_POST['formtoken'])
         ? (string) $_POST['formtoken'] : '';
    return hash_equals($soll, $ist);
}

/* ---------------- Einmalmeldung (PRG) ----------------
 *
 * Seit dem Durchgang 02.10.2026 (O1; Regeln/04, Entscheidung 19) endet jeder
 * POST der Oberflaeche mit einer Umleitung. Was der Handler zu sagen hat,
 * reist in dieser Datei: 0600, hoechstens 120 s gueltig, gelesen nur beim
 * GET und dabei geloescht. Bis 0.9.26 renderte jeder POST unmittelbar: F5
 * nach einem Schaltknopf im Reiter Test legte einen zweiten Befehl an, F5
 * nach "Token neu" zeigte die Angriffswarnung des Wachpostens (gemessen F1,
 * F6, F7). */
function vw_einmal_datei()
{
    return vw_paths()['datadir'] . '/einmalmeldung.json';
}

function vw_einmal_schreiben($inhalt)
{
    $p = vw_paths();
    if (!is_dir($p['datadir'])) {
        @mkdir($p['datadir'], 0775, true);
    }
    $inhalt['ts'] = time();
    $json = json_encode($inhalt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                                 | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        return false;
    }
    $f = vw_einmal_datei();
    $tmp = $f . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $json) !== strlen($json)) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $f)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/** Die Einmalmeldung lesen und loeschen. null, wenn keine da oder zu alt ist. */
function vw_einmal_lesen()
{
    $f = vw_einmal_datei();
    if (!is_file($f)) {
        return null;
    }
    $d = vw_json_lesen($f);
    @unlink($f);
    if (!isset($d['ts']) || !is_numeric($d['ts']) || abs(time() - (int) $d['ts']) > 120) {
        return null;
    }
    return $d;
}

/* ---------------- Zwischenspeicher lesen ---------------- */

function vw_loxone()
{
    return vw_json_lesen(vw_paths()['datadir'] . '/loxone.json');
}

function vw_zustand()
{
    return vw_json_lesen(vw_paths()['datadir'] . '/zustand.json');
}

/** Fahrzeuge aus dem Abbild, 1-basiert. */
function vw_fahrzeuge()
{
    $l = vw_loxone();
    return isset($l['fahrzeuge']) && is_array($l['fahrzeuge']) ? $l['fahrzeuge'] : array();
}

/**
 * Alter eines Zeitstempels fuer den Endpunkt (C2, Durchgang 02.10.2026).
 *
 * -1 ohne Zeitstempel. Liegt er MEHR ALS 5 s IN DER ZUKUNFT, ist er keine
 * Aussage: 999999 (wie Skoda-Connect-NG). Bis 0.9.26 machte max(0, ...)
 * daraus ALTER=0 - den frischestmoeglichen Wert, mit OK=1 (gemessen,
 * Codebericht Nr. 2: ts zwei Stunden voraus -> WARTUNG;OK=1;...;ALTER=0).
 */
function vw_alter_von($ts)
{
    if (!is_numeric($ts) || (int) $ts <= 0) {
        return -1;
    }
    $d = time() - (int) $ts;
    if ($d < -5) {
        return 999999;
    }
    return min(999999, max(0, $d));
}

/** Alter des Abbilds in Sekunden, oder -1 wenn es keines gibt. */
function vw_alter()
{
    $l = vw_loxone();
    return isset($l['ts']) ? max(0, time() - (int) $l['ts']) : -1;
}

/* ==================================================================
 * Die Marke "Aktualisierung laeuft"
 *
 * preupgrade.sh legt data/plugins/<ordner>.upgrade_laeuft als Erstes an,
 * postupgrade.sh raeumt sie weg, uninstall ebenfalls. Sie liegt NEBEN dem
 * Datenordner, weil purge_installation den Ordner selbst loescht.
 *
 * WARUM DIE OBERFLAECHE SIE BEACHTET - gemessen, nicht angenommen. Am
 * 18.09.2026 in WSL (Pruefung-VolkswagenID-0.9.23/Pruefstaende/
 * messe_luecke.sh) den Ablauf des Installers nachgestellt und in der Luecke
 * das Formular des Reiters Einstellungen unveraendert abgesendet (Fall
 * ui_post). zugang.json entstand neu mit {"email":"","passwort":"",
 * "spin":""}; postinstall.sh spielt die Zweitschrift nur zurueck, wenn die
 * Datei leer oder "{}" ist. Konto und Passwort waren nach der
 * Aktualisierung weg, und der Dienst lief nicht mehr an. Mit einer Seite,
 * die schon VOR dem Upgrade offen war, ging das Passwort ebenso verloren
 * (Fall ui_post_alt).
 *
 * Deshalb sperrt diese Linie, solange die Marke gilt (wie Intercom 2.2.11
 * und Skoda-Connect-NG 0.9.23; Sprachsteuerung 0.11.7 und AudiConnect
 * 0.9.19 sperren nicht, weil dort nichts verlorenging - es ist je Linie
 * eine Messung, keine Regel).
 *
 * Aelter als 3600 s, mehr als 300 s aus der Zukunft oder unlesbar: die
 * Marke gilt nicht - dieselbe Rechnung wie upgrade_laeuft() in
 * bin/dienst.sh. Zwei Regeln fuer dieselbe Marke waeren ein Befund: die
 * Seite spraeche von einer Aktualisierung, waehrend der Dienst anlaeuft.
 * Die 300 s Vorlauf sind gemessen, nicht geschaetzt: die Wanduhr sprang in
 * WSL rund alle 30 s um 0,6 s zurueck, und mit "keine Sekunde Zukunft" nahm
 * die Seite in einem von 26 Eichlaeufen das Formular doch an (Fall ui_post,
 * Passwort weg). Intercom 2.2.11 duldet dieselben 300 s.
 * ================================================================== */

function vw_upgrade_marke()
{
    $p = vw_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.upgrade_laeuft';
}

/** Rueckgabe: array(zustand, zeitpunkt) - 'keine', 'gilt', 'ungueltig', 'unlesbar'. */
function vw_upgrade_lage()
{
    $f = vw_upgrade_marke();
    clearstatcache(true, $f);
    if (!is_file($f)) {
        return array('keine', 0);
    }
    $roh = trim((string) @file_get_contents($f));
    if (!preg_match('/^[0-9]{1,12}$/', $roh)) {
        return array('unlesbar', 0);
    }
    $alter = time() - (int) $roh;
    return array(($alter >= -300 && $alter < 3600) ? 'gilt' : 'ungueltig', (int) $roh);
}

function vw_upgrade_laeuft()
{
    $lage = vw_upgrade_lage();
    return $lage[0] === 'gilt';
}

/* ---------------- Dienst ---------------- */

function vw_dienst_pid()
{
    $f = vw_paths()['datadir'] . '/dienst.pid';
    if (!is_file($f)) {
        return 0;
    }
    $pid = (int) trim((string) @file_get_contents($f));
    if ($pid <= 0 || !is_dir('/proc/' . $pid)) {
        return 0;
    }
    /* Nummernrecycling ausschliessen: der Prozess muss unser Skript sein.
     *
     * Bis 0.9.0 stand hier strpos($cmd, 'vw.py'). Der Rahmen war schon
     * richtig - geprueft wird nur die Nummer aus der eigenen PID-Datei, es
     * wird nichts gesucht -, aber die Pruefung selbst zu weich: /proc/<pid>/
     * cmdline enthaelt ALLE Argumente, durch Nullbytes getrennt. Hat die
     * wiederverwendete Nummer einen Editor mit geoeffneter vw.py erwischt,
     * galt der als laufender Dienst.
     *
     * Verglichen wird jetzt argumentweise gegen den vollen Pfad. Das trifft
     * auch den Fall zweier Exemplare des Plugins: LoxBerry haengt bei
     * Namenskonflikt 01, 02 ... an den Ordnernamen an. */
    $cmd = (string) @file_get_contents('/proc/' . $pid . '/cmdline');
    /* cmdline endet mit einem Nullbyte; explode() haengt dafuer einen leeren
     * Eintrag an. Er wird abgeschnitten, sonst zaehlt jedes Argument um eins
     * zu hoch. */
    $argv = explode("\0", $cmd);
    while ($argv !== array() && end($argv) === '') {
        array_pop($argv);
    }
    $skript = vw_paths()['bindir'] . '/vw.py';
    /* Drei Bedingungen, nicht eine:
     *   argv[1] ist genau unser Skript UND
     *   argv[0] ist ein Python UND
     *   es gibt kein drittes Argument.
     * Die zweite braucht es, weil "nano /pfad/vw.py" ebenfalls den vollen
     * Pfad als zweites Argument fuehrt - nachgestellt und bestaetigt. Der
     * Dienst wird immer als "<venv>/bin/python3 <pfad>/vw.py" gestartet.
     * Die dritte schliesst die Einmallaeufe aus (--selbsttest, --einmal,
     * --mqtt-leeren; bin/vw.py:2888-2896). Bis 0.9.22 fehlte sie hier, und
     * das ist nicht nur eine Anzeige: steht die Nummer eines Einmallaufs in
     * der PID-Datei, meldete der Reiter Test "Dienst laeuft", der
     * unangemeldete Endpunkt reihte Schaltbefehle ein, die niemand ausfuehrt,
     * und ein Speichern im Reiter Einstellungen loeste
     * vw_dienst('restart') aus - also ein kill auf den Einmallauf
     * (htmlauth/index.php:220). Gleichlautend mit bin/dienst.sh,
     * preupgrade.sh und uninstall/uninstall dieser Fassung. */
    if (count($argv) === 2
        && $argv[1] === $skript
        && preg_match('#(^|/)python[0-9.]*$#', $argv[0])) {
        return $pid;
    }
    return 0;
}

function vw_dienst_soll()
{
    return is_file(vw_paths()['datadir'] . '/soll_laufen') ? 1 : 0;
}

/** $befehl ist 'start', 'stop' oder 'restart'. Rueckgabe: array(ok, Ausgabe) */
function vw_dienst($befehl)
{
    /* Die Texte kommen aus der Sprachdatei (O9, Durchgang 02.10.2026); bis
     * 0.9.26 stand hier Deutsch auch in der englischen Oberflaeche. */
    if (!in_array($befehl, array('start', 'stop', 'restart'), true)) {
        return array(0, vw_t('ALLG.DIENST_UNBEKANNT'));
    }
    $skript = vw_paths()['bindir'] . '/dienst.sh';
    if (!is_file($skript)) {
        return array(0, sprintf(vw_t('ALLG.DIENST_SH_FEHLT'), $skript));
    }
    $ausgabe = array();
    $code = 0;
    @exec(escapeshellcmd($skript) . ' ' . escapeshellarg($befehl) . ' 2>&1', $ausgabe, $code);
    return array($code === 0 ? 1 : 0, implode("\n", $ausgabe));
}

/**
 * Fassungen der beiden Python-Pakete in der virtuellen Umgebung.
 *
 * Es sind zwei: der Kern (carconnectivity) und der Volkswagen-Connector. Beide
 * werden getrennt veroeffentlicht und koennen auseinanderlaufen - deshalb
 * stehen beide in der Oberflaeche.
 *
 * Rueckgabe: array('kern' => '0.11.10', 'connector' => '0.10.6'); nicht
 * ermittelbare Werte bleiben ''.
 */
function vw_bibliothek_fassungen()
{
    $py = vw_paths()['bindir'] . '/venv/bin/python3';
    $leer = array('kern' => '', 'connector' => '', 'portal' => '');
    if (!is_file($py)) {
        return $leer;
    }
    $ausgabe = array();
    /* 0.9.44: dazu die Bibliothek der Datenquelle Portal ('portal'). */
    @exec(escapeshellcmd($py) . ' -c ' . escapeshellarg(
        'import importlib.metadata as m' . "\n"
        . 'for p in ("carconnectivity", "carconnectivity-connector-volkswagen", "carconnectivity-connector-vw-eu-data-act"):' . "\n"
        . '    try: print(m.version(p))' . "\n"
        . '    except Exception: print("")'
    ) . ' 2>/dev/null', $ausgabe);
    return array(
        'kern'      => isset($ausgabe[0]) ? trim($ausgabe[0]) : '',
        'connector' => isset($ausgabe[1]) ? trim($ausgabe[1]) : '',
        'portal'    => isset($ausgabe[2]) ? trim($ausgabe[2]) : '',
    );
}

/** Kurzform fuer die Anzeige: 'Kern 0.11.10 / Connector 0.10.6' oder ''. */
function vw_bibliothek_fassung()
{
    $f = vw_bibliothek_fassungen();
    if ($f['kern'] === '' && $f['connector'] === '') {
        return '';
    }
    return trim(($f['kern'] !== '' ? $f['kern'] : '?') . ' / '
              . ($f['connector'] !== '' ? $f['connector'] : '?'));
}

/** Fassung des Python in der virtuellen Umgebung, oder ''. */
function vw_python_fassung()
{
    $py = vw_paths()['bindir'] . '/venv/bin/python3';
    if (!is_file($py)) {
        return '';
    }
    $ausgabe = array();
    @exec(escapeshellcmd($py) . ' -c ' . escapeshellarg(
        'import sys; print("%d.%d.%d" % sys.version_info[:3])'
    ) . ' 2>/dev/null', $ausgabe);
    return trim(implode('', $ausgabe));
}

/** Ausgabe von vw.py --selbsttest. */
function vw_selbsttest()
{
    $p = vw_paths();
    $py = $p['bindir'] . '/venv/bin/python3';
    $skript = $p['bindir'] . '/vw.py';
    if (!is_file($py) || !is_file($skript)) {
        return "[FEHL] Die virtuelle Python-Umgebung oder vw.py fehlt.\n"
             . "       Erwartet: " . $py . "\n"
             . "                 " . $skript . "\n"
             . "       Abhilfe: Plugin neu installieren; die Installation legt beides an.";
    }
    $ausgabe = array();
    @exec(escapeshellcmd($py) . ' ' . escapeshellarg($skript) . ' --selbsttest 2>&1', $ausgabe);
    return implode("\n", $ausgabe);
}

/* ---------------- Befehlswarteschlange ----------------
 *
 * Sowohl der Miniserver-Endpunkt als auch der Reiter Test setzen Befehle ueber
 * diese eine Funktion ab. Zwei Kopien derselben Logik laufen zwangslaeufig
 * auseinander.
 *
 * Rueckgabe: array(ok, meldung). ok = 1 erledigt, 0 abgelehnt,
 * 2 eingereiht, aber ohne Antwort in der Wartezeit - also Ergebnis unbekannt.
 * Es wird bewusst kein Erfolg gemeldet, den niemand geprueft hat.
 */
function vw_befehl_absetzen($befehl, $wartezeit = null)
{
    $p = vw_paths();
    /* vw_config(FALSE) - diese Funktion wird auch vom unangemeldeten
     * Endpunkt gerufen.
     *
     * Gemessen am 03.09.2026 unter PHP 7.4 und 8.4: html/index.php liest die
     * Konfiguration ausdruecklich mit vw_config(false) ("NICHTS ANLEGEN"),
     * rief dann aber diese Funktion, und die holte sie mit der Vorgabe
     * $erzeugen = true noch einmal. Der Zwischenspeicher unterscheidet nach
     * 'j'/'n', der false-Aufruf schuetzte also nicht: bei fehlender oder
     * beschaedigter Datei schrieb der Endpunkt sie neu.
     *
     * Gebraucht wird die Konfiguration hier ohnehin nur, wenn der Aufrufer
     * keine Wartezeit nennt - der Endpunkt nennt immer eine. */
    if ($wartezeit === null) {
        $cfg = vw_config(false);
        $wartezeit = (int) $cfg['wartezeit'];
    }
    $wartezeit = max(0, min(30, (int) $wartezeit));
    $pause = vw_anmeldepause_bis();
    if ($pause > 0) {
        return array(0, sprintf(vw_t('ALLG.BEF_PAUSE'), date('d.m.Y H:i', $pause)));
    }

    $ordner = $p['datadir'] . '/befehle';
    if (!is_dir($ordner) && !@mkdir($ordner, 0775, true) && !is_dir($ordner)) {
        return array(0, sprintf(vw_t('ALLG.BEF_ORDNER'), $ordner));
    }
    $uhr = explode(' ', microtime());
    $kennung = sprintf('%08x%05x%03x', (int) $uhr[1], min(999999, (int) ((float) $uhr[0] * 1000000)), random_int(0, 4095));
    $datei = $ordner . '/' . $kennung . '.json';
    $tmp = $datei . '.tmp';
    /* json_encode gibt bei ungueltigem UTF-8 false zurueck. file_put_contents
     * macht daraus eine leere Zeichenkette, schreibt null Byte und meldet das
     * als Erfolg - der Rueckgabewert ist 0, nicht false, die Pruefung auf
     * "=== false" greift also nicht, und rename schiebt die leere Datei in die
     * Warteschlange. Der Dienst faende dort einen Befehl, den er nicht deuten
     * kann. Deshalb zuerst kodieren und den Rueckgabewert ansehen - so, wie es
     * vw_config_write() weiter oben schon tut. */
    $befehl['ts'] = time();
    $vw_js = json_encode($befehl);
    if ($vw_js === false) {
        return array(0, vw_t('ALLG.BEF_JSON'));
    }
    if (@file_put_contents($tmp, $vw_js) !== strlen($vw_js) || !@rename($tmp, $datei)) {
        @unlink($tmp);
        return array(0, sprintf(vw_t('ALLG.BEF_ABLEGEN'), $datei));
    }
    $antwort = $p['datadir'] . '/antworten/' . $kennung . '.json';
    for ($i = 0; $i < $wartezeit * 10; $i++) {
        if (is_file($antwort)) {
            $a = vw_json_lesen($antwort);
            /* Gelesen ist erledigt. Bis 0.9.0 blieb die Datei liegen; der
             * Dienst raeumt Antworten zwar beim naechsten Befehl weg, bis
             * dahin sammeln sie sich aber im Datenordner an - und jedes
             * Aufraeumen muss sie alle durchgehen. */
            @unlink($antwort);
            return array((int) (isset($a['ok']) ? $a['ok'] : 0),
                         (string) (isset($a['meldung']) ? $a['meldung'] : ''));
        }
        usleep(100000);
    }
    return array(2, sprintf(vw_t('ALLG.BEF_KEINE_ANTWORT'), $wartezeit));
}

/* ---------------- Verlauf ---------------- */

/** Messpunkte eines Tages: Array von array(ts, fuellstand, reichweite, km). */
function vw_verlauf_lesen($nummer, $tag = '')
{
    if ($tag === '') {
        $tag = date('Ymd');
    }
    if (!preg_match('/^[0-9]{8}$/', (string) $tag)) {
        return array();
    }
    $f = vw_paths()['datadir'] . '/verlauf/fahrzeug' . (int) $nummer . '_' . $tag . '.csv';
    $out = array();
    if (is_file($f)) {
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $zeile) {
            $c = explode(';', $zeile);
            if (count($c) >= 2) {
                $out[] = array((int) $c[0], (float) $c[1],
                               isset($c[2]) && $c[2] !== '' ? (float) $c[2] : 0,
                               isset($c[3]) && $c[3] !== '' ? (float) $c[3] : 0);
            }
        }
    }
    return $out;
}

/**
 * Welche Tage liegen fuer dieses Fahrzeug vor? Neueste zuerst.
 *
 * Bis 0.9.9 zeigte die Oberflaeche nur den heutigen Tag, obwohl
 * vw_verlauf_lesen() schon einen Tag entgegennahm und der Dienst bis zu
 * neunzig Tage aufbewahrt. Ein Wert, der da ist und den niemand sehen kann,
 * ist nicht vorhanden.
 */
function vw_verlauf_tage($nummer, $hoechstens = 14)
{
    $ordner = vw_paths()['datadir'] . '/verlauf';
    $tage = array();
    foreach (glob($ordner . '/fahrzeug' . (int) $nummer . '_*.csv') ?: array() as $f) {
        if (preg_match('/_([0-9]{8})\.csv$/', $f, $m)) {
            $tage[] = $m[1];
        }
    }
    rsort($tage);
    return array_slice($tage, 0, max(1, (int) $hoechstens));
}

/**
 * Die abgeschlossenen Ladevorgaenge, neueste zuerst.
 *
 * Der Dienst schreibt sie; die Oberflaeche und der Endpunkt lesen nur. Alles,
 * was ZWEI Momentaufnahmen braucht, ist aus einem Seitenaufbau grundsaetzlich
 * nicht erreichbar - der Takt ist die einzige Stelle, die den Zustand
 * fortschreibt.
 *
 * Spalten: fahrzeug;start;ende;soc_vor;soc_nach;kwh;km;quelle
 */
/**
 * Wie viele Ladevorgaenge stehen fuer dieses Fahrzeug im Protokoll?
 *
 * Gezaehlt wird die DATEI, nicht die gelesene Liste. Bis 0.9.11 gab der
 * Endpunkt 'count($vw_l)' aus, und $vw_l war mit 400 gedeckelt: ab der
 * 401. Ladung meldete LADUNGEN dauerhaft 400, waehrend das MQTT-Thema
 * fahrzeugN/ladungen_gesamt weiterzaehlte. Beide Felder tragen dieselbe
 * Beschriftung und denselben Wertebereich - zwei Zahlen fuer dieselbe Sache,
 * die ab einem gewissen Punkt auseinanderlaufen.
 */
function vw_ladungen_zahl($nummer = 0)
{
    $f = vw_paths()['ladungen'];
    if (!is_file($f)) {
        return 0;
    }
    $n = 0;
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $zeile) {
        if ($zeile === '' || $zeile[0] === '#') {
            continue;
        }
        $c = explode(';', $zeile);
        if (count($c) < 6) {
            continue;
        }
        if ($nummer > 0 && (int) $c[0] !== (int) $nummer) {
            continue;
        }
        $n++;
    }
    return $n;
}

function vw_ladungen_lesen($nummer = 0, $hoechstens = 200)
{
    $f = vw_paths()['ladungen'];
    if (!is_file($f)) {
        return array();
    }
    $out = array();
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $zeile) {
        if ($zeile === '' || $zeile[0] === '#') {
            continue;
        }
        $c = explode(';', $zeile);
        if (count($c) < 6) {
            continue;
        }
        if ($nummer > 0 && (int) $c[0] !== (int) $nummer) {
            continue;
        }
        $out[] = array(
            'fahrzeug' => (int) $c[0],
            'start'    => (int) $c[1],
            'ende'     => (int) $c[2],
            'soc_vor'  => $c[3] !== '' ? (float) $c[3] : null,
            'soc_nach' => $c[4] !== '' ? (float) $c[4] : null,
            'kwh'      => $c[5] !== '' ? (float) $c[5] : null,
            'km'       => isset($c[6]) && $c[6] !== '' ? (float) $c[6] : null,
            'quelle'   => isset($c[7]) ? $c[7] : '',
            // Gruppe 41 (G6): Kosten und Durchschnittspreis einer Ladung zu Hause; alte Zeilen ohne Spalte -> null.
            'kosten'   => isset($c[8]) && is_numeric($c[8]) ? (float) $c[8] : null,
            'preis'    => isset($c[9]) && is_numeric($c[9]) ? (float) $c[9] : null,
        );
    }
    $out = array_reverse($out);
    return array_slice($out, 0, max(1, (int) $hoechstens));
}

/**
 * Entfernung zweier Punkte in Metern (Haversine, Erdradius 6371000 m).
 *
 * Steht in PHP UND in Python, weil es ueber die Sprachgrenze hinweg keine
 * gemeinsame Funktion gibt. Beide Fassungen rechnen dieselbe Formel; die
 * Selbstpruefung haelt sie gegeneinander.
 */
function vw_entfernung_m($b1, $l1, $b2, $l2)
{
    if (!is_numeric($b1) || !is_numeric($l1) || !is_numeric($b2) || !is_numeric($l2)) {
        return null;
    }
    $r = 6371000.0;
    $p1 = deg2rad((float) $b1);
    $p2 = deg2rad((float) $b2);
    $dp = deg2rad((float) $b2 - (float) $b1);
    $dl = deg2rad((float) $l2 - (float) $l1);
    $a = sin($dp / 2) * sin($dp / 2)
       + cos($p1) * cos($p2) * sin($dl / 2) * sin($dl / 2);
    return (int) round($r * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a))));
}

/* ---------------- MQTT-Gateway ----------------
 *
 * Das MQTT-Gateway ist seit LoxBerry 3 Bestandteil des Systems, kein Plugin.
 * Es wird nicht nachinstalliert, sondern unter System -> MQTT Gateway
 * eingeschaltet.
 *
 * Mqtt.Brokerhost ist ab Werk auf 'localhost' gesetzt. Eine Pruefung darauf
 * beantwortet also NICHT die Frage, ob Nachrichten ankommen koennen.
 * Massgeblich ist Gatewayautostart.
 */
function vw_mqtt_zustand()
{
    $p = vw_paths();
    $leer = array('gefunden' => 0, 'autostart' => 0, 'fassung' => 0, 'udpport' => 0,
                  'broker' => '', 'brokerport' => '', 'websocket' => '');
    if ($p['home'] === '') {
        return $leer;
    }
    $gen = vw_json_lesen($p['home'] . '/config/system/general.json');
    $m = array();
    if (isset($gen['Mqtt']) && is_array($gen['Mqtt'])) {
        $m = $gen['Mqtt'];
    } elseif (isset($gen['mqtt']) && is_array($gen['mqtt'])) {
        $m = $gen['mqtt'];
    }
    if (!$m) {
        return $leer;
    }
    $hol = function ($gross, $klein) use ($m) {
        if (isset($m[$gross])) {
            return $m[$gross];
        }
        return isset($m[$klein]) ? $m[$klein] : '';
    };
    $auto = $hol('Gatewayautostart', 'gatewayautostart');
    return array(
        'gefunden'   => 1,
        'autostart'  => in_array((string) $auto, array('1', 'true'), true) ? 1 : 0,
        /* Die FASSUNG des MQTT-Gateways, ab Werk 1. Sie entscheidet, was der
         * Anwender eintragen muss: unter V1 jedes Thema von Hand, ab V2
         * erscheint die Themengruppe von selbst in den Subscriptions.
         * 0 heisst "nicht feststellbar" - dann wird nichts behauptet,
         * sondern es werden beide Faelle genannt. */
        'fassung'    => (int) $hol('Gatewayversion', 'gatewayversion'),
        'udpport'    => (int) $hol('Udpinport', 'udpinport'),
        'broker'     => (string) $hol('Brokerhost', 'brokerhost'),
        'brokerport' => (string) $hol('Brokerport', 'brokerport'),
        'websocket'  => (string) $hol('Websocketport', 'websocketport'),
    );
}

/**
 * Der Hinweis zum MQTT-Abo - in der Fassung, die zum GATEWAY passt.
 *
 * Bis hierher stand an den Ausgabestellen unbedingt "Ohne diesen Eintrag
 * kommt am Miniserver nichts an". Das gilt fuer Gateway V1, wo jedes Thema
 * von Hand einzutragen ist. Ab V2 erscheint die Themengruppe von selbst in
 * den Subscriptions - der Satz schickte jeden V2-Anwender zu einem
 * Eingabeplatz, den es nicht gibt.
 *
 * Drei Ausgaenge, nicht zwei: ist die Fassung nicht feststellbar, werden
 * BEIDE Faelle genannt statt einer behauptet.
 */
function vw_abo_text()
{
    $m = vw_mqtt_zustand();
    $f = isset($m['fassung']) ? (int) $m['fassung'] : 0;
    if ($f <= 0) {
        return vw_t('MQTT.ABO_UNBEKANNT');
    }
    $gemessen = ' <span class="sm-mono">'
              . sprintf(vw_t('MQTT.ABO_GEMESSEN'), $f) . '</span>';
    return vw_t($f >= 2 ? 'MQTT.ABO_V2' : 'MQTT.ABO_WARNUNG') . $gemessen;
}


/**
 * Alle Themen, die der Dienst veroeffentlicht - mit Bedeutung, Einheit und
 * Wertebereich.
 *
 * Diese Tabelle ist zugleich die Anleitung und die Quelle der MQTT-Vorlage.
 * Sie muss zu MQTT_FELDER, MQTT_TEXTFELDER und MQTT_OBEN in bin/vw.py passen;
 * eine Zeile im Reiter Test zaehlt das bei jedem Seitenaufbau nach. Eine
 * Liste, die niemand nachmisst, laeuft auseinander - bei Renault stand sie
 * vier Stellen weit falsch, und keine Leseprufung hat es gefunden.
 *
 * Je Thema:
 *   s     Sprachschluessel der Bedeutung
 *   e     Einheit (fuer die Vorlage)
 *   a     1 = analog, 0 = digital
 *   min   Kleinstwert (negativ schaltet Signed="true")
 *   max   Groesstwert
 *   text  1 = Zeichenkette; bekommt KEINEN virtuellen Eingang
 */
function vw_mqtt_themen()
{
    /* $r = 1 heisst "geht zurueckbehalten hinaus" (Spalte im Reiter MQTT).
     * Die Spalte wird im Reiter Test gegen MQTT_OHNE_RETAIN aus bin/vw.py
     * gehalten - eine Tabelle, die niemand nachmisst, driftet (Vorbild
     * Bewaesserung 0.9.27, APC-UPS 1.2.10). */
    $z = function ($s, $e, $a, $min, $max, $r = 1) {
        return array('s' => $s, 'e' => $e, 'a' => $a, 'min' => $min, 'max' => $max,
                     'r' => $r);
    };
    $t = function ($s, $r = 1) {
        return array('s' => $s, 'e' => '', 'a' => 0, 'min' => 0, 'max' => 0, 'text' => 1,
                     'r' => $r);
    };
    return array(
        // ---- oberhalb der Fahrzeugebene ----
        'ok'          => $z('VW_MQTT.OK', '', 0, 0, 1, 0),
        'fahrzeuge'   => $z('VW_MQTT.FAHRZEUGE', '', 1, 0, 99),
        'ts'          => $z('VW_MQTT.TS', 's', 1, 0, 2147483647, 0),
        'zaehler'     => $z('VW_MQTT.ZAEHLER', '', 1, -1, 999, 0),
        'fehler_folge' => $z('VW_MQTT.FEHLER_FOLGE', '', 1, 0, 100000, 0),
        'fehlertext'  => $t('VW_MQTT.FEHLERTEXT', 0),
        // ---- je Fahrzeug: Zahlen (bis 0.9.9) ----
        'fahrzeugN/soc'               => $z('VW_MQTT.SOC', '%', 1, 0, 100),
        'fahrzeugN/tank_prozent'      => $z('VW_MQTT.TANK', '%', 1, 0, 100),
        'fahrzeugN/reichweite_km'     => $z('VW_MQTT.REICHWEITE', 'km', 1, 0, 2000),
        'fahrzeugN/kilometerstand'    => $z('VW_MQTT.KM', 'km', 1, 0, 2000000),
        'fahrzeugN/verriegelt'        => $z('VW_MQTT.VERRIEGELT', '', 0, 0, 1),
        'fahrzeugN/tueren_offen'      => $z('VW_MQTT.TUEREN', '', 0, 0, 1),
        'fahrzeugN/fenster_offen'     => $z('VW_MQTT.FENSTER', '', 0, 0, 1),
        'fahrzeugN/licht_an'          => $z('VW_MQTT.LICHT', '', 0, 0, 1),
        'fahrzeugN/handbremse'        => $z('VW_MQTT.HANDBREMSE', '', 0, 0, 1),
        'fahrzeugN/zustand'           => $z('VW_MQTT.ZUSTAND', '', 1, 0, 3),
        'fahrzeugN/erreichbar'        => $z('VW_MQTT.ERREICHBAR', '', 0, 0, 1),
        'fahrzeugN/klima_an'          => $z('VW_MQTT.KLIMA', '', 0, 0, 1),
        'fahrzeugN/zieltemperatur'    => $z('VW_MQTT.ZIELTEMP', '&deg;C', 1, 0, 40),
        'fahrzeugN/aussentemperatur'  => $z('VW_MQTT.AUSSEN', '&deg;C', 1, -999, 60, 0),
        'fahrzeugN/scheibenheizung'   => $z('VW_MQTT.SCHEIBE', '', 0, 0, 1),
        'fahrzeugN/laedt'             => $z('VW_MQTT.LAEDT', '', 0, 0, 1),
        'fahrzeugN/ladeleistung_kw'   => $z('VW_MQTT.LADEKW', 'kW', 1, -1, 400, 0),
        'fahrzeugN/ladetempo_kmh'     => $z('VW_MQTT.TEMPO', 'km/h', 1, -1, 2000, 0),
        'fahrzeugN/ladegrenze'        => $z('VW_MQTT.LADEGRENZE', '%', 1, 0, 100),
        'fahrzeugN/ladestrom_a'       => $z('VW_MQTT.LADESTROM', 'A', 1, 0, 64),
        'fahrzeugN/kabel_verbunden'   => $z('VW_MQTT.KABEL', '', 0, 0, 1),
        'fahrzeugN/stecker_verriegelt' => $z('VW_MQTT.STECKER', '', 0, 0, 1),
        'fahrzeugN/laden_fertig_um'   => $z('VW_MQTT.FERTIG', 's', 1, -1, 2147483647, 0),
        'fahrzeugN/breite'            => $z('VW_MQTT.BREITE', '&deg;', 1, -90, 90),
        'fahrzeugN/laenge'            => $z('VW_MQTT.LAENGE', '&deg;', 1, -180, 180),
        'fahrzeugN/inspektion_tage'   => $z('VW_MQTT.INSP_TAGE', 'd', 1, -3650, 3650),
        'fahrzeugN/inspektion_km'     => $z('VW_MQTT.INSP_KM', 'km', 1, -200000, 200000),
        'fahrzeugN/oelservice_tage'   => $z('VW_MQTT.OEL_TAGE', 'd', 1, -3650, 3650),
        'fahrzeugN/oelservice_km'     => $z('VW_MQTT.OEL_KM', 'km', 1, -200000, 200000),
        // ---- je Fahrzeug: Zahlen, ab 0.9.10 ----
        'fahrzeugN/reichweite_elektro_km'   => $z('VW_MQTT.REICHW_E', 'km', 1, 0, 2000),
        'fahrzeugN/reichweite_verbrenner_km' => $z('VW_MQTT.REICHW_V', 'km', 1, 0, 2000),
        'fahrzeugN/reichweite_wltp_km'      => $z('VW_MQTT.REICHW_WLTP', 'km', 1, 0, 2000),
        'fahrzeugN/batterie_kwh'            => $z('VW_MQTT.BATT_KWH', 'kWh', 1, 0, 300),
        'fahrzeugN/batterie_temp'           => $z('VW_MQTT.BATT_TEMP', '&deg;C', 1, -999, 90, 0),
        'fahrzeugN/oelstand_prozent'        => $z('VW_MQTT.OELSTAND', '%', 1, 0, 100),
        'fahrzeugN/anzahl_antriebe'         => $z('VW_MQTT.ANTRIEBE', '', 1, 0, 4),
        'fahrzeugN/klima_fertig_um'         => $z('VW_MQTT.KLIMA_FERTIG', 's', 1, -1, 2147483647, 0),
        'fahrzeugN/sitzheizung_ein'         => $z('VW_MQTT.SITZHEIZUNG', '', 0, 0, 1),
        'fahrzeugN/klima_bei_entriegeln'    => $z('VW_MQTT.KLIMA_ENTR', '', 0, 0, 1),
        'fahrzeugN/stecker_entriegeln'      => $z('VW_MQTT.STECKER_AUTO', '', 0, 0, 1),
        'fahrzeugN/verbrauch'               => $z('VW_MQTT.VERBRAUCH', 'kWh/100km', 1, 0, 200),
        'fahrzeugN/adblue_km'               => $z('VW_MQTT.ADBLUE', 'km', 1, 0, 20000),
        'fahrzeugN/tueren_zahl'             => $z('VW_MQTT.TUEREN_ZAHL', '', 1, 0, 10),
        'fahrzeugN/fenster_zahl'            => $z('VW_MQTT.FENSTER_ZAHL', '', 1, 0, 10),
        'fahrzeugN/standzeit_min'           => $z('VW_MQTT.STANDZEIT', 'min', 1, -1, 2147483647, 0),
        'fahrzeugN/hoehe'                   => $z('VW_MQTT.HOEHE', 'm', 1, -500, 9000),
        'fahrzeugN/entfernung_m'            => $z('VW_MQTT.ENTFERNUNG', 'm', 1, 0, 40000000),
        'fahrzeugN/zuhause'                 => $z('VW_MQTT.ZUHAUSE', '', 0, 0, 1),
        'fahrzeugN/ladesaeule_kw'           => $z('VW_MQTT.SAEULE_KW', 'kW', 1, -1, 400, 0),
        // Seit dem Durchgang 02.10.2026 fluechtig (M4): eine Empfehlung ist keine
        // Aussage ueber das Fahrzeug, und eine stehengebliebene 1 ist falsch.
        'fahrzeugN/ladeempfehlung'          => $z('VW_MQTT.EMPFEHLUNG', '', 1, -1, 1, 0),
        'fahrzeugN/ladung_kwh'              => $z('VW_MQTT.LADUNG_KWH', 'kWh', 1, 0, 300),
        'fahrzeugN/ladung_dauer_min'        => $z('VW_MQTT.LADUNG_MIN', 'min', 1, 0, 100000),
        'fahrzeugN/ladung_vor_stunden'      => $z('VW_MQTT.LADUNG_VOR', 'h', 1, -1, 100000, 0),
        // Tageswerte sind nie zurueckbehalten (Entscheidung 8; M3, 02.10.2026).
        'fahrzeugN/tag_kwh'                 => $z('VW_MQTT.TAG_KWH', 'kWh', 1, -1, 1000, 0),
        'fahrzeugN/ladungen_gesamt'         => $z('VW_MQTT.LADUNGEN', '', 1, 0, 100000),
        // ---- je Fahrzeug: Lage, fluechtig, seit dem Durchgang 02.10.2026 (M8) ----
        'fahrzeugN/ok'                      => $z('VW_MQTT.F_OK', '', 0, 0, 1, 0),
        'fahrzeugN/ts'                      => $z('VW_MQTT.F_TS', 's', 1, 0, 2147483647, 0),
        // ---- je Fahrzeug: Gruppe 41 (0.9.33) ----
        'fahrzeugN/vorklima'                => $z('VW_MQTT.VORKLIMA', '', 1, -1, 4, 0),
        'fahrzeugN/ladung_kosten'           => $z('VW_MQTT.LADUNG_KOSTEN', 'EUR', 1, -1, 10000),
        'fahrzeugN/ladung_preis'            => $z('VW_MQTT.LADUNG_PREIS', 'ct', 1, -1, 1000),
        // ---- je Fahrzeug: Nachtrag 4 (29.10.2026): Restminuten, fluechtig, -1 ohne Aussage ----
        // (Min -1/-999 oben: die -1-Regel fuer Messwerte ohne Aussage, Nachtrag 4)
        'fahrzeugN/restzeit_min'            => $z('VW_MQTT.RESTZEIT', 'min', 1, -1, 100000, 0),
        'fahrzeugN/klima_restzeit_min'      => $z('VW_MQTT.KLIMA_RESTZEIT', 'min', 1, -1, 100000, 0),
        // ---- je Fahrzeug: 0.9.44, nur mit der Datenquelle Portal; fluechtig, -1 ohne Aussage ----
        'fahrzeugN/portal_messzeit'         => $z('VW_MQTT.PORTAL_MESSZEIT', 's', 1, -1, 2147483647, 0),
        'fahrzeugN/portal_alter_min'        => $z('VW_MQTT.PORTAL_ALTER', 'min', 1, -1, 10000000, 0),
        // ---- je Fahrzeug: Text, ab 0.9.10 ----
        'fahrzeugN/zustand_text'            => $t('VW_MQTT.T_ZUSTAND'),
        'fahrzeugN/klima_text'              => $t('VW_MQTT.T_KLIMA'),
        'fahrzeugN/ladezustand_text'        => $t('VW_MQTT.T_LADEN'),
        'fahrzeugN/ladeart'                 => $t('VW_MQTT.T_LADEART'),
        'fahrzeugN/externe_stromversorgung' => $t('VW_MQTT.T_EXTERN'),
        'fahrzeugN/positionsart'            => $t('VW_MQTT.T_POSART'),
        'fahrzeugN/adresse'                 => $t('VW_MQTT.T_ADRESSE'),
        'fahrzeugN/modell'                  => $t('VW_MQTT.T_MODELL'),
        'fahrzeugN/vin'                     => $t('VW_MQTT.T_VIN'),
        'fahrzeugN/kennzeichen'             => $t('VW_MQTT.T_KENNZEICHEN'),
        'fahrzeugN/software'                => $t('VW_MQTT.T_SOFTWARE'),
        'fahrzeugN/tueren_namen'            => $t('VW_MQTT.T_TUEREN_NAMEN'),
        'fahrzeugN/fenster_namen'           => $t('VW_MQTT.T_FENSTER_NAMEN'),
        'fahrzeugN/ladesaeule_name'         => $t('VW_MQTT.T_SAEULE_NAME'),
        'fahrzeugN/ladesaeule_betreiber'    => $t('VW_MQTT.T_SAEULE_BETREIBER'),
        'fahrzeugN/ausfalltext'             => $t('VW_MQTT.T_AUSFALL', 0),
    );
}

/**
 * Die Themennamen, die der DIENST wirklich sendet - aus bin/vw.py gelesen.
 *
 * Statisch gelesen, nicht ausgefuehrt. Rueckgabe:
 * array('felder' => [...], 'text' => [...], 'oben' => [...]) oder null, wenn
 * die Datei nicht auffindbar oder das Muster nicht zu finden ist. null heisst
 * "nicht gemessen" und darf nicht wie "in Ordnung" aussehen.
 */
function vw_mqtt_themen_im_dienst()
{
    $p = vw_paths();
    $kandidaten = array(
        $p['bindir'] . '/vw.py',
        dirname(dirname(dirname(__FILE__))) . '/bin/vw.py',
    );
    $t = '';
    foreach ($kandidaten as $k) {
        if ($k !== '' && is_file($k)) {
            $t = (string) @file_get_contents($k);
            break;
        }
    }
    if ($t === '') {
        return null;
    }
    $aus = array();
    /* MQTT_OHNE_RETAIN steht als frozenset((...)) da und braucht deshalb ein
     * eigenes Muster. Es kam mit 0.9.24 dazu: die Spalte "zurueckbehalten?"
     * der Oberflaeche wird im Reiter Test dagegen gehalten. */
    if (!preg_match('/^MQTT_OHNE_RETAIN\s*=\s*frozenset\(\((.*?)^\)\)/ms', $t, $mr)) {
        return null;
    }
    preg_match_all('/"([a-z0-9_]+)"/', $mr[1], $xr);
    $aus['ohne_retain'] = $xr[1];
    foreach (array('felder' => 'MQTT_FELDER', 'text' => 'MQTT_TEXTFELDER',
                   'oben' => 'MQTT_OBEN') as $name => $konstante) {
        if (!preg_match('/^' . $konstante . '\s*=\s*\((.*?)^\)/ms', $t, $m)) {
            return null;
        }
        preg_match_all('/"([a-z0-9_]+)"/', $m[1], $x);
        $aus[$name] = $x[1];
    }
    return $aus;
}

/* ==================================================================
 * Loxone-Vorlagen
 *
 * Nachbau der Bausteine aus LoxBerry::LoxoneTemplateBuilder; das Modul gibt es
 * nur in Perl. Attributreihenfolge, CRLF als Zeilenende und der Tabulator vor
 * den Kindelementen entsprechen dem Original. Wortgleich uebernommen aus
 * LoxBerry-Plugin-APC-UPS-1.0.0 (ap_xml_virtual_in_http) - nicht neu
 * geschrieben, weil die Fassung dort geprueft ist.
 * ================================================================== */

function vw_x($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Ein virtueller HTTP-Eingang.
 *
 * Stand des Hausstandards vom 25.08.2026, gemessen gegen die Ausfuhren aus der
 * laufenden Anlage und gegen XML_Vorlagen_0.9.10. Bis 0.9.9 fehlten dem
 * Nachbau drei Dinge, die 35 Plugin-Ordner im Bestand fuehren:
 *
 *   HintText="" am Wurzelelement
 *   <Info templateType="2" minVersion="17010727"/> als ERSTES Kindelement
 *   Unit="<v.1> <Einheit>" und HintText="" je Eintrag
 *
 * Ein Verweis auf eine Vorlage altert mit, ohne dass man es der eigenen Datei
 * ansieht. Die billigste Pruefung ist ein Zaehlen im Bestand.
 *
 * Je Eintrag erwartet: title, comment, check, unit, analog, min, max.
 */
function vw_xml_virtual_in_http($kopf, $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualInHttp ';
    $o .= 'HintText="" ';
    $o .= 'Title="' . vw_x($kopf['title']) . '" ';
    $o .= 'Comment="' . vw_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . vw_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'PollingTime="' . vw_x(isset($kopf['polling']) ? $kopf['polling'] : '60') . '"';
    $o .= '>' . $crlf;
    $o .= "\t" . '<Info templateType="2" minVersion="17010727"/>' . $crlf;
    foreach ($cmds as $c) {
        $einheit = isset($c['unit']) ? trim((string) $c['unit']) : '';
        $min = isset($c['min']) ? (int) $c['min'] : -2147483647;
        $max = isset($c['max']) ? (int) $c['max'] : 2147483647;
        $analog = (!isset($c['analog']) || $c['analog']) ? 'true' : 'false';
        $o .= "\t" . '<VirtualInHttpCmd ';
        $o .= 'Title="' . vw_x($c['title']) . '" ';
        $o .= 'Comment="' . vw_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'Check="' . vw_x(isset($c['check']) ? $c['check'] : ' ') . '" ';
        $o .= 'Signed="' . ($min < 0 ? 'true' : 'false') . '" ';
        $o .= 'Analog="' . $analog . '" ';
        $o .= 'SourceValLow="0" ';
        $o .= 'DestValLow="0" ';
        $o .= 'SourceValHigh="1" ';
        $o .= 'DestValHigh="1" ';
        $o .= 'DefVal="0" ';
        $o .= 'MinVal="' . $min . '" ';
        $o .= 'MaxVal="' . $max . '" ';
        $o .= 'Unit="' . vw_x('<v.1>' . ($einheit !== '' ? ' ' . $einheit : '')) . '" ';
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualInHttp>' . $crlf;
    return $o;
}

/**
 * Ein virtueller Ausgang - der Weg, auf dem Loxone SCHALTET.
 *
 * Bis 0.9.9 gab es ihn nicht: die elf schaltenden Adressen standen nur als
 * Tabelle zum Abschreiben in der Oberflaeche. 30 Plugins im Bestand erzeugen
 * die Datei; gezaehlt am 27.08.2026.
 *
 * Zwei Dinge, die man leicht falsch macht:
 *   - Der Titel eines Ausgangs darf kein '=' tragen. Aus '&lp=1' wurde durch
 *     blosses Ersetzen von '&' einmal der Name 'EVCC_MODUS_LP=1'.
 *   - CmdOffMethod und Repeat/RepeatRate gehoeren dazu, auch wenn es keinen
 *     Ausbefehl gibt - dann steht CmdOff leer.
 *
 * Je Eintrag erwartet: title, comment, on, off (leer erlaubt), analog.
 */
function vw_xml_virtual_out($kopf, $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualOut ';
    $o .= 'HintText="" ';
    $o .= 'Title="' . vw_x($kopf['title']) . '" ';
    $o .= 'Comment="' . vw_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . vw_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'CmdInit="" ';
    $o .= 'CloseAfterSend="false" ';
    $o .= 'CmdSep=""';
    $o .= '>' . $crlf;
    $o .= "\t" . '<Info templateType="3" minVersion="17010727"/>' . $crlf;
    foreach ($cmds as $c) {
        $o .= "\t" . '<VirtualOutCmd ';
        $o .= 'Title="' . vw_x(str_replace('=', ' ', (string) $c['title'])) . '" ';
        $o .= 'Comment="' . vw_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'CmdOnMethod="GET" ';
        $o .= 'CmdOn="' . vw_x(isset($c['on']) ? $c['on'] : '') . '" ';
        $o .= 'CmdOffMethod="GET" ';
        $o .= 'CmdOff="' . vw_x(isset($c['off']) ? $c['off'] : '') . '" ';
        $o .= 'Analog="' . (!empty($c['analog']) ? 'true' : 'false') . '" ';
        $o .= 'Repeat="0" ';
        $o .= 'RepeatRate="0" ';
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualOut>' . $crlf;
    return $o;
}

/**
 * Die Werte des Status-Endpunkts.
 *
 * Reihenfolge und Namen sind zugleich die Reihenfolge der Befehlserkennungen
 * in der Loxone-Vorlage. Wer hier etwas einfuegt, aendert die Vorlage mit.
 *
 * Je Feld: array(Einheit, Sprachschluessel, analog, Kleinstwert, Groesstwert).
 * Die letzten drei stehen hier, weil die Vorlage sie braucht: ein digitaler
 * Eingang mit MinVal -2147483647 ist zwar nicht falsch, aber in Loxone Config
 * unbrauchbar beschriftet. Ein negativer Kleinstwert schaltet zugleich
 * Signed="true" - INSPTAGE wird negativ, wenn die Inspektion faellig ist,
 * und das ist eine Aussage.
 *
 * NEUE FELDER WERDEN HINTEN ANGEHAENGT. Wer eines dazwischenschiebt,
 * verschiebt in jeder bestehenden Anlage die Zuordnung der Eingaenge.
 */
function vw_status_felder()
{
    return array(
        'SOC'        => array('%',      'VW_FELD.SOC',        1, 0, 100),
        'TANK'       => array('%',      'VW_FELD.TANK',       1, 0, 100),
        'REICHW'     => array('km',     'VW_FELD.REICHW',     1, 0, 2000),
        'KM'         => array('km',     'VW_FELD.KM',         1, 0, 2000000),
        'VERR'       => array('',       'VW_FELD.VERR',       0, 0, 1),
        'TUEREN'     => array('',       'VW_FELD.TUEREN',     0, 0, 1),
        'FENSTER'    => array('',       'VW_FELD.FENSTER',    0, 0, 1),
        'LICHT'      => array('',       'VW_FELD.LICHT',      0, 0, 1),
        'HANDBR'     => array('',       'VW_FELD.HANDBR',     0, 0, 1),
        'KLIMA'      => array('',       'VW_FELD.KLIMA',      0, 0, 1),
        'ZIELTEMP'   => array('&deg;C', 'VW_FELD.ZIELTEMP',   1, 0, 40),
        'AUSSEN'     => array('&deg;C', 'VW_FELD.AUSSEN',     1, -50, 60),
        'SCHEIBE'    => array('',       'VW_FELD.SCHEIBE',    0, 0, 1),
        'ZUSTAND'    => array('',       'VW_FELD.ZUSTAND',    1, 0, 3),
        'ERREICH'    => array('',       'VW_FELD.ERREICH',    0, 0, 1),
        'ALTER'      => array('s',      'VW_FELD.ALTER',      1, 0, 2147483647),
        'OK'         => array('',       'VW_FELD.OK',         0, 0, 1),
        // ---- ab 0.9.10 ----
        'ZAEHLER'    => array('',       'VW_FELD.ZAEHLER',    1, -1, 999),
        'FEHLFOLGE'  => array('',       'VW_FELD.FEHLFOLGE',  1, 0, 100000),
        'ZUHAUSE'    => array('',       'VW_FELD.ZUHAUSE',    0, 0, 1),
        'ENTFERNUNG' => array('m',      'VW_FELD.ENTFERNUNG', 1, 0, 40000000),
        'STANDZEIT'  => array('min',    'VW_FELD.STANDZEIT',  1, 0, 2147483647),
        'SITZHEIZ'   => array('',       'VW_FELD.SITZHEIZ',   0, 0, 1),
        'KLIMAENTR'  => array('',       'VW_FELD.KLIMAENTR',  0, 0, 1),
        'BATTTEMP'   => array('&deg;C', 'VW_FELD.BATTTEMP',   1, -50, 90),
        'VERBRAUCH'  => array('kWh/100km', 'VW_FELD.VERBRAUCH', 1, 0, 200),
        'REICHWWLTP' => array('km',     'VW_FELD.REICHWWLTP', 1, 0, 2000),
        'TUERENZAHL' => array('',       'VW_FELD.TUERENZAHL', 1, 0, 10),
        'FENSTERZAHL'=> array('',       'VW_FELD.FENSTERZAHL', 1, 0, 10),
    );
}

/** Die Werte des Lade-Endpunkts. */
function vw_laden_felder()
{
    return array(
        'SOC'        => array('%',    'VW_LFELD.SOC',        1, 0, 100),
        'LAEDT'      => array('',     'VW_LFELD.LAEDT',      0, 0, 1),
        'LADEKW'     => array('kW',   'VW_LFELD.LADEKW',     1, 0, 400),
        'TEMPO'      => array('km/h', 'VW_LFELD.TEMPO',      1, 0, 2000),
        'LADEGR'     => array('%',    'VW_LFELD.LADEGR',     1, 0, 100),
        'LADESTROM'  => array('A',    'VW_LFELD.LADESTROM',  1, 0, 64),
        'KABEL'      => array('',     'VW_LFELD.KABEL',      0, 0, 1),
        'STECKER'    => array('',     'VW_LFELD.STECKER',    0, 0, 1),
        'REICHWBAT'  => array('km',   'VW_LFELD.REICHWBAT',  1, 0, 2000),
        'FERTIGMIN'  => array('min',  'VW_LFELD.FERTIGMIN',  1, 0, 100000),
        'OK'         => array('',     'VW_LFELD.OK',         0, 0, 1),
        // ---- ab 0.9.10 ----
        'LADEART'    => array('',     'VW_LFELD.LADEART',    1, 0, 2),
        'STECKERAUTO'=> array('',     'VW_LFELD.STECKERAUTO', 0, 0, 1),
        'LADEMAXKW'  => array('kW',   'VW_LFELD.LADEMAXKW',  1, 0, 400),
        'BATTKWH'    => array('kWh',  'VW_LFELD.BATTKWH',    1, 0, 300),
        'BATTTEMP'   => array('&deg;C', 'VW_LFELD.BATTTEMP', 1, -50, 90),
        'EMPFEHLUNG' => array('',     'VW_LFELD.EMPFEHLUNG', 1, -1, 1),
        'ALTER'      => array('s',    'VW_LFELD.ALTER',      1, 0, 2147483647),
    );
}

/** Die Werte des Wartungs-Endpunkts. */
function vw_wartung_felder()
{
    return array(
        'INSPTAGE'  => array('d',   'VW_WFELD.INSPTAGE', 1, -3650, 3650),
        'INSPKM'    => array('km',  'VW_WFELD.INSPKM',   1, -200000, 200000),
        'OELTAGE'   => array('d',   'VW_WFELD.OELTAGE',  1, -3650, 3650),
        'OELKM'     => array('km',  'VW_WFELD.OELKM',    1, -200000, 200000),
        'KM'        => array('km',  'VW_WFELD.KM',       1, 0, 2000000),
        'OK'        => array('',    'VW_WFELD.OK',       0, 0, 1),
        // ---- ab 0.9.10 ----
        'ADBLUEKM'  => array('km',  'VW_WFELD.ADBLUEKM', 1, 0, 20000),
        'OELSTAND'  => array('%',   'VW_WFELD.OELSTAND', 1, 0, 100),
        'ALTER'     => array('s',   'VW_WFELD.ALTER',    1, 0, 2147483647),
    );
}

/** Die Werte des Positions-Endpunkts. */
function vw_position_felder()
{
    return array(
        'BREITE'     => array('&deg;', 'VW_PFELD.BREITE',     1, -90, 90),
        'LAENGE'     => array('&deg;', 'VW_PFELD.LAENGE',     1, -180, 180),
        'ENTFERNUNG' => array('m',     'VW_PFELD.ENTFERNUNG', 1, 0, 40000000),
        'ZUHAUSE'    => array('',      'VW_PFELD.ZUHAUSE',    0, 0, 1),
        'HOEHE'      => array('m',     'VW_PFELD.HOEHE',      1, -500, 9000),
        'OK'         => array('',      'VW_PFELD.OK',         0, 0, 1),
        'ALTER'      => array('s',     'VW_PFELD.ALTER',      1, 0, 2147483647),
    );
}

/** Die Werte des Verbrauchs-Endpunkts (Ladebilanz und Fahrverbrauch). */
function vw_verbrauch_felder()
{
    return array(
        'VERBRAUCH'   => array('kWh/100km', 'VW_VFELD.VERBRAUCH',  1, 0, 200),
        'LETZTKWH'    => array('kWh',  'VW_VFELD.LETZTKWH',   1, 0, 300),
        'LETZTMIN'    => array('min',  'VW_VFELD.LETZTMIN',   1, 0, 100000),
        'LETZTVOR'    => array('%',    'VW_VFELD.LETZTVOR',   1, 0, 100),
        'LETZTNACH'   => array('%',    'VW_VFELD.LETZTNACH',  1, 0, 100),
        'LETZTVORSTD' => array('h',    'VW_VFELD.LETZTVORSTD', 1, 0, 100000),
        'TAGKWH'      => array('kWh',  'VW_VFELD.TAGKWH',     1, 0, 1000),
        'LADUNGEN'    => array('',     'VW_VFELD.LADUNGEN',   1, 0, 100000),
        'OK'          => array('',     'VW_VFELD.OK',         0, 0, 1),
        'ALTER'       => array('s',    'VW_VFELD.ALTER',      1, 0, 2147483647),
    );
}

/**
 * Die schaltenden Befehle - an EINER Stelle.
 *
 * Sie speist drei Verbraucher: die Positivliste des Endpunkts, die Tabelle im
 * Reiter "Einbindung in Loxone" und die erzeugte Ausgangsvorlage. Bis 0.9.9
 * standen acht von elf Befehlen in der Tabelle; 'zieltemperatur' kam in der
 * ganzen Oberflaeche nicht vor, obwohl der Endpunkt ihn annahm.
 *
 * Je Eintrag:
 *   schluessel   Sprachschluessel fuer die Bezeichnung
 *   gegen        der Ausbefehl, mit dem zusammen ein EIN/AUS-Ausgang entsteht
 *   param        zusaetzlicher Adressteil, '<v.1>'/'<v.0>' ersetzt Loxone durch den Wert mit einer
 *                bzw. keiner Nachkommastelle (seit 0.9.32; bis 0.9.31 das blanke '<v>')
 *   eingreifend  1 = braucht den zweiten Haken (bewegt oder oeffnet das Fahrzeug)
 *   spin         1 = ohne hinterlegte S-PIN nicht moeglich
 */
/** Der erste schaltbare Name - fuer Beispieladressen. */
function vw_schalter_erster()
{
    $s = array_keys(vw_schalter());
    return $s ? $s[0] : '';
}

function vw_befehle()
{
    /* Welle Bild 17 (0.9.32, Entwurf Welle 17 vw, E13 und O2):
     *   - Die analogen Befehle tragen das Format im Platzhalter: <v.1> fuer die Temperatur (der Endpunkt nimmt
     *     halbe Grad, Muster ^[0-9]{1,2}([.,][05])?$), <v.0> fuer Prozent, Ampere und die Ja/Nein-Einstellung
     *     (ganze Zahlen). Bis 0.9.31 stand dort das blanke <v>; wie Config es formatiert, ist nicht gemessen.
     *   - klima_start hat keinen Gegenbefehl mehr. Im Musterprojekt liefert eine Formel die Zieltemperatur,
     *     solange angefordert, sonst -1 (vom Endpunkt abgewiesen) - ob Config bei 0 den Aus-Befehl schickt,
     *     ist offen. Die Ausgangsvorlage legt deshalb "Klimatisierung ein" (analog, nur Ein) und
     *     "Klimatisierung aus" (klima_stop, nur Ein) als zwei Ausgaenge an. Der Endpunkt kennt beide seit
     *     jeher; ein bestehender gekoppelter Ausgang arbeitet unveraendert weiter. */
    return array(
        'klima_start'    => array('s' => 'VW_BEF.KLIMA_START',  'param' => '&temp=<v.1>', 'analog' => 1),
        'klima_stop'     => array('s' => 'VW_BEF.KLIMA_STOP'),
        'zieltemperatur' => array('s' => 'VW_BEF.ZIELTEMP',     'param' => '&temp=<v.1>',
                                  'analog' => 1),
        'laden_start'    => array('s' => 'VW_BEF.LADEN_START',  'gegen' => 'laden_stop'),
        'laden_stop'     => array('s' => 'VW_BEF.LADEN_STOP'),
        'ladegrenze'     => array('s' => 'VW_BEF.LADEGRENZE',   'param' => '&prozent=<v.0>',
                                  'analog' => 1),
        'ladestrom'      => array('s' => 'VW_BEF.LADESTROM',    'param' => '&ampere=<v.0>',
                                  'analog' => 1),
        'scheibe_ein'    => array('s' => 'VW_BEF.SCHEIBE_EIN',  'gegen' => 'scheibe_aus'),
        'scheibe_aus'    => array('s' => 'VW_BEF.SCHEIBE_AUS'),
        'wecken'         => array('s' => 'VW_BEF.WECKEN'),
        'abruf'          => array('s' => 'VW_BEF.ABRUF'),
        // ---- ab 0.9.10 ----
        'entriegeln'     => array('s' => 'VW_BEF.ENTRIEGELN',   'gegen' => 'verriegeln',
                                  'eingreifend' => 1, 'spin' => 1),
        'verriegeln'     => array('s' => 'VW_BEF.VERRIEGELN',   'eingreifend' => 1, 'spin' => 1),
        'blinken'        => array('s' => 'VW_BEF.BLINKEN',      'eingreifend' => 1),
        'hupen'          => array('s' => 'VW_BEF.HUPEN',        'eingreifend' => 1),
        /* Der Beispielname wird GERECHNET, nicht getippt: bis 0.9.11 stand
         * hier fest 'sitzheizung', und als der Name wegfiel, waere die
         * Tabelle auf einen Namen gelaufen, den der Endpunkt abweist. Die
         * vollstaendige Liste steht im Reiter Loxone darunter. */
        'einstellung'    => array('s' => 'VW_BEF.EINSTELLUNG',
                                  'param' => '&name=' . vw_schalter_erster() . '&wert=<v.0>',
                                  'analog' => 1),
    );
}

/**
 * Die Ja/Nein-Einstellungen, die 'einstellung&name=...' SETZEN kann.
 *
 * Muss zu SCHALTER in bin/vw.py passen; der Reiter Test zaehlt beide
 * gegeneinander.
 *
 * Seit 0.9.14 sind es DREI. Am Geraet gemessen (Connector 0.10.6,
 * 06.09.2026): der Connector macht zwoelf Fahrzeugattribute schreibbar, und
 * diese drei tragen zusaetzlich einen Schreibhaken. Die Sitzheizung nicht -
 * siehe vw_nur_lesend().
 */
function vw_schalter()
{
    return array(
        'klima_entriegeln' => 'VW_SCHALT.KLIMA_ENTRIEGELN',
        'stecker_auto'     => 'VW_SCHALT.STECKER_AUTO',
        'klima_ohne_netz'  => 'VW_SCHALT.KLIMA_OHNE_NETZ',
    );
}

/**
 * Namen, die es GIBT, die sich aber nicht setzen lassen - mit dem Grund.
 *
 * Muss zu NUR_LESEND in bin/vw.py passen.
 *
 * 'sitzheizung' stand bis 0.9.13 in vw_schalter() und war in 0.9.12 sogar
 * der einzige Schalter der Ausgangsvorlage. Am Geraet gemessen ist
 * 'seat_heating' im Volkswagen-Connector kein eigener Schalter, sondern ein
 * abgeleiteter Anzeigewert: er wird wahr, sobald eine der vier Sitzzonen an
 * ist (connector.py:1191-1199). Er hat weder _is_changeable noch einen
 * Schreibhaken; ein Schreibversuch wirft
 * "TypeError: You cannot set this attribute. Attribute is not mutable."
 *
 * Der Name verschwindet nicht einfach: wer die Adresse im Miniserver
 * eingetragen hat, bekaeme sonst nur "unbekannt" und suchte den Fehler bei
 * sich. Als LESENDER Wert behaelt er seine Bedeutung - Thema
 * 'fahrzeugN/sitzheizung_ein' und Feld SITZH der Statusantwort.
 */
function vw_nur_lesend()
{
    return array('sitzheizung' => 'VW_SCHALT.SITZH_NUR_LESEND');
}

/**
 * Der Suchtext eines Feldes fuer den virtuellen Eingang in Loxone.
 *
 * Das Semikolon gehoert DAZU. Ohne es nimmt Loxone die erste Fundstelle,
 * und die kann zu einem anderen Feld gehoeren, dessen Name auf diesen
 * endet. Gemessen an der Antwort des Wartungs-Endpunkts: das Muster
 * \iKM= trifft dort INSPKM=15000, nicht KM=48210. Beide Zahlen sehen aus
 * wie ein Kilometerstand - der Fehler faellt an keiner Stelle auf.
 *
 * Und es gibt diese Funktion, damit der Suchtext an EINER Stelle
 * entsteht. Vorher stand er fuenfmal woertlich da: einmal in der Vorlage
 * und viermal in der Oberflaeche. Vier Kopien einer Regel sind vier
 * Gelegenheiten, sie an einer Stelle zu vergessen.
 */
function vw_check($feld)
{
    return '\i;' . $feld . '=\i\v';
}

/** Der Rechnername fuer die erzeugten Adressen. */
function vw_host()
{
    return isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== ''
        ? preg_replace('/[^A-Za-z0-9\.\-:]/', '', (string) $_SERVER['HTTP_HOST'])
        : (gethostname() ?: 'loxberry');
}

/**
 * Der feste deutsche Titel einer Vorlage oder eines Vorlagenbefehls.
 *
 * Welle Bild 17 (0.9.32, Entwurf Welle 17 vw, E12; Sprachregel 13.10.2026, Regeln/07): Behaelter- und
 * Befehlstitel der erzeugten Vorlagen stehen fest deutsch im Code, nur die Kommentare bleiben uebersetzt. Bis
 * 0.9.31 kamen sie aus der Sprachdatei, und eine englische Oberflaeche legte "Volkswagen 1 Charging" und
 * "VW 1 Start charging / Stop charging" an - Baustein-Liste, Bild und Musterprojekt passten dann nicht mehr.
 * Die Werte sind die bisherigen deutschen Texte der Schluessel (im Bauskript gegen den Erzeuger geprueft); die
 * Schluessel selbst bleiben fuer die Oberflaeche. Bestehende Projekte behalten ihre Bausteine, Suchtexte und
 * Adressen aendern sich nicht. Ein unbekannter Schluessel faellt auf die Sprachdatei zurueck.
 */
function vw_titel_de($schluessel)
{
    $titel = array(
        'LOX.ART_STATUS' => 'Status',
        'LOX.ART_LADEN' => 'Laden',
        'LOX.ART_WARTUNG' => 'Wartung',
        'LOX.ART_POSITION' => 'Position',
        'LOX.ART_VERBRAUCH' => 'Verbrauch',
        'LOX.ART_BEFEHLE' => 'Befehle',
        'VW_BEF.KLIMA_START' => 'Klimatisierung ein',
        'VW_BEF.KLIMA_STOP' => 'Klimatisierung aus',
        'VW_BEF.ZIELTEMP' => 'Zieltemperatur setzen',
        'VW_BEF.LADEN_START' => 'Laden starten',
        'VW_BEF.LADEN_STOP' => 'Laden anhalten',
        'VW_BEF.LADEGRENZE' => 'Ladegrenze setzen',
        'VW_BEF.LADESTROM' => 'Ladestrom setzen',
        'VW_BEF.SCHEIBE_EIN' => 'Scheibenheizung ein',
        'VW_BEF.SCHEIBE_AUS' => 'Scheibenheizung aus',
        'VW_BEF.WECKEN' => 'Fahrzeug wecken',
        'VW_BEF.ABRUF' => 'Sofort abrufen',
        'VW_BEF.ENTRIEGELN' => 'Entriegeln',
        'VW_BEF.VERRIEGELN' => 'Verriegeln',
        'VW_BEF.BLINKEN' => 'Lichthupe',
        'VW_BEF.HUPEN' => 'Hupe und Lichthupe',
        'VW_SCHALT.KLIMA_ENTRIEGELN' => 'Klimatisierung beim Entriegeln',
        'VW_SCHALT.STECKER_AUTO' => 'Stecker nach dem Laden entriegeln',
        'VW_SCHALT.KLIMA_OHNE_NETZ' => 'Klimatisierung auch ohne Netzstrom',
    );
    return isset($titel[$schluessel]) ? $titel[$schluessel]
        : trim(strip_tags(html_entity_decode(vw_t($schluessel), ENT_QUOTES, 'UTF-8')));
}

/**
 * Die Feldliste zu einer Vorlagenart. Leer, wenn die Art unbekannt ist.
 *
 * Eine Stelle, an der Art und Feldliste zusammenfinden - sonst muss jede der
 * vier Erzeugungen die Zuordnung wiederholen.
 */
function vw_felder_zu_art($art)
{
    switch ($art) {
        case 'status':    return vw_status_felder();
        case 'laden':     return vw_laden_felder();
        case 'wartung':   return vw_wartung_felder();
        case 'position':  return vw_position_felder();
        case 'verbrauch': return vw_verbrauch_felder();
    }
    return array();
}

/**
 * Das Namenskuerzel einer Eingangsvorlage.
 *
 * Die STATUSVORLAGE traegt die blanken Namen (VW_1_SOC) - sie ist die, die
 * fast jeder zuerst einliest, und ihre Namen bleiben unveraendert. Jede
 * WEITERE Vorlage bekommt ihr eigenes Kuerzel (VW_1_LD_SOC).
 *
 * Der Grund, gemessen am 03.09.2026: die fuenf Vorlagen erzeugten zusammen
 * 73 Eingaenge unter nur 59 verschiedenen Namen. VW_1_OK und VW_1_ALTER
 * standen fuenfmal da, VW_1_SOC, VW_1_KM, VW_1_BATTTEMP, VW_1_ENTFERNUNG,
 * VW_1_ZUHAUSE und VW_1_VERBRAUCH je zweimal. Wer zwei Vorlagen einliest,
 * bekommt gleichnamige Befehlserkennungen, und die Baustein-Liste dieses
 * Plugins nennt Namen wie VW_1_ALTER, ohne sagen zu koennen, welcher
 * gemeint ist.
 *
 * Ein Kuerzel je Vorlage loest das ein fuer alle Mal - auch fuer Felder,
 * die erst spaeter dazukommen.
 */
function vw_vorlagenkuerzel($art)
{
    $k = array('status' => '', 'laden' => 'LD_', 'wartung' => 'WA_',
               'position' => 'PO_', 'verbrauch' => 'VB_');
    return isset($k[$art]) ? $k[$art] : '';
}

/** Die Arten, fuer die es eine Eingangsvorlage gibt. */
function vw_vorlagenarten()
{
    return array('status', 'laden', 'wartung', 'position', 'verbrauch');
}

/**
 * Vorlage fuer den Import in Loxone Config. Rueckgabe: array(name, inhalt)
 *
 * Bis 0.9.9 gab es sie nur fuer den Status-Endpunkt und nur fuer Fahrzeug 1,
 * mit einem fest verdrahteten Zyklus von 300 s. Die uebrigen drei Endpunkte
 * mussten von Hand abgetippt werden, obwohl ihre Feldlisten fertig danebenlagen.
 *
 * Der Zyklus kommt jetzt aus dem eingestellten Takt: ein Miniserver, der
 * haeufiger fragt als der Dienst abruft, bekommt nur denselben Wert noch
 * einmal - und einer, der seltener fragt, verschenkt Aktualitaet.
 */
function vw_vorlage($nummer = 1, $art = 'status')
{
    $p = vw_paths();
    $cfg = vw_config();
    $felder = vw_felder_zu_art($art);
    if (!$felder) {
        $art = 'status';
        $felder = vw_status_felder();
    }
    $host = vw_host();
    $token = vw_token();
    $kuerzel = vw_vorlagenkuerzel($art);
    $cmds = array();
    foreach ($felder as $feld => $info) {
        // Der Text laeuft gleich durch vw_x() und wuerde dort ein zweites Mal
        // maskiert. Deshalb erst Auszeichnung entfernen und Entitaeten
        // aufloesen - sonst stuende in Loxone Config wortwoertlich
        // 'l&auml;dt' statt 'laedt'.
        $bedeutung = trim(strip_tags(html_entity_decode(vw_t($info[1]), ENT_QUOTES, 'UTF-8')));
        $einheit = trim(strip_tags(html_entity_decode($info[0], ENT_QUOTES, 'UTF-8')));
        $cmds[] = array(
            'title'   => 'VW_' . (int) $nummer . '_' . $kuerzel . $feld,
            'comment' => $bedeutung . ($einheit !== '' ? ' [' . $einheit . ']' : ''),
            'check'   => vw_check($feld),
            'unit'    => $einheit,
            'analog'  => isset($info[2]) ? $info[2] : 1,
            'min'     => isset($info[3]) ? $info[3] : -2147483647,
            'max'     => isset($info[4]) ? $info[4] : 2147483647,
        );
    }
    $adresse = 'http://' . $host . '/plugins/' . $p['plugin']
             . '/index.php?token=' . $token . '&aktion=' . $art . '&fahrzeug=' . (int) $nummer;
    return array(
        'volkswagen_fahrzeug' . (int) $nummer . '_' . $art . '.xml',
        vw_xml_virtual_in_http(array(
            // Welle Bild 17 (0.9.32, E12): Behaeltertitel fest deutsch, siehe vw_titel_de().
            'title'   => 'Volkswagen ' . (int) $nummer . ' ' . vw_titel_de('LOX.ART_' . strtoupper($art)),
            'address' => $adresse,
            /* Die Wartungsdaten holt der Dienst nur jeden N-ten Takt
             * (takt_wartung, ab Werk 12). Ein Miniserver, der sie im
             * Abruftakt abfragt, bekommt zwoelfmal denselben Wert - genau
             * das, was der Doc-Block oben ausschliessen will. Bis 0.9.11
             * trugen alle fuenf Vorlagen denselben Zyklus. */
            'polling' => (string) ($art === 'wartung'
                ? max(60, vw_takt_wirksam($cfg) * max(1, (int) $cfg['takt_wartung']))
                : max(60, vw_takt_wirksam($cfg))),
            'comment' => 'Erzeugt vom LoxBerry-Plugin Volkswagen ID (' . date('d.m.Y') . ')',
        ), $cmds),
    );
}

/**
 * Die Ausgangsvorlage: alle schaltenden Befehle als virtuelle Ausgaenge.
 *
 * Zusammengehoerende Befehle werden zu EINEM Ausgang: 'laden_start' bekommt
 * 'laden_stop' als Ausbefehl. Das ist die Form, die in Loxone einen Schalter
 * ergibt statt zweier Taster. Seit 0.9.32 (Welle Bild 17, O2) gehoert
 * 'klima_start' nicht mehr dazu: "Klimatisierung ein" ist analog und hat
 * keinen Ausbefehl, "Klimatisierung aus" ist ein eigener Ausgang (siehe
 * vw_befehle()). Titel fest deutsch (vw_titel_de(), E12).
 *
 * Eingreifende Befehle - Ver- und Entriegeln, Hupe, Lichthupe - kommen nur in
 * die Datei, wenn der zweite Haken gesetzt ist. Ein Ausgang, der eine gesperrte
 * Adresse anspricht, bekommt HTTP 403, und ein Virtueller Ausgang wertet die
 * Antwort nicht aus: der Anwender saehe einen Schalter, der nichts tut und
 * nichts sagt.
 */
function vw_vorlage_vo($nummer = 1)
{
    $p = vw_paths();
    $cfg = vw_config();
    $host = vw_host();
    $token = vw_token();
    $basis = '/plugins/' . $p['plugin'] . '/index.php?token=' . $token;
    $alle = vw_befehle();
    $cmds = array();
    $verbraucht = array();

    foreach ($alle as $name => $b) {
        if (isset($verbraucht[$name])) {
            continue;
        }
        if (!empty($b['eingreifend']) && empty($cfg['eingreifend_ein'])) {
            continue;
        }
        $ein = $basis . '&aktion=' . $name
             . ($name === 'abruf' ? '' : '&fahrzeug=' . (int) $nummer)
             . (isset($b['param']) ? $b['param'] : '');
        $aus = '';
        $titel = vw_titel_de($b['s']);
        if (isset($b['gegen']) && isset($alle[$b['gegen']])) {
            $g = $alle[$b['gegen']];
            if (empty($g['eingreifend']) || !empty($cfg['eingreifend_ein'])) {
                $aus = $basis . '&aktion=' . $b['gegen'] . '&fahrzeug=' . (int) $nummer
                     . (isset($g['param']) ? $g['param'] : '');
                $verbraucht[$b['gegen']] = true;
                $titel = vw_titel_de($b['s']) . ' / ' . vw_titel_de($g['s']);
            }
        }
        /* Die Ja/Nein-Einstellung ist KEIN einzelner Ausgang.
         *
         * Bis 0.9.11 stand der Name 'sitzheizung' fest im Parameter
         * (vw_befehle, 'einstellung'), und die Vorlage enthielt genau einen
         * Ausgang mit dem allgemeinen Titel "Ja/Nein-Einstellung setzen" -
         * er konnte aber nur eines der Dinge. vw_schalter() kennt drei;
         * die Oberflaeche zeigte alle vier Adressen zum Abschreiben, die
         * Vorlage nur eine. Jetzt bekommt jeder Schalter seinen eigenen
         * Ausgang mit sprechendem Titel. */
        if ($name === 'einstellung') {
            foreach (vw_schalter() as $vw_sn => $vw_ss) {
                $cmds[] = array(
                    'title'   => 'VW ' . (int) $nummer . ' ' . vw_titel_de($vw_ss),
                    'comment' => trim(strip_tags(html_entity_decode(
                                     vw_t($b['s'] . '_H'), ENT_QUOTES, 'UTF-8'))),
                    'on'      => $basis . '&aktion=einstellung&fahrzeug=' . (int) $nummer
                               . '&name=' . $vw_sn . '&wert=<v.0>',
                    'off'     => '',
                    'analog'  => true,
                );
            }
            continue;
        }
        $cmds[] = array(
            'title'   => 'VW ' . (int) $nummer . ' ' . trim(strip_tags(
                             html_entity_decode($titel, ENT_QUOTES, 'UTF-8'))),
            'comment' => trim(strip_tags(html_entity_decode(
                             vw_t($b['s'] . '_H'), ENT_QUOTES, 'UTF-8'))),
            'on'      => $ein,
            'off'     => $aus,
            'analog'  => !empty($b['analog']),
        );
    }
    return array(
        'volkswagen_fahrzeug' . (int) $nummer . '_befehle.xml',
        vw_xml_virtual_out(array(
            'title'   => 'Volkswagen ' . (int) $nummer . ' ' . vw_titel_de('LOX.ART_BEFEHLE'),
            'address' => 'http://' . $host,
            'comment' => trim(strip_tags(html_entity_decode(
                             vw_t('LOX.VO_COMMENT'), ENT_QUOTES, 'UTF-8'))),
        ), $cmds),
    );
}

/**
 * Eine Vorlage, die nur die Eingaenge fuer den MQTT-Weg anlegt.
 *
 * Die Werte kommen danach vom Gateway, nicht ueber die eingetragene Adresse -
 * deshalb ein Polling von einer Woche und ein Check aus einem Leerzeichen.
 * Bei MQTT ist der TITEL die Adresse; er muss genau dem Thema entsprechen,
 * mit '/' durch '_' ersetzt, so wie das Gateway es bildet.
 *
 * Textthemen bekommen KEINEN Eingang: ein virtueller Eingang in Loxone ist
 * eine Zahl. Wie viele ausgelassen wurden, steht im Kommentar - eine stille
 * Auslassung liest sich wie Vollstaendigkeit.
 */
function vw_vorlage_mqtt($nummer = 1)
{
    $cfg = vw_config();
    $praefix = trim((string) $cfg['mqtt_topic'], '/');
    if ($praefix === '') {
        $praefix = 'volkswagen';
    }
    $cmds = array();
    $text = 0;
    foreach (vw_mqtt_themen() as $thema => $info) {
        $voll = str_replace('fahrzeugN', 'fahrzeug' . (int) $nummer, $thema);
        if (!empty($info['text'])) {
            $text++;
            continue;
        }
        /* 0.9.44: die beiden Portal-Themen sendet der Dienst nur mit der Quelle Portal - dann, und
         * nur dann, stehen sie auch in der Vorlage (MQTT_NUR_PORTAL in bin/vw.py). */
        if (strpos($thema, 'fahrzeugN/portal_') === 0 && (!isset($cfg['quelle']) || $cfg['quelle'] !== 'portal')) {
            continue;
        }
        $bedeutung = trim(strip_tags(html_entity_decode(vw_t($info['s']), ENT_QUOTES, 'UTF-8')));
        $einheit = trim(strip_tags(html_entity_decode(
            isset($info['e']) ? $info['e'] : '', ENT_QUOTES, 'UTF-8')));
        $cmds[] = array(
            'title'   => str_replace('/', '_', $praefix . '/' . $voll),
            'comment' => $bedeutung . ($einheit !== '' ? ' [' . $einheit . ']' : ''),
            'check'   => ' ',
            'unit'    => $einheit,
            'analog'  => isset($info['a']) ? $info['a'] : 1,
            'min'     => isset($info['min']) ? $info['min'] : -2147483647,
            'max'     => isset($info['max']) ? $info['max'] : 2147483647,
        );
    }
    return array(
        'volkswagen_fahrzeug' . (int) $nummer . '_mqtt.xml',
        vw_xml_virtual_in_http(array(
            'title'   => 'Volkswagen ' . (int) $nummer . ' MQTT',
            'address' => 'http://localhost',
            'polling' => '604800',
            'comment' => trim(strip_tags(html_entity_decode(
                             sprintf(vw_t('LOX.MQTT_COMMENT'), $text), ENT_QUOTES, 'UTF-8')))
                       . ' (' . date('d.m.Y') . ')',
        ), $cmds),
    );
}

/* ==================================================================
 * Sprache (Pflicht: Deutsch und Englisch)
 *
 * Englisch ist die Rueckfallebene, nicht Deutsch: wer eine dritte Sprache
 * eingestellt hat, versteht eher Englisch. Deshalb muss language_en.ini immer
 * vollstaendig sein.
 *
 * Die Funktion setzt kein vw_paths() voraus, damit derselbe Block in jedes
 * Plugin passt. Der Pfad wird zweistufig gesucht:
 *   installiert: <home>/templates/plugins/<ordner>/lang
 *   Archiv:      <pluginwurzel>/templates/lang
 * ================================================================== */

function vw_sprache()
{
    $sprache = 'de';
    if (class_exists('LBSystem', false) && method_exists('LBSystem', 'lblanguage')) {
        $sprache = LBSystem::lblanguage();
    } elseif (getenv('LBLANG')) {
        $sprache = getenv('LBLANG');
    }
    $sprache = strtolower(substr((string) $sprache, 0, 2));
    return in_array($sprache, array('de', 'en'), true) ? $sprache : 'en';
}

/**
 * Text zu einem Schluessel 'ABSCHNITT.SCHLUESSEL'.
 *
 * Ist der Schluessel unbekannt, wird er selbst zurueckgegeben - so faellt beim
 * Durchsehen sofort auf, was fehlt, statt dass die Seite leer bleibt.
 */
function vw_t($schluessel)
{
    static $texte = null;
    if ($texte === null) {
        // Dieselbe Wurzelregel wie vw_paths(): Umgebung, dann Suche, danach
        // nichts. Der fest verdrahtete Systempfad stand hier bis
        // 0.9.23 - an genau dieser zweiten Fundstelle wurde er bei Zendure
        // 0.9.24 uebersehen (Stand-Protokolle/2026-09-18_Welle1).
        $home = vw_lbhome();
        $ordner = basename(dirname(__FILE__));
        $pfad = $home . '/templates/plugins/' . $ordner . '/lang';
        if (!is_dir($pfad)) {
            $pfad = dirname(dirname(dirname(__FILE__))) . '/templates/lang';
        }
        $texte = @parse_ini_file($pfad . '/language_' . vw_sprache() . '.ini', true, INI_SCANNER_RAW);
        if (!is_array($texte)) {
            $texte = array();
        }
        $rueck = @parse_ini_file($pfad . '/language_en.ini', true, INI_SCANNER_RAW);
        if (is_array($rueck)) {
            $texte = array_replace_recursive($rueck, $texte);
        }
        // INI_SCANNER_RAW liefert die Werte samt der Anfuehrungszeichen
        // zurueck, in die sie in der Datei stehen muessen. Die gehoeren nicht
        // in die Ausgabe.
        foreach ($texte as $ab => $paare) {
            if (!is_array($paare)) {
                continue;
            }
            foreach ($paare as $s => $w) {
                $texte[$ab][$s] = trim((string) $w, '"');
            }
        }
    }
    $teile = array_pad(explode('.', $schluessel, 2), 2, '');
    $a = $teile[0];
    $s = $teile[1];
    return isset($texte[$a][$s]) ? $texte[$a][$s] : $schluessel;
}


/* ==================================================================
 * Sprachausgabe (Nr. 36 b, Stufe 2, seit 0.9.29)
 *
 * Der Dienst bin/vw.py erkennt die Anlaesse und ruft bin/vw_ansage.php; dort
 * entsteht der Satz aus der Sprachdatei, gesprochen wird mit der gemeinsamen
 * Sprachausgabe (sprachausgabe.php). Ab Werk ist die Ausgabe aus.
 * ================================================================== */

/** Erlaubte Ausgabearten: alle des Moduls ausser 'audioserver' (die Linie gibt keinen Text an Loxone). Weitere
 *  Ausgabeziele (Tabelle, 'ziele') seit 0.9.33 mit Stamm 1.2.1 - vw_mit_zielen() unten; ohne Tabelle wie bisher. */
function vw_ansage_modi()
{
    /* Gruppe 41 (0.9.33, Sprachmodul 1.2.1, E10): aus ansage_modi() abgeleitet statt abgeschrieben -
     * damit kommen sonos4lox und (ab Modul 1.1.4) sonox dazu. Bis 0.9.32 stand hier eine feste
     * Liste, und Sonos4Lox liess sich nicht waehlen. audioserver bleibt draussen (wie bisher). */
    $m = function_exists('ansage_modi') ? ansage_modi()
        : array('aus', 'musicserver', 'ms4h', 'custom', 'alexang', 'cc4lox');
    $aus = array();
    foreach ($m as $x) {
        if ($x === 'audioserver') {
            continue;
        }
        if ($x === 'sonox' && (!defined('ANSAGE_FASSUNG') || version_compare(ANSAGE_FASSUNG, '1.1.4', '<'))) {
            continue;
        }
        $aus[] = $x;
    }
    return $aus;
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1): bietet diese Linie die Tabelle der weiteren Ausgabeziele an? Nur, wenn die
 *  geladene Abschrift sie kann - laden zwei Abschriften im selben Prozess, gilt die zuerst geladene. */
function vw_mit_zielen() {
    return version_compare(ANSAGE_FASSUNG, '1.2.0', '>=') && function_exists('ansage_ziele_html')
        && function_exists('ansage_ziele_pruefen') && function_exists('ansage_testknoepfe_html');
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1), X-2 mit flachen Schluesseln (name.N): die Felder der Tabelle heissen im
 *  Formular name[N] (N = 2..6, ansage_ziel_feldnamen()). vw_ziele_x2_name() macht daraus name.N (Beanstandung und
 *  Markierung), vw_ziele_x2_post() aus den gesammelten Eingaben wieder das POST der Tabelle (ziele_post). */
function vw_ziele_x2_name($n) {
    return is_string($n) ? (string) preg_replace('/^(tts_ziel_[a-z]+)\[([2-9])\]\z/', '$1.$2', $n) : $n;
}
function vw_ziele_x2_post(array $werte) {
    $p = array();
    foreach ($werte as $k => $v) {
        if (is_string($v) && preg_match('/^(tts_ziel_[a-z]+)\.([2-9])\z/', (string) $k, $m)) { $p[$m[1]][(int) $m[2]] = $v; }
    }
    return isset($p['tts_ziel_art']) ? $p : null;
}

/** Welle Mehrfach-Ziele (0.9.33): die Felder der Tabelle in der Einmalmeldung (X-2), flach name.N fuer N = 2..6 -
 *  nur, wenn die geladene Abschrift die Tabelle kann. */
function vw_ziele_x2_felder()
{
    $f = array();
    if (vw_mit_zielen()) {
        for ($i = 2; $i <= 6; $i++) {
            foreach (array('tts_ziel_art', 'tts_ziel_wo', 'tts_ziel_laut', 'tts_ziel_sprache', 'tts_ziel_ein',
                           'tts_ziel_loeschen') as $n) {
                $f[] = $n . '.' . $i;
            }
        }
    }
    return $f;
}

/** Welle Mehrfach-Ziele (0.9.33): das gemeinsame Stueck e2 protokolliert die Testansage ueber vw_log() - eine Zeile
 *  der Oberflaeche (vw_log_zeile(), Kurzform ohne Text und Token). */
/** Eine Zeile der Sprachansagen: vw_log_zeile() schreibt alles als WARNING, eine gesprochene Ansage ist keine Warnung. */
function vw_ansage_protokoll($text)
{
    $p = vw_paths();
    if ($p['logdir'] !== '' && is_dir($p['logdir'])) {
        @file_put_contents($p['log'], '[' . date('Y-m-d H:i:s') . '] INFO ' . str_replace(array(chr(13), chr(10)), ' ', (string) $text) . chr(10), FILE_APPEND);
    }
}

function vw_log($text)
{
    vw_log_zeile($text);
}

/** Optionen fuer Formular-Baustein und Formular-Lesen. */
function vw_ansage_opt()
{
    return array('modi' => vw_ansage_modi());
}

/**
 * Die Anlaesse: Name => array(Konfigschluessel, Beschriftung, Satz). Dieselbe
 * Liste wie ANSAGE_ANLAESSE in bin/vw.py; die Bruecke nimmt nur diese Namen an.
 */
function vw_ansage_anlaesse()
{
    return array(
        'laden_fertig'  => array('ansage_laden_fertig', 'EINST.L_ANSAGE_LADEN_FERTIG', 'VW_ANSAGE.S_LADEN_FERTIG'),
        'laden_abbruch' => array('ansage_laden_abbruch', 'EINST.L_ANSAGE_LADEN_ABBRUCH', 'VW_ANSAGE.S_LADEN_ABBRUCH'),
        'offen'         => array('ansage_offen', 'EINST.L_ANSAGE_OFFEN', 'VW_ANSAGE.S_OFFEN'),
        'licht'         => array('ansage_licht', 'EINST.L_ANSAGE_LICHT', 'VW_ANSAGE.S_LICHT'),
        'klima'         => array('ansage_klima', 'EINST.L_ANSAGE_KLIMA', 'VW_ANSAGE.S_KLIMA'),
        'ausfall'       => array('ansage_ausfall', 'EINST.L_ANSAGE_AUSFALL', 'VW_ANSAGE.S_AUSFALL'),
        'kabel_vergessen' => array('ansage_kabel_vergessen', 'EINST.L_ANSAGE_KABEL', 'VW_ANSAGE.S_KABEL'),
    );
}

/** Die Schluessel, die mit 0.9.29 dazukamen - eine aeltere Sicherung kennt sie nicht. */
function vw_ansage_neue_schluessel()
{
    $s = array('tts', 'ansage_regeln', 'ansage_token_herkunft');
    foreach (vw_ansage_anlaesse() as $a) {
        $s[] = $a[0];
    }
    return $s;
}

/** Der Block tts, vervollstaendigt (ab Werk 'aus'). $erzeugen = false schreibt nichts (Bruecke). */
function vw_tts($erzeugen = true)
{
    $c = vw_config($erzeugen);
    list($t) = ansage_vervollstaendigen(isset($c['tts']) && is_array($c['tts']) ? $c['tts'] : array(), 'aus');
    return $t;
}

/** Der Kontext des Moduls: Webport, Kopfzeile, Ordner fuer <art>_letzte.json, Texte. */
/** Der Block tts aus einer schon gelesenen Konfiguration (Stamm 1.3.2): Ein gespeicherter bleibt, auch 'aus'; ein nie gespeicherter kommt aus den Vorgaben, also ab Werk an. */
function vw_tts_von($cfg)
{
    list($t) = ansage_vervollstaendigen(isset($cfg['tts']) && is_array($cfg['tts']) ? $cfg['tts'] : ansage_werk_block(), 'aus');
    return $t;
}

/* ---------------- Sprachansagen: Regeln aus dem Stamm (0.9.35, Welle S2, Stamm sprachausgabe.php 1.3.2) ----------------
 *
 * Nachtruhe, Sperre und Schalter "Ansagen aus" stehen im Stamm. Ab Werk EIN: ansage_werk_block() in den Vorgaben, also nur fuer einen
 * nie gespeicherten Block; ein gespeicherter bleibt, auch 'aus'. Ein Minutenlauf und ein Dienst sprechen nie selbst: Sie legen den Anlass
 * in <Daten>/ansage_warte.json, ein abgekoppelter Sender (php -r, eigene Sperre) spricht und wartet auf die Lautsprecher.
 */

/** So alt darf ein wartender Anlass werden (nach einem Update oder Hang wird nichts Aufgestautes angesagt). */
if (!defined('VW_ANSAGE_HOECHSTALTER')) { define('VW_ANSAGE_HOECHSTALTER', 600); }

/** Die Regeln: gespeichert und gueltig, sonst aus einer alten Einstellung dieser Linie, sonst die Vorgabe (mit Nachtruhe). */
function vw_ansage_regeln($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $g = '';
    if (isset($cfg['ansage_regeln'])) {
        $r = ansage_regeln_wert($cfg['ansage_regeln'], $g);
        return $r === null ? ansage_regeln_vorgaben() : $r;
    }
    $r = ansage_regeln_vorgaben();
    $p = ansage_regeln_wert($r, $g);
    return $p === null ? ansage_regeln_vorgaben() : $p;
}

/** Die Warteliste unter einer Dateisperre aendern: $fn(Liste) -> array(neue Liste, Ergebnis). */
function vw_ansage_warte($fn)
{
    $d = vw_paths()['datadir'];
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $f = $d . '/ansage_warte.json';
    $h = @fopen($f, 'c+');
    if ($h === false) { return null; }
    if (!flock($h, LOCK_EX)) { fclose($h); return null; }
    $alt = json_decode((string) stream_get_contents($h), true);
    list($neu, $erg) = call_user_func($fn, is_array($alt) ? $alt : array());
    rewind($h);
    ftruncate($h, 0);
    fwrite($h, (string) json_encode($neu));
    fflush($h);
    flock($h, LOCK_UN);
    fclose($h);
    @chmod($f, 0600);
    return $erg;
}

/**
 * Anlaesse hinlegen und den Sender starten; wartet auf nichts. $l: Eintraege fuer ansage_regel_sprechen() (schluessel, text, dringend,
 * sperre_min, nur_nach). Die Schale schliesst vor dem exec jede Deskriptor-Nummer ueber 2, sonst erbte der Sender die Sperren des Rufers.
 */
function vw_ansage_legen(array $l, $jetzt = null)
{
    if (!$l) { return 'nichts'; }
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    vw_ansage_warte(function ($alt) use ($l, $jetzt) {
        foreach ($l as $e) { $alt[] = $e + array('zeit' => $jetzt); }
        return array(array_slice($alt, -50), null);
    });
    $php = (defined('PHP_BINARY') && PHP_BINARY !== '' && is_executable(PHP_BINARY) && stripos(basename(PHP_BINARY), 'php') === 0 && stripos(basename(PHP_BINARY), 'fpm') === false) ? PHP_BINARY : 'php';
    $befehl = 'for f in /proc/$$/fd/*; do n=${f##*/}; [ "$n" -gt 2 ] 2>/dev/null && eval "exec $n>&-"; done; '
            . 'exec ' . escapeshellarg($php) . ' -r ' . escapeshellarg('chdir(dirname($argv[1])); $_SERVER["SCRIPT_FILENAME"] = $_SERVER["PHP_SELF"] = $argv[1]; require $argv[1]; vw_ansage_senden();') . ' -- ' . escapeshellarg(__FILE__);
    $aus = array();
    $rc = 1;
    @exec('bash -c ' . escapeshellarg($befehl) . ' </dev/null >/dev/null 2>&1 &', $aus, $rc);
    return $rc === 0 ? 'gestartet' : 'kein_start';
}

/** Das Sprechtoken aus Alexa-NG und Chromecast4lox uebernehmen (Stamm 1.3.1). Schreibt NUR bei einer Aenderung, nennt nie das Token. */
function vw_ansage_token_pflegen($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    list($neu, $her2, $g) = ansage_token_abgleich(vw_tts_von($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), vw_ansage_k());
    if (!$g) { return false; }
    $cfg = vw_config(false);
    $cfg['tts'] = $neu;
    $cfg['ansage_token_herkunft'] = $her2;
    if (!vw_config_speichern($cfg)) { return false; }
    vw_ansage_protokoll('Ansage: Sprechtoken uebernommen (' . implode(', ', $g) . ').');
    return true;
}

/** Der Block fuer Testansage und Pruefzeile: uebernommene Token aufgeloest. Nur im Speicher. */
function vw_ansage_vor_ort($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    return ansage_tafel_einreihen(ansage_token_fuer_lauf(vw_tts_von($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), vw_ansage_k()), vw_ansage_regeln($cfg), vw_ansage_k(), true);     // Stamm 1.4.0: die Tafel, wenn sie bereitsteht
}

/** Der Block fuer die Pruefzeile: nur die eingerichteten Ziele; ist keines eingerichtet, sagt die Zeile "aus" statt eines Kreuzes. */
function vw_ansage_pruefblock($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $t = vw_tts_von($cfg);
    if ($t['mode'] === 'aus') { return $t; }
    list($b) = ansage_ziele_bereit(vw_ansage_vor_ort($cfg), vw_ansage_k());
    if ($b === null) { $t['mode'] = 'aus'; return $t; }
    return $b;
}

/** Die Lage im Reiter Test: Ziele, Nachtruhe, Schalter. Nur im geoeffneten Reiter (der Schalter fragt den Broker). */
function vw_ansage_lage_html($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $k = vw_ansage_k();
    $o = array();
    foreach (ansage_regel_lage(vw_tts_von($cfg), vw_ansage_regeln($cfg), $k, true) as $z) {
        $o[] = '<div class="sm-hilfe">' . htmlspecialchars((string) $z[1], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    return implode("\n", $o) . "\n";
}

/** Die Felder der Regeln fuer die Einmalmeldung (X-2). */
function vw_ansage_regel_felder(array $anlaesse = array())
{
    return ansage_regeln_x2_felder($anlaesse);
}

/**
 * Im Vorgang sprechen, wo der Rufer das Ergebnis braucht (Antwort an Loxone, Befehl): Regeln aus dem Stamm mit "dringend, ohne Sperre" - es zaehlt nur der Schalter.
 * Schalter gesetzt: stand -1, Kennung SCHALTER. Nichts bereit oder Original-Audioserver: wie bisher ansage_sprechen(), damit die Antwort sagt, was fehlt.
 */
function vw_ansage_direkt($text, array $e = array(), $tts = null)
{
    $conf = vw_config(false);
    $k = vw_ansage_k();
    $t = $tts === null ? vw_tts_von($conf) : $tts;
    $a = ansage_regel_sprechen(array($e + array('schluessel' => 'direkt', 'text' => (string) $text, 'dringend' => true, 'sperre_min' => 0)), $t, vw_ansage_regeln($conf), $k);
    if ($a['r'] !== null) { return $a['r']; }
    if ($a['regel'] === 'SCHALTER') {
        return array('stand' => -1, 'kennung' => 'SCHALTER', 'art' => isset($t['mode']) ? (string) $t['mode'] : '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    }
    return ansage_sprechen((string) $text, $t, $k);
}

/**
 * Der Sender: eigene Sperre, nimmt die Warteliste und spricht nach den Regeln. "aus" und "kein Ziel eingerichtet" hinterlassen keine Zeile;
 * ein gescheitertes Ziel genau eine je Aenderung (ab Werk EIN darf kein Protokoll vollaufen). Text und Token stehen nie im Protokoll.
 */
function vw_ansage_senden($jetzt = null)
{
    $d = vw_paths()['datadir'];
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $fh = @fopen($d . '/ansage_senden.lock', 'c');
    if ($fh === false || !flock($fh, LOCK_EX | LOCK_NB)) { return 'laeuft'; }
    $erg = 'nichts';
    $l = vw_ansage_warte(function ($alt) { return array(array(), $alt); });
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    $frisch = array();
    foreach (is_array($l) ? $l : array() as $e) {
        if (is_array($e) && isset($e['zeit']) && $jetzt - (int) $e['zeit'] <= VW_ANSAGE_HOECHSTALTER) { $frisch[] = $e; }
    }
    if ($frisch) {
        $conf = vw_config(false);
        vw_ansage_token_pflegen($conf);
        $conf = vw_config(false);
        $a = ansage_regel_sprechen($frisch, vw_tts_von($conf), vw_ansage_regeln($conf), vw_ansage_k());
        $erg = $a['regel'] !== '' ? $a['regel'] : 'gesprochen';
        if ($a['r'] !== null) {
            $merk = $d . '/ansage_lage.txt';
            $lage = $a['r']['stand'] === 1 ? 'gesprochen' : ansage_kurz($a['r']);
            if ($a['r']['stand'] === 1 || (string) @file_get_contents($merk) !== $lage) { vw_ansage_protokoll('Ansage: ' . ansage_regel_kurz($a)); }
            @file_put_contents($merk, $lage);
        } elseif ($a['regel'] !== 'AUS' && $a['regel'] !== 'KEIN_ZIEL') {
            vw_ansage_protokoll('Ansage entfaellt: ' . ansage_regel_kurz($a));
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $erg;
}

/** Der Kontext des Moduls. */
function vw_ansage_k()
{
    $p = vw_paths();
    return array(
        'werk' => ansage_werk_modus(),
        'port'   => ansage_webport(($p['home'] !== '' ? $p['home'] : dirname(dirname(__DIR__)))
                                   . '/config/system/general.json'),
        'kopf'   => array('User-Agent: LoxBerry VolkswagenID'),
        'ordner' => @is_dir($p['datadir']) ? $p['datadir'] : '',
        't'      => function ($s) { return vw_t($s); },
        /* Gruppe 41 (B7): Sprechfrist 20 s - der Dienst bricht die Bruecke nach ANSAGE_FRIST_S = 25 s ab;
         * 5 s bleiben fuer den PHP-Start. Modul 1.2.1 wendet sie in jedem Weg an (ansage_frist()). */
        'frist'  => 20,
        /* K_TTS_EINTRAG: den Satz bringt das Modul seit 1.1.2 selbst mit; die Umlenkung auf
         * EINST.SICH_TTS_EINTRAG ist seit 0.9.31 gestrichen (X-10). Ab Werk aus - kein 'werk'. */
    );
}

/**
 * Der Satz zu einem Anlass, aus der Sprachdatei. $name ist der Fahrzeugname
 * aus dem Konto; fehlt er, heisst es "Fahrzeug <nr>". Ladestand und
 * Ladegrenze nur, wenn sie bekannt sind.
 */
function vw_ansage_satz($anlass, $nr, $name, $soc = null, $grenze = null)
{
    $a = vw_ansage_anlaesse();
    if (!isset($a[$anlass])) {
        return '';
    }
    $wer = ($name !== '') ? $name : sprintf(vw_t('VW_ANSAGE.FAHRZEUG_NR'), (int) $nr);
    if ($anlass === 'ausfall') {
        return vw_t('VW_ANSAGE.S_AUSFALL');
    }
    if ($anlass === 'kabel_vergessen') {
        return sprintf(vw_t('VW_ANSAGE.S_KABEL'), $wer, (int) $soc);
    }
    if ($anlass === 'laden_fertig') {
        $s = sprintf(vw_t('VW_ANSAGE.S_LADEN_FERTIG'), $wer);
        return $soc === null ? $s : $s . ' ' . sprintf(vw_t('VW_ANSAGE.S_LADESTAND'), (int) $soc);
    }
    if ($anlass === 'laden_abbruch') {
        if ($soc === null || $grenze === null) {
            return sprintf(vw_t('VW_ANSAGE.S_LADEN_STOERUNG'), $wer);
        }
        return sprintf(vw_t('VW_ANSAGE.S_LADEN_ABBRUCH'), $wer, (int) $soc, (int) $grenze);
    }
    return sprintf(vw_t($a[$anlass][2]), $wer);
}

/**
 * 0.9.45: Die Beschreibung dieser Linie fuer das gemeinsame Sicherungsmodul
 * (Abschrift von Werkzeuge/gemeinsam/sicherung.php, Auftrag des Hausherrn
 * 12.11.2026). Bis 0.9.44 las vw_sicherung_lesen() die Datei selbst; ein
 * unbekannter Schluessel oben, im Block tts, in ansage_regeln oder im Teil
 * zugang wies dort die GANZE Datei ab, und eine Datei mit fremdem oder ohne
 * Kennzeichen wurde angenommen, solange ihre Schluessel passten (gemessen
 * 12.11.2026 mit Werkzeuge/sicherung_pruefstand.py an 0.9.44, Klasse A).
 *
 * Die Regeln des Moduls (Entscheidungen des Hausherrn 12.11.2026):
 *   - Kennzeichen _plugin = 'LoxBerry-Plugin-VolkswagenID' (Name des
 *     Repositorys; bis 0.9.44 schrieb diese Linie keines). Eine Sicherung von
 *     0.9.10 bis 0.9.44 erkennt vw_sicherung_alt_erkennen() an ihrem Kopf
 *     _hinweis.
 *   - Unbekannte Schluessel oben, in tts, ansage_regeln und im Teil zugang
 *     werden verworfen und mit Namen gemeldet; die Datei wird zurueckgespielt.
 *   - Ein leerer Wert ueberschreibt keinen bestehenden (bis 0.9.44 nur beim
 *     Aktionstoken und bei den Zugangsdaten).
 * Wie bisher: jeder Wert durch vw_wert_pruefen() (dieselbe Positivliste
 * vw_regeln() wie Formular und Endpunkt; das Tokenmuster bleibt weit
 * {0,64}, leer heisst "kein Token gesichert"), tts durch ansage_wert_pruefen()
 * (eine Datei mit Sprechtoken wird abgewiesen), ansage_regeln durch
 * ansage_regeln_wert(), temp_min <= temp_max; die Schluessel seit 0.9.29 und
 * 0.9.33/0.9.35/0.9.44 duerfen fehlen und behalten den Wert dieser Anlage,
 * alle uebrigen muessen da sein; eine halb gueltige Datei aendert nichts. Der
 * Vermerk ansage_token_herkunft kommt nie aus einer Datei.
 */
function vw_sicherung_beschreibung()
{
    $p = vw_paths();
    $tts_s = array_merge(array_keys(ansage_vorgaben()), ansage_geheim());
    if (vw_mit_zielen()) { $tts_s[] = 'ziele'; }
    $tts_knoten = vw_mit_zielen() ? array('ziele' => sicherung_liste(array('art', 'wo', 'laut', 'sprache', 'ein'))) : array();
    $schluessel = array(
        'tts' => sicherung_block($tts_s, $tts_knoten) + array(
            'sichern' => 'ansage_sicherung_bereinigen',
            'pruefen' => function ($w, $k = '', $neu = null, $roh = null) {
                /* Nr. 36 b (seit 0.9.29): eine Sicherung dieses Plugins traegt nie ein Sprechtoken - traegt die
                 * Datei eines (auch als Liste, Zahl oder null), stammt sie nicht aus "Einstellungen sichern" und
                 * wird abgewiesen; die geltenden Sprechtoken bleiben. Gemessen am Block der DATEI, denn Regel 3
                 * setzt ein leeres Feld vorher auf den geltenden Wert. */
                $tm = ansage_sicherung_mangel($roh);
                if ($tm) {
                    return sprintf(vw_t('EINST.SICH_TTS_TOKEN'), htmlspecialchars(implode(', ', $tm), ENT_QUOTES, 'UTF-8'));
                }
                $g = '';
                if (ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, vw_ansage_modi()) === null) {
                    return sprintf(vw_t('EINST.SICH_TTS'),
                        htmlspecialchars(ansage_kennung_text($g, vw_ansage_k()), ENT_QUOTES, 'UTF-8'));
                }
                return '';
            },
            'wandeln' => function ($w) {
                $g = '';
                return ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, vw_ansage_modi());
            }),
        /* S2: ungueltig = abgewiesen, gueltig = in der Form von ansage_regeln_wert() uebernommen. */
        'ansage_regeln' => sicherung_block(array_keys(ansage_regeln_vorgaben())) + array(
            'pruefen' => function ($w) { $g = ''; return ansage_regeln_wert($w, $g) === null ? vw_t('EINST.SICH_REGELN') : ''; },
            'wandeln' => function ($w) { $g = ''; return ansage_regeln_wert($w, $g); }),
        'schaubild' => schaubild_sicherung_knoten(array('t' => 'vw_t')),
        /* O6 (Durchgang 02.10.2026) und 0.9.44: die Zugangsdaten samt Anmeldung am Portal. */
        'zugang' => sicherung_block(array('email', 'passwort', 'spin', 'portal_email', 'portal_passwort')),
    );
    /* Nr. 36 b und Gruppe 41: eine Sicherung von 0.9.28 bzw. 0.9.32 (0.9.34, 0.9.43) oder frueher kennt diese
     * Schluessel nicht; sie behalten den Wert dieser Anlage, und die Meldung nennt sie. */
    foreach (array_merge(vw_ansage_neue_schluessel(), vw_neue_schluessel_0933()) as $s) {
        if (!isset($schluessel[$s])) { $schluessel[$s] = array(); }
        $schluessel[$s]['fehlt'] = 'behalten';
    }
    /* Gespeichert wird der Wert, den vw_wert_pruefen() bereinigt (Zahl statt Zeichenkette). Leerraum am Rand
     * wird seit 0.9.53 abgewiesen, nicht mehr weggenommen (bis 0.9.52 still abgeschnitten). */
    foreach (array_keys(vw_regeln()) as $s) {
        if (!isset($schluessel[$s])) { $schluessel[$s] = array(); }
        $schluessel[$s]['wandeln'] = function ($w) use ($s) {
            $e = vw_wert_pruefen($s, $w);
            return $e[0] ? $e[1] : $w;
        };
    }
    return array(
        'kennzeichen' => 'LoxBerry-Plugin-VolkswagenID',
        /* Der Kopftext wie bis 0.9.44 (vw_sicherung_alt_erkennen() erkennt aeltere Sicherungen an seinem Anfang). */
        'hinweis' => 'Einstellungen des LoxBerry-Plugins Volkswagen ID. '
                   . 'Enthaelt das Aktionstoken und die Zugangsdaten des Volkswagen-Kontos '
                   . 'dieser Anlage - wie ein Passwort behandeln. Die Sprechtoken der '
                   . 'Sprachausgabe sind nie enthalten.',
        'fassung' => 'vw_fassung',
        'home' => (string) $p['home'], 'ordner' => (string) $p['plugin'],
        'plugin_cfg' => dirname(dirname(__DIR__)) . '/plugin.cfg',
        'vorgaben' => vw_vorgaben(),
        'schluessel' => $schluessel,
        'nie_aus_datei' => array('ansage_token_herkunft'),
        'teile' => array('zugang' => 'vw_sicherung_zugang_lesen'),
        'teile_jetzt' => array('zugang' => 'vw_sicherung_zugang_jetzt'),
        'pruefen' => function ($k, $w) {
            $e = vw_wert_pruefen($k, $w);
            /* 0.9.54: kein Praefix auf einem gemeinsamen Bereich unter haus/ (Regeln/07) - wie im Formular. */
            if ($e[0] && $k === 'mqtt_topic' && is_string($w) && hb_bereich(trim($w)) !== '') {
                return sprintf(vw_t('SICHERUNG.K_WERT'), htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8')) . ' '
                    . htmlspecialchars(sprintf(vw_t('HAUSBEREICH.SICH_W'), hb_bereich(trim($w))), ENT_QUOTES, 'UTF-8');
            }
            /* Nur der Name, nie der Wert (bis 0.9.44 stand der Wert in der Meldung, beim Aktionstoken also das
             * Token selbst). */
            return $e[0] ? '' : sprintf(vw_t('SICHERUNG.K_WERT'), htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8'));
        },
        'quer' => function ($neu) {
            if (isset($neu['temp_min'], $neu['temp_max']) && (int) $neu['temp_min'] > (int) $neu['temp_max']) {
                return array(array('temp_min', vw_t('EINST.FEHLER_TEMP_TAUSCH')));
            }
            return array();
        },
        'uebersetzer' => 'vw_sicherung_alt_erkennen',
        /* Modul 1.2.9 (Bauform des Hausherrn 15.11.2026): die geltende Konfiguration samt der Schluessel aus der Datei,
         * die diese Fassung nicht kennt - oben und im Block tts. vw_config() sortiert sie aus; das Modul sah sie nie, und
         * sie fielen beim Zurueckspielen still weg. Jetzt fallen sie weiter weg und werden mit Namen genannt. */
        'jetzt' => function () use ($p, $tts_s) {
            $c = vw_config();
            $d = is_file($p['config']) ? json_decode((string) @file_get_contents($p['config']), true) : null;
            if (!is_array($d)) { return $c; }
            if (isset($c['tts'], $d['tts']) && is_array($c['tts']) && is_array($d['tts'])) {
                $c['tts'] += array_diff_key($d['tts'], array_flip($tts_s));
            }
            return $c + $d;
        },
        't' => 'vw_t',
        'e' => 'vw_e',
    );
}

/**
 * 0.9.45: Eine Sicherung dieser Linie aus der Zeit vor dem Kennzeichen _plugin
 * (0.9.10 bis 0.9.44) traegt den lesbaren Kopf _hinweis, den nur der
 * Sichern-Knopf dieser Linie schreibt, fest im Code und in jeder Sprache
 * gleich. Gemessen 12.11.2026 an allen 35 Fassungen 0.9.10 bis 0.9.44 (Ordner
 * und Archive): drei Fassungen des Textes, alle mit demselben Anfang
 * "Einstellungen des LoxBerry-Plugins Volkswagen ID. Enthaelt das
 * Aktionstoken" (0.9.10-0.9.25, 0.9.26-0.9.28, 0.9.29-0.9.44). Daran wird sie
 * erkannt; _stand allein ist kein Merkmal. Rueckgabe: die Daten oder null.
 */
function vw_sicherung_alt_erkennen($d)
{
    return (is_array($d) && isset($d['_hinweis']) && is_string($d['_hinweis'])
            && strpos($d['_hinweis'], 'Einstellungen des LoxBerry-Plugins Volkswagen ID. Enthaelt das Aktionstoken') === 0)
        ? $d : null;
}

/** 0.9.45: Die Zugangsdaten, ungekuerzt aus zugang.json (vw_zugang() gibt nur Laengen) - fuer Sicherung und Regel 3. */
function vw_sicherung_zugang_jetzt()
{
    $zg = vw_json_lesen(vw_paths()['zugang']);
    $aus = array();
    foreach (array('email', 'passwort', 'spin', 'portal_email', 'portal_passwort') as $s) {
        $aus[$s] = isset($zg[$s]) && is_string($zg[$s]) ? $zg[$s] : '';
    }
    return $aus;
}

/**
 * Der Teil "zugang" einer Sicherung (O6, Durchgang 02.10.2026; seit 0.9.44 mit
 * der Anmeldung am Portal). Er gehoert NICHT in die Konfiguration, sondern in
 * zugang.json (0600). Rueckgabe fuer das Sicherungsmodul: array(Zugangsdaten|null,
 * Beanstandungen[]). Unbekannte Felder hat das Modul schon verworfen und genannt
 * (bis 0.9.44 wiesen sie die ganze Datei ab); ein leeres Feld traegt den
 * geltenden Wert (Regel 3). Geprueft wie im Formular (vw_zugang_pruefen(),
 * vw_portal_zugang_pruefen()). Fehlen portal_email/portal_passwort (Sicherung
 * bis 0.9.43), bleibt die Anmeldung am Portal unveraendert (null).
 */
function vw_sicherung_zugang_lesen($w)
{
    if (!is_array($w)) {
        return array(null, array(vw_t('EINST.SICH_ZUGANG_FORM')));
    }
    $mangel = array();
    $zf = vw_zugang_pruefen(isset($w['email']) ? $w['email'] : '',
                            isset($w['passwort']) ? $w['passwort'] : '',
                            isset($w['spin']) ? $w['spin'] : '');
    foreach ($zf['fehler'] as $feld => $text) {
        $mangel[] = vw_t('EINST.SICH_ZUGANG') . ' ' . $text;
    }
    $zp = vw_portal_zugang_pruefen(isset($w['portal_email']) ? $w['portal_email'] : '',
                                   isset($w['portal_passwort']) ? $w['portal_passwort'] : '');
    foreach ($zp['fehler'] as $feld => $text) {
        $mangel[] = vw_t('EINST.SICH_ZUGANG') . ' ' . $text;
    }
    if ($mangel) {
        return array(null, $mangel);
    }
    return array(array('email' => $zf['email'], 'passwort' => $zf['passwort'], 'spin' => $zf['spin'],
                       'portal_email' => array_key_exists('portal_email', $w) ? $zp['email'] : null,
                       'portal_passwort' => array_key_exists('portal_passwort', $w) ? $zp['passwort'] : null),
                 array());
}

/**
 * 0.9.45: Vor dem Speichern (Rueckruf 'vorbereiten' des Moduls). Das Modul
 * beginnt bei den Vorgaben; der Vermerk ansage_token_herkunft nimmt hier den
 * Wert dieser Anlage an. Der Block tts wird wie bis 0.9.44 vervollstaendigt:
 * fehlt die Liste der weiteren Ziele (Datei einer aelteren Fassung), gelten
 * die jetzigen (Spaetliste, genannt); fehlende Felder nehmen den geltenden
 * Wert; die geltenden Sprechtoken bleiben. Rueckgabe: array(Konfiguration,
 * Spaetliste).
 */
function vw_sicherung_vorbereiten(array $neu, array $jetzt, array $r)
{
    if (array_key_exists('ansage_token_herkunft', $jetzt)) {
        $neu['ansage_token_herkunft'] = $jetzt['ansage_token_herkunft'];
    }
    $spaet = array();
    $tj = vw_tts();
    if (!in_array('tts', $r['fehlt_behalten'], true) && is_array($neu['tts'])) {
        $t = $neu['tts'];
        if (function_exists('ansage_sicherung_spaet')) {
            list($t, $spaet) = ansage_sicherung_spaet($t, is_array($tj) ? $tj : null);
        }
        list($t) = ansage_vervollstaendigen($t + (is_array($tj) ? $tj : array()), 'aus');
        $neu['tts'] = ansage_sicherung_tokens_behalten($t, $tj);
    }
    return array($neu, $spaet);
}

/**
 * Die Zugangsdaten pruefen - an EINER Stelle fuer das Formular und das
 * Zurueckspielen (O4/O5/O6, Durchgang 02.10.2026).
 *
 * Nichts wird still veraendert (Nr. 19): Leerraum am Rand faellt, sonst wird
 * abgewiesen. Bis 0.9.26 entfernte das Formular Anfuehrungszeichen und
 * Steuerzeichen aus der E-Mail - aus o'brien@example.com wurde
 * obrien@example.com (gemessen F3) -, und eine Liste im Passwortfeld wurde
 * als "Array" gespeichert (F5b).
 *
 * Leer heisst bei allen drei Feldern "nicht angegeben" (behalten); ob ein
 * leeres E-Mail-Feld erlaubt ist, entscheidet der Aufrufer.
 * Rueckgabe: array('fehler' => array(feld => Text), 'email', 'passwort', 'spin').
 */
function vw_zugang_pruefen($email, $passwort, $spin)
{
    $fehler = array();
    $aus = array('email' => '', 'passwort' => '', 'spin' => '');
    foreach (array('email' => $email, 'passwort' => $passwort, 'spin' => $spin) as $feld => $w) {
        if (!is_string($w)) {
            $fehler[$feld] = sprintf(vw_t('EINST.FEHLER_LISTE'), vw_t('EINST.L_' . strtoupper($feld)));
        }
    }
    if (!isset($fehler['email'])) {
        $aus['email'] = trim($email);
        if ($aus['email'] !== '' && (strlen($aus['email']) > 254
                || !filter_var($aus['email'], FILTER_VALIDATE_EMAIL))) {
            $fehler['email'] = vw_t('EINST.FEHLER_EMAIL');
        }
    }
    if (!isset($fehler['passwort'])) {
        $aus['passwort'] = $passwort;
        if (strlen($passwort) > 1024 || preg_match('/[\x00-\x1F\x7F]/', $passwort)) {
            $fehler['passwort'] = vw_t('EINST.FEHLER_PASSWORT');
        }
    }
    if (!isset($fehler['spin'])) {
        $aus['spin'] = trim($spin);
        if ($aus['spin'] !== '' && !preg_match('/^[0-9]{4}$/', $aus['spin'])) {
            $fehler['spin'] = vw_t('EINST.FEHLER_SPIN');
        }
    }
    $aus['fehler'] = $fehler;
    return $aus;
}

/**
 * Die Anmeldung am EU-Data-Act-Portal pruefen (0.9.44) - dieselben Regeln wie
 * vw_zugang_pruefen() fuer E-Mail und Passwort; Fehlerschluessel portal_email
 * und portal_passwort, jeder Text mit dem Vorsatz "Portal:".
 * Rueckgabe: array('fehler' => array(feld => Text), 'email', 'passwort').
 */
function vw_portal_zugang_pruefen($email, $passwort)
{
    $r = vw_zugang_pruefen($email, $passwort, '');
    $fehler = array();
    foreach ($r['fehler'] as $feld => $text) {
        $fehler['portal_' . $feld] = vw_t('EINST.PORTAL_VORSATZ') . ' ' . $text;
    }
    return array('fehler' => $fehler, 'email' => $r['email'], 'passwort' => $r['passwort']);
}

/**
 * Der Abruftakt, mit dem der Dienst wirklich arbeitet (0.9.44): mit der
 * Datenquelle Portal mindestens 900 s (das Portal liefert hoechstens alle
 * 15 Minuten neue Daten). Dieselbe Regel wie takt_wirksam() in bin/vw.py.
 */
function vw_takt_wirksam($cfg)
{
    $t = isset($cfg['intervall']) && is_numeric($cfg['intervall']) ? (int) $cfg['intervall'] : 300;
    return (isset($cfg['quelle']) && $cfg['quelle'] === 'portal') ? max(900, $t) : $t;
}

/**
 * Die Sicherungsdatei, wie sie heruntergeladen wird.
 *
 * Vollstaendig aus den Vorgaben heraus - ein Schluessel, der fehlt, kaeme beim
 * Zurueckspielen aus der Vorgabe, und das ist genau dann falsch, wenn der
 * Anwender ihn bewusst auf den Vorgabewert gesetzt hatte und die Vorgabe sich
 * spaeter aendert.
 *
 * DAS AKTIONSTOKEN IST DABEI, und die Zugangsdaten (O6, Durchgang 02.10.2026)
 * samt der Anmeldung am Portal (0.9.44). Ohne sie stuenden nach dem
 * Zurueckspielen alle Felder richtig, und das Plugin kaeme trotzdem nicht an
 * die Anlage. Das Formularmerkmal gehoert NICHT hinein (es wird aus dem
 * Aktionstoken abgeleitet), ebenso wenig die Sprechtoken und der Vermerk
 * ansage_token_herkunft.
 *
 * 0.9.45: Kopf und Inhalt baut das gemeinsame Sicherungsmodul (sicherung_bauen()
 * nach vw_sicherung_beschreibung()): _hinweis wie bisher, neu _plugin =
 * 'LoxBerry-Plugin-VolkswagenID', _fassung, _stand. X-3 wie bisher: wuerde das
 * eigene Zurueckspielen die Datei abweisen, sagt es der Kopf (_warnung, nur
 * Namen). K1 (02.10.2026, Nr. 19) wie bisher: ein unzulaessiger GESPEICHERTER
 * Wert steht in der Sicherung als Vorgabe (vw_config() ersetzt ihn); das sagt
 * seit Modul 1.2.0 der Kopf _warnung, angehaengt ueber 'warnung' (Feld, Grund
 * und Vorgabe, nie der gespeicherte Wert; bis dahin der eigene Kopfschluessel
 * _vorgabe). Rueckgabe: der JSON-Text, false wenn er sich nicht
 * bilden laesst.
 */
function vw_sicherung_schreiben($pruefen = true)
{
    $b = vw_sicherung_beschreibung();
    $saetze = $pruefen ? vw_abgewiesen_saetze(vw_config_lesen(true)) : array();
    if ($saetze) {
        $b['warnung'] = function () use ($saetze) { return array(vw_t('EINST.SICH_VORGABE') . ' ' . implode(' ', $saetze)); };
    }
    $js = sicherung_json(sicherung_bauen($b, vw_config(), array('zugang' => vw_sicherung_zugang_jetzt())));
    return $js === '' ? false : $js;
}

/**
 * Welche Werte der Sicherung wuerde das Zurueckspielen beanstanden? (X-3)
 * Leer heisst: keiner. Seit 0.9.45 mit der Pruefung des Sicherungsmoduls
 * (sicherung_selbstpruefung()) an genau der Datei, die "Einstellungen sichern"
 * liefert - nicht nachgebaut. Rueckgabe: Namen, nie Werte; 'json', wenn die
 * Datei als Ganzes abgewiesen wuerde.
 */
function vw_sicherung_maengel()
{
    $b = vw_sicherung_beschreibung();
    $cfg = vw_config();
    $daten = sicherung_bauen($b, $cfg, array('zugang' => vw_sicherung_zugang_jetzt()));
    unset($daten['_warnung']);
    $namen = array();
    foreach (sicherung_selbstpruefung($b, $daten, $cfg) as $n) {
        $namen[] = ($n === '-') ? 'json' : $n;
    }
    return array_values(array_unique($namen));
}

/** Die Fassung aus der plugin.cfg, oder ''. */
function vw_fassung()
{
    /* NEU: zuerst LoxBerry selbst fragen.
     *
     * Am Geraet gemessen (07.09.2026): plugininstall.pl liest die
     * plugin.cfg aus dem Auspackordner und loescht sie danach -
     * installiert wird sie NIRGENDWOHIN. Eine Fassungsfunktion, die nur
     * Dateien kennt, gibt auf jeder Installation eine leere Zeichenkette
     * zurueck; im Arbeitsordner faellt das nie auf, weil dort der
     * Archivfall der Kandidatenliste immer trifft.
     *
     * LBSystem::pluginversion() (loxberry_system.php:403) liest die
     * plugindatabase.json und ist die Auskunft von LoxBerry selbst.
     * Die Dateikandidaten darunter bleiben stehen - sie tragen den
     * Auspackordner, und der ist der Pruefstand. */
    if (class_exists('LBSystem', false)
        && method_exists('LBSystem', 'pluginversion')) {
        /* Ueber den Ordnernamen fragen (Regeln/03): ohne Argument haengt die
         * Antwort am ersten eingebundenen Skript - am Geraet gemessen
         * 17.09.2026: aus einem fremden Einstieg (php -r) NULL, mit dem
         * Ordnernamen die installierte Fassung. Installiert liegt diese Datei
         * unter webfrontend/html(auth)/plugins/<ordner>/. */
        $aus = @LBSystem::pluginversion(basename(__DIR__));
        if ($aus !== null && trim((string) $aus) !== '') {
            return trim((string) $aus);
        }
    }
    static $f = null;
    if ($f !== null) {
        return $f;
    }
    $f = '';
    foreach (array(dirname(dirname(dirname(__FILE__))) . '/plugin.cfg',
                   vw_paths()['home'] . '/config/plugins/' . vw_paths()['plugin'] . '/plugin.cfg') as $p) {
        if ($p !== '' && is_file($p)) {
            /* parse_ini_file scheitert an der plugin.cfg (Kommentare mit
             * Sonderzeichen, unquotierte Werte). Deshalb zeilenweise. */
            foreach (file($p, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $z) {
                if (preg_match('/^\s*VERSION\s*=\s*([0-9][0-9.]*)/', $z, $m)) {
                    $f = $m[1];
                    return $f;
                }
            }
        }
    }
    return $f;
}

/* ==================================================================
 * Gruppe 41 (0.9.33): Hausform - Gateway V2, Befehlsbruecke 1.0.2,
 * endpunkt_ein, Haus-Themen. Bauvorschrift
 * Pruefung-Durchgang-2026-09-29/wz_bild/GRUPPE41_BAUVORSCHRIFT.md (G1-G3, 2.3),
 * Vorlage AudiConnect 0.9.30 (au_v2_*, au_befehl_annehmen(), au_bruecke_*) und
 * Skoda-Connect-NG 0.9.34 (Antwortzeilen des Endpunkts in der Annahmefunktion),
 * MGiSmart 1.1.28 und Renault NG 2.1.20.
 * ================================================================== */


/* ---------------- Sammelthemen haus/fahrzeug (Regeln/07, Vorbild MGiSmart 1.1.31) ---------------- */

/** Die Zeile im Reiter Test: array(Stand 1|0|-1, Text). Liest nur die Merker des Dienstes, nennt keinen Wert. 0: fremder Zaehler unter einem eigenen Stamm. */
function vw_sammel_lage($cfg)
{
    if (empty($cfg['haus_fahrzeug_ein'])) {
        return array(-1, vw_t('EINST.A_HAUS_FAHRZEUG_AUS'));
    }
    $fr = array();
    foreach (array_keys(vw_json_lesen(vw_paths()['datadir'] . '/haus_fahrzeug_fremd.json')) as $s) {
        if (is_string($s) && strpos($s, 'haus/fahrzeug/') === 0) { $fr[] = substr($s, strlen('haus/fahrzeug/')); }
    }
    if ($fr) {
        return array(0, sprintf(vw_t('EINST.A_HAUS_FAHRZEUG_FREMD'), implode(', ', $fr)));
    }
    $m = vw_json_lesen(vw_paths()['datadir'] . '/haus_fahrzeug.json');
    $namen = array();
    if (isset($m['fahrzeuge']) && is_array($m['fahrzeuge'])) {
        foreach ($m['fahrzeuge'] as $e) {
            if (is_array($e) && isset($e['stamm']) && is_string($e['stamm'])) { $namen[] = substr($e['stamm'], strlen('haus/fahrzeug/')); }
        }
    }
    return $namen ? array(1, sprintf(vw_t('EINST.A_HAUS_FAHRZEUG'), implode(', ', $namen))) : array(-1, vw_t('EINST.A_HAUS_FAHRZEUG_NOCH'));
}

/** Die Schluessel, die mit 0.9.33 dazukamen - eine aeltere Sicherung kennt sie nicht; die Anlage behaelt ihren Wert. */
function vw_neue_schluessel_0933()
{
    return array('befehle_mqtt_ein', 'befehle_mqtt_steuern', 'endpunkt_ein', 'abfahrt_fahrzeug', 'haus_abfahrt_ein',
                 'vorklima_anwesend_ein', 'vorklima_wetter_ein', 'vorklima_kalt_unter', 'vorklima_heiss_ueber',
                 'ankunft_ein', 'ankunft_quelle', 'haus_strompreis_ein', 'ladeempf_quelle', 'signal_ein',
                 'signal_praefix', 'signal_laden_fertig', 'signal_laden_abbruch', 'signal_offen',
                 'signal_ausfall', 'signal_vorklima',
                 /* 0.9.35 */ 'haus_fahrzeug_ein', 'kabel_soc', 'kabel_uhr', 'kabel_abfahrt_min', 'signal_kabel',
                 'vorklima_min_soc', 'vorklima_nur_kabel',
                 /* 0.9.44 */ 'quelle', 'portal_marke', 'schaubild');
}

/** Sind Zugangsdaten eingetragen? (E-Mail und Passwort - seit 0.9.44 die der
 *  eingestellten Datenquelle.) */
function vw_zugang_da($cfg = null)
{
    $z = vw_zugang();
    /* Ohne mitgegebene Konfiguration nur LESEN (vw_config(false)): diese Funktion
     * laeuft auch in der Gesundheitspruefung, und die legt nichts an. */
    $c = is_array($cfg) ? $cfg : vw_config(false);
    if (isset($c['quelle']) && $c['quelle'] === 'portal') {
        return $z['portal_email'] !== '' && $z['portal_laenge'] > 0;
    }
    return $z['email'] !== '' && $z['laenge'] > 0;
}

/* ---------------- G1: MQTT-Gateway V2 ---------------- */

/** Der Name, den das MQTT-Gateway vergibt: '/', '%' und Leerzeichen werden '_' (Regeln/07 :69). Rein. */
function vw_gateway_name($thema)
{
    return str_replace(array('/', '%', ' '), '_', (string) $thema);
}

/**
 * Die Themen des Dienstes aus bin/vw.py: array('dienst' => [...], 'fahrzeug' => [...], 'text' => [...])
 * oder array() (nicht lesbar). EINE Quelle (Bauvorschrift 2.3): die Tupel MQTT_OBEN, MQTT_FELDER und
 * MQTT_TEXTFELDER, nach denen der Dienst sendet - gelesen mit vw_mqtt_themen_im_dienst(), die der
 * Reiter Test seit 0.9.24 gegen vw_mqtt_themen() haelt. Keine zweite Liste, keine zweite Leseroutine.
 */
function vw_themen_dienst()
{
    $d = vw_mqtt_themen_im_dienst();
    if (!is_array($d) || empty($d['oben']) || empty($d['felder']) || !isset($d['text'])) {
        return array();
    }
    return array('dienst' => $d['oben'], 'fahrzeug' => $d['felder'], 'text' => $d['text']);
}

/** Die Fahrzeugnummern fuer die Hakenliste: aus dem Abbild, ohne Abbild Fahrzeug 1. */
function vw_v2_fahrzeugnummern()
{
    $n = array();
    foreach (array_keys(vw_fahrzeuge()) as $k) {
        if (preg_match('/^[0-9]{1,2}$/', (string) $k) && (int) $k >= 1) {
            $n[] = (int) $k;
        }
    }
    sort($n);
    return $n ? array_values(array_unique($n)) : array(1);
}

/**
 * Namenstabelle und V2-Hakenliste - EINE Quelle fuer Reiter MQTT, Reiter Test,
 * Linienpruefer und Messskript (G1). Aus den Tupeln in bin/vw.py, nach denen
 * der Dienst sendet (vw_themen_dienst()): keine Textthemen (MQTT_TEXTFELDER und
 * fehlertext - das Musterprojekt hat keinen Texteingang, nie vin/kennzeichen/
 * adresse), nicht ts und fahrzeug<n>/ts (Zeitstempel, wechseln mit jedem
 * Durchgang; Regeln/07 :267), dazu status/befehle der Bruecke. Das Lebenszeichen
 * heisst bei VW <p>/zaehler (ohne status/, Regeln/07 :295 - nicht umbenannt).
 * Noncached genau: ok, zaehler, fahrzeug<n>/ok, status/befehle.
 * Rueckgabe Liste von array(thema, name, noncached, bez).
 */
function vw_v2_haken($cfg = null)
{
    if ($cfg === null) {
        $cfg = vw_config(false);
    }
    $pf = trim((string) (isset($cfg['mqtt_topic']) ? $cfg['mqtt_topic'] : ''), '/ ');
    if ($pf === '') {
        $pf = 'volkswagen';
    }
    $d = vw_themen_dienst();
    $aus = array();
    if (!$d || !$d['fahrzeug']) {
        return $aus;   // leer -> "nicht feststellbar", nie "0 von 0"
    }
    $bez = vw_mqtt_themen();
    $b = function ($k) use ($bez) {
        return (isset($bez[$k]['s']) && is_string($bez[$k]['s'])) ? $bez[$k]['s'] : '';
    };
    foreach ($d['dienst'] as $th) {
        if ($th === 'ts' || in_array($th, $d['text'], true) || $th === 'fehlertext') {
            continue;
        }
        $t = $pf . '/' . $th;
        $aus[] = array('thema' => $t, 'name' => vw_gateway_name($t),
                       'noncached' => in_array($th, array('ok', 'zaehler'), true), 'bez' => $b($th));
    }
    foreach (vw_v2_fahrzeugnummern() as $nr) {
        foreach ($d['fahrzeug'] as $feld) {
            if ($feld === 'ts' || in_array($feld, $d['text'], true)) {
                continue;
            }
            $t = $pf . '/fahrzeug' . $nr . '/' . $feld;
            $aus[] = array('thema' => $t, 'name' => vw_gateway_name($t), 'noncached' => $feld === 'ok',
                           'bez' => $b('fahrzeugN/' . $feld));
        }
    }
    $t = $pf . '/status/befehle';
    $aus[] = array('thema' => $t, 'name' => vw_gateway_name($t), 'noncached' => true, 'bez' => 'VW_MQTT.STATUS_BEFEHLE');
    return $aus;
}

/** Die angehakten Datenpunkte aus subscriptions.json (Rein): Id => noncached. null = unlesbar. Abschrift mg_v2_abos(). */
function vw_v2_abos($daten)
{
    if (!is_array($daten)) {
        return null;
    }
    $liste = array();
    foreach (array('Subscriptions', 'subscriptions') as $s) {
        if (isset($daten[$s]) && is_array($daten[$s])) {
            $liste = $daten[$s];
            break;
        }
    }
    $abo = array();
    foreach ($liste as $e) {
        if (!is_array($e)) {
            continue;
        }
        $id = '';
        foreach (array('Id', 'id', 'Topic', 'topic') as $k) {
            if (isset($e[$k]) && is_string($e[$k])) {
                $id = $e[$k];
                break;
            }
        }
        if ($id === '') {
            continue;
        }
        $nc = false;
        foreach (array('Noncached', 'noncached') as $k) {
            if (isset($e[$k])) {
                $nc = ($e[$k] === true || in_array(strtolower(trim((string) $e[$k])), array('1', 'true', 'yes', 'on'), true));
            }
        }
        $abo[$id] = $nc;
    }
    return $abo;
}

/** Soll gegen Ist (Rein): array(1|0, fehlt[], noncached_falsch[], da, soll). Abschrift mg_v2_haken_abgleich(). */
function vw_v2_haken_abgleich(array $soll, array $abo)
{
    $fehlt = array();
    $nc = array();
    $da = 0;
    foreach ($soll as $e) {
        if (!array_key_exists($e['thema'], $abo)) {
            $fehlt[] = $e['name'];
            continue;
        }
        $da++;
        if ((bool) $abo[$e['thema']] !== (bool) $e['noncached']) {
            $nc[] = $e['name'] . ($e['noncached'] ? ' (Noncached fehlt)' : ' (Noncached zu viel)');
        }
    }
    return array(($fehlt || $nc) ? 0 : 1, $fehlt, $nc, $da, count($soll));
}

/**
 * Selbsttestzeile "Gateway V2: alle Datenpunkte angehakt?" (einheitliche Pruefzeile, Nachtwelle 29.10.):
 * array(1|0|2, Text) - 2 = grau (nicht feststellbar, Gateway V1, noch nicht eingerichtet). Liest nur.
 * Die Argumente nach $cfg nur fuer Proben; sonst aus Tupeln, general.json und subscriptions.json.
 */
function vw_v2_haken_lage($cfg = null, $soll = null, $abo = false, $fassung = null, $eingerichtet = null)
{
    if ($cfg === null) {
        $cfg = vw_config(false);
    }
    if ($fassung === null) {
        $m = vw_mqtt_zustand();
        $fassung = !empty($m['gefunden']) ? (int) $m['fassung'] : 0;
    }
    if ((int) $fassung <= 0) {
        return array(2, vw_t('PRUEF.V2_UNKLAR'));
    }
    if ((int) $fassung < 2) {
        return array(2, vw_t('PRUEF.V2_V1'));
    }
    if ($soll === null) {
        $soll = vw_v2_haken($cfg);
    }
    if (!$soll) {
        return array(2, vw_t('PRUEF.V2_LEER'));
    }
    if ($eingerichtet === null) {
        $eingerichtet = vw_zugang_da();
    }
    if (!$eingerichtet) {
        return array(2, vw_t('PRUEF.V2_NICHT_EINGERICHTET'));
    }
    if ($abo === false) {
        $p = vw_paths();
        $f = $p['home'] !== '' ? $p['home'] . '/config/system/subscriptions.json' : '';
        $abo = ($f !== '' && is_file($f)) ? vw_v2_abos(json_decode((string) @file_get_contents($f), true)) : null;
    }
    if ($abo === null) {
        return array(2, vw_t('PRUEF.V2_UNKLAR'));
    }
    list($ok, $fehlt, $nc, $da, $zahl) = vw_v2_haken_abgleich($soll, $abo);
    $txt = sprintf(vw_t('PRUEF.V2_ZAHL'), $da, $zahl);
    if ($fehlt) {
        $txt .= ' ' . sprintf(vw_t('PRUEF.V2_FEHLT'), implode(', ', array_slice($fehlt, 0, 12))
            . (count($fehlt) > 12 ? ' ...' : ''));
    }
    if ($nc) {
        $txt .= ' ' . sprintf(vw_t('PRUEF.V2_NC'), implode(', ', $nc));
    }
    return array($ok, $txt);
}

/* ---------------- G2: eine Annahmefunktion fuer HTTP und MQTT ---------------- */

/** Fahrzeug zur Nummer oder VIN - dieselbe Suche wie vw_waehlen() im Endpunkt (auch "01"). null = unbekannt. */
function vw_fahrzeug_suchen(array $alle, $schluessel)
{
    if (isset($alle[$schluessel])) {
        return $alle[$schluessel];
    }
    // Wie vw_nummer_von() im Endpunkt bis 0.9.32: Nummer genau, sonst VIN (nicht leer), sonst unbekannt.
    foreach ($alle as $f) {
        if (isset($f['vin']) && $f['vin'] !== '' && strcasecmp((string) $f['vin'], (string) $schluessel) === 0) {
            return $f;
        }
    }
    return null;
}

/** Die Muster der Zusatzwerte - dieselben wie vw_param() im Endpunkt (abweisen, nie zurechtbiegen). */
function vw_befehl_muster()
{
    return array('fahrzeug' => '/^([0-9]{1,2}|[A-Za-z0-9]{17})$/', 'temp' => '/^[0-9]{1,2}([.,][05])?$/',
                 'prozent' => '/^[0-9]{1,3}$/', 'ampere' => '/^[0-9]{1,2}$/', 'name' => '/^[a-z_]{1,32}$/',
                 'wert' => '/^[01]$/');
}

/**
 * Einen schaltenden Befehl annehmen - DIESELBE Funktion fuer den HTTP-Endpunkt und
 * die Befehlsbruecke (Bauvorschrift G41 G2, Regeln/07 Abschnitt 3a). Pruefreihenfolge
 * wie der VW-Endpunkt bis 0.9.32 (dort inline): Aktion bekannt -> Muster der Zusatzwerte
 * -> Steuerung (ausser abruf) -> Eingriff (zweiter Haken eingreifend_ein) -> S-PIN
 * hinterlegt (entriegeln/verriegeln, SPIN_FEHLT) -> Name der Einstellung -> Zusatzwert
 * vorhanden (TEMP/PROZENT/AMPERE/WERT_FEHLT) -> Fahrzeug im Abbild (ausser abruf; ohne
 * Abbild entscheidet der Dienst) -> Dienst laeuft -> Einreihen. VW hat keine
 * Gleichwert-Bremse in PHP: die Entprellung des Dienstes (gleicher Befehl, gleicher
 * Wert binnen 'entprellung' s) und die Stundenbremse gelten danach fuer alle Wege
 * gemeinsam (eine Warteschlange). HTTP wartet wie bisher ('wartezeit_endpunkt');
 * MQTT wartet nie (Quittung "uebergeben", E3). Ueber MQTT prueft die Bruecke vorher
 * den zweiten Haken (befehle_mqtt_steuern UND eingreifend_ein, E5).
 *
 * Rueckgabe array('ok' => 0|1|2, 'grund', 'http' => Code, 'zeilen' => Antwortzeilen des
 * Endpunkts bei einer Abweisung, 'text' => Satz, 'art' => abgewiesen|gesetzt).
 */
function vw_befehl_annehmen($aktion, array $param, $fahrzeug, $quelle)
{
    $mqtt = ($quelle === 'mqtt');
    $aktion = is_string($aktion) ? $aktion : '';
    $raus = function ($grund, $http, array $zeilen) {
        return array('ok' => 0, 'grund' => $grund, 'http' => $http, 'zeilen' => $zeilen,
                     'text' => isset($zeilen[1]) ? $zeilen[1] : '', 'art' => 'abgewiesen');
    };
    $alle_befehle = vw_befehle();
    if (!isset($alle_befehle[$aktion])) {
        return $raus('UNBEKANNTE_AKTION', 400, array('FEHLER;OK=0;GRUND=UNBEKANNTE_AKTION',
            'Erlaubt sind: ' . implode(', ', array_merge(vw_lesende(), array_keys($alle_befehle)))));
    }
    $b = $alle_befehle[$aktion];
    $muster = vw_befehl_muster();
    $fahrzeug = is_scalar($fahrzeug) ? (string) $fahrzeug : '';
    if ($fahrzeug === '') {
        $fahrzeug = '1';
    }
    $w = function ($k) use ($param) {
        return (isset($param[$k]) && is_scalar($param[$k])) ? (string) $param[$k] : '';
    };
    $werte = array('fahrzeug' => $fahrzeug, 'temp' => $w('temp'), 'prozent' => $w('prozent'),
                   'ampere' => $w('ampere'), 'name' => $w('name'), 'wert' => $w('wert'));
    foreach ($werte as $k => $v) {
        if ($v !== '' && !preg_match($muster[$k], $v)) {
            return $raus('PARAMETER', 400, array('FEHLER;OK=0;GRUND=PARAMETER',
                'Der Wert von ' . $k . ' passt nicht ins erlaubte Muster.'));
        }
    }
    $cfg = vw_config(false);
    if ($aktion !== 'abruf' && empty($cfg['steuerung_ein'])) {
        return $raus('STEUERUNG_AUS', 403, array('SET;OK=0;GRUND=STEUERUNG_AUS',
            "Schreibende Befehle sind gesperrt. Reiter Einstellungen, Haken 'Schreibende Befehle zulassen'."));
    }
    if (!empty($b['eingreifend']) && empty($cfg['eingreifend_ein'])) {
        return $raus('EINGREIFEND_AUS', 403, array('SET;OK=0;GRUND=EINGREIFEND_AUS',
            "Eingreifende Befehle sind gesperrt. Reiter Einstellungen, Haken 'Eingreifende Befehle zulassen'."));
    }
    if (!empty($b['spin'])) {
        // Die S-PIN-Pflicht bleibt fuer jeden Weg (vw_lib.php bis 0.9.32 im Endpunkt, :2107).
        $zg = vw_zugang();
        if ($zg['spin_laenge'] !== 4) {
            return $raus('SPIN_FEHLT', 400, array('SET;OK=0;GRUND=SPIN_FEHLT',
                'Dieser Befehl braucht die vierstellige S-PIN. Reiter Einstellungen.'));
        }
    }
    if ($aktion === 'einstellung') {
        $schalter = vw_schalter();
        $nurlesend = vw_nur_lesend();
        if ($w('name') !== '' && isset($nurlesend[$w('name')])) {
            return $raus('NUR_LESEND', 400, array('SET;OK=0;GRUND=NUR_LESEND',
                trim(strip_tags(html_entity_decode(vw_t($nurlesend[$w('name')]), ENT_QUOTES, 'UTF-8'))),
                'Schaltbar sind: ' . implode(', ', array_keys($schalter))));
        }
        if ($w('name') === '' || !isset($schalter[$w('name')])) {
            return $raus('NAME_UNBEKANNT', 400, array('SET;OK=0;GRUND=NAME_UNBEKANNT',
                'Der Parameter name fehlt oder ist unbekannt. Erlaubt sind: ' . implode(', ', array_keys($schalter))));
        }
    }
    $befehl = array('aktion' => $aktion, 'fahrzeug' => $fahrzeug, 'von' => $mqtt ? 'mqtt' : 'endpunkt');
    if ($aktion === 'klima_start' || $aktion === 'zieltemperatur') {
        if ($w('temp') === '') {
            return $raus('TEMP_FEHLT', 400, array('SET;OK=0;GRUND=TEMP_FEHLT',
                'Der Parameter temp fehlt (Zieltemperatur in Grad Celsius).'));
        }
        $befehl['temp'] = str_replace(',', '.', $w('temp'));
    } elseif ($aktion === 'ladegrenze') {
        if ($w('prozent') === '') {
            return $raus('PROZENT_FEHLT', 400, array('SET;OK=0;GRUND=PROZENT_FEHLT'));
        }
        $befehl['prozent'] = (int) $w('prozent');
    } elseif ($aktion === 'ladestrom') {
        if ($w('ampere') === '') {
            return $raus('AMPERE_FEHLT', 400, array('SET;OK=0;GRUND=AMPERE_FEHLT',
                'Der Parameter ampere fehlt (zulaessig: 5, 6, 10, 13, 16 oder 32).'));
        }
        $befehl['ampere'] = (int) $w('ampere');
    } elseif ($aktion === 'einstellung') {
        if ($w('wert') === '') {
            return $raus('WERT_FEHLT', 400, array('SET;OK=0;GRUND=WERT_FEHLT', 'Der Parameter wert fehlt (0 oder 1).'));
        }
        $befehl['name'] = $w('name');
        $befehl['wert'] = (int) $w('wert');
    }
    $alle = vw_fahrzeuge();
    if ($aktion !== 'abruf' && $alle && vw_fahrzeug_suchen($alle, $fahrzeug) === null) {
        // Nie auf Fahrzeug 1 zurueckfallen (C1, Durchgang 02.10.2026). Ohne Abbild entscheidet der Dienst.
        return $raus('FAHRZEUG_UNBEKANNT', 404, array('SET;OK=0;GRUND=FAHRZEUG_UNBEKANNT',
            'Fahrzeug ' . vw_g41_s($fahrzeug, 20) . ' ist nicht bekannt. Bekannt sind: ' . implode(', ', array_keys($alle))));
    }
    if (vw_dienst_pid() === 0) {
        // Nicht stillschweigend einreihen: ohne laufenden Dienst passiert nichts.
        return $raus('DIENST_LAEUFT_NICHT', 503, array('SET;OK=0;GRUND=DIENST_LAEUFT_NICHT',
            "Der Abrufdienst laeuft nicht. Reiter Einstellungen, Knopf 'Dienst starten'."));
    }
    $pause = vw_anmeldepause_bis();
    if ($pause > 0) {
        return $raus('ANMELDEPAUSE', 503, array('SET;OK=0;GRUND=ANMELDEPAUSE',
            'Die Anmeldung bei Volkswagen ruht bis ' . date('d.m.Y H:i', $pause) . '. Der Befehl wurde nicht angenommen.'));
    }
    // MQTT wartet nie (E3, Quittung "uebergeben"); HTTP wie bisher (Einstellung 'wartezeit_endpunkt').
    list($erg, $meldung) = vw_befehl_absetzen($befehl, $mqtt ? 0 : (int) $cfg['wartezeit_endpunkt']);
    if ($mqtt && (int) $erg === 2) {
        $meldung = 'Eingereiht - der Dienst arbeitet den Befehl ab; das Ergebnis steht im Protokoll und im Reiter Test.';
    }
    return array('ok' => (int) $erg, 'grund' => (int) $erg === 0 ? 'ABGELEHNT' : '', 'http' => (int) $erg === 0 ? 500 : 200,
                 'zeilen' => array(), 'text' => (string) $meldung, 'art' => 'gesetzt');
}

/** Die lesenden Aktionen des Endpunkts (fuer die Zeile "Erlaubt sind: ..."). */
function vw_lesende()
{
    return array('status', 'laden', 'wartung', 'position', 'verbrauch', 'teile', 'fahrzeuge', 'roh');
}

/** Zeichenkette fuer eine Antwortzeile - wie vw_s() im Endpunkt. */
function vw_g41_s($v, $laenge = 120)
{
    $s = str_replace(array("\r", "\n", "\t", ';'), ' ', (string) $v);
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return $s === '' ? '-' : substr($s, 0, $laenge);
}

/** JSON atomar schreiben (Rechte vor dem Umbenennen), false bei Fehler. Abschrift sk_json_schreiben(). */
function vw_g41_json_schreiben($ziel, $daten, $rechte = 0644)
{
    $json = json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $ziel . '.tmp.' . getmypid();
    $fh = @fopen($tmp, 'c');
    if ($fh === false) {
        return false;
    }
    @chmod($tmp, $rechte);
    $ok = @ftruncate($fh, 0) && @fwrite($fh, $json) === strlen($json);
    @fflush($fh);
    @fclose($fh);
    if (!$ok || !@rename($tmp, $ziel)) {
        @unlink($tmp);
        return false;
    }
    @chmod($ziel, $rechte);
    return true;
}

/** Quittung der Bruecke: array(true, '') bei ok >= 1 (eingereiht), sonst array(false, Grund). */
function vw_befehl_quittung($erg)
{
    if (is_array($erg) && isset($erg['ok']) && (int) $erg['ok'] >= 1) {
        return array(true, '');
    }
    return array(false, (is_array($erg) && isset($erg['grund']) && $erg['grund'] !== '') ? (string) $erg['grund'] : 'FEHLER');
}

/** G5/E-E4: die Aussentemperatur aus Loxone merken (Bruecke <p>/befehl/aussentemp). Datei 0600, atomar. */
function vw_aussentemp_merken($wert)
{
    $p = vw_paths();
    if (!is_numeric($wert) || (float) $wert < -40 || (float) $wert > 60) {
        return array('ok' => 0, 'grund' => 'WERT', 'http' => 400, 'text' => '', 'art' => 'abgewiesen');
    }
    if (!is_dir($p['datadir'])) {
        return array('ok' => 0, 'grund' => 'DATENORDNER_FEHLT', 'http' => 503, 'text' => '', 'art' => 'abgewiesen');
    }
    if (!vw_g41_json_schreiben($p['datadir'] . '/aussentemp.json', array('wert' => round((float) $wert, 1), 't' => time()), 0600)) {
        return array('ok' => 0, 'grund' => 'MERKER', 'http' => 503, 'text' => '', 'art' => 'abgewiesen');
    }
    return array('ok' => 1, 'grund' => '', 'http' => 200, 'text' => 'gemerkt', 'art' => 'gesetzt');
}

/* ---------------- G2: Befehlsbruecke fuer die Oberflaeche (Abschrift au_bruecke_*) ---------------- */

/** Die Bruecke als Bibliothek laden (BB_NUR_LADEN). Rueckgabe true, wenn bb_waechter() danach da ist. */
function vw_bruecke_laden()
{
    if (function_exists('bb_waechter')) {
        return true;
    }
    $p = vw_paths();
    $kand = array();
    if ($p['home'] !== '') {
        $kand[] = $p['home'] . '/bin/plugins/' . $p['plugin'] . '/befehlsbruecke.php';
    }
    $kand[] = dirname(dirname(__DIR__)) . '/bin/befehlsbruecke.php';
    foreach ($kand as $k) {
        if (is_file($k)) {
            if (!defined('BB_NUR_LADEN')) {
                define('BB_NUR_LADEN', true);
            }
            require_once $k;
            return function_exists('bb_waechter');
        }
    }
    return false;
}

/** Die Befehlsliste der Bruecke (bb_liste()). array(Liste oder null, Fehlertext). */
function vw_bruecke_liste()
{
    if (!vw_bruecke_laden()) {
        return array(null, vw_t('BEFEHL.T_NICHT_DA'));
    }
    list($z, $fehler) = bb_zuordnung_laden();
    if ($z === null) {
        return array(null, $fehler);
    }
    $GLOBALS['bb_zuordnung'] = $z;
    list($fehl) = bb_zuordnung_pruefen($z);
    if ($fehl) {
        return array(null, $fehl[0]);
    }
    return array(bb_liste($z, bb_einstellungen($z)), '');
}

/** Nach dem Speichern im Reiter MQTT: start (Haken an) bzw. stop. array(rc|null, start|stop|'', Ausgabe). */
function vw_bruecke_schalten($cfg = null)
{
    if (!is_array($cfg)) {
        $cfg = vw_config(false);
    }
    if (!vw_bruecke_laden()) {
        return array(1, '', vw_t('BEFEHL.T_NICHT_DA'));
    }
    $p = bb_pfade();
    if (!$p) {
        return array(1, '', 'keine LoxBerry-Installation erkannt');
    }
    if (!empty($cfg['befehle_mqtt_ein'])) {
        list($rc, $aus) = bb_sh($p, 'start');
        return array($rc, 'start', $aus);
    }
    if (!bb_dienste()) {
        return array(null, '', '');
    }
    list($rc, $aus) = bb_sh($p, 'stop');
    return array($rc, 'stop', $aus);
}

/** Lage der Bruecke (Reiter Test, Reiter MQTT): array(true|false|null, Text); null = aus (Haken). */
function vw_bruecke_lage()
{
    if (!vw_bruecke_laden()) {
        return array(false, vw_t('BEFEHL.T_NICHT_DA'));
    }
    list($soll, $grund) = bb_soll_ermitteln();
    if ($soll === 1) {
        return array(null, vw_t('BEFEHL.T_AUS'));
    }
    if ($soll !== 0) {
        return array(false, sprintf(vw_t('BEFEHL.T_DEFEKT'), $grund));
    }
    $zu = bb_zustand_lesen();
    $pids = bb_dienste();
    $alter = (is_array($zu) && isset($zu['ts'])) ? time() - (int) $zu['ts'] : null;
    if ($pids && $alter !== null && $alter <= BB_WACHE_GRENZE && !empty($zu['abo'])) {
        $zl = (isset($zu['zaehler']) && is_array($zu['zaehler'])) ? $zu['zaehler'] : array();
        $txt = sprintf(vw_t('BEFEHL.T_LAEUFT'), count($pids),
            isset($zl['angenommen']) ? (int) $zl['angenommen'] : 0, isset($zl['abgelehnt']) ? (int) $zl['abgelehnt'] : 0);
        $lz = isset($zu['letzter']) && is_array($zu['letzter']) ? $zu['letzter'] : null;
        if ($lz !== null && isset($lz['name'])) {
            $txt .= ' ' . sprintf(vw_t('BEFEHL.T_LETZTER'), (string) $lz['name'],
                isset($lz['ergebnis']) ? (string) $lz['ergebnis'] : '-',
                isset($lz['zeit']) ? max(0, time() - (int) $lz['zeit']) : 0);
        } else {
            $txt .= ' ' . vw_t('BEFEHL.T_KEINER');
        }
        return array(true, $txt);
    }
    $wie = !$pids ? 'kein Dienst' : ($alter === null ? 'kein Zustand' : ($alter > BB_WACHE_GRENZE
        ? 'Zustand ' . $alter . ' s alt' : 'ohne Abo'));
    return array(false, sprintf(vw_t('BEFEHL.T_STEHT'), $wie));
}

/** befehlsbruecke.php --pruefen: array(rc, Zeilen). */
function vw_bruecke_pruefen()
{
    if (!vw_bruecke_laden()) {
        return array(1, array(vw_t('BEFEHL.T_NICHT_DA')));
    }
    $p = bb_pfade();
    $skript = $p ? $p['bin'] . '/befehlsbruecke.php' : dirname(dirname(__DIR__)) . '/bin/befehlsbruecke.php';
    $php = (defined('PHP_BINARY') && PHP_BINARY !== '') ? PHP_BINARY : 'php';
    $aus = array();
    $rc = 1;
    @exec(escapeshellarg($php) . ' ' . escapeshellarg($skript) . ' --pruefen 2>&1', $aus, $rc);
    return array((int) $rc, $aus);
}

/** Der Rechnername fuer UDP-Adressen: nie die Rueckschleife (Regeln/07). */
function vw_rechnername()
{
    $h = vw_host();
    if (substr_count($h, ':') === 1) {
        $h = substr($h, 0, strpos($h, ':'));
    }
    if (in_array(strtolower($h), array('', '127.0.0.1', 'localhost', '::1', '[::1]'), true)) {
        $g = gethostname();
        $h = ($g !== false && $g !== '') ? $g : 'loxberry';
    }
    return $h;
}

/** Die Vorlage "Volkswagen MQTT-Befehle" aus bb_vorlage() (CRLF, /dev/udp/<rechner>/<Udpinport>). array(Name, Inhalt|''). */
function vw_vorlage_befehle()
{
    list($l) = vw_bruecke_liste();
    if ($l === null) {
        return array('VQ_volkswagenid_mqtt.xml', '');
    }
    $bp = bb_pfade();
    $port = $bp ? bb_broker($bp)['udpin'] : 11884;
    return array('VQ_volkswagenid_mqtt.xml', bb_vorlage($l, vw_rechnername(), $port));
}

/* ---------------- G4/G5: Haus-Quellen fuer den Reiter Test ---------------- */

/** Welche Haus-Quellen liest der Dienst bei dieser Konfiguration? Name => Satz des Rueckfalls. Dieselbe Bedingung wie haus_themen() in bin/vw.py. */
function vw_haus_quellen($cfg = null)
{
    if ($cfg === null) {
        $cfg = vw_config(false);
    }
    $q = array();
    if (!empty($cfg['abfahrt_ein']) && !empty($cfg['haus_abfahrt_ein'])) {
        $q['abfahrt'] = 'HAUS.RUECK_ABFAHRT';
    }
    if ((!empty($cfg['abfahrt_ein']) && !empty($cfg['vorklima_anwesend_ein']))
        || (!empty($cfg['ankunft_ein']) && trim((string) $cfg['ankunft_quelle']) !== '')) {
        $q['anwesenheit'] = 'HAUS.RUECK_ANWESENHEIT';
    }
    if (!empty($cfg['haus_strompreis_ein'])
        || ($cfg['ladeempf_quelle'] === 'haus' && (string) $cfg['empf_grenze'] !== '')) {
        $q['strompreis'] = 'HAUS.RUECK_STROMPREIS';
    }
    return $q;
}

/**
 * Die Zeilen der Haus-Quellen aus dem Zustand des Dienstes (zustand.json 'haus'):
 * Liste von array(Bezeichnung, 1|0, Text). Die Oberflaeche liest nur, was der Dienst
 * gesehen hat (dieselbe Regel wie beim Horcher).
 */
function vw_haus_pruefzeilen($cfg = null)
{
    $z = vw_zustand();
    $h = isset($z['haus']) && is_array($z['haus']) ? $z['haus'] : array();
    $aus = array();
    foreach (vw_haus_quellen($cfg) as $q => $rueck) {
        $e = isset($h[$q]) && is_array($h[$q]) ? $h[$q] : array();
        $bez = sprintf(vw_t('HAUS.ZEILE'), 'haus/' . $q);
        if (!empty($e['frisch'])) {
            $aus[] = array($bez, 1, sprintf(vw_t('HAUS.FRISCH'), isset($e['alter']) ? (int) $e['alter'] : 0));
        } elseif (isset($e['seit']) && (int) $e['seit'] > 0) {
            $aus[] = array($bez, 0, sprintf(vw_t('HAUS.SCHWEIGT'), max(0, (int) round((time() - (int) $e['seit']) / 60)))
                . ' ' . vw_t($rueck));
        } else {
            $aus[] = array($bez, 0, vw_t('HAUS.NIE') . ' ' . vw_t($rueck));
        }
    }
    return $aus;
}

/** G5: Zeile Vorklimatisierung im Reiter Test aus vorklima.json des Dienstes: array(1|0|2, Text) oder null (aus). */
function vw_vorklima_pruefzeile($cfg = null)
{
    if ($cfg === null) {
        $cfg = vw_config(false);
    }
    if (empty($cfg['abfahrt_ein'])) {
        return null;
    }
    $nr = (string) max(1, (int) $cfg['abfahrt_fahrzeug']);
    $d = vw_json_lesen(vw_paths()['datadir'] . '/vorklima.json');
    $m = (isset($d['vorklima'][$nr]) && is_array($d['vorklima'][$nr])) ? $d['vorklima'][$nr] : array();
    if (!vw_fahrzeug_suchen(vw_fahrzeuge(), $nr) && vw_fahrzeuge()) {
        return array(0, sprintf(vw_t('HAUS.VK_FZ_FEHLT'), $nr));
    }
    if (!isset($m['kennung'])) {
        return array(2, sprintf(vw_t('HAUS.VK_NICHTS'), $nr));
    }
    $st = !empty($m['aufgegeben']) ? 0 : 1;
    return array($st, sprintf(vw_t('HAUS.VK_STAND'), $nr, date('H:i', (int) $m['kennung']),
        isset($m['versuche']) ? (int) $m['versuche'] : 0,
        !empty($m['erfolg']) ? vw_t('HAUS.VK_ERFOLG') : (!empty($m['mild']) ? vw_t('HAUS.VK_MILD')
            : (!empty($m['aufgegeben']) ? vw_t('HAUS.VK_AUFGEGEBEN') : vw_t('HAUS.VK_OFFEN')))));
}

/* ---------------- G8-Zusatz: Testmeldung an SignalBot (Reiter Einstellungen) ---------------- */

/**
 * Die Zeile des Dienstes "SIGNAL_TEST;ERGEBNIS=<e>;TEXT=<t>" lesen (Rein). Rueckgabe
 * array(Ergebnis, Text) mit Ergebnis angenommen|abgelehnt|keine_antwort|aus|nicht_moeglich.
 * Unbekanntes oder fehlendes Ergebnis zaehlt als nicht_moeglich - nie als angenommen.
 */
function vw_signal_test_lesen(array $zeilen)
{
    foreach ($zeilen as $z) {
        if (preg_match('/^SIGNAL_TEST;ERGEBNIS=([a-z_]+);TEXT=(.*)$/', trim((string) $z), $m)
            && in_array($m[1], array('angenommen', 'abgelehnt', 'keine_antwort', 'aus', 'nicht_moeglich'), true)) {
            return array($m[1], substr($m[2], 0, 200));
        }
    }
    return array('nicht_moeglich', '');
}

/**
 * Testmeldung an SignalBot: der Dienst (vw.py --signal-test) sendet einen festen Satz an
 * <signal_praefix>/befehl/senden und wartet bis 5 s auf die Quittung der SignalBot-Bruecke.
 * Ab Werk wirkungslos: ist "Meldungen an SignalBot" aus, wird nichts gesendet.
 * Rueckgabe array(Ergebnis, Satz fuer die Oberflaeche).
 */
/** 0.9.54: der Block 'meldung' des gemeinsamen Moduls aus den gespeicherten Schluesseln signal_ein und signal_<anlass>
 *  (Entscheidung des Hausherrn 24.11.2026, F1: Einstellungen uebernehmen) - Sperre wie ab Werk. */
function vw_meld_aus_cfg($cfg)
{
    if (!is_array($cfg)) { return null; }
    $h = array();
    foreach (array('laden_fertig', 'laden_abbruch', 'offen', 'ausfall', 'vorklima', 'kabel') as $a) {
        $h[$a] = (isset($cfg['signal_' . $a]) && (string) $cfg['signal_' . $a] === '1') ? 1 : 0;
    }
    return array('ein' => !empty($cfg['signal_ein']) ? 1 : 0, 'haken' => $h,
                 'sperre_min' => defined('MELD_SPERRE_VORGABE') ? MELD_SPERRE_VORGABE : 60);
}

function vw_signal_test($cfg = null)
{
    if ($cfg === null) {
        $cfg = vw_config(false);
    }
    if (empty($cfg['signal_ein'])) {
        return array('aus', vw_t('SIGNAL.T_AUS'));
    }
    /* 0.9.54 (Entscheidung des Hausherrn 24.11.2026, F1): ueber das gemeinsame Modul (haus/meldung/<ordner>, Quittung). */
    list($ok, $satz) = vw_meld_test();
    return array($ok ? 'angenommen' : 'keine_antwort', $satz);
}


/* ---------------- Healthcheck (Nachtrag 29.10.2026, bin/healthcheck) ---------------- */

/**
 * Das Urteil des LoxBerry-Healthchecks (bin/healthcheck), rein - Form von Renault NG 2.1.20
 * (rn_gesund_urteil/rn_gesund_fakten). Regeln/03 :73 (Skala 3 Fehler, 4 Warnung, 5 in Ordnung, 6 Hinweis),
 * Regeln/04 :809 (nie auf einen einzelnen Abruf: geurteilt wird ueber das ALTER von Lebenszeichen und letztem
 * gelungenem Abruf), Regeln/04 :826 (ein Text nennt nur Zustaende, die in derselben Verzweigung gemessen sind).
 * $f: eingerichtet (bool), soll (bool, Sollmerker), pid (int; 0 = kein Prozess des Plugins - gefunden ueber
 * /proc/<pid>/cmdline, die PID-Datei allein genuegt nicht), start_alter_s (int, -1 = unbekannt),
 * leben_alter_s (int, -1 = keins), takt_s (int), erfolg_alter_s (int, -1 = noch nie), fehler_folge (int),
 * fahrzeuge (int), mqtt_ein (bool), gateway (array gefunden/autostart/udpport), broker_fehler (bool|null,
 * null = keine Aussage), v2 (array(lage, Text)), bruecke_soll (bool), bruecke_laeuft (bool|null).
 * Rueckgabe array(status, Text); der Text traegt keine Zugangsdaten, VIN, Kennzeichen oder Fahrzeugnamen.
 */
function vw_gesund_urteil(array $f)
{
    $f += array('eingerichtet' => false, 'soll' => false, 'pid' => 0, 'start_alter_s' => -1, 'leben_alter_s' => -1,
                'takt_s' => 300, 'erfolg_alter_s' => -1, 'fehler_folge' => 0, 'fahrzeuge' => 0, 'mqtt_ein' => false,
                'gateway' => array(), 'broker_fehler' => null, 'v2' => array(null, ''), 'bruecke_soll' => false,
                'konto_leer' => false, 'bekannt' => false, 'leer_alter_s' => -1,
                'bruecke_laeuft' => null);
    if (!$f['eingerichtet']) {
        return array(6, 'nicht eingerichtet - Zugangsdaten im Reiter Einstellungen eintragen');
    }
    $pid = (int) $f['pid'];
    if (!$f['soll'] && $pid <= 0) {
        return array(6, 'Abrufdienst angehalten (so eingestellt, kein Fehler) - Start im Reiter Einstellungen');
    }
    $befunde = array();
    $status = 5;
    $setze = function ($s, $t) use (&$status, &$befunde) {
        if ($s < $status) {
            $status = $s;
        }
        $befunde[] = $t;
    };
    $takt = max(60, (int) $f['takt_s']);
    if ($pid <= 0) {
        $setze(3, 'Abrufdienst soll laufen, es laeuft aber keiner');
    } else {
        $a = (int) $f['leben_alter_s'];
        $g = max(600, 3 * $takt);
        if ($a < 0) {
            $setze(4, 'Abrufdienst laeuft, hat aber noch kein Lebenszeichen geschrieben');
        } elseif ($a > $g) {
            $setze(3, sprintf('Abrufdienst laeuft, meldet sich aber seit %d min nicht mehr (erwartet hoechstens %d min)',
                (int) round($a / 60), (int) round($g / 60)));
        }
    }
    /* Nach einem Neustart (auch cron.reboot) zaehlt die Zeit SEIT DEM START: ein Erfolg von vor dem Herunterfahren
     * ist kein Befund ueber den laufenden Dienst. */
    $e = (int) $f['erfolg_alter_s'];
    $s0 = (int) $f['start_alter_s'];
    $seit_start = $pid > 0 && $s0 >= 0 && ($e < 0 || $e > $s0);
    $e_eff = $seit_start ? $s0 : $e;
    $folge = (int) $f['fehler_folge'] > 0 ? sprintf(' (%d Fehlversuche in Folge)', (int) $f['fehler_folge']) : '';
    $satz = $seit_start ? 'seit dem Start vor %d min kein gelungener Abruf' : 'letzter gelungener Abruf vor %d min';
    $nie = $pid > 0 && (int) $f['fahrzeuge'] === 0 && !$f['bekannt'];
    $leer = $nie && $f['konto_leer'];
    $eben = $nie && !$leer && $f['leer_alter_s'] >= 0 && $f['leer_alter_s'] <= max(10800, 6 * $takt);
    if ($f['konto_leer'] && $f['bekannt']) {
        $folge .= ' - das Konto fuehrt kein Fahrzeug mehr';
    }
    if ($leer) {
        $setze(4, 'Anmeldung in Ordnung, aber das Konto fuehrt kein Fahrzeug - Fahrzeug in der App des Herstellers '
            . 'hinzufuegen (Datenquelle Portal: im EU-Data-Act-Portal verbinden) oder den Abrufdienst im Reiter Einstellungen anhalten');
    } elseif ($eben) {
        $setze(4, sprintf('bei der letzten Antwort vor %d min kein Fahrzeug im Konto, seither kein gelungener Abruf',
            (int) round($f['leer_alter_s'] / 60)));
    } elseif ($e_eff < 0) {
        $setze(4, 'noch kein gelungener Abruf' . $folge);
    } elseif ($e_eff > max(3600, 6 * $takt)) {
        $setze(3, sprintf($satz, (int) round($e_eff / 60)) . $folge);
    } elseif ($e_eff > max(900, 3 * $takt)) {
        $setze(4, sprintf($satz, (int) round($e_eff / 60)) . $folge);
    }
    if ($f['mqtt_ein']) {
        $gw = is_array($f['gateway']) ? $f['gateway'] : array();
        if (empty($gw['gefunden']) || empty($gw['udpport'])) {
            $setze(4, 'MQTT eingeschaltet, aber kein MQTT-Gateway mit UDP-Eingang eingerichtet - es wird nichts gesendet');
        } elseif (empty($gw['autostart'])) {
            $setze(4, 'MQTT eingeschaltet, aber das MQTT-Gateway steht nicht auf Autostart');
        }
    }
    if ($f['broker_fehler'] === true) {
        $setze(4, 'keine Verbindung zum MQTT-Broker - Haus-Themen (Abfahrt, Anwesenheit, Strompreis) kommen nicht an');
    }
    if (!$leer && !$eben && is_array($f['v2']) && isset($f['v2'][0]) && $f['v2'][0] === 0) {
        $setze(4, 'Gateway V2: ' . (isset($f['v2'][1]) ? (string) $f['v2'][1] : ''));
    }
    if ($f['bruecke_soll'] && $f['bruecke_laeuft'] === false) {
        $setze(4, 'Befehle ueber MQTT eingeschaltet, aber die Befehlsbruecke steht');
    }
    if (!$befunde) {
        if ($seit_start) {
            return array(5, sprintf('in Ordnung - Abrufdienst laeuft seit %d min, %d Fahrzeug(e), seit dem Start noch '
                . 'kein gelungener Abruf', (int) round($s0 / 60), (int) $f['fahrzeuge']));
        }
        return array(5, sprintf('in Ordnung - Abrufdienst laeuft, %d Fahrzeug(e), letzter gelungener Abruf vor %d min',
            (int) $f['fahrzeuge'], (int) round($e / 60)));
    }
    return array($status, implode('; ', $befunde));
}

/** Die Fakten des Healthchecks - nur lesend: kein Netz, kein Broker, keine Anmeldung, keine Datei, kein Protokoll. */
function vw_gesund_fakten(array $cfg)
{
    clearstatcache();
    $p = vw_paths();
    $jetzt = time();
    $f = array();
    $f['eingerichtet'] = (bool) vw_zugang_da($cfg);
    $f['soll'] = (int) vw_dienst_soll() === 1;
    $f['pid'] = (int) vw_dienst_pid();
    /* Der Start des laufenden Dienstes: die PID-Datei, wenn sie genau diesen Prozess nennt. */
    $start = 0;
    $pf = $p['datadir'] . '/dienst.pid';
    if ($f['pid'] > 0 && is_file($pf) && (int) trim((string) @file_get_contents($pf)) === $f['pid']) {
        $start = (int) @filemtime($pf);
    }
    $f['start_alter_s'] = $start > 0 ? max(0, $jetzt - $start) : -1;
    $zu = json_decode((string) @file_get_contents($p['datadir'] . '/zustand.json'), true);
    $zu = is_array($zu) ? $zu : array();
    $zts = isset($zu['ts']) && is_numeric($zu['ts']) ? (int) $zu['ts'] : 0;
    $zu_frisch = $zts > 0 && $zts >= $start;          // vom laufenden Dienst geschrieben, nicht von einem frueheren
    $lox = json_decode((string) @file_get_contents($p['datadir'] . '/loxone.json'), true);
    $lox = is_array($lox) ? $lox : array();
    $f['takt_s'] = isset($cfg['intervall']) && is_numeric($cfg['intervall']) ? (int) $cfg['intervall'] : 300;
    if ($zu_frisch && isset($zu['intervall']) && is_numeric($zu['intervall'])) {
        $f['takt_s'] = (int) $zu['intervall'];
    }
    $lts = max($zts, $start);
    $f['leben_alter_s'] = $lts > 0 ? max(0, $jetzt - $lts) : -1;
    $ts = isset($lox['ts']) && is_numeric($lox['ts']) ? (int) $lox['ts'] : 0;
    $f['erfolg_alter_s'] = $ts > 0 ? max(0, $jetzt - $ts) : -1;
    $f['fahrzeuge'] = isset($lox['fahrzeuge']) && is_array($lox['fahrzeuge']) ? count($lox['fahrzeuge']) : 0;
    $f['fehler_folge'] = ($zu_frisch && isset($zu['fehler_folge']) && is_numeric($zu['fehler_folge']))
        ? (int) $zu['fehler_folge'] : 0;
    $f['bekannt'] = (bool) json_decode((string) @file_get_contents($p['datadir'] . '.nummern.json'), true);
    $lt = isset($zu['konto_leer_ts']) && is_numeric($zu['konto_leer_ts']) ? (int) $zu['konto_leer_ts'] : 0;
    $f['leer_alter_s'] = $lt > 0 && $lt <= $jetzt ? $jetzt - $lt : -1;
    $f['konto_leer'] = $zu_frisch && isset($zu['grund']) && $zu['grund'] === 'KEIN_FAHRZEUG';
    $f['mqtt_ein'] = !empty($cfg['mqtt_ein']);
    $f['gateway'] = vw_mqtt_zustand();
    $f['broker_fehler'] = null;
    if ($f['pid'] > 0 && $zu_frisch) {
        $gr = isset($zu['horcher_grund']) ? trim((string) $zu['horcher_grund']) : '';
        $f['broker_fehler'] = $gr !== '' && empty($zu['horcher']);
    }
    $f['v2'] = vw_v2_haken_lage($cfg);
    $f['bruecke_soll'] = !empty($cfg['befehle_mqtt_ein']);
    $f['bruecke_laeuft'] = null;
    if ($f['bruecke_soll'] && vw_bruecke_laden()) {
        $l = vw_bruecke_lage();
        $f['bruecke_laeuft'] = $l[0] === true;
    }
    return $f;
}

/**
 * 0.9.54 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): Zeile im Reiter Test -
 * faellt das gespeicherte Themen-Praefix auf einen gemeinsamen Bereich unter haus/? Speichern und Zurueckspielen
 * weisen ein solches Praefix ab; ein schon gespeichertes bleibt in Betrieb und ist hier rot, grau bei ausgeschaltetem MQTT.
 * Dazu der Vergleich der Liste mit der, die der Dienst in seinen Zustand schreibt (haus_bereiche).
 * Liste und Pruefung aus dem gemeinsamen Modul haus_bereiche.php. Rueckgabe array(stand, html).
 */
function vw_pruef_praefix_haus($cfg)
{
    $p = (trim((string) $cfg['mqtt_topic'], '/') !== '' ? trim((string) $cfg['mqtt_topic'], '/') : 'volkswagen');
    $b = hb_bereich($p);
    if ($b !== '') {
        if (!(!empty($cfg['mqtt_ein']))) {
            return array(-1, sprintf(vw_t('HAUSBEREICH.A_AUS'), vw_e($p), vw_e($b)));
        }
        return array(0, sprintf(vw_t('HAUSBEREICH.A_NEIN'), vw_e($p), vw_e($b)));
    }
    $z = (is_array(vw_zustand()) && isset(vw_zustand()['haus_bereiche'])) ? vw_zustand()['haus_bereiche'] : null;
    if (!is_array($z)) {
        return array(-1, sprintf(vw_t('HAUSBEREICH.A_UNBEKANNT'), vw_e($p)));
    }
    if ($z !== hb_bereiche()) {
        return array(0, sprintf(vw_t('HAUSBEREICH.A_LISTE'), vw_e(implode(', ', hb_bereiche())),
            vw_e(implode(', ', array_map('strval', $z)))));
    }
    return array(1, sprintf(vw_t('HAUSBEREICH.A_JA'), vw_e($p)));
}

if (!function_exists('vw_meld_block')) {

/* ---------------- Statusmeldungen an SignalBot (0.9.54, gemeinsames Modul meldung.php) ----------------
 *
 * Auftrag des Hausherrn 23.11.2026, Entscheidungen 23./24.11.2026: dieselben Anlaesse wie die Ansage, eigener Haken je
 * Anlass, ab Werk aus; Sperre, Bremse und Versand im Modul. Die Erkennung laeuft auch ohne Ausgabeart, wenn eine Meldung
 * eingeschaltet ist (vw_meld_aktiv()), und legt einen Anlass hin, wenn Ansage ODER Meldung ihn will
 * (vw_meld_will()); der Sender trennt die Wege wieder (vw_meld_nur_ansage()).
 */

/** Die meldbaren Anlaesse: Name => Beschriftung (dieselben wie die Ansage). */
function vw_meld_anlaesse()
{
    return array('laden_fertig' => vw_t('EINST.L_SIGNAL_LADEN_FERTIG'), 'laden_abbruch' => vw_t('EINST.L_SIGNAL_LADEN_ABBRUCH'), 'offen' => vw_t('EINST.L_SIGNAL_OFFEN'), 'ausfall' => vw_t('EINST.L_SIGNAL_AUSFALL'), 'vorklima' => vw_t('EINST.L_SIGNAL_VORKLIMA'), 'kabel' => vw_t('EINST.L_SIGNAL_KABEL'));
}

/** Die ab-Werk-Haken der Ansage dieser Linie: so stehen auch die Haken der Meldung, solange der Block nie gespeichert ist. */
function vw_meld_haken_vorgabe()
{
    return array('laden_fertig' => 1, 'laden_abbruch' => 1, 'offen' => 1, 'ausfall' => 1, 'vorklima' => 1, 'kabel' => 1);
}

/** Ist der Haken dieses Anlasses fuer die ANSAGE gesetzt? */
function vw_ansage_anlass_sprache($a, $cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    return false;     // die Ansage hat eigene Anlaesse; dieser Block meldet nur
}

/** Der wirksame Block 'meldung' fuer den Betrieb (ungueltig gespeichert gilt als aus und wird im Formular genannt). */
function vw_meld_block($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    list($b) = meld_block(vw_meld_aus_cfg($cfg), vw_meld_anlaesse(), vw_meld_haken_vorgabe());
    return $b;
}

/** Die Beanstandungen eines gespeicherten Blocks (leer = gueltig). */
function vw_meld_bean($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    list(, $f) = meld_block(vw_meld_aus_cfg($cfg), vw_meld_anlaesse(), vw_meld_haken_vorgabe());
    return $f;
}

/** Ist irgendein Anlass zur Meldung eingeschaltet? Dann laeuft die Erkennung auch ohne Ausgabeart. */
function vw_meld_aktiv($cfg = null)
{
    return meld_irgendein_an(vw_meld_block($cfg));
}

/** Will die Ansage ODER die Meldung diesen Anlass? */
function vw_meld_will($a, $cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    return vw_ansage_anlass_sprache($a, $cfg) || meld_anlass_an(vw_meld_block($cfg), (string) $a);
}

/** Der Kontext des Moduls: Datenordner (data/plugins/<ordner>, daraus der Absender) und Texte - wie bei der Ansage. */
function vw_meld_k()
{
    return vw_ansage_k();
}

/** Fuer die Ansage nur Eintraege, deren Ansage-Haken gesetzt ist; ein Eintrag ohne bekannten Anlass bleibt wie bisher. */
function vw_meld_nur_ansage(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $anl = vw_meld_anlaesse();
    $aus = array();
    foreach ($l as $e) {
        if (is_array($e) && array_key_exists(meld_anlass_von($e), $anl) && !vw_ansage_anlass_sprache(meld_anlass_von($e), $cfg)) { continue; }
        $aus[] = $e;
    }
    return $aus;
}

/** Die Eintraege an SignalBot melden. Protokoll: eine Zeile, wenn gesendet oder gescheitert (nie der Text). */
function vw_meld_senden(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $b = vw_meld_block($cfg);
    if (empty($b['ein']) || !$l) { return null; }
    $a = meld_regel_senden($l, $b, vw_meld_k());
    if ($a['regel'] === '' || in_array($a['regel'], array('BREMSE', 'STAND', 'ORDNER'), true)) {
        vw_ansage_protokoll(meld_regel_kurz($a));
    }
    return $a;
}

/** Der Knopf "Testmeldung senden": array(angenommen, Satz). Geht an Haken, Sperre und Bremse vorbei. */
function vw_meld_test()
{
    $r = meld_testmeldung(vw_meld_k());
    vw_ansage_protokoll('Testmeldung an SignalBot: ' . ($r[0] ? 'angenommen' : 'nicht angenommen'));
    return $r;
}

/** Der Block im Einstellungsformular (unter den Ansage-Regeln, im selben Formular), mit Lage und Knopf. */
function vw_meld_form_html($cfg = null)
{
    if ($cfg === null) { $cfg = vw_config(false); }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    $k = vw_meld_k();
    $o = array();
    $o[] = '<h3>' . $e(meld_t('TITEL', $k)) . '</h3>';
    $o[] = meld_formular_html(vw_meld_block($cfg), vw_meld_anlaesse(), array(), $k);
    list(, $lage) = meld_pruefzeile(vw_meld_block($cfg), vw_meld_bean($cfg), $k);
    $o[] = '<div class="sm-hilfe">' . $e(meld_t('F_TEST', $k) . ' ' . $lage) . '</div>';
    $o[] = '<div class="sm-knopfreihe"><button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="meld_test" value="1">'
         . $e(meld_t('K_TEST', $k)) . '</button></div>';
    return implode("\n", $o) . "\n";
}
}
