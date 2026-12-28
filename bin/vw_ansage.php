<?php
/**
 * Volkswagen ID - Ansage auf Zuruf des Abrufdienstes (Nr. 36 b, Stufe 2, seit 0.9.29)
 *
 * Aufruf:  php vw_ansage.php <Pluginordner>      (Auftrag als JSON auf der Standardeingabe)
 *
 * Der Dienst bin/vw.py ist in Python geschrieben; die gemeinsame Sprachausgabe
 * der Plugins dieses Hauses (sprachausgabe.php neben vw_lib.php) gibt es nur in
 * PHP. Diese Bruecke nimmt einen Anlass entgegen, baut den Satz aus der
 * Sprachdatei (Abschnitt VW_ANSAGE) und spricht ihn mit ansage_cli() ueber die
 * eingestellte Ausgabeart (Block tts der Konfiguration, ab Werk aus).
 *
 * Der Auftrag kommt auf der STANDARDEINGABE, nie auf der Kommandozeile - die
 * sieht jeder in der Prozessliste:
 *   {"anlass": "laden_fertig", "nr": 1, "name": "ID.3", "soc": 80, "grenze": 80}
 * Angenommen werden nur die Anlaesse aus vw_ansage_anlaesse(); der Satz entsteht
 * hier, der Dienst schickt keinen freien Text.
 *
 * Antwort: EINE Zeile ohne Text und ohne Token, z. B.
 *   ANSAGE;STAND=1;ART=musicserver;KENNUNG=-;HTTP=200;ZEICHEN=39
 * Mit weiteren Ausgabezielen (seit 0.9.33, Stamm 1.2.1, Welle Mehrfach-Ziele) sprechen alle gleichzeitig, jedes
 * hoechstens 'frist' = 20 s (vw_ansage_k()); die Zeile traegt dann zusaetzlich ;ZIELE=x/y - der Dienst liest nur
 * die Felder, die er kennt (B8).
 * Rueckgabewert wie ansage_cli(): 0 gesendet, 1 gescheitert, 3 nichts gesendet
 * ohne Fehler (Ausgabe aus), 2 Aufruf falsch. 1 auch, wenn die Bibliothek fehlt.
 *
 * Der Pluginordner wird mitgegeben wie bei den *_notify.php-Stuecken anderer
 * Linien: dem Dienst koennen die LoxBerry-Umgebungsvariablen fehlen, und bei
 * einer Zweitinstallation heisst der Ordner volkswagenid_01.
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "ANSAGE;OK=0;GRUND=KEIN_ENDPUNKT\n";
    exit;
}

/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen - dieselbe Regel
 * wie vw_lib.php. DIESER BLOCK STEHT VOR SEINEM AUFRUF: PHP zieht Funktionen in
 * einem if-Block nicht vor. */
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

$vw_home = getenv('LBHOMEDIR');
if (!$vw_home || !is_dir($vw_home . '/config/plugins') || !is_dir($vw_home . '/data/plugins')) {
    $vw_home = lb_wurzel_ermitteln();
}
$vw_paket = isset($argv[1]) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $argv[1]) : '';
if ($vw_paket === '') {
    $vw_paket = preg_replace('/[^A-Za-z0-9_\-]/', '', basename(rtrim((string) getenv('LBPPLUGINDIR'), '/')));
}
if ($vw_paket === '') {
    $vw_paket = 'volkswagenid';
}

/* Die Bibliothek: installiert unter <home>/webfrontend/html/plugins/<ordner>/,
 * im Archiv unter ../webfrontend/html/. */
$vw_lib = '';
foreach (array(
    $vw_home ? $vw_home . '/webfrontend/html/plugins/' . $vw_paket . '/vw_lib.php' : '',
    dirname(__DIR__) . '/webfrontend/html/vw_lib.php',
) as $vw_kandidat) {
    if ($vw_kandidat !== '' && is_file($vw_kandidat)) {
        $vw_lib = $vw_kandidat;
        break;
    }
}
if ($vw_lib === '') {
    fwrite(STDERR, "vw_lib.php nicht gefunden - es wurde nichts angesagt.\n");
    echo "ANSAGE;STAND=0;KENNUNG=BIBLIOTHEK\n";
    exit(1);
}
/* Die Sprache des LoxBerry (Base.Lang) kennt erst LBSystem. */
if ($vw_home && is_file($vw_home . '/libs/phplib/loxberry_system.php')) {
    require_once $vw_home . '/libs/phplib/loxberry_system.php';
}
require_once $vw_lib;

