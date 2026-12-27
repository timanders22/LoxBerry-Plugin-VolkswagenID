<?php
/**
 * Volkswagen ID - Bedienoberflaeche
 *
 * Reiter: Einstellungen | MQTT | Einbindung in Loxone | Test | Logdateien
 *
 * Diese Datei ist NUR Oberflaeche. Der Datenabruf laeuft im Dienst
 * (bin/vw.py), der Miniserver spricht mit webfrontend/html/index.php.
 * Ein Plugin, das den Abruf hier erledigt, ist falsch gebaut - auch wenn es
 * funktioniert.
 *
 * Praefix 'vw_', weil LBWeb::lbheader() SDK-Globale setzt (unter anderem $cfg
 * aus der general.json als stdClass) und gleichnamige Plugin-Variablen
 * ueberschreiben wuerde.
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1, 'tts_ziel_loeschen' => 1,
    'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

/* Bibliothek einbinden. Sie liegt unter webfrontend/html/, weil der
 * Miniserver-Endpunkt sie ebenfalls braucht - installiert unter
 * .../html/plugins/<ordner>/, im Archiv unter ../html/. */
$vw_gefunden = false;
foreach (array(
    // installiert: <home>/webfrontend/htmlauth/plugins/<ordner>  ->
    //              <home>/webfrontend/html/plugins/<ordner>
    dirname(dirname(__DIR__)) . '/html/plugins/' . basename(__DIR__) . '/vw_lib.php',
    dirname(dirname(dirname(__DIR__))) . '/html/plugins/' . basename(__DIR__) . '/vw_lib.php',
    // im Archiv: <plugin>/webfrontend/htmlauth -> <plugin>/webfrontend/html
    dirname(__DIR__) . '/html/vw_lib.php',
) as $vw_kandidat) {
    if (is_file($vw_kandidat)) {
        require_once $vw_kandidat;
        $vw_gefunden = true;
        break;
    }
}
if (!$vw_gefunden) {
    echo '<p><b>Fehler:</b> vw_lib.php wurde nicht gefunden. Bitte das Plugin neu installieren.</p>';
    exit;
}
require_once __DIR__ . '/vw_test.php';

$vw_p = vw_paths();
if ($vw_p['home'] !== '' && is_file($vw_p['home'] . '/libs/phplib/loxberry_system.php')) {
    require_once $vw_p['home'] . '/libs/phplib/loxberry_system.php';
    require_once $vw_p['home'] . '/libs/phplib/loxberry_web.php';
}

/* ZUERST ABER: laeuft gerade eine Aktualisierung dieses Plugins?
 *
 * Zwischen dem Kopieren der neuen Dateien und dem Ende von postinstall.sh
 * ist config/plugins/<ordner>/ geloescht oder erst halb zurueckgelegt, die
 * Seite aber erreichbar. Am 18.09.2026 in WSL gemessen
 * (Pruefung-VolkswagenID-0.9.23/Pruefstaende/messe_luecke.sh): das
 * Formular des Reiters Einstellungen, in der Luecke unveraendert abgesendet,
 * schrieb zugang.json mit leerem Konto und leerem Passwort neu, und
 * postinstall.sh spielte die Zweitschrift danach nicht mehr zurueck (Fall
 * ui_post, ebenso ui_post_alt mit einer vorher geoeffneten Seite). Der Knopf
 * "Dienst starten" startete den Dienst mitten im pip-Lauf (Fall
 * pip_fenster).
 *
 * Solange die Marke aus preupgrade.sh gilt, zeigt die Seite deshalb nur
 * einen Hinweis: sie heilt nichts, sie erzeugt kein Aktionstoken, und sie
 * nimmt kein Formular an - auch keines, das vor der Aktualisierung
 * ausgeliefert wurde. Die Pruefung steht VOR vw_config() und vw_token(),
 * weil beide schreiben koennen. */
if (vw_upgrade_laeuft()) {
    if (class_exists('LBWeb', false)) {
        require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
        LBWeb::lbheader(plugin_kopftitel('Volkswagen ID', __DIR__), 'https://wiki.loxberry.de/', 'help.html');
    }
    echo '<div class="sm-wrap" style="max-width:980px;margin:0 auto;'
       . 'font-family:-apple-system,\'Segoe UI\',Roboto,sans-serif;color:#333;">' . "\n"
       . '<h1>Volkswagen ID</h1>' . "\n"
       . '<div style="border:1px solid #e0c060;border-left:4px solid #e0a020;'
       . 'background:#fdf8e8;border-radius:6px;padding:12px 14px;margin:12px 0;">'
       . '<b>' . vw_e(vw_t('HINWEIS.UPGRADE_LAEUFT')) . '</b> '
       . vw_e(vw_t('HINWEIS.UPGRADE_LAEUFT_TEXT')) . '</div>' . "\n"
       . '</div>' . "\n";
    if (class_exists('LBWeb', false)) {
        LBWeb::lbfooter();
    }
    exit;
}

vw_zugang_heilen();

/* ==================================================================
 * DIE REIHENFOLGE IST BAUVORSCHRIFT, NICHT GESCHMACKSSACHE
 * ==================================================================
 *
 *   1. Bibliothek laden                     (steht oben)
 *   2. Konfiguration lesen, Merkwort erzeugen
 *   3. WACHPOSTEN
 *   4. Reiterwahl
 *   5. ALLE Handler - darunter jeder Download, der mit exit endet
 *   6. ERST JETZT LBWeb::lbheader()
 *   7. HTML
 *
 * Zu 5 und 6: stand der Kopf davor, war er beim Aufruf von header() schon
 * geschrieben - "Cannot modify header information", und der Knopf
 * "Einstellungen sichern" lieferte eine Seite mit angehaengtem JSON statt
 * einer Datei. Am PHP-CLI ist das unsichtbar: header() ist dort wirkungslos
 * und headers_sent() immer falsch.
 *
 * Zu 3 und 4: der Wachposten steht VOR der Reiterwahl. Sonst uebernimmt sie
 * das activetab eines abgewiesenen POST, und ein fremdes Formular kann
 * wenigstens noch den Reiter umschalten.
 * ================================================================== */

$vw_meldungen = array();   // Erfolgsmeldungen
$vw_fehler = array();      // Beanstandungen - gesammelt, nicht ueberschrieben
/* Drei weitere Toepfe seit dem Durchgang 02.10.2026 (O9, O7): ein Knopf, der
 * nichts speichert, meldet sein Scheitern nicht unter "Es wurde nichts
 * gespeichert - bitte berichtigen" (bis 0.9.26 gemessen F7, F14, E1/E2). */
$vw_stoerungen = array();  // ein Vorgang ist nicht gelungen
$vw_unklar = array();      // eingereiht, Ergebnis unbekannt
$vw_hinweise = array();    // zur Kenntnis, gespeichert wurde trotzdem
$vw_lagekasten = array();  // Lage der Konfiguration beim ersten Lesen (O8)
$vw_eingaben = null;       // X-2: das beanstandete Formular samt Eingaben
$vw_teil = false;          // es wurde etwas gespeichert, aber nicht alles
$vw_testausgabe = '';
$vw_post = (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST';
/* Ob die Anfrage ein POST WAR - auch dann, wenn der Wachposten sie abweist.
 * Jeder POST endet mit einer Umleitung (O1). */
$vw_ist_post = $vw_post;

/** Die Eingaben eines beanstandeten Formulars fuer X-2 (Regeln/04): nur Text,
 *  gueltiges UTF-8, hoechstens 2100 Byte. Passwort und S-PIN reisen nie mit. */
function vw_eingaben_sammeln($formular, $felder, $falsch)
{
    $werte = array();
    foreach ($felder as $f) {
        $zt = explode('.', $f);
        if (count($zt) === 2) {     // Welle Mehrfach-Ziele (0.9.33): die Tabelle kommt als name[N], reist als name.N
            if (isset($_POST[$zt[0]]) && is_array($_POST[$zt[0]]) && isset($_POST[$zt[0]][$zt[1]])
                && is_string($_POST[$zt[0]][$zt[1]]) && strlen($_POST[$zt[0]][$zt[1]]) <= 2100
                && preg_match('//u', $_POST[$zt[0]][$zt[1]])) {
                $werte[$f] = $_POST[$zt[0]][$zt[1]];
            }
            continue;
        }
        if (isset($_POST[$f]) && is_string($_POST[$f]) && strlen($_POST[$f]) <= 2100
            && preg_match('//u', $_POST[$f])) {
            $werte[$f] = $_POST[$f];
        }
    }
    return array('formular' => $formular, 'werte' => $werte,
                 'falsch' => array_values(array_unique($falsch)));
}

/* ---- X-2 (O3, Durchgang 02.10.2026): Werte und Markierung nach einer
 * Beanstandung. Bis 0.9.26 zeigte das Formular danach die gespeicherten Werte,
 * und kein Feld war markiert (gemessen F2: intervall='300' statt 'abc'). ---- */
function vw_fa($formular)
{
    global $vw_eingaben;
    return is_array($vw_eingaben) && isset($vw_eingaben['formular'])
        && $vw_eingaben['formular'] === $formular;
}
/** Wert eines Feldes: nach einer Beanstandung die Eingabe, sonst der gespeicherte. */
function vw_fw($formular, $feld, $gespeichert)
{
    global $vw_eingaben;
    if (vw_fa($formular) && isset($vw_eingaben['werte'][$feld])
        && is_string($vw_eingaben['werte'][$feld])) {
        return $vw_eingaben['werte'][$feld];
    }
    return (string) $gespeichert;
}
/** Haken: nach einer Beanstandung so, wie er abgeschickt wurde. */
function vw_fh($formular, $feld, $gespeichert)
{
    global $vw_eingaben;
    if (!vw_fa($formular)) {
        return (bool) $gespeichert;
    }
    return isset($vw_eingaben['werte'][$feld]);
}
/** Markierung eines beanstandeten Feldes (Attribute, schon maskiert). */
function vw_fm($feld)
{
    global $vw_eingaben;
    return (is_array($vw_eingaben) && isset($vw_eingaben['falsch'])
            && in_array($feld, $vw_eingaben['falsch'], true))
        ? ' class="sm-beanstandet" aria-invalid="true"' : '';
}
/** Ein beanstandetes Zahlenfeld wird als Textfeld gezeigt - sonst verwirft der
 *  Browser die Eingabe "abc", und X-2 zeigte ein leeres Feld. */
function vw_ftyp($feld)
{
    return vw_fm($feld) !== '' ? 'text' : 'number';
}

/* ---------------- 2. Konfiguration und Merkwort ---------------- */
$vw_cfg = vw_config();
/* DIE ERSTE LAGE WIRD GEMERKT, BEVOR vw_token() SCHREIBT (O8, Durchgang
 * 02.10.2026). Bis 0.9.26 sah bei abgeschnittener vw.json ohne Zweitschrift
 * niemand etwas: ein neues Token entstand still, kein Kasten nannte die Lage,
 * und die Testzeile zeigte einen Haken (gemessen K1, K3). */
$vw_lage_erst = vw_config_lage_erst();
$vw_token = vw_token();
$vw_lage = vw_config_lesen(true);
if ($vw_lage_erst['lage'] !== 'ok') {
    $vw_lagekasten[] = array($vw_lage_erst['lage'] === 'kaputt' ? 'sm-fehler' : 'sm-warnung',
        '<b>' . vw_e(vw_t('ALLG.KONFIGLAGE')) . '</b> '
        . vw_t('ALLG.KONFIG_' . strtoupper($vw_lage_erst['lage'])));
}
if (!empty($GLOBALS['vw_token_erzeugt'])) {
    $vw_lagekasten[] = array($vw_lage_erst['lage'] === 'kaputt' ? 'sm-fehler' : 'sm-warnung',
                             vw_t('ALLG.TOKEN_ERZEUGT'));
}

/* ==================================================================
 * 3. WACHPOSTEN
 * ==================================================================
 *
 * htmlauth schuetzt gegen den unangemeldeten Aufruf - nicht dagegen, dass der
 * Browser eines angemeldeten Bedieners ein Formular abschickt, das auf einer
 * fremden Seite steht. Bis 0.9.9 gab es das Merkmal nicht, obwohl der
 * Kommentar an dieser Stelle es beschrieb. Am Pruefstand gemessen
 * (27.08.2026): ein einziger fremder POST erzeugte ein neues Aktionstoken
 * (danach beantwortet der Endpunkt jeden Virtuellen Ausgang mit 403, und ein
 * Virtueller Ausgang wertet die Antwort nicht aus - der Ausfall bleibt still),
 * ein zweiter legte einen Klimabefehl in die Warteschlange, ein dritter
 * loeschte die Volkswagen-Zugangsdaten samt Zweitschrift.
 *
 * Geprueft wird an EINER Stelle vor allen Handlern, und faellt die Pruefung
 * durch, wird $_POST bis auf den aktiven Reiter GELEERT. Das ist mit Absicht
 * gruendlicher als eine Abfrage vor jedem Handler: der naechste Handler, den
 * jemand ergaenzt, ist damit von selbst mitgeschuetzt. Ein Schutz, den man
 * beim Erweitern vergessen kann, ist keiner.
 *
 * Und es wird GEMELDET. Ein Formular, das wortlos nichts tut, schickt den
 * Anwender auf die Suche nach einem Fehler, den es nicht gibt.
 * ================================================================== */
if ($vw_post && !vw_formtoken_ok($vw_cfg)) {
    $vw_behalten = isset($_POST['activetab']) && is_string($_POST['activetab'])
                 ? $_POST['activetab'] : null;
    $_POST = array();
    if ($vw_behalten !== null) {
        $_POST['activetab'] = $vw_behalten;
    }
    $vw_post = false;
    $vw_fehler[] = vw_t('ALLG.WACHPOSTEN');
}

/* ---------------- 4. Reiterwahl ----------------
 * EINE Quelle fuer Reihenfolge, Positivliste und Beschriftung.
 *
 * Bis 0.9.0 standen die Reiternamen an drei Stellen: in diesem Muster, in
 * der Reiterleiste und in den Flaechen-ids. Wer einen Reiter ergaenzt
 * und eine davon vergisst, bekommt keinen Fehler, sondern eine Seite, die
 * nach jedem Absenden auf Einstellungen zurueckspringt. */
$vw_reiter_ids = array('settings', 'schaubild', 'mqtt', 'loxone', 'verlauf', 'test', 'log');
$vw_muster = '/^tab-(' . implode('|', $vw_reiter_ids) . ')\z/';
$vw_tab = 'tab-settings';
if (isset($_POST['activetab']) && is_string($_POST['activetab'])
    && preg_match($vw_muster, (string) $_POST['activetab'])) {
    $vw_tab = (string) $_POST['activetab'];
} elseif (isset($_GET['form']) && is_string($_GET['form'])
          && preg_match($vw_muster, 'tab-' . (string) $_GET['form'])) {
    $vw_tab = 'tab-' . (string) $_GET['form'];
}

/* ==================================================================
 * 5. HANDLER - alle vor lbheader()
 * ================================================================== */

/* ---------------- Vorlagen herunterladen ----------------
 * Fuenf Eingangsarten, dazu die Ausgangsvorlage und die MQTT-Vorlage. Bis
 * 0.9.9 gab es nur den Status-Eingang fuer Fahrzeug 1. */
/* Gruppe 41 (G2): Vorlage "Befehle ueber MQTT" aus der Befehlsbruecke (bb_vorlage(), CRLF). */
if ($vw_post && isset($_POST['vorlage_befehle'])) {
    list($vw_name, $vw_inhalt) = vw_vorlage_befehle();
    if ($vw_inhalt !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $vw_name . '"');
        header('Content-Length: ' . strlen($vw_inhalt));
        echo $vw_inhalt;
        exit;
    }
    $vw_fehler[] = vw_t('BEFEHL.T_NICHT_DA');
    $vw_tab = 'tab-mqtt';
}
if ($vw_post && isset($_POST['vorlage'])) {
    $vw_nr = isset($_POST['vorlage_nr']) && preg_match('/^[0-9]{1,2}\z/', (string) $_POST['vorlage_nr'])
           ? (int) $_POST['vorlage_nr'] : 1;
    $vw_art = (string) $_POST['vorlage'];
    if ($vw_art === 'befehle') {
        list($vw_name, $vw_inhalt) = vw_vorlage_vo($vw_nr);
    } elseif ($vw_art === 'mqtt') {
        list($vw_name, $vw_inhalt) = vw_vorlage_mqtt($vw_nr);
    } elseif (in_array($vw_art, vw_vorlagenarten(), true)) {
        list($vw_name, $vw_inhalt) = vw_vorlage($vw_nr, $vw_art);
    } else {
        $vw_name = '';
        $vw_inhalt = '';
        $vw_fehler[] = vw_t('LOX.VORLAGE_UNBEKANNT');
    }
    if ($vw_name !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $vw_name . '"');
        echo $vw_inhalt;
        exit;
    }
}

/* ---------------- Einstellungen sichern ----------------
 *
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken. Ohne ihn
 * stuenden nach dem Zurueckspielen alle Felder richtig, und das Plugin
 * kaeme trotzdem nicht an die Anlage; die Datei waere wertlos. Damit
 * traegt sie ein Geheimnis, und der Hinweis am Knopf sagt das.
 *
 * Der Handler steht hier oben, nicht unten: bis 0.9.9 stand er NACH dem
 * Laden der Anzeigewerte, und das Zurueckspielen zeigte danach jeden Wert
 * auf altem Stand. */
if ($vw_post && isset($_POST['vw_sichern'])) {
    $vw_js = vw_sicherung_schreiben();
    if ($vw_js !== false) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="volkswagenid_einstellungen_'
               . date('Ymd_His') . '.json"');
        echo $vw_js;
        exit;
    }
    $vw_fehler[] = vw_t('EINST.SICH_SCHREIBFEHLER');
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * is_uploaded_file() ZUERST: ohne diese Pruefung liesse sich jede Datei des
 * Servers unterschieben. Dann die Groessengrenze - eine Sicherung dieses
 * Plugins ist wenige Kilobyte gross; alles darueber wird gar nicht gelesen.
 *
 * Nach dem Uebernehmen wird der Zwischenspeicher der Konfiguration geleert
 * und alles neu gelesen. Bis 0.9.9 fehlte das: die Datei trug danach die
 * neuen Werte, die Seite zeigte neunzehnmal das alte Aktionstoken und jedes
 * Feld auf altem Stand. Wer daraufhin auf Speichern drueckte - naheliegend,
 * weil es aussah, als sei nichts angekommen -, schrieb den alten Stand
 * zurueck. Gemessen am 27.08.2026. */
if ($vw_post && isset($_POST['vw_zurueck'])) {
    /* 0.9.45: Haken, hochgeladene Datei und Groessengrenze prueft das gemeinsame Sicherungsmodul
     * (sicherung_eingang(), Modul 1.1.0, Entscheidung des Hausherrn 12.11.2026) - in jeder Linie gleich, und
     * vor is_uploaded_file() steht der Haken zurueck_ok: ohne ihn wird nichts gelesen und nichts geaendert. */
    list($vw_roh, $vw_ein_ab) = sicherung_eingang(vw_sicherung_beschreibung(), $_POST, $_FILES, 'vw_sicherung');
    if ($vw_ein_ab !== null) {
        $vw_ein_m = sicherung_meldungen(vw_sicherung_beschreibung(), $vw_ein_ab);
        foreach ($vw_ein_m['fehler'] as $vw_ein_x) { $vw_fehler[] = $vw_ein_x; }
    } else {
        /* 0.9.45: das gemeinsame Sicherungsmodul (sicherung_zurueckspielen(), Beschreibung
         * vw_sicherung_beschreibung()) liest, prueft, verwirft Unbekanntes mit Namen, laesst leere Werte
         * den bisherigen stehen und aendert bei einer Beanstandung GAR NICHTS (alle Beanstandungen, nicht
         * nur die erste). Eine zur Haelfte uebernommene Konfiguration ist schlimmer als die alte, und man
         * sieht es ihr nicht an. Die Schritte dieser Linie davor und danach stehen in den Rueckrufen -
         * dieselben wie bis 0.9.44. */
        $vw_b = vw_sicherung_beschreibung();
        $vw_spaet = array();
        $vw_b['vorbereiten'] = function ($neu, $jetzt, $r) use (&$vw_spaet) {
            list($neu, $vw_spaet) = vw_sicherung_vorbereiten($neu, $jetzt, $r);
            return $neu;
        };
        /* vw_config_speichern() schreibt Konfiguration UND Zweitschrift und leert den Zwischenspeicher
         * (bis 0.9.9 zeigte die Seite danach den alten Stand); das Modul misst danach, ob die Zweitschrift
         * inhaltsgleich ist. */
        $vw_b['speichern'] = function ($neu) { return vw_config_speichern($neu); };
        $vw_b['zweitschrift'] = function () { $p = vw_paths(); return array($p['config'], $p['sicherung']); };
        $vw_b['nachziehen'] = function ($neu, $jetzt, $r) use (&$vw_fehler, &$vw_teil, &$vw_spaet) {
            $h = array();
            /* O7: ein leeres Token in der Datei - das geltende bleibt (Regel 3 des Moduls), und die Seite
             * sagt es oben. */
            if (in_array('aktionstoken', $r['leer_behalten'], true)) {
                $h[] = vw_t('EINST.SICH_TOKEN_LEER');
            }
            /* Welle Mehrfach-Ziele (0.9.33): fehlte die Liste der weiteren Ziele in der Sicherung (aeltere
             * Fassung), gelten die jetzigen weiteren Ziele - der Hinweis nennt sie. */
            if ($vw_spaet) {
                $h[] = sprintf(vw_t('EINST.SICH_SPAET'), vw_e(implode(', ', $vw_spaet)));
            }
            /* Nr. 36 b und Gruppe 41: eine Sicherung von 0.9.28 bzw. 0.9.32 oder frueher kennt die
             * Sprachausgabe bzw. die Hausform nicht - deren Einstellungen bleiben, und die Seite sagt es. */
            if (array_intersect(vw_neue_schluessel_0933(), $r['fehlt_behalten'])) {
                $h[] = vw_t('EINST.SICH_OHNE_G41');
            }
            if (array_intersect(vw_ansage_neue_schluessel(), $r['fehlt_behalten'])) {
                $h[] = vw_t('EINST.SICH_OHNE_ANSAGE');
            }
            /* O6: die Zugangsdaten aus der Sicherung, geprueft wie im Formular; leere Felder behalten den
             * vorhandenen Wert. zugang.json entsteht mit 0600 (vw_zugang_speichern()). */
            $zg = isset($r['teile']['zugang']) && is_array($r['teile']['zugang']) ? $r['teile']['zugang'] : null;
            if ($zg === null) {
                $h[] = vw_t('EINST.SICH_OHNE_ZUGANG');
            } elseif (vw_zugang_speichern($zg['email'], $zg['passwort'], $zg['spin'], $zg['portal_email'],
                                          $zg['portal_passwort'])) {
                $h[] = vw_t('EINST.SICH_ZUGANG_UEBERNOMMEN');
            } else {
                $vw_fehler[] = vw_t('EINST.FEHLER_ZUGANG_SPEICHERN');
                $vw_teil = true;
            }
            /* Den Dienst nachziehen und SAGEN, was mit ihm geschehen ist. Der Dienst liest die Konfiguration
             * bei jedem Takt neu; ein Neustart ist deshalb nur noetig, wenn er gerade laeuft und der Takt lang
             * ist. Gesagt wird es in jedem Fall. */
            if (vw_dienst_pid() > 0) {
                list($dok, $daus) = vw_dienst('restart');
                $h[] = $dok ? vw_t('EINST.SICH_DIENST_NEU') : vw_t('EINST.SICH_DIENST_FEHL') . ' ' . vw_e($daus);
            } else {
                $h[] = vw_t('EINST.SICH_DIENST_AUS');
            }
            return $h;
        };
        /* Eine Protokollzeile: Zahlen und Namen, nie Werte; zurueckgespielt als INFO, abgewiesen als WARNING. */
        $vw_b['log'] = function ($z) {
            $p = vw_paths();
            if ($p['logdir'] !== '' && !is_dir($p['logdir'])) { @mkdir($p['logdir'], 0775, true); }
            if (strpos((string) $z, 'Sicherung zurueckgespielt') === 0) { vw_ansage_protokoll($z); } else { vw_log_zeile($z); }
        };
        $vw_r = sicherung_zurueckspielen($vw_b, $vw_roh);
        $vw_m = sicherung_meldungen($vw_b, $vw_r);
        foreach ($vw_m['fehler'] as $vw_x) { $vw_fehler[] = $vw_x; }
        foreach ($vw_m['hinweise'] as $vw_x) { $vw_meldungen[] = $vw_x; }
    }
    $vw_tab = 'tab-settings';
}