$vw_roh = stream_get_contents(STDIN);
$vw_d = is_string($vw_roh) && strlen($vw_roh) <= 4096 ? json_decode($vw_roh, true) : null;
/* 0.9.53 (Entscheidung des Hausherrn 22.11.2026, Sprachmodul 1.5.0): die Frage des Dienstes nach der Nachtruhe fuer heute (Kabelwarnung) - der
 * gemeinsame Weg ueber diese Bruecke und das Sprachmodul, kein Nachbau in Python. Antwort EINE Zeile
 * REGELN;AN=0|1;VON=HH:MM;BIS=HH:MM;NACHT=0|1 (an Nicht-Schultagen mit dem spaeteren Ende), Rueckgabe 0. */
if (is_array($vw_d) && isset($vw_d['frage']) && $vw_d['frage'] === 'regeln_heute') {
    $vw_rg = vw_ansage_regeln(vw_config(false));
    if (function_exists('ansage_regeln_heute_lesen')) { list($vw_rg) = ansage_regeln_heute_lesen($vw_rg, vw_ansage_k()); }
    echo 'REGELN;AN=' . (empty($vw_rg['nachtruhe']) ? 0 : 1) . ';VON=' . $vw_rg['von'] . ';BIS=' . $vw_rg['bis']
        . ';NACHT=' . (ansage_nachtruhe($vw_rg, time()) ? 1 : 0) . "\n";
    exit(0);
}
/* Die Frage des Dienstes, ob eine Ansage ueberhaupt jemand hoeren kann: Antwort EINE Zeile HOERBAR;AN=0|1, Rueckgabe 0. */
if (is_array($vw_d) && isset($vw_d['frage']) && $vw_d['frage'] === 'hoerbar') {
    $vw_kf = vw_config(false);
    echo 'HOERBAR;AN=' . (ansage_hoerbar(vw_tts_von($vw_kf), vw_ansage_regeln($vw_kf), vw_ansage_k()) ? 1 : 0) . "\n";
    exit(0);
}
/* "seit": der erste Versuch eines Auftrags. Blieb die Antwort aus, kommt er noch einmal; ging er schon hinaus oder wartet er im Modul,
 * bleibt es dabei (Kennung SCHON). */
$vw_seit = is_array($vw_d) && isset($vw_d['seit']) && is_int($vw_d['seit']) ? $vw_d['seit'] : 0;
/* Die Frage des Dienstes nach vw_meld_nachholen(): nachholen 2 = die Stoerung wird gerade gelegt, 1 = sie haelt an, 0 = vorbei.
 * Antwort EINE Zeile NACHHOLEN;WEG=<a, m, ma oder leer>;OFFEN=0|1 (1: eine Sperre haelt sie zurueck), Rueckgabe 0. */
if (is_array($vw_d) && isset($vw_d['nachholen'], $vw_d['anlass'], $vw_d['nr']) && is_int($vw_d['nachholen']) && is_int($vw_d['nr'])
    && is_string($vw_d['anlass']) && (isset(vw_ansage_anlaesse()[$vw_d['anlass']]) || array_key_exists($vw_d['anlass'], vw_meld_anlaesse()))) {
    $vw_ns = $vw_d['anlass'] . '|' . $vw_d['nr'];
    $vw_nw = vw_meld_nachholen($vw_ns, $vw_d['nachholen'], $vw_seit > 0 ? $vw_seit : time());
    $vw_no = json_decode((string) @file_get_contents(meld_ort(vw_paths()['datadir'] . '/meldung_stand.json')), true);
    echo 'NACHHOLEN;WEG=' . $vw_nw . ';OFFEN=' . (isset($vw_no['o'][$vw_ns]) ? 1 : 0) . "\n";
    exit(0);
}
/* 0.9.54 (Entscheidung des Hausherrn 24.11.2026, F1 "Abloesen"): eine Meldung an SignalBot ueber das gemeinsame Modul -
 * der Dienst gibt Anlass, Fahrzeugnummer und Text; Haken, Sperre (60 min je Anlass und Fahrzeug), Bremse und Versand
 * stehen im Modul. Antwort EINE Zeile MELDUNG;REGEL=<r>;LAGE=<l>, Rueckgabe 0 (2 bei einem unbrauchbaren Auftrag). */