/* ---------------- Einstellungen speichern ----------------
 *
 * BEI EINER BEANSTANDUNG WIRD NICHTS GESPEICHERT (O2, Durchgang 02.10.2026;
 * Entscheidungen 16 und 19) - auch nicht die Zugangsdaten im selben Zug. Bis
 * 0.9.26 wurde vw_zugang_speichern() VOR der Abfrage auf Beanstandungen
 * gerufen: intervall=abc zusammen mit einem neuen Konto speicherte das Konto,
 * und die Kopfzeile behauptete "Es wurde nichts gespeichert" (gemessen F2).
 * Die Eingaben kommen markiert zurueck (X-2, O3). Ein GELEERTES E-Mail-Feld
 * loescht nichts mehr, es wird beanstandet; geloescht wird nur ueber den Haken
 * "Zugangsdaten loeschen" (O10; bis 0.9.26 stand danach email='' in der Datei,
 * und jedes weitere Speichern wurde abgewiesen, F16). Nichts wird still
 * veraendert (O4/O5): keine entfernten Zeichen, eine Liste ist eine
 * Beanstandung. */
if ($vw_post && isset($_POST['speichern'])) {
    $vw_cfg = vw_config();
    $vw_falsch = array();

    /* Die Grenzen kommen aus vw_regeln() - derselben Quelle, gegen die auch
     * die Sicherungsdatei und die Konfiguration beim Lesen geprueft werden.
     * Eine zweite Wahrheit ueber zulaessige Werte gibt es nicht. */
    $vw_regeln = vw_regeln();
    $vw_zahlfelder = array('intervall', 'takt_wartung', 'temp_min', 'temp_max', 'verlauf_tage',
                           'wartezeit', 'wartezeit_endpunkt', 'heim_radius', 'abstand_abruf',
                           'befehle_stunde', 'entprellung', 'abfahrt_vorlauf', 'abfahrt_temp');
    foreach ($vw_zahlfelder as $vw_feld) {
        $vw_name = vw_t('EINST.L_' . strtoupper($vw_feld));
        $vw_roh = isset($_POST[$vw_feld]) ? $_POST[$vw_feld] : '';
        if (!is_string($vw_roh)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_wert = trim($vw_roh);
        if (!preg_match('/^[0-9]+$/', $vw_wert)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_ZAHL'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        list($vw_ok2, $vw_rein) = vw_wert_pruefen($vw_feld, $vw_wert);
        if (!$vw_ok2) {
            $vw_g = $vw_regeln[$vw_feld];
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_BEREICH'), $vw_name, $vw_g[1], $vw_g[2]);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_cfg[$vw_feld] = $vw_rein;
    }
    if (!in_array('temp_min', $vw_falsch, true) && !in_array('temp_max', $vw_falsch, true)
        && $vw_cfg['temp_min'] > $vw_cfg['temp_max']) {
        $vw_fehler[] = vw_t('EINST.FEHLER_TEMP_TAUSCH');
        $vw_falsch[] = 'temp_min';
        $vw_falsch[] = 'temp_max';
    }

    $vw_cfg['steuerung_ein'] = isset($_POST['steuerung_ein']) ? 1 : 0;
    $vw_cfg['zugriff_erzwingen'] = isset($_POST['zugriff_erzwingen']) ? 1 : 0;
    $vw_cfg['eingreifend_ein'] = isset($_POST['eingreifend_ein']) ? 1 : 0;
    $vw_cfg['abfahrt_ein'] = isset($_POST['abfahrt_ein']) ? 1 : 0;
    $vw_cfg['empf_kleiner'] = isset($_POST['empf_kleiner']) ? 1 : 0;

    /* 0.9.44: Datenquelle und Marke am Portal - Auswahlfelder, geprueft gegen
     * vw_regeln(). Ein fehlendes oder fremdes Feld wird beanstandet, nicht still
     * auf die Vorgabe gesetzt. Die alten Werte merken: aendert sich etwas, wird
     * der laufende Dienst nach dem Speichern neu gestartet (die Bibliothek wird
     * nur beim Start eingerichtet). */
    $vw_quelle_alt = array((string) $vw_cfg['quelle'], (string) $vw_cfg['portal_marke']);
    foreach (array('quelle', 'portal_marke') as $vw_feld) {
        $vw_name = vw_t('EINST.L_' . strtoupper($vw_feld));
        $vw_roh = isset($_POST[$vw_feld]) ? $_POST[$vw_feld] : '';
        if (!is_string($vw_roh)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        list($vw_ok2, $vw_rein) = vw_wert_pruefen($vw_feld, $vw_roh);
        if (!$vw_ok2) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_AUSWAHL'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_cfg[$vw_feld] = $vw_rein;
    }

    // 0.9.39: beide Zahlen aus der Karte zusammen ins Feld Breitengrad kopiert ("50.123, 8.456") - hier aufteilen,
    // wenn Laengengrad leer ist oder schon die zweite Zahl traegt. Eine Kommazahl allein ("51,3") bleibt eine Zahl.
    if (isset($_POST['heim_breite']) && is_string($_POST['heim_breite'])
        && !preg_match('/^\s*-?\d+,\d+\s*\z/', $_POST['heim_breite'])
        && preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*[,;\/ ]\s*(-?\d{1,3}(?:\.\d+)?)\s*\z/', $_POST['heim_breite'], $vw_pm)
        && (!isset($_POST['heim_laenge']) || !is_string($_POST['heim_laenge']) || trim($_POST['heim_laenge']) === ''
            || str_replace(',', '.', trim($_POST['heim_laenge'])) === $vw_pm[2])) {
        $_POST['heim_breite'] = $vw_pm[1]; $_POST['heim_laenge'] = $vw_pm[2];
    }
    /* Heimatort und Ladeempfehlung: Kommazahlen und Themen. Ein LEERES Feld
     * ist hier zulaessig und heisst "nicht eingerichtet" - es wird nicht zu 0
     * gemacht. Eine 0/0 waere ein Punkt im Atlantik, und jede Entfernung
     * daraus waere eine Zahl, die richtig aussieht. */
    foreach (array('heim_breite', 'heim_laenge', 'empf_grenze') as $vw_feld) {
        $vw_name = vw_t('EINST.L_' . strtoupper($vw_feld));
        $vw_roh = isset($_POST[$vw_feld]) ? $_POST[$vw_feld] : '';
        if (!is_string($vw_roh)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_wert = trim($vw_roh);
        if ($vw_wert === '') {
            $vw_cfg[$vw_feld] = '';
            continue;
        }
        list($vw_ok2, $vw_rein) = vw_wert_pruefen($vw_feld, $vw_wert);
        if (!$vw_ok2) {
            $vw_g = $vw_regeln[$vw_feld];
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_BEREICH'), $vw_name, $vw_g[1], $vw_g[2]);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_cfg[$vw_feld] = $vw_rein;
    }
    /* Ein Heimatort ist ein PAAR. Nur eine Haelfte ergibt keine Entfernung,
     * und ein Feld, das nichts bewirkt, ist schlimmer als ein fehlendes. */
    if (!in_array('heim_breite', $vw_falsch, true) && !in_array('heim_laenge', $vw_falsch, true)
        && ($vw_cfg['heim_breite'] === '') !== ($vw_cfg['heim_laenge'] === '')) {
        $vw_fehler[] = vw_t('EINST.FEHLER_HEIM_PAAR');
        $vw_falsch[] = 'heim_breite';
        $vw_falsch[] = 'heim_laenge';
    }
    foreach (array('empf_thema', 'abfahrt_thema') as $vw_feld) {
        $vw_name = vw_t('EINST.L_' . strtoupper($vw_feld));
        $vw_roh = isset($_POST[$vw_feld]) ? $_POST[$vw_feld] : '';
        if (!is_string($vw_roh)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        list($vw_ok2, $vw_rein) = vw_wert_pruefen($vw_feld, $vw_roh);
        if (!$vw_ok2) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_THEMA'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        $vw_cfg[$vw_feld] = $vw_rein;
    }
    /* Eine Grenze ohne Thema wirkt nicht, ein Thema ohne Grenze auch nicht. */
    if (!in_array('empf_thema', $vw_falsch, true) && !in_array('empf_grenze', $vw_falsch, true)
        && ($vw_cfg['empf_thema'] === '') !== ($vw_cfg['empf_grenze'] === '')
        && !($vw_cfg['ladeempf_quelle'] === 'haus' && $vw_cfg['empf_grenze'] !== '')) {
        $vw_fehler[] = vw_t('EINST.FEHLER_EMPF_PAAR');
        $vw_falsch[] = 'empf_thema';
        $vw_falsch[] = 'empf_grenze';
    }
    if ($vw_cfg['abfahrt_ein'] && $vw_cfg['abfahrt_thema'] === '' && empty($vw_cfg['haus_abfahrt_ein'])
        && !in_array('abfahrt_thema', $vw_falsch, true)) {
        $vw_fehler[] = vw_t('EINST.FEHLER_ABFAHRT_THEMA');
        $vw_falsch[] = 'abfahrt_thema';
    }

    /* Zugangsdaten: dieselbe Pruefung wie beim Zurueckspielen
     * (vw_zugang_pruefen()). Ein leer zurueckgegebenes Passwort- oder
     * S-PIN-Feld loescht nichts. Mit dem Haken "Zugangsdaten loeschen" wird
     * verworfen, was im selben Absenden in den Feldern stand - sonst waere
     * unklar, ob Loeschen oder Eintragen gewonnen hat. */
    $vw_loeschen = isset($_POST['zugang_loeschen']);
    $vw_zf = null;
    if (!$vw_loeschen) {
        $vw_zf = vw_zugang_pruefen(isset($_POST['email']) ? $_POST['email'] : '',
                                   isset($_POST['passwort']) ? $_POST['passwort'] : '',
                                   isset($_POST['spin']) ? $_POST['spin'] : '');
        foreach ($vw_zf['fehler'] as $vw_feld => $vw_text) {
            $vw_fehler[] = $vw_text;
            $vw_falsch[] = $vw_feld;
        }
        $vw_zg_alt = vw_zugang();
        if (!isset($vw_zf['fehler']['email']) && $vw_zf['email'] === '' && $vw_zg_alt['email'] !== '') {
            $vw_fehler[] = vw_t('EINST.FEHLER_EMAIL_LEER');
            $vw_falsch[] = 'email';
        }
        /* 0.9.44: Anmeldung am EU-Data-Act-Portal - dieselben Regeln. Ein geleertes
         * E-Mail-Feld loescht nichts (Haken "Zugangsdaten loeschen"). */
        $vw_zp = vw_portal_zugang_pruefen(isset($_POST['portal_email']) ? $_POST['portal_email'] : '',
                                          isset($_POST['portal_passwort']) ? $_POST['portal_passwort'] : '');
        foreach ($vw_zp['fehler'] as $vw_feld => $vw_text) {
            $vw_fehler[] = $vw_text;
            $vw_falsch[] = $vw_feld;
        }
        if (!isset($vw_zp['fehler']['portal_email']) && $vw_zp['email'] === '' && $vw_zg_alt['portal_email'] !== '') {
            $vw_fehler[] = vw_t('EINST.FEHLER_PORTAL_EMAIL_LEER');
            $vw_falsch[] = 'portal_email';
        }
        $vw_portal_neu = !$vw_zp['fehler'] && ($vw_zp['email'] !== $vw_zg_alt['portal_email'] || $vw_zp['passwort'] !== '');
        /* Quelle Portal ohne Anmeldung: der Dienst liefe nicht an - abgewiesen
         * (fail closed), nicht still gespeichert. */
        if (!in_array('quelle', $vw_falsch, true) && $vw_cfg['quelle'] === 'portal' && !$vw_zp['fehler']
            && (($vw_zp['email'] === '' ? $vw_zg_alt['portal_email'] : $vw_zp['email']) === ''
                || ($vw_zp['passwort'] === '' && $vw_zg_alt['portal_laenge'] === 0))) {
            $vw_fehler[] = vw_t('EINST.FEHLER_PORTAL_ZUGANG_FEHLT');
            $vw_falsch[] = 'portal_email';
            $vw_falsch[] = 'portal_passwort';
        }
    }

    /* Nr. 36 b (Stufe 2, seit 0.9.29): Sprachausgabe und Anlaesse. Jede Beanstandung verhindert
     * das Speichern (Nr. 16); kein Sprechtoken steht in einer Meldung, ein leeres Tokenfeld heisst
     * "behalten", der Haken loescht, beides zugleich ist ein Widerspruch. */
    $vw_anlass_felder = array();
    foreach (vw_ansage_anlaesse() as $vw_a) {
        $vw_cfg[$vw_a[0]] = isset($_POST[$vw_a[0]]) ? 1 : 0;
        $vw_anlass_felder[] = $vw_a[0];
    }
    $vw_tmangel = array();
    $vw_tbean = array();
    $vw_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
    $vw_cfg['tts'] = ansage_formular_lesen($_POST, vw_tts(), $vw_tmangel, $vw_tbean,
        array('modi' => vw_ansage_modi(), 'ziele' => vw_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), vw_ansage_k(), $vw_thinw);
    list($vw_cfg['ansage_regeln']) = ansage_regeln_formular($_POST, vw_ansage_regeln($vw_cfg), array(), $vw_tmangel, $vw_tbean, vw_ansage_k());     // S2: Wann gesprochen wird (Stamm)
    // 0.9.38: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 0.9.37 ueberschrieb es der naechste Abgleich.
    $vw_cfg['ansage_token_herkunft'] = ansage_token_herkunft_formular($_POST, isset($vw_cfg['ansage_token_herkunft']) ? $vw_cfg['ansage_token_herkunft'] : array());
    foreach ($vw_tmangel as $vw_tm) {
        $vw_fehler[] = vw_e($vw_tm['text']);
    }
    foreach ($vw_tbean as $vw_tb) {
        $vw_falsch[] = vw_ziele_x2_name($vw_tb);     // X-2 (0.9.33: name[N] der Tabelle -> name.N)
    }

    if ($vw_fehler) {
        /* NICHTS gespeichert. Passwort, S-PIN und Sprechtoken reisen nie mit
         * (ansage_x2_felder() nennt die Token nicht). */
        $vw_eingaben = vw_eingaben_sammeln('einst', array_merge($vw_zahlfelder,
            array('heim_breite', 'heim_laenge', 'empf_grenze', 'empf_thema', 'abfahrt_thema',
                  'email', 'portal_email', 'quelle', 'portal_marke', 'steuerung_ein', 'zugriff_erzwingen', 'eingreifend_ein',
                  'abfahrt_ein', 'empf_kleiner'), $vw_anlass_felder,
            ansage_x2_felder(vw_ansage_opt()), ansage_regeln_x2_felder(), array('ansage_tafel_ein', 'ansage_tafel_namen', 'ansage_homepod_ein', 'ansage_homepod_geraet'), vw_ziele_x2_felder()), $vw_falsch);     // 0.9.38: Tafel und HomePod dazu
    } else {
        $vw_zug_ok = true;
        if ($vw_loeschen) {
            if (vw_zugang_loeschen()) {
                $vw_meldungen[] = vw_t('EINST.ZUGANG_GELOESCHT');
            } else {
                $vw_fehler[] = vw_t('EINST.FEHLER_ZUGANG_LOESCHEN');
                $vw_teil = true;
                $vw_zug_ok = false;
            }
        } elseif (!vw_zugang_speichern($vw_zf['email'], $vw_zf['passwort'], $vw_zf['spin'],
                                       $vw_zp['email'], $vw_zp['passwort'])) {
            $vw_fehler[] = vw_t('EINST.FEHLER_ZUGANG_SPEICHERN');
            $vw_zug_ok = false;
        }
        if ($vw_zug_ok) {
            if (vw_config_speichern($vw_cfg)) {
                $vw_meldungen[] = vw_t('EINST.GESPEICHERT');
                /* 0.9.44: die Bibliothek der Datenquelle richtet der Dienst nur beim Start
                 * ein. Hat sich Quelle, Marke oder - bei der Quelle Portal - die Anmeldung
                 * geaendert, wird er neu gestartet, und die Seite sagt, was geschah. */
                if (array((string) $vw_cfg['quelle'], (string) $vw_cfg['portal_marke']) !== $vw_quelle_alt
                    || ($vw_cfg['quelle'] === 'portal' && !empty($vw_portal_neu))) {
                    if (vw_dienst_pid() > 0) {
                        list($vw_dok, $vw_daus) = vw_dienst('restart');
                        $vw_meldungen[] = $vw_dok ? vw_t('EINST.QUELLE_DIENST_NEU')
                                                  : vw_t('EINST.SICH_DIENST_FEHL') . ' ' . vw_e($vw_daus);
                    } else {
                        $vw_meldungen[] = vw_t('EINST.QUELLE_DIENST_AUS');
                    }
                }
                foreach ($vw_thinw as $vw_th) { $vw_hinweise[] = $vw_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
                /* Ein Hinweis, keine Beanstandung (O10): er verhindert das
                 * Speichern nicht. */
                $vw_zg = vw_zugang();
                if ($vw_zg['laenge'] > 0 && $vw_zg['email'] === '') {
                    $vw_hinweise[] = vw_t('EINST.WARN_PW_OHNE_KONTO');
                }
            } else {
                $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_SPEICHERN'), $vw_p['config']);
                // Die Zugangsdaten sind zu diesem Zeitpunkt schon geschrieben.
                $vw_teil = true;
            }
        }
    }
    $vw_tab = 'tab-settings';

    /* mqtt_ein und mqtt_topic werden hier bewusst NICHT angefasst: sie wohnen im
     * Reiter MQTT und haben dort ein eigenes Formular. Die Konfiguration
     * kommt aus vw_config(), die Werte ueberleben also unveraendert. Stuende
     * hier weiter "isset($_POST['mqtt_ein']) ? 1 : 0", wuerde jedes Speichern
     * der Einstellungen MQTT stillschweigend abschalten. */
}

/* ---------------- MQTT (eigener Reiter, eigenes Formular) ----------------
 *
 * Eigenes Formular UND eigener Handler gehoeren zusammen. Loesten beide
 * Formulare denselben Handler aus, setzte dieser die Haken des jeweils
 * nicht abgeschickten Formulars per isset() auf 0 - der Benutzer verloere
 * Werte, die er nie gesehen hat. Der Handler laedt darum den Bestand und
 * ruehrt ausschliesslich die MQTT-Werte an. */
if ($vw_post && isset($_POST['save_mqtt'])) {
    $vw_mcfg = vw_config();
    $vw_falsch = array();
    $vw_vorher = array((int) $vw_mcfg['mqtt_ein'], (int) $vw_mcfg['mqtt_retain'],
                       (string) $vw_mcfg['mqtt_topic']);
    $vw_mcfg['mqtt_ein'] = isset($_POST['mqtt_ein']) ? 1 : 0;
    $vw_mcfg['haus_fahrzeug_ein'] = isset($_POST['haus_fahrzeug_ein']) ? 1 : 0;
    $vw_mcfg['mqtt_retain'] = isset($_POST['mqtt_retain']) ? 1 : 0;
    /* NICHTS STILL ENTFERNEN (O4, Durchgang 02.10.2026; Nr. 19). Bis 0.9.26
     * wurden Anfuehrungszeichen und Steuerzeichen still entfernt und
     * Schraegstriche am Rand abgeschnitten: aus vw"agen wurde vwagen, aus
     * /vwagen/ ebenfalls, beide Male mit "gespeichert" (gemessen F4; auch
     * MQTT-Bericht, Randbefund). Still bleibt nur Leerraum am Rand
     * (vw_wert_pruefen()). Eine Liste ist eine Beanstandung. */
    $vw_roh = isset($_POST['mqtt_topic']) ? $_POST['mqtt_topic'] : '';
    if (!is_string($vw_roh)) {
        $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), vw_t('EINST.L_MQTT_TOPIC'));
        $vw_falsch[] = 'mqtt_topic';
    } else {
        list($vw_mok, $vw_mrein) = vw_wert_pruefen('mqtt_topic', $vw_roh);
        if (!$vw_mok) {
            $vw_fehler[] = vw_t('EINST.FEHLER_TOPIC');
            $vw_falsch[] = 'mqtt_topic';
        } elseif (hb_bereich($vw_mrein) !== '' && $vw_mrein !== (string) $vw_mcfg['mqtt_topic']) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
            // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
            /* 0.9.54 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
             * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
             * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
            $vw_fehler[] = sprintf(vw_t('HAUSBEREICH.FEHLER'), vw_e($vw_mrein), vw_e(hb_bereich($vw_mrein)));
            $vw_falsch[] = 'mqtt_topic';
        } else {
            $vw_mcfg['mqtt_topic'] = $vw_mrein;
        }
    }
    if ($vw_fehler) {
        $vw_eingaben = vw_eingaben_sammeln('mqtt', array('mqtt_ein', 'mqtt_topic', 'mqtt_retain', 'haus_fahrzeug_ein'),
                                           $vw_falsch);
    } elseif (vw_config_speichern($vw_mcfg)) {
        $vw_meldungen[] = vw_t('EINST.GESPEICHERT');
        /* M6 (Durchgang 02.10.2026): lagen bisher retained Werte unter einem
         * Praefix, das jetzt nicht mehr retained beschickt wird, raeumt der
         * Dienst sie am Broker ab (mit Nachlesen) und merkt sie bis dahin vor -
         * auch fuer die Deinstallation. Die Seite sagt es. */
        if ($vw_vorher[0] && $vw_vorher[1]
            && (!$vw_mcfg['mqtt_ein'] || !$vw_mcfg['mqtt_retain'] || $vw_mcfg['mqtt_topic'] !== $vw_vorher[2])) {
            $vw_meldungen[] = sprintf(vw_t('MQTT.ABRAEUMEN_VORGEMERKT'), vw_e($vw_vorher[2]));
        }
    } else {
        $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_SPEICHERN'), $vw_p['config']);
    }
    $vw_tab = 'tab-mqtt';
}

/* ---------------- Dienst starten, anhalten, neu starten ---------------- */
/* ---------------- Befehle ueber MQTT und HTTP-Endpunkt (Gruppe 41, eigenes Formular) ----------------
 * befehle_mqtt_ein (G2, E4), befehle_mqtt_steuern (zweiter Haken fuer eingreifende Befehle, E5; wirkt nur mit
 * eingreifend_ein) und endpunkt_ein (G3). Nach dem Speichern wird die Bruecke gestartet bzw. angehalten; ihr
 * Waechter in cron.01min haelt den Zustand danach. */
if ($vw_post && isset($_POST['save_befehle'])) {
    $vw_bcfg = vw_config();
    $vw_bcfg['befehle_mqtt_ein'] = isset($_POST['befehle_mqtt_ein']) ? 1 : 0;
    $vw_bcfg['befehle_mqtt_steuern'] = isset($_POST['befehle_mqtt_steuern']) ? 1 : 0;
    $vw_bcfg['endpunkt_ein'] = isset($_POST['endpunkt_ein']) ? 1 : 0;
    if (vw_config_speichern($vw_bcfg)) {
        $vw_meldungen[] = vw_t('EINST.GESPEICHERT');
        vw_log_zeile('Befehle ueber MQTT ' . ($vw_bcfg['befehle_mqtt_ein'] ? 'an' : 'aus')
            . ', eingreifende ueber MQTT ' . ($vw_bcfg['befehle_mqtt_steuern'] ? 'an' : 'aus')
            . ', HTTP-Endpunkt ' . ($vw_bcfg['endpunkt_ein'] ? 'an' : 'aus') . '.');
        list($vw_brc, $vw_bwas, $vw_baus) = vw_bruecke_schalten($vw_bcfg);
        if ($vw_bwas !== '' && $vw_brc !== null && (int) $vw_brc !== 0) {
            $vw_fehler[] = sprintf(vw_t('BEFEHL.M_SCHALTEN_FEHL'), vw_e($vw_bwas),
                vw_e(trim(is_array($vw_baus) ? implode(' ', $vw_baus) : (string) $vw_baus)));
        }
    } else {
        $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_SPEICHERN'), $vw_p['config']);
    }
    $vw_tab = 'tab-mqtt';
}

/* ---------------- Hausform: Abfahrt, Anwesenheit, Ankunft, Strompreis, SignalBot (Gruppe 41, G4-G8) ----------------
 * Eigenes Formular im Reiter Einstellungen. Dieselben Regeln wie vw_regeln(); eine Beanstandung speichert nichts,
 * die Eingaben bleiben stehen (X-2). */
if ($vw_post && isset($_POST['save_g41'])) {
    $vw_gcfg = vw_config();
    $vw_falsch = array();
    foreach (array('haus_abfahrt_ein', 'vorklima_anwesend_ein', 'vorklima_wetter_ein', 'ankunft_ein', 'haus_strompreis_ein', 'signal_ein', 'signal_laden_fertig', 'signal_laden_abbruch', 'signal_offen', 'signal_ausfall', 'signal_vorklima', 'signal_kabel', 'vorklima_nur_kabel') as $vw_feld) {
        $vw_gcfg[$vw_feld] = isset($_POST[$vw_feld]) ? 1 : 0;
    }
    foreach (array('abfahrt_fahrzeug', 'vorklima_kalt_unter', 'vorklima_heiss_ueber', 'ankunft_quelle', 'ladeempf_quelle', 'kabel_soc', 'kabel_uhr', 'kabel_abfahrt_min', 'vorklima_min_soc') as $vw_feld) {     // 0.9.54: ohne signal_praefix
        $vw_name = vw_t('EINST.L_' . strtoupper($vw_feld));
        $vw_roh = isset($_POST[$vw_feld]) ? $_POST[$vw_feld] : '';
        if (!is_string($vw_roh)) {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_LISTE'), $vw_name);
            $vw_falsch[] = $vw_feld;
            continue;
        }
        list($vw_ok4, $vw_rein4) = vw_wert_pruefen($vw_feld, trim($vw_roh));
        // 'jemand' und 'zaehler' sind unter haus/anwesenheit/ keine Personen (Regeln/07 Nr. 15).
        if ($vw_ok4 && $vw_feld === 'ankunft_quelle' && preg_match('/(^|,)person:(jemand|zaehler)(,|$)/', (string) $vw_rein4)) {
            $vw_ok4 = false;
        }
        if ($vw_ok4) {
            $vw_gcfg[$vw_feld] = $vw_rein4;
        } else {
            $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_WERT'), $vw_name);
            $vw_falsch[] = $vw_feld;
        }
    }
    if (!array_intersect(array('vorklima_kalt_unter', 'vorklima_heiss_ueber'), $vw_falsch)
        && (int) $vw_gcfg['vorklima_kalt_unter'] >= (int) $vw_gcfg['vorklima_heiss_ueber']) {
        $vw_fehler[] = vw_t('EINST.FEHLER_KALT_HEISS');
        $vw_falsch[] = 'vorklima_kalt_unter';
        $vw_falsch[] = 'vorklima_heiss_ueber';
    }
    if ($vw_gcfg['ankunft_ein'] && trim((string) $vw_gcfg['ankunft_quelle']) === '' && !in_array('ankunft_quelle', $vw_falsch, true)) {
        $vw_fehler[] = vw_t('EINST.FEHLER_ANKUNFT_LEER');
        $vw_falsch[] = 'ankunft_quelle';
    }
    if ($vw_fehler) {
        $vw_eingaben = vw_eingaben_sammeln('g41', array_merge(array('haus_abfahrt_ein', 'vorklima_anwesend_ein', 'vorklima_wetter_ein', 'ankunft_ein', 'haus_strompreis_ein', 'signal_ein', 'signal_laden_fertig', 'signal_laden_abbruch', 'signal_offen', 'signal_ausfall', 'signal_vorklima', 'signal_kabel', 'vorklima_nur_kabel'), array('abfahrt_fahrzeug', 'vorklima_kalt_unter', 'vorklima_heiss_ueber', 'ankunft_quelle', 'ladeempf_quelle', 'kabel_soc', 'kabel_uhr', 'kabel_abfahrt_min', 'vorklima_min_soc')), $vw_falsch);     // 0.9.54: ohne signal_praefix
    } elseif (vw_config_speichern($vw_gcfg)) {
        $vw_meldungen[] = vw_t('EINST.GESPEICHERT');
    } else {
        $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_SPEICHERN'), $vw_p['config']);
    }
    $vw_tab = 'tab-settings';
}

/* ---------------- Testmeldung an SignalBot (Gruppe 41, Zusatz; ab Werk wirkungslos) ---------------- */
if ($vw_post && isset($_POST['signal_test'])) {
    list($vw_sl, $vw_st) = vw_signal_test();
    vw_log_zeile('Testmeldung an SignalBot: ' . $vw_sl . '.');
    if ($vw_sl === 'angenommen') {
        $vw_meldungen[] = vw_e($vw_st);
    } elseif ($vw_sl === 'aus') {
        $vw_hinweise[] = vw_e($vw_st);
    } else {
        $vw_fehler[] = vw_e($vw_st);
    }
    $vw_tab = 'tab-settings';
}

if ($vw_post && isset($_POST['dienst'])) {
    $vw_befehl = (string) $_POST['dienst'];
    list($vw_ok, $vw_ausgabe) = vw_dienst($vw_befehl);
    if ($vw_ok) {
        $vw_meldungen[] = vw_t('EINST.DIENST_' . strtoupper($vw_befehl)) . ' ' . vw_e($vw_ausgabe);
    } else {
        // O9: eigene Ueberschrift - hier gibt es nichts zu berichtigen.
        $vw_stoerungen[] = vw_e($vw_ausgabe);
    }
    $vw_tab = 'tab-settings';
}

/* ---------------- Anmeldemarken verwerfen ----------------
 * Die Bibliothek legt ihre Anmeldemarken in token.json ab und meldet sich
 * damit an, statt jedes Mal das Passwort zu senden. Sind sie verdorben -
 * etwa nach einem Passwortwechsel -, hilft nur Wegwerfen. */
if ($vw_post && isset($_POST['sitzung_verwerfen'])) {
    $vw_datei = $vw_p['datadir'] . '/token.json';
    if (is_file($vw_datei) && @unlink($vw_datei)) {
        $vw_meldungen[] = vw_t('EINST.SITZUNG_VERWORFEN');
    } else {
        $vw_meldungen[] = vw_t('EINST.SITZUNG_KEINE');
    }
    $vw_tab = 'tab-settings';
}

/* ---------------- Neues Token ---------------- */
if ($vw_post && isset($_POST['token_neu'])) {
    $vw_cfg = vw_config();
    $vw_cfg['aktionstoken'] = vw_token_erzeugen();
    if (vw_config_speichern($vw_cfg)) {
        $vw_meldungen[] = vw_t('LOX.TOKEN_NEU');
    } else {
        $vw_fehler[] = sprintf(vw_t('EINST.FEHLER_SPEICHERN'), $vw_p['config']);
    }
    $vw_tab = 'tab-loxone';
}

/* ---------------- Log leeren ---------------- */
if ($vw_post && isset($_POST['log_leeren'])) {
    @mkdir(dirname($vw_p['log']), 0775, true);
    @file_put_contents($vw_p['log'], '[' . date('Y-m-d H:i:s') . '] ' . vw_t('LOG.GELEERT') . "\n");
    $vw_meldungen[] = vw_t('LOG.GELEERT');
    $vw_tab = 'tab-log';
}

/* ---------------- Aktionen des Reiters Test ---------------- */
if ($vw_post && isset($_POST['test'])) {
    list($vw_stand, $vw_text) = vw_test_aktion(is_string($_POST['test']) ? $_POST['test'] : '');
    if ($vw_stand === 1) {
        $vw_meldungen[] = vw_e($vw_text);
    } elseif ($vw_stand === 2) {
        // O9: eingereiht, Ergebnis unbekannt - eigene Ueberschrift.
        $vw_unklar[] = vw_e($vw_text);
    } else {
        $vw_stoerungen[] = vw_e($vw_text);
    }
    $vw_tab = 'tab-test';
}
/* ---------------- Anmeldebremse von Hand aufheben (0.9.50, Nr. 99) ----------------
 * Nur mit gesetztem Haken (Rueckfrage ohne Skript); Formulartoken wie alle Knoepfe
 * (Wachposten oben). Wirkung: anmeldebremse.json ist weg - danach nachgesehen, nicht
 * nur der Rueckgabewert. Der Dienst liest die Datei vor jeder Anmeldung neu. */
if ($vw_post && isset($_POST['bremse_aufheben'])) {
    $vw_br_vor = vw_anmeldebremse();
    if (empty($_POST['bremse_bestaetigt'])) {
        $vw_stoerungen[] = vw_e(vw_t('TEST.M_BREMSE_BESTAETIGEN'));
    } elseif ($vw_br_vor === null) {
        $vw_meldungen[] = vw_e(vw_t('TEST.M_BREMSE_KEINE'));
    } else {
        vw_anmeldebremse_loeschen();
        clearstatcache(true, vw_anmeldebremse_datei());
        if (is_file(vw_anmeldebremse_datei())) {
            $vw_stoerungen[] = vw_e(vw_t('TEST.M_BREMSE_FEHLER'));
        } else {
            vw_log_zeile(sprintf('Anmeldebremse: Pause von Hand aufgehoben (Reiter Test; vorher Stufe %d, %d Abweisungen in Folge).',
                max(0, (int) $vw_br_vor['stufe']), max(0, (int) $vw_br_vor['folge'])));
            $vw_meldungen[] = vw_e(vw_t('TEST.M_BREMSE_AUFGEHOBEN'));
        }
    }
    $vw_tab = 'tab-test';
}
/* ---------------- Testansage (Nr. 36 b, seit 0.9.29) ----------------
 * Spricht den Pruefsatz des Moduls ueber die eingestellte Ausgabeart - unabhaengig
 * von den Anlaessen. Ins Protokoll nur die Kurzform ohne Text und Token. F5 nach dem
 * Knopf spricht nicht erneut: der PRG-Block unten leitet um. */
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
if ($vw_post && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    $vw_tk = vw_ansage_k();
    $vw_tnur = (isset($_POST['ansage_test_ziel']) && vw_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
    if (isset($_POST['ansage_test_ziel']) && $vw_tnur === 0) {
        $vw_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    } elseif ($vw_tnur >= 1) {
        $vw_tr = ansage_testansage(vw_ansage_vor_ort(), $vw_tk, $vw_tnur);
    } else {
        $vw_tr = ansage_testansage(vw_ansage_vor_ort(), $vw_tk);
    }
    vw_log('Testansage' . ($vw_tnur >= 1 ? ' an Ziel ' . $vw_tnur : '') . ': ' . ansage_kurz($vw_tr));
    if ($vw_tr['stand'] === 1) {
        $vw_meldungen[] = vw_e(vw_t('TEST.M_ANSAGE_TEST_OK'));
    } elseif ($vw_tr['stand'] === -1) {
        $vw_hinweise[] = vw_e(sprintf(vw_t('TEST.M_ANSAGE_TEST_NICHTS'),
                                      ansage_kennung_text($vw_tr['kennung'], $vw_tk)));
    } else {
        $vw_stoerungen[] = vw_e(sprintf(vw_t('TEST.M_ANSAGE_TEST_FEHL'),
                                        ansage_kennung_text($vw_tr['kennung'], $vw_tk)));
    }
    $vw_tab = 'tab-test';
}
if ($vw_post && isset($_POST['selbsttest'])) {
    $vw_testausgabe = vw_selbsttest();
    $vw_tab = 'tab-test';
}

$vw_sb = require __DIR__ . '/schaubild_linie.php';
$vw_sb_felder = vw_formfeld() . '<input data-role="none" type="hidden" name="activetab" value="tab-schaubild">';
if (!$vw_ist_post) { schaubild_abruf($vw_sb, $vw_sb_felder); }
if ($vw_post && isset($_POST['action']) && $_POST['action'] === 'schaubild') {
    list($vw_sb_ok, $vw_sb_satz) = schaubild_absenden($vw_sb, $_POST);
    if ($vw_sb_ok) { $vw_meldungen[] = vw_e($vw_sb_satz); } else { $vw_fehler[] = vw_e($vw_sb_satz); }
    $vw_tab = 'tab-schaubild';
}

/* ==================================================================
 * PRG: JEDER POST ENDET MIT EINER UMLEITUNG (O1, Durchgang 02.10.2026)
 * ==================================================================
 *
 * Regeln/04, Entscheidung 19. Bis 0.9.26 wurde nach jedem POST unmittelbar
 * gerendert (gemessen F1: HTTP 200 ohne Location): F5 nach einem Schaltknopf
 * im Reiter Test legte eine zweite Befehlsdatei an (F7), F5 nach "Token neu"
 * zeigte die Angriffswarnung des Wachpostens (F6). Was der Handler zu sagen
 * hat, reist in der Einmalmeldung (vw_einmal_*). Die Downloads (Vorlagen,
 * Sicherung) haben ihre Datei oben schon geliefert. Laesst sich die
 * Einmalmeldung nicht schreiben, wird wie bisher direkt gezeigt - eine
 * verlorene Meldung waere schlimmer als ein F5-Risiko. */
if ($vw_ist_post) {
    $vw_inhalt = array('tab' => $vw_tab, 'meldungen' => $vw_meldungen,
                       'fehler' => $vw_fehler, 'stoerungen' => $vw_stoerungen,
                       'unklar' => $vw_unklar, 'hinweise' => $vw_hinweise,
                       'lagekasten' => $vw_lagekasten, 'teil' => $vw_teil,
                       'testausgabe' => $vw_testausgabe, 'eingaben' => $vw_eingaben);
    if (vw_einmal_schreiben($vw_inhalt)) {
        header('Location: index.php?form=' . rawurlencode(preg_replace('/^tab-/', '', $vw_tab)), true, 303);
        exit;
    }
} else {
    $vw_fl = vw_einmal_lesen();
    if ($vw_fl) {
        if (isset($vw_fl['tab']) && is_string($vw_fl['tab']) && preg_match($vw_muster, $vw_fl['tab'])) {
            $vw_tab = $vw_fl['tab'];
        }
        foreach (array('meldungen', 'fehler', 'stoerungen', 'unklar', 'hinweise') as $vw_fk) {
            if (isset($vw_fl[$vw_fk]) && is_array($vw_fl[$vw_fk])) {
                foreach ($vw_fl[$vw_fk] as $vw_ft) {
                    if (is_string($vw_ft)) {
                        ${'vw_' . $vw_fk}[] = $vw_ft;
                    }
                }
            }
        }
        if (isset($vw_fl['lagekasten']) && is_array($vw_fl['lagekasten'])) {
            foreach ($vw_fl['lagekasten'] as $vw_lk) {
                if (is_array($vw_lk) && count($vw_lk) === 2 && is_string($vw_lk[0]) && is_string($vw_lk[1])
                    && in_array($vw_lk[0], array('sm-warnung', 'sm-fehler'), true)) {
                    $vw_lagekasten[] = $vw_lk;
                }
            }
        }
        $vw_teil = !empty($vw_fl['teil']);
        if (isset($vw_fl['testausgabe']) && is_string($vw_fl['testausgabe'])) {
            $vw_testausgabe = $vw_fl['testausgabe'];
        }
        if (isset($vw_fl['eingaben']['formular'], $vw_fl['eingaben']['werte'], $vw_fl['eingaben']['falsch'])
            && is_array($vw_fl['eingaben']['werte']) && is_array($vw_fl['eingaben']['falsch'])) {
            $vw_eingaben = $vw_fl['eingaben'];
        }
    }
}

/* ==================================================================
 * Laden - NACH allen Handlern, damit die Anzeige den neuen Stand zeigt
 * ================================================================== */
$vw_cfg = vw_config();
$vw_token = vw_token();
$vw_lage = vw_config_lesen(true);
$vw_zg = vw_zugang();
$vw_fahrzeuge = vw_fahrzeuge();
$vw_zustand = vw_zustand();
$vw_alter = vw_alter();
$vw_pid = vw_dienst_pid();
$vw_mqtt = vw_mqtt_zustand();
$vw_pyv = vw_python_fassung();
$vw_libv = vw_bibliothek_fassung();
$vw_host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== ''
    ? preg_replace('/[^A-Za-z0-9\.\-:]/', '', (string) $_SERVER['HTTP_HOST'])
    : (gethostname() ?: 'loxberry');
$vw_basis = 'http://' . $vw_host . '/plugins/' . $vw_p['plugin'] . '/index.php';
$vw_logzeilen = is_file($vw_p['log']) ? vw_log_ende($vw_p['log'], 400) : array();

$vw_rahmen = class_exists('LBWeb', false);

if ($vw_rahmen) {
    require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
    LBWeb::lbheader(plugin_kopftitel('Volkswagen ID', __DIR__), 'https://wiki.loxberry.de/', 'help.html');
}

?>
<style>
/* Hausstandard, wortgetreu aus VORLAGE_hausstandard.css.html uebernommen.
   Nicht neu erfinden: der Knopf-Fehler vom 30.07.2026 steckte in sieben
   Plugins gleichzeitig, weil jedes seine eigene Kopie hatte. */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-breit { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 10px 0; }
.sm-breit .sm-tbl { margin: 0; min-width: 760px; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; white-space: pre-wrap; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }
.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-fehler { border: 1px solid #ef9a9a; background: #ffebee; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
.sm-log { background: #1e1e1e; color: #d4d4d4; font-family: Consolas, "Courier New", monospace;
    font-size: 0.82em; padding: 12px; border-radius: 8px; max-height: 480px; overflow: auto;
    white-space: pre-wrap; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen. Nachgezogen am
   05.09.2026 nach Regeln/04; Wortlaut aus VORLAGE_hausstandard.css.html.

   Am Geraet gemessen (LoxBerry 4.0.0.15, components.css): die Rahmen-CSS
   zeichnet seit der neuen Oberflaeche selbst einen Pfeil - Regel
   ".lb-content select". Darauf kann sich eine Plugin-Oberflaeche nicht
   verlassen: die Regel gibt es erst seit dieser Fassung, und die eigene
   Feldregel loescht sie, sobald sie die Kurzform "background:" benutzt.
   Dann steht ein Auswahlfeld da, das aussieht wie ein Textfeld.

   Die Raute im SVG wird als %23 geschrieben: eine rohe Raute beendet in
   einer CSS-Adresse den Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }
/* X-2 (Regeln/04, Durchgang 02.10.2026): ein beanstandetes Feld ist rot
   gerahmt und traegt aria-invalid. */
.sm-wrap .sm-beanstandet { border: 2px solid #c62828 !important; background: #fff5f5 !important; }
.sm-wrap input[type=checkbox].sm-beanstandet { outline: 2px solid #c62828; outline-offset: 2px; }

/* Welle Bild 17 (0.9.32): vier Seiten aus dem Musterprojekt in Schritt 8 - Bild, Ueberschrift, Schritte und
   Hinweise je Seite (wie Weissware 0.9.42). */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }

</style>
<div class="sm-wrap">

<?php foreach ($vw_lagekasten as $vw_lk) { ?>
<div class="<?= vw_e($vw_lk[0]) ?>"><?= $vw_lk[1] ?></div>
<?php } ?>
<?php foreach ($vw_meldungen as $vw_m) { ?>
<div class="sm-hinweis"><?= $vw_m ?></div>
<?php } ?>
<?php foreach ($vw_hinweise as $vw_h) { ?>
<div class="sm-warnung"><?= $vw_h ?></div>
<?php } ?>
<?php if ($vw_unklar) { ?>
<div class="sm-warnung"><b><?= vw_e(vw_t('ALLG.ERGEBNIS_UNBEKANNT')) ?></b>
<ul style="margin:6px 0 0 18px;padding:0;">
<?php foreach ($vw_unklar as $vw_u) { ?><li><?= $vw_u ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php if ($vw_stoerungen) { ?>
<div class="sm-fehler"><b><?= vw_e(vw_t('ALLG.STOERUNG')) ?></b>
<ul style="margin:6px 0 0 18px;padding:0;">
<?php foreach ($vw_stoerungen as $vw_s) { ?><li><?= $vw_s ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php if ($vw_fehler) { ?>
<!-- Zwei Kopftexte (O2/O10, Durchgang 02.10.2026): seit Nr. 16 wird bei einer
     Beanstandung nichts gespeichert; "nur zum Teil" gilt nur, wenn danach
     etwas anderes scheiterte ($vw_teil). -->
<div class="sm-fehler"><b><?= vw_e(vw_t($vw_teil ? 'ALLG.BEANSTANDUNG_TEIL' : 'ALLG.BEANSTANDUNG')) ?></b>
<ul style="margin:6px 0 0 18px;padding:0;">
<?php foreach ($vw_fehler as $vw_f) { ?><li><?= $vw_f ?></li><?php } ?>
</ul></div>
<?php } ?>

<!-- ================= Statuskacheln ================= -->
<div class="sm-kacheln">
  <div class="sm-kachel"><?= vw_e(vw_t('ALLG.DIENST')) ?>
    <b class="<?= $vw_pid ? 'sm-an' : 'sm-aus' ?>"><?= $vw_pid ? vw_e(vw_t('ALLG.LAEUFT')) : vw_e(vw_t('ALLG.GESTOPPT')) ?></b>
    <span class="sm-hilfe"><?= $vw_pid ? 'PID ' . (int) $vw_pid : vw_e(vw_t('ALLG.KEINE_PID')) ?></span>
  </div>
  <div class="sm-kachel"><?= vw_e(vw_t('ALLG.LETZTER_ABRUF')) ?>
    <b><?= $vw_alter < 0 ? '&ndash;' : (int) $vw_alter . ' s' ?></b>
    <span class="sm-hilfe"><?= $vw_alter < 0 ? vw_e(vw_t('ALLG.NIE')) : vw_e(date('d.m.Y H:i:s', time() - $vw_alter)) ?></span>
  </div>
  <div class="sm-kachel"><?= vw_e(vw_t('ALLG.FAHRZEUGE')) ?>
    <b><?= count($vw_fahrzeuge) ?></b>
    <span class="sm-hilfe"><?= $vw_libv !== '' ? vw_e($vw_libv) : vw_e(vw_t('ALLG.LIB_FEHLT')) ?></span>
  </div>
  <!-- B6 (Gruppe 41, 0.9.33): Hausform wie alle anderen Linien (Gedaechtnis "MQTT-Kachel: Hausform"):
       gross, ob DIESES Plugin veroeffentlicht (mqtt_ein); klein Autostart und Fassung des Gateways.
       Bis 0.9.32 zeigte die Kachel gross den Autostart des Gateways - ob das Plugin sendet, stand nirgends
       oben. Bei Autostart aus bleibt die Warnung im Reiter MQTT. -->
  <div class="sm-kachel">MQTT
    <b class="<?= !empty($vw_cfg['mqtt_ein']) ? 'sm-an' : 'sm-aus' ?>"><?= !empty($vw_cfg['mqtt_ein']) ? vw_e(vw_t('ALLG.EIN')) : vw_e(vw_t('ALLG.AUS')) ?></b>
    <span class="sm-hilfe"><?= vw_e(sprintf(vw_t('ALLG.KACHEL_MQTT_HILFE'),
        !$vw_mqtt['gefunden'] ? vw_t('ALLG.NICHT_FESTSTELLBAR') : ($vw_mqtt['autostart'] ? vw_t('ALLG.EIN') : vw_t('ALLG.AUS')),
        (!$vw_mqtt['gefunden'] || (int) $vw_mqtt['fassung'] <= 0) ? vw_t('ALLG.NICHT_FESTSTELLBAR')
        : 'V' . (int) $vw_mqtt['fassung'])) ?></span>
  </div>
  <?php
  /* Das Lebenszeichen. Es haengt NICHT am Abbild: ein Abruf kann
   * fehlschlagen, waehrend der Dienst tadellos arbeitet. -1 heisst
   * "noch nie gelaufen"; 0 waere ein gueltiger Stand. */
  $vw_zaehler = isset($vw_zustand['zaehler']) && is_numeric($vw_zustand['zaehler'])
              ? (int) $vw_zustand['zaehler'] : -1;
  ?>
  <div class="sm-kachel"><?= vw_e(vw_t('ALLG.LEBENSZEICHEN')) ?>
    <b class="<?= $vw_zaehler >= 0 ? 'sm-an' : 'sm-aus' ?>"><?= $vw_zaehler < 0 ? '&ndash;' : (int) $vw_zaehler ?></b>
    <span class="sm-hilfe"><?= vw_e(vw_t('ALLG.LEBENSZEICHEN_H')) ?></span>
  </div>
</div>

<?php if (!empty($vw_zustand['fehler'])) { ?>
<div class="sm-warnung"><b><?= vw_e(vw_t('ALLG.LETZTE_STOERUNG')) ?></b>
<?= vw_e($vw_zustand['fehler']) ?>
<?php if (!empty($vw_zustand['grund'])) { ?><span class="sm-mono"><?= vw_e($vw_zustand['grund']) ?></span><?php } ?>
</div>
<?php } ?>

<?php
/* Die Lage der Konfiguration - jeder Zustand, den der Code erzeugen kann,
 * braucht seinen Satz. Ein stiller Rueckgriff auf die Zweitschrift ist eine
 * Auskunft, die der Anwender bekommen muss: sie heisst, dass die lebende
 * Datei fehlte oder unbrauchbar war. */
/* Der Kasten zur Lage steht seit dem Durchgang 02.10.2026 ganz oben und
 * kommt aus der ERSTEN Lage dieses Seitenaufbaus (O8, $vw_lagekasten). */
/* Unzulaessige gespeicherte Werte: seit K1 (02.10.2026) im Reiter
 * Einstellungen, mit Grund und Vorgabe statt des Rohwerts (der hier bis
 * 0.9.27 stand, auch ein unzulaessiges Aktionstoken). Hier ueber allen
 * Reitern nur ein Verweis - ohne Feldnamen und ohne Wert (Nachtrag K1). */
if ($vw_lage['abgewiesen']) { ?>
<div class="sm-warnung"><?= vw_e(vw_t('ALLG.KONFIG_UNGUELTIG_VERWEIS')) ?></div>
<?php }
if ($vw_lage['fremd']) { ?>
<div class="sm-warnung"><b><?= vw_e(vw_t('ALLG.KONFIG_FREMD')) ?></b>
<span class="sm-mono"><?= vw_e(implode(', ', $vw_lage['fremd'])) ?></span></div>
<?php }
/* Frage 59 (18.11.2026): verworfene Eintraege im Block tts mit dem Satz des Sprachmoduls - nur Namen. */
$vw_tvm = vw_tts_saetze(array('verworfen' => isset($vw_lage['tts_lage']['verworfen']) ? $vw_lage['tts_lage']['verworfen'] : array()));
if ($vw_tvm) { ?>
<div class="sm-warnung"><?= vw_e(implode(' ', $vw_tvm)) ?></div>
<?php } ?>

<?php foreach ($vw_fahrzeuge as $vw_nr => $vw_fz) { ?>
<div class="sm-hinweis">
<b><?= vw_e($vw_fz['modell'] ? $vw_fz['modell'] : vw_t('ALLG.OHNE_NAMEN')) ?></b>
(<?= vw_e(vw_t('ALLG.FAHRZEUG')) ?> <?= vw_e($vw_nr) ?><?= !empty($vw_fz['kennzeichen']) ? ', ' . vw_e($vw_fz['kennzeichen']) : '' ?>)
&middot; <?= vw_e(vw_t('ALLG.SOC')) ?> <b><?= !isset($vw_fz['soc']) || $vw_fz['soc'] === null ? '&ndash;' : vw_e($vw_fz['soc']) . ' %' ?></b>
&middot; <?= vw_e(vw_t('ALLG.REICHWEITE')) ?> <?= !isset($vw_fz['reichweite_km']) || $vw_fz['reichweite_km'] === null ? '&ndash;' : vw_e($vw_fz['reichweite_km']) . ' km' ?>&#32;
&middot; <?= vw_e(vw_t('ALLG.KM')) ?> <?= !isset($vw_fz['kilometerstand']) || $vw_fz['kilometerstand'] === null ? '&ndash;' : vw_e($vw_fz['kilometerstand']) . ' km' ?>
<?php if (isset($vw_fz['portal_messzeit']) && is_numeric($vw_fz['portal_messzeit']) && (int) $vw_fz['portal_messzeit'] > 0) {
    /* 0.9.44: Messzeit der Portaldaten und ihr Alter JETZT (nicht beim Abruf). */
    $vw_pm = (int) $vw_fz['portal_messzeit']; ?>
&middot; <?= vw_e(vw_t('ALLG.PORTAL_MESSZEIT')) ?> <?= vw_e(date('d.m.Y H:i', $vw_pm)) ?> (<?= vw_e(sprintf(vw_t('ALLG.PORTAL_VOR_MIN'), max(0, (int) floor((time() - $vw_pm) / 60)))) ?>)
<?php } ?>
&middot; <?= vw_e(vw_t('ALLG.VERRIEGELT')) ?>
<?php if (!isset($vw_fz['verriegelt']) || $vw_fz['verriegelt'] === null) { ?>&ndash;<?php
      } elseif ($vw_fz['verriegelt']) { ?><span class="sm-an"><?= vw_e(vw_t('ALLG.JA')) ?></span><?php
      } else { ?><span class="sm-aus"><?= vw_e(vw_t('ALLG.NEIN')) ?></span><?php } ?>
<div style="margin-top:8px;"><?= vw_soc_svg(vw_verlauf_lesen((int) $vw_nr)) ?></div>
<div class="sm-hilfe"><?= vw_e(vw_t('ALLG.VERLAUF_HINWEIS')) ?></div>
<?php if (!empty($vw_fz['ausfaelle']) && is_array($vw_fz['ausfaelle'])) { ?>
<div class="sm-hilfe"><b><?= vw_e(vw_t('ALLG.AUSFAELLE')) ?></b>
<?php foreach ($vw_fz['ausfaelle'] as $vw_ep => $vw_gr) { ?>
<br><span class="sm-mono"><?= vw_e($vw_ep) ?></span>: <?= vw_e($vw_gr) ?>
<?php } ?>
</div>
<?php } ?>
</div>
<?php } ?>

<!-- Reiterleiste: echte Links, JavaScript faengt den Klick ab. So bleibt jeder
     Reiter verlinkbar, Eingaben in anderen Reitern gehen nicht verloren, und
     faellt das Skript aus, ist die Seite weiterhin bedienbar.

     AUSGESCHRIEBEN, nicht als Schleife (seit 0.9.12). Eine Schleife ueber
     die Liste kann zwar nicht davon abweichen - aber sie macht die Leiste
     fuer jedes Werkzeug unsichtbar, das woertliche Namen sucht:
     hausstandard_pruefen.py meldete in der Spalte tab einen Strich, und ein
     Strich liest sich wie ein Haken. vw_pruefen.py verglich drei leere
     Mengen miteinander und schrieb "0 Reiter, 0 Bereiche, Positivliste
     deckungsgleich" als bestandene Pruefung.

     Ausgeschrieben sind es drei Stellen - Liste, Beschriftungstabelle,
     Leiste -, und der Reiter Test haelt sie in beide Richtungen
     gegeneinander. Die Beschriftungstabelle bleibt die Quelle der Texte. -->
<?php
$vw_beschriftung = array(
    'settings' => 'REITER.EINSTELLUNGEN', 'schaubild' => 'SCHAUBILD.REITER', 'mqtt'    => '', 'loxone' => 'REITER.LOXONE',
    'verlauf'  => 'REITER.VERLAUF',       'test'    => 'REITER.TEST',
    'log'      => 'REITER.LOG',
);
?>
<div class="sm-tabs">
	<a class="sm-tab<?= $vw_tab === 'tab-settings' ? ' sm-active' : '' ?>" data-ziel="tab-settings" href="index.php?form=settings"><?= vw_e(vw_t('REITER.EINSTELLUNGEN')) ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" data-ziel="tab-schaubild" href="index.php?form=schaubild"><?= vw_e(vw_t('SCHAUBILD.REITER')) ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" data-ziel="tab-mqtt" href="index.php?form=mqtt"><?= 'MQTT' ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-loxone' ? ' sm-active' : '' ?>" data-ziel="tab-loxone" href="index.php?form=loxone"><?= vw_e(vw_t('REITER.LOXONE')) ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-verlauf' ? ' sm-active' : '' ?>" data-ziel="tab-verlauf" href="index.php?form=verlauf"><?= vw_e(vw_t('REITER.VERLAUF')) ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-test' ? ' sm-active' : '' ?>" data-ziel="tab-test" href="index.php?form=test"><?= vw_e(vw_t('REITER.TEST')) ?></a>
	<a class="sm-tab<?= $vw_tab === 'tab-log' ? ' sm-active' : '' ?>" data-ziel="tab-log" href="index.php?form=log"><?= vw_e(vw_t('REITER.LOG')) ?></a>
</div>

<!-- ================= Reiter: Einstellungen ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-settings' ? ' sm-active' : '' ?>" id="tab-settings">
<div class="sm-hinweis"><?= vw_t('EINST.WAS_IST_DAS') ?></div>

<?php if ($vw_pyv !== '' && version_compare($vw_pyv, '3.9.0', '<')) { ?>
<div class="sm-fehler"><?= vw_t('EINST.PYTHON_ZU_ALT') ?></div>
<?php } ?>
<?php
/* K1 (02.10.2026, Nr. 19): ein unzulaessiger gespeicherter Wert wird durch die
 * Vorgabe ersetzt - das sagt dieser Kasten, je Feld mit Grund und Vorgabe, nie
 * mit dem gespeicherten Wert. */
$vw_k1_saetze = vw_abgewiesen_saetze($vw_lage);
if ($vw_k1_saetze) { ?>
<div class="sm-warnung"><b><?= vw_e(vw_t('ALLG.KONFIG_ABGEWIESEN')) ?></b>
<?php foreach ($vw_k1_saetze as $vw_k1_s) { ?>
<br><?= vw_e($vw_k1_s) ?>
<?php } ?>
</div>
<?php } ?>

<h2><?= vw_e(vw_t('EINST.H_DIENST')) ?></h2>
<p class="sm-hilfe"><?= vw_t('EINST.DIENST_ERKLAERUNG') ?></p>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION') ?></span>
</div>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="dienst" value="start"><?= vw_e(vw_t('EINST.K_START')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="dienst" value="restart"><?= vw_e(vw_t('EINST.K_NEUSTART')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="dienst" value="stop"><?= vw_e(vw_t('EINST.K_STOPP')) ?></button>
  </form>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="sitzung_verwerfen" value="1"><?= vw_e(vw_t('EINST.K_SITZUNG')) ?></button>
  </form>
</div>

<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="speichern" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<?= vw_formfeld($vw_cfg) ?>

<h2><?= vw_e(vw_t('EINST.H_KONTO')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.KONTO_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="email"><?= vw_e(vw_t('EINST.L_EMAIL')) ?></label>
  <input data-role="none" type="text" id="email" name="email" value="<?= vw_e(vw_fw('einst', 'email', $vw_zg['email'])) ?>"<?= vw_fm('email') ?> placeholder="name@example.com">
  <div class="sm-hilfe"><?= vw_t('EINST.H_EMAIL') ?></div>
</div>
<div class="sm-feld">
  <label for="passwort"><?= vw_e(vw_t('EINST.L_PASSWORT')) ?></label>
  <input data-role="none" type="password" id="passwort" name="passwort" value=""<?= vw_fm('passwort') ?> placeholder="<?= $vw_zg['laenge'] > 0 ? vw_e(sprintf(vw_t('EINST.PW_GESETZT'), $vw_zg['laenge'])) : vw_e(vw_t('EINST.PW_LEER')) ?>">
  <div class="sm-hilfe"><?= vw_t('EINST.H_PASSWORT') ?></div>
</div>
<div class="sm-feld">
  <label for="spin"><?= vw_e(vw_t('EINST.L_SPIN')) ?></label>
  <input data-role="none" type="password" id="spin" name="spin" value=""<?= vw_fm('spin') ?> maxlength="4" placeholder="<?= $vw_zg['spin_laenge'] > 0 ? vw_e(vw_t('EINST.SPIN_GESETZT')) : vw_e(vw_t('EINST.SPIN_LEER')) ?>">
  <div class="sm-hilfe"><?= vw_t('EINST.H_SPIN') ?></div>
</div>
<div class="sm-hinweis"><?= vw_t('EINST.SITZUNG_ERKLAERUNG') ?></div>
<?php if ($vw_zg['email'] !== '' || $vw_zg['laenge'] > 0 || $vw_zg['spin_laenge'] > 0) { ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="zugang_loeschen" value="1">
    <?= vw_e(vw_t('EINST.L_ZUGANG_LOESCHEN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_ZUGANG_LOESCHEN') ?></div>
</div>
<?php } ?>

<h2><?= vw_e(vw_t('EINST.H_DATENQUELLE')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.QUELLE_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="quelle"><?= vw_e(vw_t('EINST.L_QUELLE')) ?></label>
  <select data-role="none" id="quelle" name="quelle"<?= vw_fm('quelle') ?>>
    <option value="weconnect"<?= vw_fw('einst', 'quelle', (string) $vw_cfg['quelle']) === 'weconnect' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_QUELLE_WECONNECT')) ?></option>
    <option value="portal"<?= vw_fw('einst', 'quelle', (string) $vw_cfg['quelle']) === 'portal' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_QUELLE_PORTAL')) ?></option>
  </select>
  <div class="sm-hilfe"><?= vw_t('EINST.H_QUELLE') ?></div>
</div>
<div class="sm-feld">
  <label for="portal_marke"><?= vw_e(vw_t('EINST.L_PORTAL_MARKE')) ?></label>
  <select data-role="none" id="portal_marke" name="portal_marke"<?= vw_fm('portal_marke') ?>>
    <option value="pkw"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'pkw' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_PKW')) ?></option>
    <option value="nutzfahrzeuge"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'nutzfahrzeuge' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_NUTZ')) ?></option>
<?php /* 0.9.53 (Issue #3): weitere Marken des Portals - dieselben Werte wie PORTAL_MARKEN in bin/vw.py. */ ?>
    <option value="audi"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'audi' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_AUDI')) ?></option>
    <option value="cupra"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'cupra' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_CUPRA')) ?></option>
    <option value="seat"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'seat' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_SEAT')) ?></option>
    <option value="skoda"<?= vw_fw('einst', 'portal_marke', (string) $vw_cfg['portal_marke']) === 'skoda' ? ' selected' : '' ?>><?= vw_e(vw_t('EINST.O_MARKE_SKODA')) ?></option>
  </select>
  <div class="sm-hilfe"><?= vw_t('EINST.H_PORTAL_MARKE') ?></div>
</div>
<div class="sm-feld">
  <label for="portal_email"><?= vw_e(vw_t('EINST.L_PORTAL_EMAIL')) ?></label>
  <input data-role="none" type="text" id="portal_email" name="portal_email" value="<?= vw_e(vw_fw('einst', 'portal_email', $vw_zg['portal_email'])) ?>"<?= vw_fm('portal_email') ?> placeholder="name@example.com">
  <div class="sm-hilfe"><?= vw_t('EINST.H_PORTAL_EMAIL') ?></div>
</div>
<div class="sm-feld">
  <label for="portal_passwort"><?= vw_e(vw_t('EINST.L_PORTAL_PASSWORT')) ?></label>
  <input data-role="none" type="password" id="portal_passwort" name="portal_passwort" value=""<?= vw_fm('portal_passwort') ?> placeholder="<?= $vw_zg['portal_laenge'] > 0 ? vw_e(sprintf(vw_t('EINST.PW_GESETZT'), $vw_zg['portal_laenge'])) : vw_e(vw_t('EINST.PW_LEER')) ?>">
  <div class="sm-hilfe"><?= vw_t('EINST.H_PORTAL_PASSWORT') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_TAKT')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.TAKT_WARNUNG') ?></div>
<div class="sm-feld">
  <label for="intervall"><?= vw_e(vw_t('EINST.L_INTERVALL')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('intervall') ?>" id="intervall" name="intervall" value="<?= vw_e(vw_fw('einst', 'intervall', (int) $vw_cfg['intervall'])) ?>"<?= vw_fm('intervall') ?> min="180" max="3600">
  <div class="sm-hilfe"><?= vw_t('EINST.H_INTERVALL') ?></div>
</div>
<div class="sm-feld">
  <label for="takt_wartung"><?= vw_e(vw_t('EINST.L_TAKT_WARTUNG')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('takt_wartung') ?>" id="takt_wartung" name="takt_wartung" value="<?= vw_e(vw_fw('einst', 'takt_wartung', (int) $vw_cfg['takt_wartung'])) ?>"<?= vw_fm('takt_wartung') ?> min="1" max="240">
  <div class="sm-hilfe"><?= vw_t('EINST.H_TAKT_WARTUNG') ?></div>
</div>
<div class="sm-feld">
  <label for="verlauf_tage"><?= vw_e(vw_t('EINST.L_VERLAUF_TAGE')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('verlauf_tage') ?>" id="verlauf_tage" name="verlauf_tage" value="<?= vw_e(vw_fw('einst', 'verlauf_tage', (int) $vw_cfg['verlauf_tage'])) ?>"<?= vw_fm('verlauf_tage') ?> min="1" max="90">
  <div class="sm-hilfe"><?= vw_t('EINST.H_VERLAUF_TAGE') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_STEUERUNG')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.STEUERUNG_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="steuerung_ein" value="1" <?= vw_fh('einst', 'steuerung_ein', !empty($vw_cfg['steuerung_ein'])) ? 'checked' : '' ?><?= vw_fm('steuerung_ein') ?>>
    <?= vw_e(vw_t('EINST.L_STEUERUNG_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="temp_min"><?= vw_e(vw_t('EINST.L_TEMP_MIN')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('temp_min') ?>" id="temp_min" name="temp_min" value="<?= vw_e(vw_fw('einst', 'temp_min', (int) $vw_cfg['temp_min'])) ?>"<?= vw_fm('temp_min') ?> min="10" max="30">
</div>
<div class="sm-feld">
  <label for="temp_max"><?= vw_e(vw_t('EINST.L_TEMP_MAX')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('temp_max') ?>" id="temp_max" name="temp_max" value="<?= vw_e(vw_fw('einst', 'temp_max', (int) $vw_cfg['temp_max'])) ?>"<?= vw_fm('temp_max') ?> min="10" max="30">
  <div class="sm-hilfe"><?= vw_t('EINST.H_TEMP') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="zugriff_erzwingen" value="1" <?= vw_fh('einst', 'zugriff_erzwingen', !empty($vw_cfg['zugriff_erzwingen'])) ? 'checked' : '' ?><?= vw_fm('zugriff_erzwingen') ?>>
    <?= vw_e(vw_t('EINST.L_ZUGRIFF_ERZWINGEN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_ZUGRIFF_ERZWINGEN') ?></div>
</div>
<div class="sm-feld">
  <label for="wartezeit"><?= vw_e(vw_t('EINST.L_WARTEZEIT')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('wartezeit') ?>" id="wartezeit" name="wartezeit" value="<?= vw_e(vw_fw('einst', 'wartezeit', (int) $vw_cfg['wartezeit'])) ?>"<?= vw_fm('wartezeit') ?> min="0" max="30">
  <div class="sm-hilfe"><?= vw_t('EINST.H_WARTEZEIT') ?></div>
</div>
<div class="sm-feld">
  <label for="wartezeit_endpunkt"><?= vw_e(vw_t('EINST.L_WARTEZEIT_ENDPUNKT')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('wartezeit_endpunkt') ?>" id="wartezeit_endpunkt" name="wartezeit_endpunkt" value="<?= vw_e(vw_fw('einst', 'wartezeit_endpunkt', (int) $vw_cfg['wartezeit_endpunkt'])) ?>"<?= vw_fm('wartezeit_endpunkt') ?> min="0" max="15">
  <div class="sm-hilfe"><?= vw_t('EINST.H_WARTEZEIT_ENDPUNKT') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_EINGREIFEND')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.EINGREIFEND_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="eingreifend_ein" value="1" <?= vw_fh('einst', 'eingreifend_ein', !empty($vw_cfg['eingreifend_ein'])) ? 'checked' : '' ?><?= vw_fm('eingreifend_ein') ?>>
    <?= vw_e(vw_t('EINST.L_EINGREIFEND_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_EINGREIFEND_EIN') ?></div>
</div>
<?php if (!empty($vw_cfg['eingreifend_ein']) && $vw_zg['spin_laenge'] !== 4) { ?>
<div class="sm-warnung"><?= vw_t('EINST.EINGREIFEND_OHNE_SPIN') ?></div>
<?php } ?>

<h2><?= vw_e(vw_t('EINST.H_BREMSE')) ?></h2>
<div class="sm-warnung"><?= vw_t('EINST.BREMSE_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="abstand_abruf"><?= vw_e(vw_t('EINST.L_ABSTAND_ABRUF')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('abstand_abruf') ?>" id="abstand_abruf" name="abstand_abruf" value="<?= vw_e(vw_fw('einst', 'abstand_abruf', (int) $vw_cfg['abstand_abruf'])) ?>"<?= vw_fm('abstand_abruf') ?> min="0" max="3600">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ABSTAND_ABRUF') ?></div>
</div>
<div class="sm-feld">
  <label for="befehle_stunde"><?= vw_e(vw_t('EINST.L_BEFEHLE_STUNDE')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('befehle_stunde') ?>" id="befehle_stunde" name="befehle_stunde" value="<?= vw_e(vw_fw('einst', 'befehle_stunde', (int) $vw_cfg['befehle_stunde'])) ?>"<?= vw_fm('befehle_stunde') ?> min="1" max="240">
  <div class="sm-hilfe"><?= vw_t('EINST.H_BEFEHLE_STUNDE') ?></div>
</div>
<div class="sm-feld">
  <label for="entprellung"><?= vw_e(vw_t('EINST.L_ENTPRELLUNG')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('entprellung') ?>" id="entprellung" name="entprellung" value="<?= vw_e(vw_fw('einst', 'entprellung', (int) $vw_cfg['entprellung'])) ?>"<?= vw_fm('entprellung') ?> min="0" max="600">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ENTPRELLUNG') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_HEIMAT')) ?></h2>
<div class="sm-hinweis"><?= vw_t('EINST.HEIMAT_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label for="heim_breite"><?= vw_e(vw_t('EINST.L_HEIM_BREITE')) ?></label>
  <input data-role="none" type="text" id="heim_breite" name="heim_breite" value="<?= vw_e(vw_fw('einst', 'heim_breite', $vw_cfg['heim_breite'])) ?>"<?= vw_fm('heim_breite') ?> placeholder="51.318339">
  <div class="sm-hilfe"><a href="<?= vw_e('https://mapatlas.eu/' . (vw_sprache() === 'de' ? 'de' : 'en') . '/tools/coordinates') ?>" target="_blank" rel="noopener"><?= vw_e(vw_t('EINST.KARTE')) ?></a>. <?= vw_e(vw_t('EINST.KARTE_ZUSAMMEN')) ?></div>
</div>
<div class="sm-feld">
  <label for="heim_laenge"><?= vw_e(vw_t('EINST.L_HEIM_LAENGE')) ?></label>
  <input data-role="none" type="text" id="heim_laenge" name="heim_laenge" value="<?= vw_e(vw_fw('einst', 'heim_laenge', $vw_cfg['heim_laenge'])) ?>"<?= vw_fm('heim_laenge') ?> placeholder="9.489601">
  <div class="sm-hilfe"><?= vw_t('EINST.H_HEIM_KOORDINATEN') ?></div>
</div>
<div class="sm-feld">
  <label for="heim_radius"><?= vw_e(vw_t('EINST.L_HEIM_RADIUS')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('heim_radius') ?>" id="heim_radius" name="heim_radius" value="<?= vw_e(vw_fw('einst', 'heim_radius', (int) $vw_cfg['heim_radius'])) ?>"<?= vw_fm('heim_radius') ?> min="10" max="5000">
  <div class="sm-hilfe"><?= vw_t('EINST.H_HEIM_RADIUS') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_EMPFEHLUNG')) ?></h2>
<div class="sm-hinweis"><?= vw_t('EINST.EMPFEHLUNG_ERKLAERUNG') ?></div>
<?php if (!empty($vw_zustand['horcher_grund'])) { ?>
<div class="sm-warnung"><?= vw_e($vw_zustand['horcher_grund']) ?></div>
<?php } ?>
<div class="sm-feld">
  <label for="empf_thema"><?= vw_e(vw_t('EINST.L_EMPF_THEMA')) ?></label>
  <input data-role="none" type="text" id="empf_thema" name="empf_thema" value="<?= vw_e(vw_fw('einst', 'empf_thema', $vw_cfg['empf_thema'])) ?>"<?= vw_fm('empf_thema') ?> placeholder="awattar/jetzt/preis">
  <div class="sm-hilfe"><?= vw_t('EINST.H_EMPF_THEMA') ?></div>
</div>
<div class="sm-feld">
  <label for="empf_grenze"><?= vw_e(vw_t('EINST.L_EMPF_GRENZE')) ?></label>
  <input data-role="none" type="text" id="empf_grenze" name="empf_grenze" value="<?= vw_e(vw_fw('einst', 'empf_grenze', $vw_cfg['empf_grenze'])) ?>"<?= vw_fm('empf_grenze') ?> placeholder="12.5">
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="empf_kleiner" value="1" <?= vw_fh('einst', 'empf_kleiner', !empty($vw_cfg['empf_kleiner'])) ? 'checked' : '' ?><?= vw_fm('empf_kleiner') ?>>
    <?= vw_e(vw_t('EINST.L_EMPF_KLEINER')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_EMPF_KLEINER') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_ABFAHRT')) ?></h2>
<div class="sm-hinweis"><?= vw_t('EINST.ABFAHRT_ERKLAERUNG') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="abfahrt_ein" value="1" <?= vw_fh('einst', 'abfahrt_ein', !empty($vw_cfg['abfahrt_ein'])) ? 'checked' : '' ?><?= vw_fm('abfahrt_ein') ?>>
    <?= vw_e(vw_t('EINST.L_ABFAHRT_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="abfahrt_thema"><?= vw_e(vw_t('EINST.L_ABFAHRT_THEMA')) ?></label>
  <input data-role="none" type="text" id="abfahrt_thema" name="abfahrt_thema" value="<?= vw_e(vw_fw('einst', 'abfahrt_thema', $vw_cfg['abfahrt_thema'])) ?>"<?= vw_fm('abfahrt_thema') ?> placeholder="abfahrt/ABFAHRT_IN">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ABFAHRT_THEMA') ?></div>
</div>
<div class="sm-feld">
  <label for="abfahrt_vorlauf"><?= vw_e(vw_t('EINST.L_ABFAHRT_VORLAUF')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('abfahrt_vorlauf') ?>" id="abfahrt_vorlauf" name="abfahrt_vorlauf" value="<?= vw_e(vw_fw('einst', 'abfahrt_vorlauf', (int) $vw_cfg['abfahrt_vorlauf'])) ?>"<?= vw_fm('abfahrt_vorlauf') ?> min="5" max="180">
</div>
<div class="sm-feld">
  <label for="abfahrt_temp"><?= vw_e(vw_t('EINST.L_ABFAHRT_TEMP')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('abfahrt_temp') ?>" id="abfahrt_temp" name="abfahrt_temp" value="<?= vw_e(vw_fw('einst', 'abfahrt_temp', (int) $vw_cfg['abfahrt_temp'])) ?>"<?= vw_fm('abfahrt_temp') ?> min="10" max="30">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ABFAHRT_TEMP') ?></div>
</div>

<h2><?= vw_e(vw_t('EINST.H_ANSAGE')) ?></h2>
<div class="sm-hinweis"><?= vw_t('EINST.ANSAGE_ERKLAERUNG') ?></div>
<?= ansage_formular_html(vw_tts(), array(
    'w' => function ($n, $g) { return vw_fw('einst', $n, $g); },
    'm' => function ($n) { return vw_fm(vw_ziele_x2_name($n)); },     // 0.9.33: name[N] -> name.N
    'c' => function ($n, $g) { return vw_fh('einst', $n, $g); },
    'modi' => vw_ansage_modi(),
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
'ziele' => vw_mit_zielen(),
'ziele_post' => (vw_fa('einst') && isset($vw_eingaben['werte']) && is_array($vw_eingaben['werte'])) ? vw_ziele_x2_post($vw_eingaben['werte']) : null), vw_ansage_k()); ?>
<?= ansage_regeln_html(vw_ansage_regeln($vw_cfg), array(), array(), array(
    'w' => function ($n, $g) { return vw_fw('einst', $n, $g); },
    'm' => function ($n) { return vw_fm(vw_ziele_x2_name($n)); },
    'c' => function ($n, $g) { return vw_fh('einst', $n, $g); },
    'token_vor_ort' => true), vw_ansage_k()) ?>
<h3><?= vw_e(vw_t('EINST.H_ANSAGE_ANLAESSE')) ?></h3>
<?php foreach (vw_ansage_anlaesse() as $vw_a) { ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="<?= vw_e($vw_a[0]) ?>" value="1" <?= vw_fh('einst', $vw_a[0], !empty($vw_cfg[$vw_a[0]])) ? 'checked' : '' ?><?= vw_fm($vw_a[0]) ?>>
    <?= vw_e(vw_t($vw_a[1])) ?>
  </label>
</div>
<?php } ?>
<div class="sm-hilfe"><?= vw_t('EINST.H_ANSAGE_ANLAESSE_HILFE') ?></div>

<?php /* MQTT stand hier bis zu dieser Fassung. Es wohnt jetzt
         vollstaendig im Reiter MQTT - eine Sache, eine Stelle. */ ?>

<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= vw_e(vw_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<!-- Gruppe 41 (0.9.33): Hausform - Vorklimatisierung nach MG-Regeln, Haus-Themen, Ankunft, Strompreis,
     SignalBot. Eigenes Formular; alles ab Werk aus. -->
<h2><?= vw_e(vw_t('EINST.H_G41')) ?></h2>
<p class="sm-hilfe"><?= vw_t('EINST.G41_ERKLAERUNG') ?></p>
<?php $vw_regeln_g41 = vw_regeln(); ?>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="save_g41" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<div class="sm-feld">
  <label for="abfahrt_fahrzeug"><?= vw_e(vw_t('EINST.L_ABFAHRT_FAHRZEUG')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('abfahrt_fahrzeug') ?>" id="abfahrt_fahrzeug" name="abfahrt_fahrzeug" value="<?= vw_e(vw_fw('g41', 'abfahrt_fahrzeug', (int) $vw_cfg['abfahrt_fahrzeug'])) ?>"<?= vw_fm('abfahrt_fahrzeug') ?> min="<?= (int) $vw_regeln_g41['abfahrt_fahrzeug'][1] ?>" max="<?= (int) $vw_regeln_g41['abfahrt_fahrzeug'][2] ?>">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ABFAHRT_FAHRZEUG') ?></div>
</div>
<h3><?= vw_e(vw_t('EINST.H_HAUS')) ?></h3>
<div class="sm-warnung"><?= vw_t('EINST.HAUS_EINE_QUELLE') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="haus_abfahrt_ein" value="1" <?= vw_fh('g41', 'haus_abfahrt_ein', !empty($vw_cfg['haus_abfahrt_ein'])) ? 'checked' : '' ?><?= vw_fm('haus_abfahrt_ein') ?>>
    <?= vw_e(vw_t('EINST.L_HAUS_ABFAHRT_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_HAUS_ABFAHRT_EIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="vorklima_anwesend_ein" value="1" <?= vw_fh('g41', 'vorklima_anwesend_ein', !empty($vw_cfg['vorklima_anwesend_ein'])) ? 'checked' : '' ?><?= vw_fm('vorklima_anwesend_ein') ?>>
    <?= vw_e(vw_t('EINST.L_VORKLIMA_ANWESEND_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_VORKLIMA_ANWESEND_EIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="vorklima_wetter_ein" value="1" <?= vw_fh('g41', 'vorklima_wetter_ein', !empty($vw_cfg['vorklima_wetter_ein'])) ? 'checked' : '' ?><?= vw_fm('vorklima_wetter_ein') ?>>
    <?= vw_e(vw_t('EINST.L_VORKLIMA_WETTER_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_VORKLIMA_WETTER_EIN') ?></div>
</div>
<div class="sm-feld">
  <label for="vorklima_kalt_unter"><?= vw_e(vw_t('EINST.L_VORKLIMA_KALT_UNTER')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('vorklima_kalt_unter') ?>" id="vorklima_kalt_unter" name="vorklima_kalt_unter" value="<?= vw_e(vw_fw('g41', 'vorklima_kalt_unter', (int) $vw_cfg['vorklima_kalt_unter'])) ?>"<?= vw_fm('vorklima_kalt_unter') ?> min="<?= (int) $vw_regeln_g41['vorklima_kalt_unter'][1] ?>" max="<?= (int) $vw_regeln_g41['vorklima_kalt_unter'][2] ?>">
</div>
<div class="sm-feld">
  <label for="vorklima_heiss_ueber"><?= vw_e(vw_t('EINST.L_VORKLIMA_HEISS_UEBER')) ?></label>
  <input data-role="none" type="<?= vw_ftyp('vorklima_heiss_ueber') ?>" id="vorklima_heiss_ueber" name="vorklima_heiss_ueber" value="<?= vw_e(vw_fw('g41', 'vorklima_heiss_ueber', (int) $vw_cfg['vorklima_heiss_ueber'])) ?>"<?= vw_fm('vorklima_heiss_ueber') ?> min="<?= (int) $vw_regeln_g41['vorklima_heiss_ueber'][1] ?>" max="<?= (int) $vw_regeln_g41['vorklima_heiss_ueber'][2] ?>">
</div>
<div class="sm-feld">
  <label for="vorklima_min_soc"><?= vw_e(vw_t('EINST.L_VORKLIMA_MIN_SOC')) ?></label>
  <input data-role="none" type="number" id="vorklima_min_soc" name="vorklima_min_soc" value="<?= vw_e(vw_fw('g41', 'vorklima_min_soc', (string) $vw_cfg['vorklima_min_soc'])) ?>"<?= vw_fm('vorklima_min_soc') ?> min="0" max="100">
  <div class="sm-hilfe"><?= vw_t('EINST.H_VORKLIMA_MIN_SOC') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="vorklima_nur_kabel" value="1" <?= vw_fh('g41', 'vorklima_nur_kabel', !empty($vw_cfg['vorklima_nur_kabel'])) ? 'checked' : '' ?><?= vw_fm('vorklima_nur_kabel') ?>>
    <?= vw_e(vw_t('EINST.L_VORKLIMA_NUR_KABEL')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_VORKLIMA_NUR_KABEL') ?></div>
</div>
<h3><?= vw_e(vw_t('EINST.H_ANKUNFT')) ?></h3>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="ankunft_ein" value="1" <?= vw_fh('g41', 'ankunft_ein', !empty($vw_cfg['ankunft_ein'])) ? 'checked' : '' ?><?= vw_fm('ankunft_ein') ?>>
    <?= vw_e(vw_t('EINST.L_ANKUNFT_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_ANKUNFT_EIN') ?></div>
</div>
<div class="sm-feld">
  <label for="ankunft_quelle"><?= vw_e(vw_t('EINST.L_ANKUNFT_QUELLE')) ?></label>
  <input data-role="none" type="text" id="ankunft_quelle" name="ankunft_quelle" value="<?= vw_e(vw_fw('g41', 'ankunft_quelle', (string) $vw_cfg['ankunft_quelle'])) ?>"<?= vw_fm('ankunft_quelle') ?> placeholder="tag:schluessel_anna,person:anna">
  <div class="sm-hilfe"><?= vw_t('EINST.H_ANKUNFT_QUELLE') ?></div>
</div>
<h3><?= vw_e(vw_t('EINST.H_STROMPREIS')) ?></h3>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="haus_strompreis_ein" value="1" <?= vw_fh('g41', 'haus_strompreis_ein', !empty($vw_cfg['haus_strompreis_ein'])) ? 'checked' : '' ?><?= vw_fm('haus_strompreis_ein') ?>>
    <?= vw_e(vw_t('EINST.L_HAUS_STROMPREIS_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_HAUS_STROMPREIS_EIN') ?></div>
</div>
<div class="sm-feld">
  <label for="ladeempf_quelle"><?= vw_e(vw_t('EINST.L_LADEEMPF_QUELLE')) ?></label>
  <select data-role="none" id="ladeempf_quelle" name="ladeempf_quelle"<?= vw_fm('ladeempf_quelle') ?>>
<?php foreach (array('thema' => 'EINST.O_LADEEMPF_THEMA', 'haus' => 'EINST.O_LADEEMPF_HAUS') as $vw_q => $vw_qt) { ?>
    <option value="<?= $vw_q ?>"<?= vw_fw('g41', 'ladeempf_quelle', (string) $vw_cfg['ladeempf_quelle']) === $vw_q ? ' selected' : '' ?>><?= vw_e(vw_t($vw_qt)) ?></option>
<?php } ?>
  </select>
  <div class="sm-hilfe"><?= vw_t('EINST.H_LADEEMPF_QUELLE') ?></div>
</div>
<h3><?= vw_e(vw_t('EINST.H_SAMMEL_KABEL')) ?></h3>
<p class="sm-hilfe"><?= vw_t('EINST.SAMMEL_KABEL_HILFE') ?></p>
<div class="sm-feld">
  <label for="kabel_soc"><?= vw_e(vw_t('EINST.L_KABEL_SOC')) ?></label>
  <input data-role="none" type="number" id="kabel_soc" name="kabel_soc" value="<?= vw_e(vw_fw('g41', 'kabel_soc', (string) $vw_cfg['kabel_soc'])) ?>"<?= vw_fm('kabel_soc') ?> min="1" max="100">
</div>
<div class="sm-feld">
  <label for="kabel_uhr"><?= vw_e(vw_t('EINST.L_KABEL_UHR')) ?></label>
  <input data-role="none" type="time" id="kabel_uhr" name="kabel_uhr" value="<?= vw_e(vw_fw('g41', 'kabel_uhr', (string) $vw_cfg['kabel_uhr'])) ?>"<?= vw_fm('kabel_uhr') ?>>
</div>
<div class="sm-feld">
  <label for="kabel_abfahrt_min"><?= vw_e(vw_t('EINST.L_KABEL_ABFAHRT_MIN')) ?></label>
  <input data-role="none" type="number" id="kabel_abfahrt_min" name="kabel_abfahrt_min" value="<?= vw_e(vw_fw('g41', 'kabel_abfahrt_min', (string) $vw_cfg['kabel_abfahrt_min'])) ?>"<?= vw_fm('kabel_abfahrt_min') ?> min="0" max="720">
  <div class="sm-hilfe"><?= vw_t('EINST.H_KABEL_ABFAHRT_MIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_kabel" value="1" <?= vw_fh('g41', 'signal_kabel', !empty($vw_cfg['signal_kabel'])) ? 'checked' : '' ?><?= vw_fm('signal_kabel') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_KABEL')) ?>
  </label>
</div>
<h3><?= vw_e(vw_t('EINST.H_SIGNAL')) ?></h3>
<p class="sm-hilfe"><?= vw_t('EINST.SIGNAL_ERKLAERUNG') ?></p>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_ein" value="1" <?= vw_fh('g41', 'signal_ein', !empty($vw_cfg['signal_ein'])) ? 'checked' : '' ?><?= vw_fm('signal_ein') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_SIGNAL_EIN') ?></div>
</div>
<?php /* 0.9.54: das Feld Praefix entfaellt - Meldungen gehen unter haus/meldung/<ordner> (gemeinsames Modul) */ ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_laden_fertig" value="1" <?= vw_fh('g41', 'signal_laden_fertig', !empty($vw_cfg['signal_laden_fertig'])) ? 'checked' : '' ?><?= vw_fm('signal_laden_fertig') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_LADEN_FERTIG')) ?>
  </label>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_laden_abbruch" value="1" <?= vw_fh('g41', 'signal_laden_abbruch', !empty($vw_cfg['signal_laden_abbruch'])) ? 'checked' : '' ?><?= vw_fm('signal_laden_abbruch') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_LADEN_ABBRUCH')) ?>
  </label>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_offen" value="1" <?= vw_fh('g41', 'signal_offen', !empty($vw_cfg['signal_offen'])) ? 'checked' : '' ?><?= vw_fm('signal_offen') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_OFFEN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_ausfall" value="1" <?= vw_fh('g41', 'signal_ausfall', !empty($vw_cfg['signal_ausfall'])) ? 'checked' : '' ?><?= vw_fm('signal_ausfall') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_AUSFALL')) ?>
  </label>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="signal_vorklima" value="1" <?= vw_fh('g41', 'signal_vorklima', !empty($vw_cfg['signal_vorklima'])) ? 'checked' : '' ?><?= vw_fm('signal_vorklima') ?>>
    <?= vw_e(vw_t('EINST.L_SIGNAL_VORKLIMA')) ?>
  </label>
</div>
<?= vw_formfeld($vw_cfg) ?>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= vw_e(vw_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>
<h3><?= vw_e(vw_t('SIGNAL.H_TEST')) ?></h3>
<p class="sm-hilfe"><?= vw_t('SIGNAL.H_TEST_TEXT') ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="signal_test" value="1"><?= vw_e(vw_t('SIGNAL.K_TEST')) ?></button>
  </form>
</div>

<h2><?= vw_e(vw_t('EINST.H_ERKANNT')) ?></h2>
<?php if (!$vw_fahrzeuge) { ?>
<div class="sm-warnung"><?= vw_t('EINST.KEINE_FAHRZEUGE') ?></div>
<?php } else { ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('EINST.T_NR')) ?></th><th><?= vw_e(vw_t('EINST.T_MODELL')) ?></th>
    <th><?= vw_e(vw_t('EINST.T_KENNZEICHEN')) ?></th><th><?= vw_e(vw_t('EINST.T_VIN')) ?></th>
    <th><?= vw_e(vw_t('EINST.T_ANTRIEB')) ?></th><th><?= vw_e(vw_t('EINST.T_BATTERIE')) ?></th>
    <th><?= vw_e(vw_t('EINST.T_SOFTWARE')) ?></th></tr>
<?php foreach ($vw_fahrzeuge as $vw_nr => $vw_fz) { ?>
<tr><td><?= vw_e($vw_nr) ?></td><td><?= vw_e($vw_fz['modell']) ?></td>
    <td><?= vw_e($vw_fz['kennzeichen']) ?></td>
    <td><span class="sm-mono"><?= vw_e($vw_fz['vin']) ?></span></td>
    <td><?= vw_e($vw_fz['antriebsart']) ?></td>
    <td><?= empty($vw_fz['batterie_kwh']) ? '&mdash;' : vw_e($vw_fz['batterie_kwh']) . ' kWh' ?></td>
    <td><?= vw_e($vw_fz['software']) ?></td></tr>
<?php } ?>
</table>
<p class="sm-hilfe"><?= vw_t('EINST.VIN_HINWEIS') ?></p>
<?php } ?>

<h2><?= vw_t('EINST.H_SICHERUNG') ?></h2>
<div class="sm-hinweis"><?= vw_t('EINST.SICH_ERKLAERUNG') ?></div>
<div class="sm-warnung"><?= vw_t('EINST.SICH_WARNUNG') ?></div>
<div class="sm-hinweis"><?= vw_t('EINST.SICH_OHNE_SPRECHTOKEN') ?></div>
<?php
/* X-3 (Nachzug G1, 02.10.2026): wuerde die eigene Sicherung beim
   Zurueckspielen abgewiesen, sagt es die Seite VOR dem Sichern - mit
   derselben Pruefung wie das Zurueckspielen. Nur Namen, nie Werte. */
$vw_x3 = vw_sicherung_maengel();
if ($vw_x3) { ?>
<div class="sm-warnung"><?= sprintf(vw_t('EINST.SICH_X3'), htmlspecialchars(implode(', ', $vw_x3), ENT_QUOTES, 'UTF-8')) ?></div>
<?php } ?>
<div class="sm-knopfreihe">
  <!-- ZWEI GETRENNTE Formulare. Das Sichern schickt einen Download und ruft
       exit auf; das Zurueckspielen braucht enctype="multipart/form-data".
       Wer beides in ein Formular legt, bekommt entweder keinen Upload oder
       einen Download, der das Speichern verschluckt. -->
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="vw_sichern" value="1"><?= vw_t('EINST.K_SICHERN') ?></button>
  </form>
  <form action="index.php" method="post" enctype="multipart/form-data">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <?= vw_formfeld($vw_cfg) ?>
    <input data-role="none" type="file" name="vw_sicherung" accept=".json">
    <?= sicherung_haken_zeile(vw_sicherung_beschreibung()) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="vw_zurueck" value="1"><?= vw_t('EINST.K_ZURUECK') ?></button>
  </form>
</div>
</div>

<!-- ================= Reiter: Schaubild ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" id="tab-schaubild">
<h2><?= vw_e(vw_t('SCHAUBILD.REITER')) ?></h2>
<?= schaubild_reiter_html($vw_sb, $vw_sb_felder) ?>
</div>

<!-- ================= Reiter: MQTT ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" id="tab-mqtt">

<h2>MQTT</h2>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="save_mqtt" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<?= vw_formfeld($vw_cfg) ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="mqtt_ein" value="1" <?= vw_fh('mqtt', 'mqtt_ein', !empty($vw_cfg['mqtt_ein'])) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('EINST.L_MQTT_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="mqtt_topic"><?= vw_e(vw_t('EINST.L_MQTT_TOPIC')) ?></label>
  <input data-role="none" type="text" id="mqtt_topic" name="mqtt_topic" value="<?= vw_e(vw_fw('mqtt', 'mqtt_topic', $vw_cfg['mqtt_topic'])) ?>"<?= vw_fm('mqtt_topic') ?> placeholder="volkswagen">
  <div class="sm-hilfe"><?= vw_t('EINST.H_MQTT_TOPIC') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="mqtt_retain" value="1" <?= vw_fh('mqtt', 'mqtt_retain', !empty($vw_cfg['mqtt_retain'])) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('EINST.L_MQTT_RETAIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_MQTT_RETAIN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="haus_fahrzeug_ein" value="1" <?= vw_fh('mqtt', 'haus_fahrzeug_ein', !empty($vw_cfg['haus_fahrzeug_ein'])) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('EINST.L_HAUS_FAHRZEUG_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('EINST.H_HAUS_FAHRZEUG_EIN') ?></div>
</div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION') ?></span></div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= vw_e(vw_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>
<h2><?= vw_e(vw_t('MQTT.H_ZUSTAND')) ?></h2>
<p class="sm-hilfe"><?= vw_t('MQTT.GATEWAY_ERKLAERUNG') ?></p>

<?php if (!$vw_mqtt['gefunden']) { ?>
<div class="sm-fehler"><?= vw_t('MQTT.NICHT_GEFUNDEN') ?></div>
<?php } elseif (!$vw_mqtt['autostart']) { ?>
<div class="sm-fehler"><?= vw_t('MQTT.AUTOSTART_AUS') ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= vw_t('MQTT.AUTOSTART_EIN') ?></div>
<?php } ?>

<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.EIGENSCHAFT')) ?></th><th><?= vw_e(vw_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= vw_e(vw_t('MQTT.T_AUTOSTART')) ?></td><td class="<?= $vw_mqtt['autostart'] ? 'sm-an' : 'sm-aus' ?>"><?= $vw_mqtt['autostart'] ? vw_e(vw_t('ALLG.EIN')) : vw_e(vw_t('ALLG.AUS')) ?></td></tr>
<tr><td><?= vw_e(vw_t('MQTT.T_BROKER')) ?></td><td><span class="sm-mono"><?= vw_e($vw_mqtt['broker']) ?>:<?= vw_e($vw_mqtt['brokerport']) ?></span></td></tr>
<tr><td><?= vw_e(vw_t('MQTT.T_UDP')) ?></td><td><span class="sm-mono"><?= (int) $vw_mqtt['udpport'] ?></span></td></tr>
<tr><td><?= vw_e(vw_t('MQTT.T_PLUGIN')) ?></td><td class="<?= !empty($vw_cfg['mqtt_ein']) ? 'sm-an' : 'sm-aus' ?>"><?= !empty($vw_cfg['mqtt_ein']) ? vw_e(vw_t('ALLG.EIN')) : vw_e(vw_t('ALLG.AUS')) ?></td></tr>
</table>

<?php if ((int) $vw_mqtt['fassung'] !== 1) { /* Gruppe 41 (G1): Gateway V2 - Hakenliste; bei unbekannter Fassung beides */ ?>
<h2><?= vw_e(vw_t('MQTT.H_V2')) ?></h2>
<p class="sm-hilfe"><?= vw_t('MQTT.V2_ERKLAERUNG') ?></p>
<?php list($vw_v2ok, $vw_v2txt) = vw_v2_haken_lage($vw_cfg); ?>
<div class="<?= $vw_v2ok === 1 ? 'sm-hinweis' : ($vw_v2ok === 0 ? 'sm-fehler' : 'sm-warnung') ?>"><?= vw_e($vw_v2txt) ?></div>
<div style="overflow-x:auto;">
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('MQTT.T_THEMA')) ?></th><th><?= vw_e(vw_t('MQTT.T_GATEWAYNAME')) ?></th>
    <th><?= vw_e(vw_t('MQTT.T_NONCACHED')) ?></th><th><?= vw_e(vw_t('MQTT.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (vw_v2_haken($vw_cfg) as $vw_h) { ?>
<tr><td><span class="sm-mono"><?= vw_e($vw_h['thema']) ?></span></td><td><span class="sm-mono"><?= vw_e($vw_h['name']) ?></span></td>
    <td><?= $vw_h['noncached'] ? vw_e(vw_t('ALLG.JA')) : vw_e(vw_t('ALLG.NEIN')) ?></td><td><?= $vw_h['bez'] !== '' ? vw_t($vw_h['bez']) : '' ?></td></tr>
<?php } ?>
</table>
</div>
<?php } ?>

<h2><?= vw_e(vw_t('BEFEHL.H_TITEL')) ?></h2>
<div class="sm-warnung"><?= vw_t('BEFEHL.UDP_HINWEIS') ?></div>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="save_befehle" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1" <?= !empty($vw_cfg['befehle_mqtt_ein']) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('BEFEHL.L_ANNEHMEN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('BEFEHL.H_ANNEHMEN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="befehle_mqtt_steuern" value="1" <?= !empty($vw_cfg['befehle_mqtt_steuern']) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('BEFEHL.L_STEUERN')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('BEFEHL.H_STEUERN') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;">
    <input data-role="none" type="checkbox" name="endpunkt_ein" value="1" <?= !empty($vw_cfg['endpunkt_ein']) ? 'checked' : '' ?>>
    <?= vw_e(vw_t('BEFEHL.L_ENDPUNKT')) ?>
  </label>
  <div class="sm-hilfe"><?= vw_t('BEFEHL.H_ENDPUNKT') ?></div>
</div>
<?= vw_formfeld($vw_cfg) ?>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= vw_e(vw_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>
<?php list($vw_bbok, $vw_bbtxt) = vw_bruecke_lage(); ?>
<div class="<?= $vw_bbok === true ? 'sm-hinweis' : ($vw_bbok === null ? 'sm-warnung' : 'sm-fehler') ?>"><b><?= vw_e(vw_t('BEFEHL.F_BRUECKE')) ?>:</b> <?= vw_e($vw_bbtxt) ?></div>
<?php list($vw_bl, $vw_blf) = vw_bruecke_liste(); ?>
<?php if ($vw_bl === null) { ?>
<div class="sm-fehler"><?= vw_e($vw_blf) ?></div>
<?php } else { ?>
<div style="overflow-x:auto;">
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('MQTT.T_THEMA')) ?></th><th><?= vw_e(vw_t('BEFEHL.T_ART')) ?></th><th><?= vw_e(vw_t('BEFEHL.T_TITEL')) ?></th></tr>
<?php foreach ($vw_bl['befehle'] as $vw_b) { ?>
<tr><td><span class="sm-mono"><?= vw_e($vw_b['thema']) ?></span></td>
    <td><?= vw_e($vw_b['art']) ?></td>
    <td><?= vw_e($vw_b['titel']) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="vorlage_befehle" value="1"><?= vw_e(vw_t('BEFEHL.K_VORLAGE')) ?></button>
  </form>
</div>
<?php } ?>

<h2><?= vw_e(vw_t('MQTT.H_ABO')) ?></h2>
<?php
/* Der Hinweis UND seine Warnstufe UND die Anleitung daneben verzweigen
 * gemeinsam. Bis 0.9.9 verzweigte nur der Text: vw_abo_text() lieferte unter
 * Gateway V2 richtig "einzutragen ist hier nichts" - und stand in einem roten
 * Warnkasten, gefolgt von der unbedingten Anweisung "folgende Zeile eintragen
 * und speichern". Der V2-Anwender wurde damit zu einem Eingabeplatz
 * geschickt, den es nicht gibt.
 *
 * Drei Ausgaenge, nicht zwei: ist die Fassung nicht feststellbar, werden
 * BEIDE Faelle genannt statt einer behauptet. */
$vw_gw = (int) $vw_mqtt['fassung'];
?>
<div class="<?= $vw_gw >= 2 ? 'sm-hinweis' : 'sm-warnung' ?>"><?= vw_abo_text() ?></div>
<?php if ($vw_gw < 2) { /* V1 oder unbekannt: die Anleitung wird gebraucht */ ?>
<div class="sm-step">
<?= vw_t('MQTT.ABO_SCHRITTE') ?>
<p><span class="sm-mono"><?= vw_e($vw_cfg['mqtt_topic']) ?>/#</span></p>
</div>
<?php } else { ?>
<div class="sm-step"><?= vw_t('MQTT.ABO_V2_SCHRITTE') ?>
<p><span class="sm-mono"><?= vw_e($vw_cfg['mqtt_topic']) ?>/#</span></p>
</div>
<?php } ?>

<h2><?= vw_e(vw_t('MQTT.H_THEMEN')) ?></h2>
<p class="sm-hilfe"><?= vw_t('MQTT.THEMEN_ERKLAERUNG') ?></p>
<?php
$vw_themen = vw_mqtt_themen();
$vw_zahl_t = count(array_filter($vw_themen, function ($i) { return empty($i['text']); }));
$vw_text_t = count($vw_themen) - $vw_zahl_t;
?>
<p class="sm-hilfe"><?= sprintf(vw_t('MQTT.THEMEN_ZAHL'), count($vw_themen), $vw_zahl_t, $vw_text_t) ?></p>
<div style="overflow-x:auto;">
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('MQTT.T_THEMA')) ?></th><th><?= vw_e(vw_t('LOX.T_EINHEIT')) ?></th>
    <th><?= vw_e(vw_t('MQTT.T_RETAIN')) ?></th>
    <th><?= vw_e(vw_t('MQTT.T_BEDEUTUNG')) ?></th></tr>
<?php foreach ($vw_themen as $vw_thema => $vw_info) { ?>
<tr><td><span class="sm-mono"><?= vw_e($vw_cfg['mqtt_topic'] . '/' . $vw_thema) ?></span></td>
    <td><?= empty($vw_info['text']) ? $vw_info['e'] : vw_e(vw_t('MQTT.T_TEXTWERT')) ?></td>
    <td><?= vw_e(vw_t(empty($vw_info['r']) ? 'MQTT.T_FLUECHTIG'
        : (!empty($vw_cfg['mqtt_retain']) ? 'MQTT.T_BEHALTEN' : 'MQTT.T_BEHALTEN_AUS'))) ?></td>
    <td><?= vw_t($vw_info['s']) ?></td></tr>
<?php } ?>
</table>
</div>
<p class="sm-hilfe"><?= vw_t('MQTT.RETAIN_ERKLAERUNG') ?></p>
<p class="sm-hilfe"><?= vw_t('MQTT.PLATZHALTER') ?></p>
<p class="sm-hilfe"><?= vw_t('MQTT.TEXT_ERKLAERUNG') ?></p>

<h2><?= vw_e(vw_t('MQTT.H_VORLAGE')) ?></h2>
<p class="sm-hilfe"><?= vw_t('MQTT.VORLAGE_ERKLAERUNG') ?></p>
<div class="sm-legende"><span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span></div>
<div class="sm-knopfreihe">
<?php foreach (($vw_fahrzeuge ? array_keys($vw_fahrzeuge) : array('1')) as $vw_nr2) { ?>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
    <?= vw_formfeld($vw_cfg) ?>
    <input data-role="none" type="hidden" name="vorlage_nr" value="<?= (int) $vw_nr2 ?>">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="vorlage" value="mqtt"><?= vw_e(sprintf(vw_t('MQTT.K_VORLAGE'), (int) $vw_nr2)) ?></button>
  </form>
<?php } ?>
</div>
</div>

<!-- ================= Reiter: Einbindung in Loxone ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-loxone' ? ' sm-active' : '' ?>" id="tab-loxone">
<div class="<?= !empty($vw_cfg['endpunkt_ein']) ? 'sm-hinweis' : 'sm-warnung' ?>"><?= vw_t('LOX.G41_NEUER_WEG') ?><?php
    if (empty($vw_cfg['endpunkt_ein'])) { ?> <?= vw_t('LOX.G41_ENDPUNKT_AUS') ?><?php } ?></div>
<h2><?= vw_e(vw_t('LOX.H_TITEL')) ?></h2>
<p><?= vw_t('LOX.EINLEITUNG') ?></p>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S1_TITEL')) ?></b><br>
<?= vw_t('LOX.S1_TEXT') ?>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S2_TITEL')) ?></b><br>
<?= vw_t('LOX.S2_TEXT') ?>
<p><span class="sm-mono"><?= vw_e($vw_cfg['mqtt_topic']) ?>/#</span></p>
<div class="sm-warnung"><?= vw_abo_text() ?></div>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S3_TITEL')) ?></b><br>
<?= vw_t('LOX.S3_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.EIGENSCHAFT')) ?></th><th><?= vw_e(vw_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= vw_e(vw_t('LOX.T_ADRESSE')) ?></td>
    <td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=status&amp;fahrzeug=1</span></td></tr>
<tr><td><?= vw_e(vw_t('LOX.T_ZYKLUS')) ?></td><td><?= (int) vw_takt_wirksam($vw_cfg) ?> <?= vw_e(vw_t('ALLG.SEKUNDEN')) ?></td></tr>
</table>
<?= vw_t('LOX.S3_BEFEHLE') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_TITEL')) ?></th><th><?= vw_e(vw_t('LOX.T_BEFEHL')) ?></th>
    <th><?= vw_e(vw_t('LOX.T_EINHEIT')) ?></th><th><?= vw_e(vw_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (vw_status_felder() as $vw_feld => $vw_info) { ?>
<tr><td><span class="sm-mono">VW_1_<?= vw_e($vw_feld) ?></span></td>
    <td><span class="sm-mono"><?= vw_e(vw_check($vw_feld)) ?></span></td>
    <td><?= $vw_info[0] ?></td><td><?= vw_t($vw_info[1]) ?></td></tr>
<?php } ?>
</table>
<div class="sm-warnung"><?= vw_t('LOX.S3_STRICH') ?></div>
<?php if (count($vw_fahrzeuge) > 1) { ?>
<p><b><?= vw_e(vw_t('LOX.MEHRERE_FAHRZEUGE')) ?></b></p>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.FAHRZEUG')) ?></th><th><?= vw_e(vw_t('EINST.T_MODELL')) ?></th><th><?= vw_e(vw_t('LOX.T_ADRESSE')) ?></th></tr>
<?php foreach ($vw_fahrzeuge as $vw_nr => $vw_fz) { ?>
<tr><td><?= vw_e($vw_nr) ?></td><td><?= vw_e($vw_fz['modell']) ?></td>
    <td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=status&amp;fahrzeug=<?= vw_e($vw_nr) ?></span></td></tr>
<?php } ?>
</table>
<?php } ?>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <?= vw_formfeld($vw_cfg) ?>
    <input data-role="none" type="hidden" name="vorlage_nr" value="1">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="vorlage" value="status"><?= vw_e(vw_t('LOX.K_VORLAGE')) ?></button>
  </form>
</div>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span>
</div>
</div>

<?php
/* ---------------- Alle Vorlagen, je Fahrzeug ----------------
 *
 * Bis 0.9.9 gab es genau eine Vorlage: den Status-Endpunkt fuer Fahrzeug 1.
 * Die Feldlisten fuer Laden, Wartung, Position und Verbrauch lagen fertig
 * daneben, und die elf schaltenden Adressen mussten aus einer Tabelle
 * abgetippt werden. */
$vw_nummern = $vw_fahrzeuge ? array_keys($vw_fahrzeuge) : array('1');
?>
<div class="sm-step"><b><?= vw_e(vw_t('LOX.SV_TITEL')) ?></b><br>
<?= vw_t('LOX.SV_TEXT') ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span>
</div>
<?php foreach ($vw_nummern as $vw_nr3) { ?>
<h3><?= vw_e(sprintf(vw_t('LOX.SV_FAHRZEUG'), (int) $vw_nr3)) ?>
<?= isset($vw_fahrzeuge[$vw_nr3]['modell']) && $vw_fahrzeuge[$vw_nr3]['modell'] !== ''
    ? ' &middot; ' . vw_e($vw_fahrzeuge[$vw_nr3]['modell']) : '' ?></h3>
<div class="sm-knopfreihe">
<?php foreach (array_merge(vw_vorlagenarten(), array('befehle')) as $vw_art2) {
    /* Die Ausgangsvorlage nennt die eingreifenden Befehle nur, wenn der
     * zweite Haken gesetzt ist - ein Ausgang auf eine gesperrte Adresse
     * bekaeme 403, und ein Virtueller Ausgang wertet die Antwort nicht aus. */
    ?>
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <?= vw_formfeld($vw_cfg) ?>
    <input data-role="none" type="hidden" name="vorlage_nr" value="<?= (int) $vw_nr3 ?>">
    <button data-role="none" class="sm-btn <?= $vw_art2 === 'befehle' ? 'sm-b-aktion' : 'sm-b-lesen' ?>" type="submit" name="vorlage" value="<?= vw_e($vw_art2) ?>"><?= vw_e(vw_t('LOX.ART_' . strtoupper($vw_art2))) ?></button>
  </form>
<?php } ?>
</div>
<?php } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION_VORLAGE') ?></span>
</div>
<?php if (empty($vw_cfg['eingreifend_ein'])) { ?>
<div class="sm-hinweis"><?= vw_t('LOX.SV_OHNE_EINGREIFEND') ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S4_TITEL')) ?></b><br>
<?= vw_t('LOX.S4_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.EIGENSCHAFT')) ?></th><th><?= vw_e(vw_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= vw_e(vw_t('LOX.T_ADRESSE')) ?></td><td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=laden&amp;fahrzeug=1</span></td></tr>
<tr><td><?= vw_e(vw_t('LOX.T_ZYKLUS')) ?></td><td><?= (int) vw_takt_wirksam($vw_cfg) ?> <?= vw_e(vw_t('ALLG.SEKUNDEN')) ?></td></tr>
</table>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_BEFEHL')) ?></th><th><?= vw_e(vw_t('LOX.T_EINHEIT')) ?></th><th><?= vw_e(vw_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (vw_laden_felder() as $vw_feld => $vw_info) { ?>
<tr><td><span class="sm-mono"><?= vw_e(vw_check($vw_feld)) ?></span></td>
    <td><?= $vw_info[0] ?></td><td><?= vw_t($vw_info[1]) ?></td></tr>
<?php } ?>
</table>
<?= vw_t('LOX.S4_WARTUNG') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_BEFEHL')) ?></th><th><?= vw_e(vw_t('LOX.T_EINHEIT')) ?></th><th><?= vw_e(vw_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (vw_wartung_felder() as $vw_feld => $vw_info) { ?>
<tr><td><span class="sm-mono"><?= vw_e(vw_check($vw_feld)) ?></span></td>
    <td><?= $vw_info[0] ?></td><td><?= vw_t($vw_info[1]) ?></td></tr>
<?php } ?>
</table>
<?= vw_t('LOX.S4_POSITION') ?>
<table class="sm-tbl">
<tr><td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=position&amp;fahrzeug=1</span></td>
    <td><span class="sm-mono"><?= vw_e(vw_check('BREITE')) ?></span> / <span class="sm-mono"><?= vw_e(vw_check('LAENGE')) ?></span></td></tr>
</table>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S5_TITEL')) ?></b><br>
<?= vw_t('LOX.S5_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.EIGENSCHAFT')) ?></th><th><?= vw_e(vw_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= vw_e(vw_t('LOX.T_VA_ADRESSE')) ?></td><td><span class="sm-mono">http://<?= vw_e($vw_host) ?></span></td></tr>
</table>
<?php
/* Die Tabelle entsteht aus vw_befehle() - derselben Quelle, aus der auch die
 * Positivliste des Endpunkts und die Ausgangsvorlage kommen.
 *
 * Bis 0.9.9 stand sie hier woertlich und nannte acht der elf Befehle;
 * 'zieltemperatur', 'scheibe_aus' und 'wecken' fehlten, und 'zieltemperatur'
 * kam in der ganzen Oberflaeche nicht vor, obwohl der Endpunkt ihn annahm.
 * Eine Liste an zwei Stellen ist eine Stelle zu viel. */
?>
<div style="overflow-x:auto;">
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_BEFEHL')) ?></th><th><?= vw_e(vw_t('LOX.T_ADRESSE')) ?></th>
    <th><?= vw_e(vw_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (vw_befehle() as $vw_bn => $vw_bi) {
    $vw_gesperrt = !empty($vw_bi['eingreifend']) && empty($vw_cfg['eingreifend_ein']);
?>
<tr><td><?= vw_t($vw_bi['s']) ?><?= $vw_gesperrt ? ' <span class="sm-aus">&#9679;</span>' : '' ?></td>
    <td><span class="sm-mono">/plugins/<?= vw_e($vw_p['plugin']) ?>/index.php?token=<?= vw_e($vw_token) ?>&amp;aktion=<?= vw_e($vw_bn) ?><?= $vw_bn === 'abruf' ? '' : '&amp;fahrzeug=1' ?><?= isset($vw_bi['param']) ? str_replace(array('&', '<', '>'), array('&amp;', '&lt;', '&gt;'), $vw_bi['param']) : '' ?></span></td>
    <td><?= vw_t($vw_bi['s'] . '_H') ?></td></tr>
<?php } ?>
</table>
</div>
<p class="sm-hilfe"><span class="sm-aus">&#9679;</span> <?= vw_t('LOX.S5_GESPERRT') ?></p>
<div class="sm-warnung"><?= vw_t('LOX.S5_WARNUNG') ?></div>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.SS_TITEL')) ?></b><br>
<?= vw_t('LOX.SS_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_BEFEHL')) ?></th><th><?= vw_e(vw_t('LOX.T_ADRESSE')) ?></th></tr>
<?php foreach (vw_schalter() as $vw_sn => $vw_ss) { ?>
<tr><td><?= vw_t($vw_ss) ?></td>
    <td><span class="sm-mono">/plugins/<?= vw_e($vw_p['plugin']) ?>/index.php?token=<?= vw_e($vw_token) ?>&amp;aktion=einstellung&amp;fahrzeug=1&amp;name=<?= vw_e($vw_sn) ?>&amp;wert=&lt;v.0&gt;</span></td></tr>
<?php } ?>
</table>
<div class="sm-hinweis"><?= vw_t('LOX.SS_UNGEMESSEN') ?></div>
<?php /* Namen, die es gibt, die sich aber nicht setzen lassen - benannt statt
       * weggelassen. Wer die Adresse im Miniserver eingetragen hat, findet
       * hier den Grund. */
foreach (vw_nur_lesend() as $vw_nl => $vw_nlt) { ?>
<div class="sm-warnung"><?= vw_t($vw_nlt) ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S6_TITEL')) ?></b><br>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('ALLG.EIGENSCHAFT')) ?></th><th><?= vw_e(vw_t('ALLG.WERT')) ?></th></tr>
<tr><td><?= vw_e(vw_t('LOX.T_TOKEN')) ?></td><td><span class="sm-mono"><?= vw_e($vw_token) ?></span></td></tr>
</table>
<?= vw_t('LOX.S6_TEXT') ?>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="token_neu" value="1"><?= vw_e(vw_t('LOX.K_TOKEN_NEU')) ?></button>
  </form>
</div>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION_TOKEN') ?></span>
</div>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S7_TITEL')) ?></b><br>
<?= vw_t('LOX.S7_TEXT') ?>
</div>

<?php
/**
 * Die Baustein-Listen fuer Schritt 8 (Welle Bild 17, 0.9.32; Hausherr 11.10.2026: Vollausstattung, ein
 * absoluter Laie soll das Maximum leicht uebernehmen koennen; Entwurf Welle 17 vw, Entscheidungen 1, 15, 16).
 * Vier Seiten aus dem LoxBerry-Plugins Musterprojekt, dort in Loxone Config gebaut und verbunden
 * (Musterprojekt/baustein_listen.txt, Abschnitte "VolkswagenID" 32, "VolkswagenID Laden" 36, "VolkswagenID
 * Klima und Befehle" 29 und "VolkswagenID Fahrzeug" 35 Zeilen, wortgleich). Je Tabellenzeile EIN
 * Sprachschluessel BAUSTEIN.Z<seite>_<nn> = "Typ | Name | Parameter | Eingaenge" ohne Auszeichnung; jede Zelle
 * und jeder Satz wird maskiert ausgegeben. Zeilen mit einem Prozentzeichen ("20 % ein") stehen in der
 * Sprachdatei mit "%%" und laufen durch sprintf() ohne Argument - sonst laese sprachplatzhalter_pruefen "% e"
 * als Umwandlung. Die Namen gelten fuer Fahrzeug 1, so wie die Vorlagen sie anlegen (vw_vorlage(),
 * vw_vorlage_vo(), Titel fest deutsch).
 *
 * Bis 0.9.31 stand hier vw_bausteine() mit 36 Zeilen auf einer Seite. Sie nannte VW_1_KABEL und VW_1_INSPTAGE,
 * die keine Vorlage anlegt (B1), schickte ueber einen freilaufenden Impulsgeber einen Digitalimpuls an den
 * analogen Klimabefehl (B2), meldete "offen" bei jeder Fahrt (B3) und hing Schwellwertschalter direkt an
 * Benachrichtigungen (B4).
 *
 * Rueckgabe: je Seite 'kopf' (Name der Musterseite), 'bild', 'schritte' und 'hinweise' (Saetze), 'zeilen'
 * (je ein Text mit vier Zellen) - alles reiner Text.
 */
function vw_bausteinseiten()
{
    return array(
        array('kopf' => 'VolkswagenID', 'bild' => 'einbindung_loxone.png',
              'schritte' => array(
                  sprintf(vw_t('BAUSTEIN.S1_SCHRITT1'), vw_t('REITER.EINSTELLUNGEN'), vw_t('EINST.K_START'), vw_t('EINST.H_HEIMAT'), vw_t('REITER.TEST'), vw_t('TEST.K_STATUS')),
                  sprintf(vw_t('BAUSTEIN.S1_SCHRITT2'), vw_t('REITER.LOXONE'), vw_t('LOX.SV_TITEL'), vw_t('LOX.ART_STATUS'), vw_t('LOX.ART_LADEN'), vw_t('LOX.ART_WARTUNG'), vw_t('LOX.ART_VERBRAUCH'), vw_t('LOX.ART_BEFEHLE')),
                  vw_t('BAUSTEIN.S1_SCHRITT3'),
                  vw_t('BAUSTEIN.S1_SCHRITT4'),
                  vw_t('BAUSTEIN.S1_SCHRITT5'),
                  vw_t('BAUSTEIN.S1_SCHRITT6')),
              'zeilen' => array(
                  vw_t('BAUSTEIN.Z1_01'),
                  vw_t('BAUSTEIN.Z1_02'),
                  vw_t('BAUSTEIN.Z1_03'),
                  vw_t('BAUSTEIN.Z1_04'),
                  vw_t('BAUSTEIN.Z1_05'),
                  vw_t('BAUSTEIN.Z1_06'),
                  sprintf(vw_t('BAUSTEIN.Z1_07')),
                  sprintf(vw_t('BAUSTEIN.Z1_08')),
                  vw_t('BAUSTEIN.Z1_09'),
                  vw_t('BAUSTEIN.Z1_10'),
                  vw_t('BAUSTEIN.Z1_11'),
                  vw_t('BAUSTEIN.Z1_12'),
                  vw_t('BAUSTEIN.Z1_13'),
                  vw_t('BAUSTEIN.Z1_14'),
                  vw_t('BAUSTEIN.Z1_15'),
                  vw_t('BAUSTEIN.Z1_16'),
                  vw_t('BAUSTEIN.Z1_17'),
                  vw_t('BAUSTEIN.Z1_18'),
                  vw_t('BAUSTEIN.Z1_19'),
                  vw_t('BAUSTEIN.Z1_20'),
                  vw_t('BAUSTEIN.Z1_21'),
                  sprintf(vw_t('BAUSTEIN.Z1_22')),
                  vw_t('BAUSTEIN.Z1_23'),
                  vw_t('BAUSTEIN.Z1_24'),
                  vw_t('BAUSTEIN.Z1_25'),
                  vw_t('BAUSTEIN.Z1_26'),
                  vw_t('BAUSTEIN.Z1_27'),
                  sprintf(vw_t('BAUSTEIN.Z1_28')),
                  sprintf(vw_t('BAUSTEIN.Z1_29')),
                  vw_t('BAUSTEIN.Z1_30'),
                  vw_t('BAUSTEIN.Z1_31'),
                  vw_t('BAUSTEIN.Z1_32')),
              'hinweise' => array(
                  vw_t('BAUSTEIN.S1_H1'),
                  vw_t('BAUSTEIN.S1_H2'),
                  vw_t('BAUSTEIN.S1_H3'),
                  vw_t('BAUSTEIN.S1_H4'),
                  vw_t('BAUSTEIN.S1_H5'),
                  sprintf(vw_t('BAUSTEIN.S1_H6'), vw_t('REITER.LOXONE')),
                  sprintf(vw_t('BAUSTEIN.S1_H7'), vw_t('LOX.K_TOKEN_NEU')))),
        array('kopf' => 'VolkswagenID Laden', 'bild' => 'einbindung_loxone_laden.png',
              'schritte' => array(
                  sprintf(vw_t('BAUSTEIN.S2_SCHRITT1'), vw_t('REITER.EINSTELLUNGEN'), vw_t('EINST.L_STEUERUNG_EIN')),
                  vw_t('BAUSTEIN.S2_SCHRITT2'),
                  vw_t('BAUSTEIN.S2_SCHRITT3'),
                  vw_t('BAUSTEIN.S2_SCHRITT4'),
                  vw_t('BAUSTEIN.S2_SCHRITT5')),
              'zeilen' => array(
                  sprintf(vw_t('BAUSTEIN.Z2_01')),
                  vw_t('BAUSTEIN.Z2_02'),
                  vw_t('BAUSTEIN.Z2_03'),
                  vw_t('BAUSTEIN.Z2_04'),
                  sprintf(vw_t('BAUSTEIN.Z2_05')),
                  vw_t('BAUSTEIN.Z2_06'),
                  vw_t('BAUSTEIN.Z2_07'),
                  vw_t('BAUSTEIN.Z2_08'),
                  vw_t('BAUSTEIN.Z2_09'),
                  vw_t('BAUSTEIN.Z2_10'),
                  vw_t('BAUSTEIN.Z2_11'),
                  vw_t('BAUSTEIN.Z2_12'),
                  vw_t('BAUSTEIN.Z2_13'),
                  vw_t('BAUSTEIN.Z2_14'),
                  vw_t('BAUSTEIN.Z2_15'),
                  vw_t('BAUSTEIN.Z2_16'),
                  vw_t('BAUSTEIN.Z2_17'),
                  vw_t('BAUSTEIN.Z2_18'),
                  vw_t('BAUSTEIN.Z2_19'),
                  sprintf(vw_t('BAUSTEIN.Z2_20')),
                  sprintf(vw_t('BAUSTEIN.Z2_21')),
                  vw_t('BAUSTEIN.Z2_22'),
                  sprintf(vw_t('BAUSTEIN.Z2_23')),
                  vw_t('BAUSTEIN.Z2_24'),
                  sprintf(vw_t('BAUSTEIN.Z2_25')),
                  vw_t('BAUSTEIN.Z2_26'),
                  vw_t('BAUSTEIN.Z2_27'),
                  vw_t('BAUSTEIN.Z2_28'),
                  vw_t('BAUSTEIN.Z2_29'),
                  vw_t('BAUSTEIN.Z2_30'),
                  vw_t('BAUSTEIN.Z2_31'),
                  vw_t('BAUSTEIN.Z2_32'),
                  vw_t('BAUSTEIN.Z2_33'),
                  vw_t('BAUSTEIN.Z2_34'),
                  vw_t('BAUSTEIN.Z2_35'),
                  vw_t('BAUSTEIN.Z2_36')),
              'hinweise' => array(
                  sprintf(vw_t('BAUSTEIN.S2_H1'), vw_t('EINST.H_EMPFEHLUNG')),
                  vw_t('BAUSTEIN.S2_H2'),
                  vw_t('BAUSTEIN.S2_H3'),
                  vw_t('BAUSTEIN.S2_H4'),
                  sprintf(vw_t('BAUSTEIN.S2_H5'), vw_t('REITER.TEST')),
                  vw_t('BAUSTEIN.S2_H6'))),
        array('kopf' => 'VolkswagenID Klima und Befehle', 'bild' => 'einbindung_loxone_klima_befehle.png',
              'schritte' => array(
                  sprintf(vw_t('BAUSTEIN.S3_SCHRITT1'), vw_t('EINST.L_STEUERUNG_EIN')),
                  vw_t('BAUSTEIN.S3_SCHRITT2'),
                  vw_t('BAUSTEIN.S3_SCHRITT3'),
                  vw_t('BAUSTEIN.S3_SCHRITT4'),
                  vw_t('BAUSTEIN.S3_SCHRITT5')),
              'zeilen' => array(
                  vw_t('BAUSTEIN.Z3_01'),
                  vw_t('BAUSTEIN.Z3_02'),
                  vw_t('BAUSTEIN.Z3_03'),
                  vw_t('BAUSTEIN.Z3_04'),
                  vw_t('BAUSTEIN.Z3_05'),
                  vw_t('BAUSTEIN.Z3_06'),
                  vw_t('BAUSTEIN.Z3_07'),
                  vw_t('BAUSTEIN.Z3_08'),
                  vw_t('BAUSTEIN.Z3_09'),
                  vw_t('BAUSTEIN.Z3_10'),
                  vw_t('BAUSTEIN.Z3_11'),
                  vw_t('BAUSTEIN.Z3_12'),
                  vw_t('BAUSTEIN.Z3_13'),
                  vw_t('BAUSTEIN.Z3_14'),
                  vw_t('BAUSTEIN.Z3_15'),
                  vw_t('BAUSTEIN.Z3_16'),
                  vw_t('BAUSTEIN.Z3_17'),
                  vw_t('BAUSTEIN.Z3_18'),
                  vw_t('BAUSTEIN.Z3_19'),
                  vw_t('BAUSTEIN.Z3_20'),
                  vw_t('BAUSTEIN.Z3_21'),
                  vw_t('BAUSTEIN.Z3_22'),
                  vw_t('BAUSTEIN.Z3_23'),
                  vw_t('BAUSTEIN.Z3_24'),
                  vw_t('BAUSTEIN.Z3_25'),
                  vw_t('BAUSTEIN.Z3_26'),
                  vw_t('BAUSTEIN.Z3_27'),
                  vw_t('BAUSTEIN.Z3_28'),
                  vw_t('BAUSTEIN.Z3_29')),
              'hinweise' => array(
                  vw_t('BAUSTEIN.S3_H1'),
                  sprintf(vw_t('BAUSTEIN.S3_H2'), vw_t('EINST.H_ABFAHRT')),
                  vw_t('BAUSTEIN.S3_H3'),
                  vw_t('BAUSTEIN.S3_H4'),
                  sprintf(vw_t('BAUSTEIN.S3_H5'), vw_t('EINST.L_EINGREIFEND_EIN')),
                  sprintf(vw_t('BAUSTEIN.S3_H6'), vw_t('REITER.EINSTELLUNGEN')))),
        array('kopf' => 'VolkswagenID Fahrzeug', 'bild' => 'einbindung_loxone_fahrzeug.png',
              'schritte' => array(
                  vw_t('BAUSTEIN.S4_SCHRITT1'),
                  vw_t('BAUSTEIN.S4_SCHRITT2'),
                  vw_t('BAUSTEIN.S4_SCHRITT3'),
                  vw_t('BAUSTEIN.S4_SCHRITT4'),
                  vw_t('BAUSTEIN.S4_SCHRITT5')),
              'zeilen' => array(
                  vw_t('BAUSTEIN.Z4_01'),
                  vw_t('BAUSTEIN.Z4_02'),
                  vw_t('BAUSTEIN.Z4_03'),
                  vw_t('BAUSTEIN.Z4_04'),
                  vw_t('BAUSTEIN.Z4_05'),
                  vw_t('BAUSTEIN.Z4_06'),
                  vw_t('BAUSTEIN.Z4_07'),
                  vw_t('BAUSTEIN.Z4_08'),
                  vw_t('BAUSTEIN.Z4_09'),
                  vw_t('BAUSTEIN.Z4_10'),
                  vw_t('BAUSTEIN.Z4_11'),
                  vw_t('BAUSTEIN.Z4_12'),
                  vw_t('BAUSTEIN.Z4_13'),
                  vw_t('BAUSTEIN.Z4_14'),
                  vw_t('BAUSTEIN.Z4_15'),
                  vw_t('BAUSTEIN.Z4_16'),
                  vw_t('BAUSTEIN.Z4_17'),
                  vw_t('BAUSTEIN.Z4_18'),
                  vw_t('BAUSTEIN.Z4_19'),
                  sprintf(vw_t('BAUSTEIN.Z4_20')),
                  vw_t('BAUSTEIN.Z4_21'),
                  vw_t('BAUSTEIN.Z4_22'),
                  vw_t('BAUSTEIN.Z4_23'),
                  vw_t('BAUSTEIN.Z4_24'),
                  vw_t('BAUSTEIN.Z4_25'),
                  vw_t('BAUSTEIN.Z4_26'),
                  vw_t('BAUSTEIN.Z4_27'),
                  vw_t('BAUSTEIN.Z4_28'),
                  vw_t('BAUSTEIN.Z4_29'),
                  vw_t('BAUSTEIN.Z4_30'),
                  vw_t('BAUSTEIN.Z4_31'),
                  vw_t('BAUSTEIN.Z4_32'),
                  vw_t('BAUSTEIN.Z4_33'),
                  vw_t('BAUSTEIN.Z4_34'),
                  sprintf(vw_t('BAUSTEIN.Z4_35'))),
              'hinweise' => array(
                  vw_t('BAUSTEIN.S4_H1'),
                  vw_t('BAUSTEIN.S4_H2'),
                  vw_t('BAUSTEIN.S4_H3'),
                  vw_t('BAUSTEIN.S4_H4'))),
    );
}
?>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S8_TITEL')) ?></b><br>
<?= vw_t('LOX.S8_TEXT') ?>
<?php foreach (vw_bausteinseiten() as $vw_bs) { ?>
<h4 class="sm-h4"><?= vw_e($vw_bs['kopf']) ?></h4>
<div class="sm-hinweis"><b><?= vw_e(vw_t('BAUSTEIN.SCHRITTE_TITEL')) ?></b>
<ol class="sm-schritte">
<?php foreach ($vw_bs['schritte'] as $vw_bx) { ?>
<li><?= vw_e($vw_bx) ?></li>
<?php } ?>
</ol></div>
<table class="sm-tbl">
<tr><th>#</th><th><?= vw_e(vw_t('LOX.T_BAUSTEIN')) ?></th><th><?= vw_e(vw_t('LOX.T_NAMENSVORSCHLAG')) ?></th>
    <th><?= vw_e(vw_t('LOX.T_PARAMETER')) ?></th><th><?= vw_e(vw_t('LOX.T_EINGAENGE')) ?></th></tr>
<?php foreach ($vw_bs['zeilen'] as $vw_bzi => $vw_bz) {
    $vw_bc = array_pad(explode(' | ', $vw_bz, 4), 4, ''); ?>
<tr><td><?= (int) $vw_bzi + 1 ?></td><td><?= vw_e($vw_bc[0]) ?></td><td><?= vw_e($vw_bc[1]) ?></td>
    <td><?= vw_e($vw_bc[2]) ?></td><td><?= vw_e($vw_bc[3]) ?></td></tr>
<?php } ?>
</table>
<div class="sm-warnung"><b><?= vw_e(vw_t('BAUSTEIN.HINWEISE_TITEL')) ?></b>
<ul class="sm-schritte">
<?php foreach ($vw_bs['hinweise'] as $vw_bx) { ?>
<li><?= vw_e($vw_bx) ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?= vw_e($vw_bs['bild']) ?>" alt="<?= vw_e(vw_t('LOX.BILD_ALT')) ?>" loading="lazy">
<figcaption><?= vw_e(sprintf(vw_t('LOX.BILD_UNTERSCHRIFT'), $vw_bs['kopf'])) ?></figcaption>
</figure>
<div class="sm-hilfe"><?= vw_t('LOX.MUSTERPROJEKT') ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= vw_e(vw_t('LOX.S9_TITEL')) ?></b><br>
<?= vw_t('LOX.S9_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('LOX.T_PRUEFUNG')) ?></th><th><?= vw_e(vw_t('LOX.T_ERWARTUNG')) ?></th></tr>
<tr><td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=status</span></td>
    <td><span class="sm-mono">VOLKSWAGEN;OK=1;SOC=...</span></td></tr>
<tr><td><span class="sm-mono"><?= vw_e($vw_basis) ?>?aktion=status</span></td>
    <td><span class="sm-mono">FEHLER;OK=0;GRUND=TOKEN</span> (HTTP 403)</td></tr>
<tr><td><span class="sm-mono"><?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=quatsch</span></td>
    <td><span class="sm-mono">FEHLER;OK=0;GRUND=UNBEKANNTE_AKTION</span> (HTTP 400)</td></tr>
</table>
</div>
</div>

<!-- ================= Reiter: Verlauf ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-verlauf' ? ' sm-active' : '' ?>" id="tab-verlauf">
<h2><?= vw_e(vw_t('VERL.H_TITEL')) ?></h2>
<p class="sm-hilfe"><?= vw_t('VERL.EINLEITUNG') ?></p>
<?php if (!$vw_fahrzeuge) { ?>
<div class="sm-warnung"><?= vw_t('EINST.KEINE_FAHRZEUGE') ?></div>
<?php } else {
    /* Der gewaehlte Tag. Aus $_GET, weil die Reiterleiste ohnehin ueber die
     * Adresse arbeitet - und weil ein Blaettern kein Absenden ist. */
    $vw_tagwahl = isset($_GET['tag']) && is_string($_GET['tag'])
                  && preg_match('/^[0-9]{8}\z/', $_GET['tag']) ? (string) $_GET['tag'] : date('Ymd');
    foreach ($vw_fahrzeuge as $vw_nr => $vw_fz) {
        $vw_tage = vw_verlauf_tage((int) $vw_nr, 14);
        $vw_punkte = vw_verlauf_lesen((int) $vw_nr, $vw_tagwahl);
?>
<h3><?= vw_e($vw_fz['modell'] ? $vw_fz['modell'] : vw_t('ALLG.OHNE_NAMEN')) ?>
  (<?= vw_e(vw_t('ALLG.FAHRZEUG')) ?> <?= vw_e($vw_nr) ?>)</h3>
<?php if (!$vw_tage) { ?>
<div class="sm-hinweis"><?= vw_t('VERL.KEINE_TAGE') ?></div>
<?php } else { ?>
<p class="sm-hilfe"><?= vw_e(vw_t('VERL.TAGWAHL')) ?>
<?php foreach ($vw_tage as $vw_t1) {
    $vw_lesbar = substr($vw_t1, 6, 2) . '.' . substr($vw_t1, 4, 2) . '.'; ?>
<a href="index.php?form=verlauf&amp;tag=<?= vw_e($vw_t1) ?>"<?= $vw_t1 === $vw_tagwahl ? ' style="font-weight:700;"' : '' ?>><?= vw_e($vw_lesbar) ?></a>
<?php } ?>
</p>
<?php } ?>
<div><?= vw_soc_svg($vw_punkte, $vw_tagwahl) ?></div>
<div class="sm-hilfe"><?= sprintf(vw_t('VERL.MESSPUNKTE'), count($vw_punkte),
    vw_e(substr($vw_tagwahl, 6, 2) . '.' . substr($vw_tagwahl, 4, 2) . '.' . substr($vw_tagwahl, 0, 4))) ?></div>

<?php $vw_ladungen = vw_ladungen_lesen((int) $vw_nr, 25); ?>
<h3><?= vw_e(vw_t('VERL.H_LADUNGEN')) ?></h3>
<?php if (!$vw_ladungen) { ?>
<div class="sm-hinweis"><?= vw_t('VERL.KEINE_LADUNGEN') ?></div>
<?php } else { ?>
<div style="overflow-x:auto;">
<table class="sm-tbl">
<tr><th><?= vw_e(vw_t('VERL.T_BEGINN')) ?></th><th><?= vw_e(vw_t('VERL.T_DAUER')) ?></th>
    <th><?= vw_e(vw_t('VERL.T_VON')) ?></th><th><?= vw_e(vw_t('VERL.T_BIS')) ?></th>
    <th><?= vw_e(vw_t('VERL.T_KWH')) ?></th><th><?= vw_e(vw_t('VERL.T_KM')) ?></th>
    <th><?= vw_e(vw_t('VERL.T_QUELLE')) ?></th>
    <th><?= vw_e(vw_t('VERL.T_KOSTEN')) ?></th><th><?= vw_e(vw_t('VERL.T_PREIS')) ?></th></tr>
<?php foreach ($vw_ladungen as $vw_l) {
    $vw_dauer = $vw_l['ende'] > $vw_l['start']
              ? (int) round(($vw_l['ende'] - $vw_l['start']) / 60) : null; ?>
<tr><td><?= vw_e(date('d.m. H:i', $vw_l['start'])) ?></td>
    <td><?= $vw_dauer === null ? '&mdash;' : (int) $vw_dauer . ' min' ?></td>
    <td><?= $vw_l['soc_vor'] === null ? '&mdash;' : vw_e($vw_l['soc_vor']) . ' %' ?></td>
    <td><?= $vw_l['soc_nach'] === null ? '&mdash;' : vw_e($vw_l['soc_nach']) . ' %' ?></td>
    <td><?= $vw_l['kwh'] === null ? '&mdash;' : vw_e($vw_l['kwh']) . ' kWh' ?></td>
    <td><?= $vw_l['km'] === null ? '&mdash;' : vw_e($vw_l['km']) . ' km' ?></td>
    <td><?= vw_e($vw_l['quelle']) ?></td>
    <td><?= !is_numeric($vw_l['kosten']) ? '&mdash;' : vw_e(number_format((float) $vw_l['kosten'], 2, ',', '')) . ' &euro;' ?></td>
    <td><?= !is_numeric($vw_l['preis']) ? '&mdash;' : vw_e(number_format((float) $vw_l['preis'], 1, ',', '')) . ' ct' ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?= vw_t('VERL.LADUNGEN_HINWEIS') ?></div>
<?php } ?>
<?php if (isset($vw_fz['verbrauch']) && $vw_fz['verbrauch'] !== null) { ?>
<div class="sm-kacheln">
  <div class="sm-kachel"><?= vw_e(vw_t('VERL.K_VERBRAUCH')) ?>
    <b><?= vw_e($vw_fz['verbrauch']) ?></b><span class="sm-hilfe">kWh/100 km</span></div>
<?php if (isset($vw_fz['tag_kwh']) && $vw_fz['tag_kwh'] !== null) { ?>
  <div class="sm-kachel"><?= vw_e(vw_t('VERL.K_TAG')) ?>
    <b><?= vw_e($vw_fz['tag_kwh']) ?></b><span class="sm-hilfe">kWh</span></div>
<?php } ?>
</div>
<div class="sm-hilfe"><?= sprintf(vw_t('VERL.VERBRAUCH_HINWEIS'), 20) ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= sprintf(vw_t('VERL.KEIN_VERBRAUCH'), 20) ?></div>
<?php } ?>
<?php } /* foreach Fahrzeug */ ?>
<?php } ?>
</div>

<!-- ================= Reiter: Test ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-test' ? ' sm-active' : '' ?>" id="tab-test">
<h2><?= vw_e(vw_t('TEST.H_SELBSTPRUEFUNG')) ?></h2>
<p class="sm-hilfe"><?= vw_t('TEST.EINLEITUNG') ?></p>
<table class="sm-tbl">
<tr><th style="width:36px;">&nbsp;</th><th><?= vw_e(vw_t('TEST.T_FRAGE')) ?></th><th><?= vw_e(vw_t('TEST.T_BEFUND')) ?></th></tr>
<?php foreach (vw_pruefungen($vw_tab === 'tab-test') as $vw_z) { ?>
<tr><td style="text-align:center;"><?php
    if (isset($vw_z['uhr'])) { echo uhr_zeichen($vw_z['uhr']); }
    elseif ($vw_z['stand'] === 1) { echo '<span class="sm-an">&#10004;</span>'; }
    elseif ($vw_z['stand'] === 0) { echo '<span class="sm-aus">&#10008;</span>'; }
    else { echo '<span style="color:#888;">&#9679;</span>'; }
?></td><td><?= $vw_z['frage'] ?></td><td><?= $vw_z['antwort'] ?></td></tr>
<?php } ?>
</table>

<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= vw_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?= vw_t('LEGENDE.TECHNIK') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION') ?></span>
</div>

<h3><?= vw_e(vw_t('TEST.H_LESEN')) ?></h3>
<div class="sm-knopfreihe">
  <a class="sm-btn sm-b-lesen" href="<?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=status&amp;fahrzeug=1" target="_blank"><?= vw_e(vw_t('TEST.K_STATUS')) ?></a>
  <a class="sm-btn sm-b-lesen" href="<?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=laden&amp;fahrzeug=1" target="_blank"><?= vw_e(vw_t('TEST.K_LADEN')) ?></a>
  <a class="sm-btn sm-b-lesen" href="<?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=wartung&amp;fahrzeug=1" target="_blank"><?= vw_e(vw_t('TEST.K_WARTUNG')) ?></a>
  <a class="sm-btn sm-b-lesen" href="<?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=fahrzeuge" target="_blank"><?= vw_e(vw_t('TEST.K_FAHRZEUGE')) ?></a>
</div>

<h3><?= vw_e(vw_t('TEST.H_TECHNIK')) ?></h3>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="selbsttest" value="1"><?= vw_e(vw_t('TEST.K_SELBSTTEST')) ?></button>
  </form>
  <a class="sm-btn sm-b-technik" href="<?= vw_e($vw_basis) ?>?token=<?= vw_e($vw_token) ?>&amp;aktion=roh" target="_blank"><?= vw_e(vw_t('TEST.K_ROH')) ?></a>
</div>
<?php if ($vw_testausgabe !== '') { ?>
<div class="sm-pre"><?= vw_e($vw_testausgabe) ?></div>
<?php } ?>

<?php if (vw_anmeldebremse() !== null) { /* 0.9.50 (Nr. 99): nur, wenn eine Bremse liegt */ ?>
<h3><?= vw_e(vw_t('TEST.H_BREMSE')) ?></h3>
<p class="sm-hilfe"><?= vw_e(vw_t('TEST.BREMSE_TEXT')) ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <?= vw_formfeld($vw_cfg) ?>
    <label style="display:inline-flex;align-items:center;gap:8px;">
      <input data-role="none" type="checkbox" name="bremse_bestaetigt" value="1">
      <?= vw_e(vw_t('TEST.L_BREMSE_BESTAETIGT')) ?>
    </label>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="bremse_aufheben" value="1"><?= vw_e(vw_t('TEST.K_BREMSE_AUFHEBEN')) ?></button>
  </form>
</div>
<?php } ?>

<h3><?= vw_e(vw_t('TEST.H_ANSAGE')) ?></h3>
<p class="sm-hilfe"><?= vw_e(vw_t('TEST.ANSAGE_TEST_TEXT')) ?></p>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ansage_test" value="1"><?= vw_e(vw_t('TEST.K_ANSAGE_TEST')) ?></button>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (vw_mit_zielen()) { echo ansage_testknoepfe_html(vw_tts(), vw_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
  </form>
<?= vw_ansage_lage_html() ?>
</div>

<h3><?= vw_e(vw_t('TEST.H_SCHALTEN')) ?></h3>
<div class="sm-warnung"><?= vw_t('TEST.SCHALTEN_WARNUNG') ?></div>
<?php if (empty($vw_cfg['steuerung_ein'])) { ?>
<div class="sm-hinweis"><?= vw_t('TEST.SCHALTEN_GESPERRT') ?></div>
<?php } ?>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="activetab" value="tab-test">
<?= vw_formfeld($vw_cfg) ?>
<div class="sm-feld">
  <label for="test_fahrzeug"><?= vw_e(vw_t('TEST.L_FAHRZEUG')) ?></label>
  <input data-role="none" type="number" id="test_fahrzeug" name="test_fahrzeug" value="<?= $vw_fahrzeuge ? (int) min(array_map('intval', array_keys($vw_fahrzeuge))) : 1 ?>" min="1" max="99">
</div>
<div class="sm-feld">
  <label for="test_temp"><?= vw_e(vw_t('TEST.L_TEMP')) ?></label>
  <input data-role="none" type="text" id="test_temp" name="test_temp" value="<?= (int) $vw_cfg['temp_min'] ?>">
  <div class="sm-hilfe"><?= vw_t('TEST.H_TEMP') ?></div>
</div>
<div class="sm-feld">
  <label for="test_prozent"><?= vw_e(vw_t('TEST.L_PROZENT')) ?></label>
  <input data-role="none" type="number" id="test_prozent" name="test_prozent" value="80" min="10" max="100">
  <div class="sm-hilfe"><?= vw_t('TEST.H_PROZENT') ?></div>
</div>
<div class="sm-feld">
  <label for="test_ampere"><?= vw_e(vw_t('TEST.L_AMPERE')) ?></label>
  <select data-role="none" id="test_ampere" name="test_ampere">
    <option value="5">5 A</option>
    <option value="6">6 A</option>
    <option value="10">10 A</option>
    <option value="13">13 A</option>
    <option value="16" selected>16 A</option>
    <option value="32">32 A</option>
  </select>
  <div class="sm-hilfe"><?= vw_t('TEST.H_AMPERE') ?></div>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="abruf"><?= vw_e(vw_t('TEST.K_ABRUF')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="klima_start"><?= vw_e(vw_t('TEST.K_KLIMA_EIN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="klima_stop"><?= vw_e(vw_t('TEST.K_KLIMA_AUS')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="laden_start"><?= vw_e(vw_t('TEST.K_LADEN_EIN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="laden_stop"><?= vw_e(vw_t('TEST.K_LADEN_AUS')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="ladegrenze"><?= vw_e(vw_t('TEST.K_LADEGRENZE')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="ladestrom"><?= vw_e(vw_t('TEST.K_LADESTROM')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="scheibe_ein"><?= vw_e(vw_t('TEST.K_SCHEIBE_EIN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="scheibe_aus"><?= vw_e(vw_t('TEST.K_SCHEIBE_AUS')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="zieltemperatur"><?= vw_e(vw_t('TEST.K_ZIELTEMP')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="wecken"><?= vw_e(vw_t('TEST.K_WECKEN')) ?></button>
</div>

<h3><?= vw_e(vw_t('TEST.H_SCHALTER')) ?></h3>
<p class="sm-hilfe"><?= vw_t('TEST.SCHALTER_ERKLAERUNG') ?></p>
<div class="sm-feld">
  <label for="test_schalter"><?= vw_e(vw_t('TEST.L_SCHALTER')) ?></label>
  <select data-role="none" id="test_schalter" name="test_schalter">
<?php foreach (vw_schalter() as $vw_sn2 => $vw_ss2) { ?>
    <option value="<?= vw_e($vw_sn2) ?>"><?= vw_t($vw_ss2) ?></option>
<?php } ?>
  </select>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="einstellung_ein"><?= vw_e(vw_t('TEST.K_SCHALTER_EIN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="einstellung_aus"><?= vw_e(vw_t('TEST.K_SCHALTER_AUS')) ?></button>
</div>

<h3><?= vw_e(vw_t('TEST.H_EINGREIFEND')) ?></h3>
<div class="sm-warnung"><?= vw_t('TEST.EINGREIFEND_WARNUNG') ?></div>
<?php if (empty($vw_cfg['eingreifend_ein'])) { ?>
<div class="sm-hinweis"><?= vw_t('TEST.EINGREIFEND_GESPERRT') ?></div>
<?php } ?>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="verriegeln"><?= vw_e(vw_t('TEST.K_VERRIEGELN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="entriegeln"><?= vw_e(vw_t('TEST.K_ENTRIEGELN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="blinken"><?= vw_e(vw_t('TEST.K_BLINKEN')) ?></button>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="hupen"><?= vw_e(vw_t('TEST.K_HUPEN')) ?></button>
</div>
</form>

<div class="sm-warnung"><b><?= vw_e(vw_t('TEST.H_UNGEPRUEFT')) ?></b><br><?= vw_t('TEST.UNGEPRUEFT') ?></div>
</div>

<!-- ================= Reiter: Logdateien ================= -->
<div class="sm-seite<?= $vw_tab === 'tab-log' ? ' sm-active' : '' ?>" id="tab-log">
<h2><?= vw_e(vw_t('LOG.H_TITEL')) ?></h2>
<?php
if (class_exists('LBWeb', false) && method_exists('LBWeb', 'loglist_html')) {
    echo LBWeb::loglist_html();
}
?>
<p class="sm-hilfe"><?= vw_t('LOG.ERKLAERUNG') ?><br>
<span class="sm-mono"><?= vw_e($vw_p['log']) ?></span></p>
<?php if ($vw_logzeilen) { ?>
<div class="sm-log"><?= vw_e(implode("\n", $vw_logzeilen)) ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= vw_t('LOG.LEER') ?></div>
<?php } ?>
<?php /* Gruppe 41 (0.9.33): Startprotokoll der Befehlsbruecke und Fehlerausgabe des Minutenwaechters. */
foreach (array('befehle_start.log', 'cron.err') as $vw_ld) {
    $vw_lf = $vw_p['logdir'] . '/' . $vw_ld;
    $vw_lz = is_file($vw_lf) ? vw_log_ende($vw_lf, 40) : array();
    if ($vw_lz) { ?>
<h3><span class="sm-mono"><?= vw_e($vw_ld) ?></span></h3>
<div class="sm-log"><?= vw_e(implode("\n", $vw_lz)) ?></div>
<?php } } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= vw_t('LEGENDE.AKTION_LOG') ?></span>
</div>
<div class="sm-knopfreihe">
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-log">
    <?= vw_formfeld($vw_cfg) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="log_leeren" value="1"><?= vw_e(vw_t('LOG.K_LEEREN')) ?></button>
  </form>
</div>
</div>

</div><!-- /sm-wrap -->

<script>
(function () {
	var reiter = document.querySelectorAll('.sm-tab');
	function zeige(id) {
		reiter.forEach(function (r) { r.classList.toggle('sm-active', r.dataset.ziel === id); });
		document.querySelectorAll('.sm-seite').forEach(function (s) { s.classList.toggle('sm-active', s.id === id); });
		document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
		if (history.replaceState) { history.replaceState(null, '', 'index.php?form=' + id.replace('tab-', '')); }
	}
	reiter.forEach(function (r) {
		r.addEventListener('click', function (e) { e.preventDefault(); zeige(r.dataset.ziel); });
	});
	zeige(<?= json_encode($vw_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
if ($vw_rahmen) {
    LBWeb::lbfooter();
}