if (is_array($vw_d) && isset($vw_d['meldung']) && is_string($vw_d['meldung'])) {
    $vw_ma = (isset($vw_d['anlass']) && is_string($vw_d['anlass'])) ? $vw_d['anlass'] : '';
    $vw_mn = (isset($vw_d['nr']) && is_int($vw_d['nr'])) ? $vw_d['nr'] : 0;
    if (!array_key_exists($vw_ma, vw_meld_anlaesse()) || trim($vw_d['meldung']) === '' || strlen($vw_d['meldung']) > 2000) {
        echo "MELDUNG;REGEL=AUFRUF;LAGE=-\n";
        exit(2);
    }
    if (strpos(meld_seither($vw_ma . '|' . $vw_mn, $vw_seit, vw_paths()['datadir']), 'm') !== false) {
        echo "MELDUNG;REGEL=SCHON;LAGE=-\n";
        exit(0);
    }
    $vw_mr = vw_meld_senden(array(array('schluessel' => $vw_ma . '|' . $vw_mn, 'anlass' => $vw_ma, 'text' => $vw_d['meldung'])), vw_config(false));
    $vw_ml = (is_array($vw_mr) && is_array($vw_mr['q']) && isset($vw_mr['q']['lage'])) ? (string) $vw_mr['q']['lage'] : '-';
    echo 'MELDUNG;REGEL=' . (is_array($vw_mr) ? ($vw_mr['regel'] !== '' ? $vw_mr['regel'] : 'GESENDET') : 'AUS')
        . ';LAGE=' . preg_replace('/[^a-z_-]/', '', $vw_ml) . "\n";
    exit(0);
}
$vw_anlaesse = vw_ansage_anlaesse();
$vw_zahl = function ($w) {
    if ($w === null) { return null; }
    if (!is_int($w) && !is_float($w)) { return false; }
    $i = (int) round((float) $w);
    return ($i >= 0 && $i <= 100) ? $i : false;
};
$vw_ok = is_array($vw_d)
    && isset($vw_d['anlass']) && is_string($vw_d['anlass']) && isset($vw_anlaesse[$vw_d['anlass']])
    && isset($vw_d['nr']) && is_int($vw_d['nr']) && $vw_d['nr'] >= 0 && $vw_d['nr'] <= 99
    && (!isset($vw_d['name']) || is_string($vw_d['name']));
$vw_soc = $vw_ok ? $vw_zahl(isset($vw_d['soc']) ? $vw_d['soc'] : null) : false;
$vw_grenze = $vw_ok ? $vw_zahl(isset($vw_d['grenze']) ? $vw_d['grenze'] : null) : false;
if (!$vw_ok || $vw_soc === false || $vw_grenze === false) {
    fwrite(STDERR, "Auftrag fehlt, ist kein JSON oder nennt einen unbekannten Anlass.\n");
    echo "ANSAGE;STAND=0;KENNUNG=AUFRUF\n";
    exit(2);
}
/* Der Fahrzeugname kommt aus dem Konto; nur Steuerzeichen fallen weg, und er
 * wird auf 60 Zeichen begrenzt - er wird gesprochen, nicht gespeichert. */
$vw_name = isset($vw_d['name']) ? trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $vw_d['name'])) : '';
if (preg_match('//u', $vw_name) !== 1) {
    $vw_name = '';
}
if (function_exists('mb_substr')) {
    $vw_name = mb_substr($vw_name, 0, 60, 'UTF-8');
} elseif (strlen($vw_name) > 60) {
    $vw_name = '';
}

$vw_text = vw_ansage_satz($vw_d['anlass'], $vw_d['nr'], $vw_name, $vw_soc, $vw_grenze);
/* Stamm 1.3.2 (Welle S4): Sperre, Nachtruhe und Schalter "Ansagen aus" stehen im Stamm. Die Bruecke legt nur hin, gesprochen wird in einem eigenen
 * Vorgang: Der Dienst wartet nicht auf Lautsprecher. Die Antwortzeile bleibt in der Form: STAND=1 heisst hier hingelegt. Rueckgabe 0 hingelegt, 3 Ausgabe aus. */
$vw_kf = vw_config(false);
$vw_ausgabe = vw_tts_von($vw_kf);
if ((string) $vw_ausgabe['mode'] === 'aus') {
    echo "ANSAGE;STAND=-1;ART=aus;KENNUNG=AUS;HTTP=0;ZEICHEN=0\n";
    exit(3);
}
if (strpos(meld_seither(($vw_d['anlass'] === 'kabel_vergessen' ? 'kabel' : $vw_d['anlass']) . '|' . $vw_d['nr'], $vw_seit, vw_paths()['datadir']), 'a') !== false) {
    echo "ANSAGE;STAND=1;ART=gelegt;KENNUNG=SCHON;HTTP=0;ZEICHEN=0\n";
    exit(0);
}
vw_ansage_token_pflegen($vw_kf);
vw_ansage_legen(array(array('schluessel' => ($vw_d['anlass'] === 'kabel_vergessen' ? 'kabel' : $vw_d['anlass']) . '|' . $vw_d['nr'], 'text' => $vw_text)));
echo 'ANSAGE;STAND=1;ART=gelegt;KENNUNG=GELEGT;HTTP=0;ZEICHEN=' . strlen((string) $vw_text) . "\n";
exit(0);
