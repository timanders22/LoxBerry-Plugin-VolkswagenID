<?php
/**
 * Volkswagen ID - die Aktionen des Reiters Test
 *
 * Die Selbstpruefung beantwortet OHNE Loxone und ohne Volkswagen-Konto, ob die
 * Einrichtung traegt. Was sich nur mit Fahrzeug pruefen liesse, wird als
 * solches benannt statt geraten.
 */

/** Eine Zeile der Selbstpruefung. $stand: 1 = ja, 0 = nein, -1 = Hinweis. */
function vw_pruefzeile($stand, $frage, $antwort)
{
    return array('stand' => $stand, 'frage' => $frage, 'antwort' => $antwort);
}

/* $netz (O11, Durchgang 02.10.2026): nur wenn der Reiter Test serverseitig
 * offen ist, ruft die Pruefung den eigenen Endpunkt wirklich auf. Bis 0.9.26
 * lief die Probe bei JEDEM Seitenaufbau, auch mit offenem Reiter
 * Einstellungen (gemessen F11; die Kette meldete "rendern wollte ins Netz"). */
function vw_pruefungen($netz = true)
{
    $p = vw_paths();
    $cfg = vw_config();
    $z = vw_zugang();
    $zeilen = array();

    /* ---- Liegt eine Upgrade-Marke? ----
     *
     * Zu jeder Regel gehoert das Werkzeug, das sie findet (Hausregeln,
     * Abschnitt 6). Eine GELTENDE Marke sieht man hier nie - dann zeigt die
     * Seite nur den Hinweis auf die Aktualisierung. Diese Zeile ist fuer den
     * Rest: keine Marke (gruen), eine liegengebliebene, die nicht mehr gilt
     * (Hinweis), und eine unlesbare (Kreuz - sie gehoert von Hand entfernt). */
    list($vw_ml, $vw_mzeit) = vw_upgrade_lage();
    if ($vw_ml === 'keine') {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_UPGRADE_MARKE'),
            vw_t('TEST.A_UPGRADE_MARKE_KEINE'));
    } elseif ($vw_ml === 'unlesbar') {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_UPGRADE_MARKE'),
            sprintf(vw_t('TEST.A_UPGRADE_MARKE_UNLESBAR'), vw_e(vw_upgrade_marke())));
    } else {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_UPGRADE_MARKE'),
            sprintf(vw_t('TEST.A_UPGRADE_MARKE_UNGUELTIG'),
                    date('Y-m-d H:i:s', $vw_mzeit), vw_e(vw_upgrade_marke())));
    }

    $venv = $p['bindir'] . '/venv/bin/python3';
    $zeilen[] = vw_pruefzeile(is_file($venv) ? 1 : 0, vw_t('TEST.F_VENV'),
        is_file($venv) ? $venv : vw_t('TEST.A_VENV_FEHLT'));

    /* Wie lang ist das Aktionstoken?
     *
     * Die Regel in vw_regeln() laesst seit 0.9.12 jede Laenge ab 1 zu -
     * bewusst: ein zu enges Muster verwirft ein gueltiges, von Hand
     * gesetztes Token, und der Schaden ist derselbe wie bei einem
     * verlorenen (Vorfall vom 27.08.2026). Ein kurzes Token ist trotzdem
     * schwach: es steht in jeder Loxone-Adresse und schuetzt das Schalten.
     * Deshalb wird es GEMELDET, nicht abgewiesen. Selbst erzeugte Token
     * haben 24 Zeichen. */
    $vw_tk = trim((string) $cfg['aktionstoken']);
    if ($vw_tk === '') {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_TOKENLAENGE'),
            vw_t('TEST.A_TOKEN_FEHLT'));
    } elseif (strlen($vw_tk) < 16) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_TOKENLAENGE'),
            sprintf(vw_t('TEST.A_TOKEN_KURZ'), strlen($vw_tk)));
    } else {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_TOKENLAENGE'),
            sprintf(vw_t('TEST.A_TOKEN_OK'), strlen($vw_tk)));
    }

    // carconnectivity verlangt Python 3.9 oder neuer. Das ist auf jedem
    // LoxBerry erfuellt, den es heute gibt (Debian 12 liefert 3.11) - die
    // Zeile bleibt trotzdem stehen, damit man es schwarz auf weiss hat.
    $pyv = vw_python_fassung();
    $pyok = 0;
    if ($pyv !== '') {
        $teile = explode('.', $pyv);
        $pyok = ((int) $teile[0] > 3 || ((int) $teile[0] === 3 && (int) $teile[1] >= 9)) ? 1 : 0;
    }
    $zeilen[] = vw_pruefzeile($pyv === '' ? 0 : $pyok, vw_t('TEST.F_PYTHON'),
        $pyv !== '' ? vw_e($pyv) . ($pyok ? '' : ' &mdash; ' . vw_t('TEST.A_PYTHON_ZU_ALT'))
                    : vw_t('TEST.A_PYTHON_UNBEKANNT'));

    $f = vw_bibliothek_fassungen();
    $zeilen[] = vw_pruefzeile($f['kern'] !== '' ? 1 : 0, vw_t('TEST.F_LIB'),
        $f['kern'] !== '' ? 'carconnectivity ' . vw_e($f['kern']) : vw_t('TEST.A_LIB_FEHLT'));
    $zeilen[] = vw_pruefzeile($f['connector'] !== '' ? 1 : 0, vw_t('TEST.F_CONNECTOR'),
        $f['connector'] !== '' ? 'carconnectivity-connector-volkswagen ' . vw_e($f['connector'])
                               : vw_t('TEST.A_CONNECTOR_FEHLT'));
    /* 0.9.44: Datenquelle und die Bibliothek des Portals. Rot nur, wenn die Quelle
     * Portal eingestellt ist und die Bibliothek fehlt; sonst grau (nicht gebraucht). */
    $portal_an = isset($cfg['quelle']) && $cfg['quelle'] === 'portal';
    $zeilen[] = vw_pruefzeile($portal_an ? 1 : -1, vw_t('TEST.F_QUELLE'),
        $portal_an ? vw_t('TEST.A_QUELLE_PORTAL') : vw_t('TEST.A_QUELLE_WECONNECT'));
    /* 0.9.50 (Entscheidung 18.11.2026, Nr. 91): verglichen mit der Fassung, die
     * postinstall.sh festnagelt - sie steht nach der Installation in
     * bibliothek_soll.json (die Zahl steht hier nicht). Aelter: rot mit der Quelle
     * Portal, grau mit WeConnect (dort nicht gebraucht). Ohne die Datei wird
     * nicht verglichen, und die Zeile sagt es. */
    $vw_soll = vw_json_lesen($p['datadir'] . '/bibliothek_soll.json');
    $vw_soll_portal = (isset($vw_soll['portal']) && is_string($vw_soll['portal'])
                       && preg_match('/^\d+(\.\d+)*$/', $vw_soll['portal'])) ? $vw_soll['portal'] : '';
    $vw_lib_alt = $f['portal'] !== '' && $vw_soll_portal !== ''
                  && version_compare($f['portal'], $vw_soll_portal, '<');
    if ($vw_lib_alt) {
        $zeilen[] = vw_pruefzeile($portal_an ? 0 : -1, vw_t('TEST.F_PORTAL_LIB'),
            sprintf(vw_t('TEST.A_PORTAL_LIB_ALT'), vw_e($f['portal']), vw_e($vw_soll_portal)));
    } else {
        $zeilen[] = vw_pruefzeile($f['portal'] !== '' ? ($portal_an ? 1 : -1) : ($portal_an ? 0 : -1),
            vw_t('TEST.F_PORTAL_LIB'),
            $f['portal'] !== '' ? 'carconnectivity-connector-vw-eu-data-act ' . vw_e($f['portal'])
                                  . ($vw_soll_portal === '' ? ' ' . vw_t('TEST.A_PORTAL_SOLL_FEHLT') : '')
                                : vw_t('TEST.A_PORTAL_LIB_FEHLT'));
    }

    /* 0.9.50 (Nr. 90): die Anmeldebremse des Dienstes (bin/vw.py, bremse_*). Nur
     * Anzeige; ob angemeldet wird, entscheidet der Dienst. Ruht die Anmeldung: rot. */
    $vw_br = vw_anmeldebremse();
    $vw_quelle_jetzt = $portal_an ? 'portal' : 'weconnect';
    if ($vw_br === null || ($vw_br['lesbar'] && $vw_br['quelle'] !== $vw_quelle_jetzt)) {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_BREMSE'), vw_t('TEST.A_BREMSE_AUS'));
    } elseif (!$vw_br['lesbar']) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_BREMSE'), vw_t('TEST.A_BREMSE_UNLESBAR'));
    } elseif ($vw_br['stufe'] > 0 && $vw_br['bis'] > time()) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_BREMSE'), sprintf(vw_t('TEST.A_BREMSE_PAUSE'),
            $vw_br['folge'], date('d.m.Y H:i', $vw_br['bis']), $vw_br['stufe'], $vw_br['stufen']));
    } elseif ($vw_br['stufe'] > 0) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_BREMSE'), sprintf(vw_t('TEST.A_BREMSE_ABGELAUFEN'),
            $vw_br['folge'], $vw_br['stufe'], $vw_br['stufen']));
    } else {
        $zeilen[] = vw_pruefzeile($vw_br['folge'] > 0 ? 0 : 1, vw_t('TEST.F_BREMSE'),
            sprintf(vw_t('TEST.A_BREMSE_FOLGE'), $vw_br['folge']));
    }

    $pid = vw_dienst_pid();
    /* Ein BEWUSST angehaltener Dienst ist eine gewollte Lage: grauer Punkt, kein
     * Kreuz (O12, Durchgang 02.10.2026; Regeln/04 "Ein rotes Kreuz, das nichts
     * bedeutet"). Kreuz nur, wenn er laufen soll und es nicht tut. Abbild und
     * Fahrzeuge werden nur beurteilt, wenn er laeuft oder laufen soll. */
    $soll = vw_dienst_soll();
    $beurteilen = ($pid > 0 || $soll);
    $zeilen[] = vw_pruefzeile($pid > 0 ? 1 : ($soll ? 0 : -1), vw_t('TEST.F_DIENST'),
        $pid > 0 ? vw_t('TEST.A_DIENST_LAEUFT') . ' ' . $pid
                 : (vw_dienst_soll() ? vw_t('TEST.A_DIENST_SOLL_TOT') : vw_t('TEST.A_DIENST_GESTOPPT')));

    /* 0.9.44: es zaehlen die Zugangsdaten der eingestellten Quelle; die der anderen
     * stehen grau da, wenn sie fehlen. */
    $wc_fehlt = $portal_an ? -1 : 0;
    $zeilen[] = vw_pruefzeile($z['email'] !== '' && strpos($z['email'], '@') !== false ? 1 : $wc_fehlt,
        vw_t('TEST.F_KONTO'),
        $z['email'] !== '' ? vw_e($z['email']) : vw_t('TEST.A_KONTO_FEHLT'));

    // Ein Pruefknopf darf die FORM eines Geheimnisses beurteilen, nie seinen
    // Wert anzeigen.
    $zeilen[] = vw_pruefzeile($z['laenge'] > 0 ? 1 : $wc_fehlt, vw_t('TEST.F_PASSWORT'),
        $z['laenge'] > 0 ? sprintf(vw_t('TEST.A_PASSWORT_DA'), $z['laenge']) : vw_t('TEST.A_PASSWORT_FEHLT'));
    if ($portal_an || $z['portal_email'] !== '' || $z['portal_laenge'] > 0) {
        $pt_fehlt = $portal_an ? 0 : -1;
        $zeilen[] = vw_pruefzeile($z['portal_email'] !== '' && strpos($z['portal_email'], '@') !== false ? 1 : $pt_fehlt,
            vw_t('TEST.F_PORTAL_KONTO'),
            $z['portal_email'] !== '' ? vw_e($z['portal_email']) : vw_t('TEST.A_KONTO_FEHLT'));
        $zeilen[] = vw_pruefzeile($z['portal_laenge'] > 0 ? 1 : $pt_fehlt, vw_t('TEST.F_PORTAL_PASSWORT'),
            $z['portal_laenge'] > 0 ? sprintf(vw_t('TEST.A_PASSWORT_DA'), $z['portal_laenge'])
                                    : vw_t('TEST.A_PASSWORT_FEHLT'));
    }

    $rechte = is_file($p['zugang']) ? (fileperms($p['zugang']) & 0777) : -1;
    $zeilen[] = vw_pruefzeile(($rechte >= 0 && ($rechte & 0077) === 0) ? 1 : 0,
        vw_t('TEST.F_RECHTE'),
        $rechte >= 0 ? '0' . decoct($rechte) : vw_t('TEST.A_ZUGANGSDATEI_FEHLT'));

    // In der Markendatei der Bibliothek stehen Anmeldemarken. Sie darf
    // niemandem sonst lesbar sein; die Bibliothek setzt die Rechte nicht
    // selbst, der Dienst holt es nach.
    $marke = $p['datadir'] . '/token.json';
    if (is_file($marke)) {
        $mr = fileperms($marke) & 0777;
        $zeilen[] = vw_pruefzeile(($mr & 0077) === 0 ? 1 : 0, vw_t('TEST.F_MARKE'),
            '0' . decoct($mr));
    } else {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_MARKE'), vw_t('TEST.A_MARKE_FEHLT'));
    }

    $fahrzeuge = vw_fahrzeuge();
    $zeilen[] = vw_pruefzeile(count($fahrzeuge) > 0 ? 1 : ($beurteilen ? 0 : -1), vw_t('TEST.F_FAHRZEUGE'),
        count($fahrzeuge) > 0 ? sprintf(vw_t('TEST.A_FAHRZEUGE'), count($fahrzeuge))
                              : vw_t('TEST.A_KEINE_FAHRZEUGE')
                                . ($beurteilen ? '' : ' &mdash; ' . vw_t('TEST.A_DIENST_AUS_GRAU')));

    /* 0.9.55 (Issue #1): Liefert das Portal mehr als die Fahrgestellnummer?
     * Die Bibliothek legt das Fahrzeug schon aus der Fahrzeugliste an; einen
     * Datensatz gibt es erst, wenn im Portal ein fortlaufender Datenabruf
     * eingerichtet ist. Der Dienst vermerkt das je Fahrzeug
     * (portal_ohne_datensatz, abbild_portal() in vw.py). Fehlt der Vermerk,
     * hat der Dienst seit der Aktualisierung noch nicht abgerufen: grau. */
    if ($portal_an && $fahrzeuge) {
        $vw_ohne = array();
        $vw_offen = 0;
        foreach ($fahrzeuge as $nr => $f) {
            if (!is_array($f) || !array_key_exists('portal_ohne_datensatz', $f)) {
                $vw_offen++;
            } elseif (!empty($f['portal_ohne_datensatz'])) {
                $vw_ohne[] = (string) $nr;
            }
        }
        if ($vw_ohne) {
            $zeilen[] = vw_pruefzeile($beurteilen ? 0 : -1, vw_t('TEST.F_PORTAL_DATEN'),
                sprintf(vw_t('TEST.A_PORTAL_DATEN_NEIN'), vw_e(implode(', ', $vw_ohne))));
        } elseif ($vw_offen > 0) {
            $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_PORTAL_DATEN'), vw_t('TEST.A_PORTAL_DATEN_OFFEN'));
        } else {
            $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_PORTAL_DATEN'), vw_t('TEST.A_PORTAL_DATEN_JA'));
        }
    }

    // Ausgefallene Einzelabrufe benennen, statt sie zu verschweigen. Ein
    // Fahrzeug, das die Klimasteuerung nicht kennt, ist kein Fehler - ein
    // stillschweigend leeres Feld dagegen schon.
    $aus = array();
    foreach ($fahrzeuge as $nr => $f) {
        if (!empty($f['ausfaelle']) && is_array($f['ausfaelle'])) {
            foreach (array_keys($f['ausfaelle']) as $name) {
                $aus[] = $nr . ':' . $name;
            }
        }
    }
    if ($aus) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_AUSFAELLE'), vw_e(implode(', ', $aus)));
    } elseif ($fahrzeuge) {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_AUSFAELLE'), vw_t('TEST.A_KEINE_AUSFAELLE'));
    }

    $alter = vw_alter();
    if (!$beurteilen) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_ABRUF'),
            ($alter < 0 ? vw_t('TEST.A_NIE_ABGERUFEN') : sprintf(vw_t('TEST.A_ABRUF_ALTER'), $alter))
            . ' &mdash; ' . vw_t('TEST.A_DIENST_AUS_GRAU'));
    } elseif ($alter < 0) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_ABRUF'), vw_t('TEST.A_NIE_ABGERUFEN'));
    } else {
        $frisch = $alter <= max(600, 3 * vw_takt_wirksam($cfg));
        $zeilen[] = vw_pruefzeile($frisch ? 1 : 0, vw_t('TEST.F_ABRUF'),
            sprintf(vw_t('TEST.A_ABRUF_ALTER'), $alter));
    }

    $zu = vw_zustand();
    if (!empty($zu['fehler'])) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_LETZTER_FEHLER'), vw_e($zu['fehler']));
    }

    /* Veroeffentlicht DIESES Plugin ueberhaupt? (Regeln/04, B46 aus
     * BatterieBMS 0.9.17, 06.09.2026)
     *
     * Die Zeile darunter liest den Autostart des GATEWAYS aus der
     * general.json - das ist eine Aussage ueber LoxBerry, nicht ueber dieses
     * Plugin. Steht der eigene Schalter auf aus, geht nichts an den Broker
     * und damit nichts an Loxone; der Reiter zeigte dazu trotzdem einen
     * gruenen Haken und konnte die beiden Faelle gar nicht unterscheiden.
     * Am Geraet gemessen (BatterieBMS, 06.09.2026): Dienst lief, Gateway
     * lief, 35 s Mithoeren am Broker bei 30 s Takt - keine einzige Nachricht.
     *
     * Grau statt rot: ausgeschaltet ist eine Entscheidung, kein Fehler. */
    $mqttEin = !empty($cfg['mqtt_ein']);
    $zeilen[] = vw_pruefzeile($mqttEin ? 1 : -1, vw_t('TEST.F_MQTT_EIN'),
        vw_t($mqttEin ? 'TEST.A_MQTT_EIN_JA' : 'TEST.A_MQTT_EIN_NEIN'));

    // 0.9.54: faellt das Themen-Praefix auf einen gemeinsamen Bereich unter haus/ (Regeln/07)?
    $vw_hb = vw_pruef_praefix_haus($cfg);
    $zeilen[] = vw_pruefzeile($vw_hb[0], vw_e(vw_t('HAUSBEREICH.F_TEST')), $vw_hb[1]);
    $m = vw_mqtt_zustand();
    if (!$m['gefunden']) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_MQTT'), vw_t('TEST.A_MQTT_NICHT_GEFUNDEN'));
    } elseif ($m['autostart']) {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_MQTT'),
            vw_e($m['broker']) . ':' . vw_e($m['brokerport']) . ' (UDP ' . (int) $m['udpport'] . ')');
    } else {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_MQTT'), vw_t('TEST.A_MQTT_AUS'));
    }

    /* ---- Reiter: Liste, Beschriftungen und Bereiche ----
     * Der Fall, den kein Werkzeug dieses Hauses hier gesehen hat: die Leiste
     * entsteht in einer Schleife, und hausstandard_pruefen.py sucht
     * woertliche Namen im Quelltext - es meldete einen Strich, also "nichts
     * gemessen", was sich wie "nichts zu beanstanden" liest. */
    $r = vw_reiter_lesen();
    if ($r === null || !$r['liste'] || !$r['bereiche']) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_REITER'),
            vw_t('TEST.A_REITER_UNKLAR'));
    } else {
        $abw = array();
        $ohne_bereich = array_values(array_diff($r['liste'], $r['bereiche']));
        if ($ohne_bereich) {
            $abw[] = sprintf(vw_t('TEST.A_REITER_OHNE_BEREICH'),
                vw_e(implode(', ', $ohne_bereich)));
        }
        $ohne_liste = array_values(array_diff($r['bereiche'], $r['liste']));
        if ($ohne_liste) {
            $abw[] = sprintf(vw_t('TEST.A_REITER_OHNE_LISTE'),
                vw_e(implode(', ', $ohne_liste)));
        }
        $ohne_text = array_values(array_diff($r['liste'], $r['text']));
        if ($ohne_text) {
            $abw[] = sprintf(vw_t('TEST.A_REITER_OHNE_TEXT'),
                vw_e(implode(', ', $ohne_text)));
        }
        // Ein Reiter, den die Leiste nicht zeigt: er ist unerreichbar.
        $ohne_leiste = array_values(array_diff($r['liste'], $r['leiste_fest']));
        if ($ohne_leiste) {
            $abw[] = sprintf(vw_t('TEST.A_REITER_OHNE_LEISTE'),
                vw_e(implode(', ', $ohne_leiste)));
        }
        // Ein woertlicher Eintrag in der Leiste, den die Liste nicht kennt.
        // Heute gibt es keinen - aber wer die Schleife spaeter aufloest,
        // soll es hier erfahren und nicht am Bildschirm.
        $leiste_fremd = array_values(array_diff($r['leiste_fest'], $r['liste']));
        if ($leiste_fremd) {
            $abw[] = sprintf(vw_t('TEST.A_REITER_LEISTE_FEST'),
                vw_e(implode(', ', $leiste_fremd)));
        }
        $zeilen[] = vw_pruefzeile($abw ? 0 : 1, vw_t('TEST.F_REITER'),
            $abw ? sprintf(vw_t('TEST.A_REITER_FEHL'), implode(' ', $abw))
                 : sprintf(vw_t('TEST.A_REITER_OK'), count($r['liste'])));
    }

    $zeilen[] = vw_pruefzeile(!empty($cfg['steuerung_ein']) ? 1 : -1, vw_t('TEST.F_STEUERUNG'),
        !empty($cfg['steuerung_ein']) ? vw_t('TEST.A_STEUERUNG_EIN') : vw_t('TEST.A_STEUERUNG_AUS'));
    $zeilen[] = vw_pruefzeile(!empty($cfg['eingreifend_ein']) ? 1 : -1,
        vw_t('TEST.F_EINGREIFEND'),
        !empty($cfg['eingreifend_ein']) ? vw_t('TEST.A_EINGREIFEND_EIN')
                                        : vw_t('TEST.A_EINGREIFEND_AUS'));

    /* ---- ab 0.9.10: die Zeilen des Hausstandards ---- */

    // Arbeitet der Dienst noch? Eine Prozessnummer beantwortet das nicht -
    // ein Prozess kann dastehen und nichts mehr tun. Der Zaehler laeuft bei
    // jedem Takt eine Stelle weiter, auch bei einer Stoerung.
    $zu2 = vw_zustand();
    $zzeit = isset($zu2['ts']) && is_numeric($zu2['ts']) ? (int) $zu2['ts'] : 0;
    if ($pid <= 0) {
        // Ueber einen Dienst, der gar nicht laeuft, wird kein Herzschlag beurteilt.
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_HERZ'), vw_t('TEST.A_HERZ_KEIN_DIENST'));
    } elseif ($zzeit <= 0) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_HERZ'), vw_t('TEST.A_HERZ_UNBEKANNT'));
    } else {
        $alt = time() - $zzeit;
        $frisch2 = $alt <= max(600, 3 * vw_takt_wirksam($cfg));
        $zeilen[] = vw_pruefzeile($frisch2 ? 1 : 0, vw_t('TEST.F_HERZ'),
            sprintf(vw_t('TEST.A_HERZ'), $alt,
                    isset($zu2['zaehler']) ? (int) $zu2['zaehler'] : -1));
    }

    // Ist die Konfiguration heil? Jeder Zustand, den der Code erzeugen kann,
    // braucht seinen Satz.
    /* AUS DER ERSTEN LAGE dieses Seitenaufbaus (O8, Durchgang 02.10.2026). Bis
     * 0.9.26 las diese Zeile die Lage NACH vw_token(): eine beschaedigte oder
     * leere vw.json war da schon durch die Werkseinstellung ersetzt, und hier
     * stand ein Haken "vorhanden und lesbar" (gemessen K1, K3). Eine frueher
     * beiseitegelegte Fassung (.kaputt) ist ein grauer Hinweis, und die Zeile
     * nennt die Zahl der Schluessel (O13). */
    $lage = vw_config_lage_erst();
    $jetzt = vw_config_lesen(true);
    $mangel = array();
    /* Frage 59 (18.11.2026): verworfene und ungueltige Eintraege im Block tts mit den Saetzen des Sprachmoduls; Frage 76:
     * dann faellt 'tts' aus der Liste "es gilt die Voreinstellung" (er gilt als aus). */
    $vw_tm = vw_tts_saetze(isset($jetzt['tts_lage']) && is_array($jetzt['tts_lage']) ? $jetzt['tts_lage'] : array());
    $vw_ab = array_keys($jetzt['abgewiesen']);
    if ($vw_tm) { $vw_ab = array_values(array_diff($vw_ab, array('tts'))); }
    if ($vw_ab) {
        $mangel[] = sprintf(vw_t('TEST.A_KONFIG_ABGEWIESEN'),
            vw_e(implode(', ', $vw_ab)));
    }
    if ($jetzt['fremd']) {
        $mangel[] = sprintf(vw_t('TEST.A_KONFIG_FREMD'), vw_e(implode(', ', $jetzt['fremd'])));
    }
    foreach ($vw_tm as $vw_x) { $mangel[] = vw_e($vw_x); }
    $anzahl = isset($lage['anzahl']) ? (int) $lage['anzahl'] : count(vw_vorgaben());
    $fehlend = isset($lage['fehlend']) && is_array($lage['fehlend']) ? $lage['fehlend'] : array();
    $kaputt_datei = $p['config'] . '.kaputt';
    if ($lage['lage'] !== 'ok') {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_KONFIG'),
            vw_t('ALLG.KONFIG_' . strtoupper($lage['lage'])) . ($mangel ? ' ' . implode(' ', $mangel) : ''));
    } elseif ($mangel) {
        $zeilen[] = vw_pruefzeile(0, vw_t('TEST.F_KONFIG'),
            vw_t('ALLG.KONFIG_OK') . ' ' . implode(' ', $mangel));
    } elseif ($fehlend) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_KONFIG'),
            sprintf(vw_t('TEST.A_KONFIG_ERGAENZT'), $anzahl - count($fehlend), $anzahl,
                    vw_e(implode(', ', $fehlend))));
    } elseif (is_file($kaputt_datei)) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_KONFIG'),
            sprintf(vw_t('TEST.A_KONFIG_KAPUTT_ALT'), vw_e(date('d.m.Y H:i', (int) @filemtime($kaputt_datei))),
                    vw_e(basename($kaputt_datei))));
    } else {
        $zeilen[] = vw_pruefzeile(1, vw_t('TEST.F_KONFIG'),
            vw_t('ALLG.KONFIG_OK') . ' ' . sprintf(vw_t('TEST.A_KONFIG_VOLL'), $anzahl, $anzahl));
    }

    // Antwortet der eigene Endpunkt? Ein echter Aufruf auf 127.0.0.1 - er
    // findet die getrennten Baeume, die keine Lesepruefung sieht.
    // Gruppe 41 (G3): bei ausgeschaltetem Endpunkt wird er nicht aufgerufen (er antwortete 403 ENDPUNKT_AUS).
    $zeilen[] = empty($cfg['endpunkt_ein']) ? vw_pruefzeile(-1, vw_t('TEST.F_ENDPUNKT'), vw_t('TEST.A_ENDPUNKT_AUS'))
              : ($netz ? vw_endpunkt_zeile($cfg) : vw_endpunkt_gespeichert());

    // Tragen alle Formulare das Merkmal? Ein Formular vergisst man. Gemeldet
    // wird die ZAHL der angesehenen Stellen: eine Null ist kein "in Ordnung",
    // sondern ein Hinweis, dass nichts gemessen wurde.
    $f = vw_formulare_lesen();
    if ($f === null || $f['formulare'] === 0) {
        $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_MERKMAL'), vw_t('TEST.A_MERKMAL_UNKLAR'));
    } else {
        $zeilen[] = vw_pruefzeile($f['ohne'] === 0 ? 1 : 0, vw_t('TEST.F_MERKMAL'),
            $f['ohne'] === 0 ? sprintf(vw_t('TEST.A_MERKMAL_OK'), $f['formulare'])
                             : sprintf(vw_t('TEST.A_MERKMAL_FEHLT'), $f['ohne'], $f['formulare']));
    }

    // Stimmt die Themenliste mit dem Sendecode ueberein? Die Tabelle im Reiter
    // MQTT ist die Anleitung - eine Liste, die niemand nachmisst, laeuft
    // auseinander.
    $zeilen[] = vw_themen_zeile();
    $zeilen[] = vw_retain_zeile();

    // Sind die Vorlagen wohlgeformt? Eine kaputte Vorlage merkt der Anwender
    // sonst erst in Loxone Config.
    $zeilen[] = vw_vorlagen_zeile();

    // Laufen die beiden Entfernungsrechnungen (PHP und Python) gleich?
    // Kassel (Hauptbahnhof) - Berlin sind rund 300 km.
    $e = vw_entfernung_m(51.3183, 9.4896, 52.5200, 13.4050);
    $zeilen[] = vw_pruefzeile(($e !== null && $e >= 295000 && $e <= 303000) ? 1 : 0,
        vw_t('TEST.F_ENTFERNUNG'),
        sprintf(vw_t('TEST.A_ENTFERNUNG'), $e === null ? '-' : $e));

    // Der Horcher - nur wenn er gebraucht wird.
    if ($cfg['empf_thema'] !== '' || (!empty($cfg['abfahrt_ein']) && $cfg['abfahrt_thema'] !== '')) {
        $h = isset($zu2['horcher']) ? (int) $zu2['horcher'] : -1;
        $zeilen[] = vw_pruefzeile($h === 1 ? 1 : ($h === 0 ? 0 : -1), vw_t('TEST.F_HORCHER'),
            $h === 1 ? vw_t('TEST.A_HORCHER_OK')
                     : (!empty($zu2['horcher_grund']) ? vw_e($zu2['horcher_grund'])
                                                      : vw_t('TEST.A_HORCHER_UNBEKANNT')));
    }

    // Sind die Schluessel da, die erst zur Laufzeit entstehen?
    $zeilen[] = vw_dynamische_schluessel_zeile();

    // Nr. 36 b (seit 0.9.29): die Sprachausgabe. Alexa-NG/Chromecast werden nur bei offenem
    // Reiter Test gefragt (selftest=1, spricht nicht); der Music Server nie.
    $zeilen[] = vw_ansage_zeile($netz);

    /* Gruppe 41 (0.9.33): Gateway V2 (einheitliche Pruefzeile), Befehlsbruecke, HTTP-Endpunkt,
     * Haus-Quellen und Vorklimatisierung. Grau (-1) heisst: nicht feststellbar oder bewusst aus. */
    list($vw_v2ok, $vw_v2txt) = vw_v2_haken_lage($cfg);
    $zeilen[] = vw_pruefzeile($vw_v2ok === 2 ? -1 : (int) $vw_v2ok, vw_t('PRUEF.V2_FRAGE'), vw_e($vw_v2txt));
    list($vw_bbok, $vw_bbtxt) = vw_bruecke_lage();
    $zeilen[] = vw_pruefzeile($vw_bbok === true ? 1 : ($vw_bbok === null ? -1 : 0), vw_t('BEFEHL.F_BRUECKE'), vw_e($vw_bbtxt));
    if (!empty($cfg['befehle_mqtt_ein'])) {
        list($vw_prc, $vw_paus) = vw_bruecke_pruefen();
        $vw_pf = array_values(array_filter($vw_paus, function ($z) { return strpos($z, '[FEHL]') !== false; }));
        $zeilen[] = vw_pruefzeile($vw_prc === 0 ? 1 : 0, vw_t('BEFEHL.F_PRUEFEN'),
            $vw_prc === 0 ? vw_t('BEFEHL.T_PRUEFEN_OK') : vw_e(implode(' ', array_slice($vw_pf ? $vw_pf : $vw_paus, 0, 3))));
    }
    $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_HTTP_ENDPUNKT'),
        !empty($cfg['endpunkt_ein']) ? vw_t('TEST.A_HTTP_ENDPUNKT_EIN') : vw_t('TEST.A_HTTP_ENDPUNKT_AUS'));
    foreach (vw_haus_pruefzeilen($cfg) as $vw_hz) {
        $zeilen[] = vw_pruefzeile((int) $vw_hz[1], vw_e($vw_hz[0]), vw_e($vw_hz[2]));
    }
    list($vw_sfs, $vw_sft) = vw_sammel_lage($cfg);
    $zeilen[] = vw_pruefzeile($vw_sfs, vw_t('EINST.F_HAUS_FAHRZEUG'), vw_e($vw_sft));
    list($vw_sb_ok, $vw_sb_satz) = schaubild_pruefzeile(require __DIR__ . '/schaubild_linie.php');
    $zeilen[] = vw_pruefzeile($vw_sb_ok ? 1 : 0, vw_t('SCHAUBILD.PRUEFUNG'), vw_e($vw_sb_satz));
    $vw_vz = vw_vorklima_pruefzeile($cfg);
    if ($vw_vz !== null) {
        $zeilen[] = vw_pruefzeile($vw_vz[0] === 2 ? -1 : (int) $vw_vz[0], vw_t('HAUS.VK_FRAGE'), vw_e($vw_vz[1]));
    }

    // Zum Schluss: wie viele Striche stehen in dieser Liste? Ein Strich ist
    // ausdruecklich kein Haken - wer ihn beim Ueberfliegen wie einen
    // einsammelt, hat eine Pruefung weniger, als er glaubt.
    /* Gemeinsames Uhrmodul (Frage 95): Systemuhr gegen die Kopfzeile Date der Cloud - nur melden. */
    list($uhr_s, $uhr_t) = uhr_pruefzeile(array('ordner' => $p['datadir'], 'dienst' => 'Volkswagen', 't' => 'vw_t'));
    $uhr_z = vw_pruefzeile($uhr_s === 1 ? 1 : -1, htmlspecialchars(uhr_frage(array('t' => 'vw_t')), ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($uhr_t, ENT_QUOTES, 'UTF-8'));
    $uhr_z['uhr'] = $uhr_s;
    $zeilen[] = $uhr_z;

    $striche = 0;
    foreach ($zeilen as $z2) {
        if ($z2['stand'] === -1) {
            $striche++;
        }
    }
    $zeilen[] = vw_pruefzeile(-1, vw_t('TEST.F_BILANZ'),
        sprintf(vw_t('TEST.A_BILANZ'), $striche, count($zeilen)));

    return $zeilen;
}

/**
 * Die Schluessel, die erst zur Laufzeit aus einer Vorsilbe entstehen.
 *
 * Sie stehen hier WOERTLICH, und das ist der ganze Zweck: ein Sucher nach
 * vw_t('X') findet einen zusammengesetzten Aufruf wie
 * vw_t('LOX.ART_' . strtoupper($art)) nicht und meldet die Schluessel als
 * unbenutzt. Wer sie daraufhin loescht, bekommt eine Seite, auf der der
 * Schluesselname selbst steht.
 *
 * Und es ist keine Attrappe fuer den Sucher: die Zeile im Reiter Test ruft
 * jeden Schluessel wirklich ab. vw_t() gibt bei einem unbekannten Schluessel
 * den Namen zurueck - daran ist ein fehlender Text zu erkennen.
 */
function vw_dynamische_schluessel()
{
    /* AUSGESCHRIEBEN, nicht erzeugt. Ein Sucher findet nur woertliche Namen;
     * eine Schleife ueber vw_befehle() haette dieselben Schluessel geliefert
     * und trotzdem als unbenutzt gemeldet. */
    return array(
        'ALLG.KONFIG_OK', 'ALLG.KONFIG_LEER', 'ALLG.KONFIG_KAPUTT',
        'ALLG.KONFIG_AUS_ZWEITSCHRIFT',
        'EINST.DIENST_START', 'EINST.DIENST_STOP', 'EINST.DIENST_RESTART',
        'LOX.ART_STATUS', 'LOX.ART_LADEN', 'LOX.ART_WARTUNG', 'LOX.ART_POSITION',
        'LOX.ART_VERBRAUCH', 'LOX.ART_BEFEHLE',
        'VW_BEF.KLIMA_START_H', 'VW_BEF.KLIMA_STOP_H', 'VW_BEF.ZIELTEMP_H',
        'VW_BEF.LADEN_START_H', 'VW_BEF.LADEN_STOP_H', 'VW_BEF.LADEGRENZE_H',
        'VW_BEF.LADESTROM_H', 'VW_BEF.SCHEIBE_EIN_H', 'VW_BEF.SCHEIBE_AUS_H',
        'VW_BEF.WECKEN_H', 'VW_BEF.ABRUF_H', 'VW_BEF.ENTRIEGELN_H',
        'VW_BEF.VERRIEGELN_H', 'VW_BEF.BLINKEN_H', 'VW_BEF.HUPEN_H',
        'VW_BEF.EINSTELLUNG_H',
        'EINST.L_INTERVALL', 'EINST.L_TAKT_WARTUNG', 'EINST.L_TEMP_MIN',
        'EINST.L_TEMP_MAX', 'EINST.L_VERLAUF_TAGE', 'EINST.L_WARTEZEIT',
        'EINST.L_WARTEZEIT_ENDPUNKT', 'EINST.L_HEIM_RADIUS', 'EINST.L_ABSTAND_ABRUF',
        'EINST.L_BEFEHLE_STUNDE', 'EINST.L_ENTPRELLUNG', 'EINST.L_ABFAHRT_VORLAUF',
        'EINST.L_ABFAHRT_TEMP', 'EINST.L_HEIM_BREITE', 'EINST.L_HEIM_LAENGE',
        'EINST.L_EMPF_GRENZE', 'EINST.L_EMPF_THEMA', 'EINST.L_ABFAHRT_THEMA',
    );
}

/**
 * Gegenprobe: deckt die ausgeschriebene Liste wirklich ab, was der Code
 * zusammensetzt?
 *
 * Ohne diese Probe waere die Liste oben eine Behauptung. Wer einen Befehl
 * ergaenzt und den Hilfstext vergisst, erfaehrt es hier - und nicht erst,
 * wenn der Anwender in der Tabelle einen Schluesselnamen liest.
 */
function vw_dynamische_schluessel_soll()
{
    $soll = array();
    foreach (array_merge(vw_vorlagenarten(), array('befehle')) as $a) {
        $soll[] = 'LOX.ART_' . strtoupper($a);
    }
    /* Der Hilfetext eines Befehls heisst so wie sein Feld 's' plus '_H' -
     * genau so setzen ihn vw_lib.php und index.php zusammen. Bis 0.9.19 stand
     * hier der BEFEHLSNAME in Grossbuchstaben. Fuer 'zieltemperatur' ist 's'
     * aber VW_BEF.ZIELTEMP; die Zeile meldete deshalb auf jeder Anlage
     * "VW_BEF.ZIELTEMPERATUR_H fehlt - auf dem Bildschirm steht der
     * Schluesselname", obwohl ZIELTEMP_H in beiden Sprachen da war und nichts
     * auf dem Bildschirm fehlte (gemessen am LoxBerry, 17.09.2026). */
    foreach (vw_befehle() as $b) {
        $soll[] = $b['s'] . '_H';
    }
    return $soll;
}

function vw_dynamische_schluessel_zeile()
{
    $alle = vw_dynamische_schluessel();
    $fehlt = array();
    foreach ($alle as $k) {
        // vw_t() gibt den Schluessel selbst zurueck, wenn es ihn nicht gibt.
        if (vw_t($k) === $k) {
            $fehlt[] = $k;
        }
    }
    // Und was der Code bildet, ohne dass es in der Liste steht.
    $ungenannt = array_values(array_diff(vw_dynamische_schluessel_soll(), $alle));
    foreach ($ungenannt as $k) {
        if (!in_array($k, $fehlt, true)) {
            $fehlt[] = $k;
        }
    }
    return vw_pruefzeile($fehlt ? 0 : 1, vw_t('TEST.F_DYNAMISCH'),
        $fehlt ? sprintf(vw_t('TEST.A_DYNAMISCH_FEHLT'), count($fehlt),
                         vw_e(implode(', ', array_slice($fehlt, 0, 8))))
               : sprintf(vw_t('TEST.A_DYNAMISCH_OK'), count($alle)));
}

/**
 * Ein echter HTTP-Aufruf gegen den eigenen Endpunkt.
 *
 * DREI Ausgaenge, nicht zwei. Der dritte ist der wichtige: ein Webserver, der
 * nur eine Anfrage zugleich bearbeitet, kann sich waehrend des Seitenaufbaus
 * nicht selbst aufrufen - ein Kreuz waere dort ein Kreuz, das nichts bedeutet.
 *
 * Das Ergebnis wird 300 Sekunden zwischengespeichert, sonst ruft sich der
 * Webserver bei jedem Klick auf einen Reiter selbst auf.
 */
function vw_endpunkt_zeile($cfg)
{
    $p = vw_paths();
    $speicher = $p['datadir'] . '/.endpunkt_probe.json';
    $alt = vw_json_lesen($speicher);
    if (isset($alt['ts']) && (time() - (int) $alt['ts']) < 300 && isset($alt['stand'])) {
        return vw_pruefzeile((int) $alt['stand'], vw_t('TEST.F_ENDPUNKT'), (string) $alt['text']);
    }
    $token = trim((string) $cfg['aktionstoken']);
    if ($token === '') {
        return vw_pruefzeile(-1, vw_t('TEST.F_ENDPUNKT'), vw_t('TEST.A_ENDPUNKT_KEIN_TOKEN'));
    }
    $url = 'http://127.0.0.1/plugins/' . rawurlencode($p['plugin'])
         . '/index.php?token=' . rawurlencode($token) . '&aktion=status&fahrzeug=1';
    /* Frist 3 s (O11, Regeln/04: Netzpruefungen mit 3 s Zeitgrenze; bis 0.9.26
     * 4 s). */
    $kontext = stream_context_create(array('http' => array(
        'timeout' => 3, 'ignore_errors' => true, 'method' => 'GET')));
    /* Ein EIGENER Fehler-Aufnehmer um den Aufruf.
     *
     * Ein vorangestelltes @ schaltet nur die AUSGABE ab, nicht den
     * Fehler-Aufnehmer: eine verweigerte Verbindung - der Normalfall auf einem
     * Webserver, der sich nicht selbst aufrufen kann - landete damit in jedem
     * Fehlerprotokoll und in jedem Renderlauf des Pruefstands. Die verweigerte
     * Verbindung ist hier aber ein gueltiges MESSERGEBNIS, kein Fehler; sie
     * fuehrt zum dritten Ausgang.
     *
     * Die Kopfzeilen kommen aus stream_get_meta_data(), nicht aus der
     * vordefinierten lokalen Variablen von file_get_contents() (C9, Durchgang
     * 02.10.2026): PHP 8.5 kuendigt diese ab ("Deprecated: The predefined
     * locally scoped ... variable is deprecated", gemessen mit php -l 8.5.11);
     * faellt sie weg, wuerde der Code hier 0 und die Zeile ein falsches Kreuz.
     * Der Weg ueber fopen() gilt unter 7.4 wie unter 8.5. */
    $vorher = set_error_handler(function () { return true; });
    $antwort = false;
    $kopf = null;
    $fp = fopen($url, 'r', false, $kontext);
    if ($fp !== false) {
        $meta = stream_get_meta_data($fp);
        $kopf = isset($meta['wrapper_data']) && is_array($meta['wrapper_data']) ? $meta['wrapper_data'] : null;
        $antwort = stream_get_contents($fp);
        fclose($fp);
    }
    if ($vorher === null) {
        restore_error_handler();
    } else {
        set_error_handler($vorher);
    }
    $code = 0;
    if (is_array($kopf) && isset($kopf[0])
        && preg_match('#HTTP/\S+\s+(\d{3})#', (string) $kopf[0], $m)) {
        $code = (int) $m[1];
    }
    if ($antwort === false || $antwort === '') {
        $stand = -1;
        $text = vw_t('TEST.A_ENDPUNKT_KEINE_ANTWORT');
    } elseif ($code === 200 && strpos($antwort, 'VOLKSWAGEN;') === 0) {
        $stand = 1;
        $text = sprintf(vw_t('TEST.A_ENDPUNKT_OK'), $code);
    } elseif ($code === 200
              && strpos($antwort, 'STATUS;OK=0;GRUND=FAHRZEUG_UNBEKANNT;N=0;') === 0) {
        /* Noch kein Fahrzeug im Abbild: der Endpunkt hat das Token geprueft
         * und in der vereinbarten Form geantwortet. Bis 0.9.19 war das ein
         * Kreuz - auf JEDER frisch eingerichteten Anlage, bis zum ersten
         * Abruf (gemessen am LoxBerry, 17.09.2026). Eng gefasst: nur N=0.
         * Kennt das Abbild Fahrzeuge und dieses nicht, bleibt es ein Kreuz. */
        $stand = 1;
        $text = sprintf(vw_t('TEST.A_ENDPUNKT_OHNE_FAHRZEUG'), $code);
    } elseif ($code === 503 && preg_match('/^STATUS;OK=0;GRUND=([A-Z_]{1,40});N=0;/', $antwort, $gm)) {
        /* Kein Abbild und ein benannter Ausfall (C4, Durchgang 02.10.2026): der
         * Endpunkt antwortet in der vereinbarten Form und nennt den Grund. Die
         * Stoerung selbst steht in der Zeile "Letzte Stoerung". */
        $stand = 1;
        $text = sprintf(vw_t('TEST.A_ENDPUNKT_QUELLE'), $code, vw_e($gm[1]));
    } else {
        $stand = 0;
        $text = sprintf(vw_t('TEST.A_ENDPUNKT_FALSCH'), $code,
            vw_e(substr(trim((string) $antwort), 0, 60)));
    }
    @file_put_contents($speicher, json_encode(
        array('ts' => time(), 'stand' => $stand, 'text' => $text)));
    return vw_pruefzeile($stand, vw_t('TEST.F_ENDPUNKT'), $text);
}

/**
 * Das letzte Ergebnis der Endpunktprobe, ohne Netz (O11, Durchgang 02.10.2026).
 * Fehlt es, heisst das "nicht geprueft" - kein Haken und kein Kreuz.
 */
function vw_endpunkt_gespeichert()
{
    $alt = vw_json_lesen(vw_paths()['datadir'] . '/.endpunkt_probe.json');
    if (isset($alt['ts'], $alt['stand'], $alt['text']) && is_numeric($alt['ts'])
        && in_array((int) $alt['stand'], array(-1, 0, 1), true)) {
        return vw_pruefzeile((int) $alt['stand'], vw_t('TEST.F_ENDPUNKT'), (string) $alt['text']
            . ' (' . sprintf(vw_t('TEST.A_ENDPUNKT_ALT'), max(0, time() - (int) $alt['ts'])) . ')');
    }
    return vw_pruefzeile(-1, vw_t('TEST.F_ENDPUNKT'), vw_t('TEST.A_ENDPUNKT_NICHT_GEPRUEFT'));
}

/**
 * Zaehlt die Formulare der Oberflaeche und die darin gefuehrten Merkmale.
 *
 * Gelesen wird der QUELLTEXT, nicht der Zustand zur Laufzeit - nur so faellt
 * ein Formular auf, das es in der Datei gibt und das zur Laufzeit niemand
 * oeffnet.
 */
function vw_formulare_lesen()
{
    $f = __DIR__ . '/index.php';
    if (!is_file($f)) {
        return null;
    }
    $t = (string) @file_get_contents($f);
    if (!preg_match_all('#<form\b.*?</form>#s', $t, $m)) {
        return array('formulare' => 0, 'ohne' => 0);
    }
    $ohne = 0;
    foreach ($m[0] as $block) {
        // Gesucht wird der AUFRUF, der das Feld erzeugt - und dass er einen
        // Wert traegt. Ein woertlich kopiertes Feld mit leerem value hat bei
        // AudiConnect als Rohtext in der Seite gestanden.
        if (strpos($block, 'vw_formfeld(') === false) {
            $ohne++;
        }
    }
    return array('formulare' => count($m[0]), 'ohne' => $ohne);
}

/**
 * Sendet der Dienst genau die Themen, die die Oberflaeche verspricht?
 *
 * Der teuerste Befund der Renault-Sitzung: Oberflaeche, Baustein-Liste und
 * erzeugte Importdatei nannten fuenf Themen, die der Sendecode nie
 * veroeffentlicht hat. Wer die Datei einlas, bekam virtuelle Eingaenge, die
 * dauerhaft auf 0 standen - ohne Fehlermeldung.
 */
function vw_themen_zeile()
{
    $dienst = vw_mqtt_themen_im_dienst();
    if ($dienst === null) {
        return vw_pruefzeile(-1, vw_t('TEST.F_THEMEN'), vw_t('TEST.A_THEMEN_UNKLAR'));
    }
    $soll_zahl = array();
    $soll_text = array();
    $soll_oben = array();
    foreach (vw_mqtt_themen() as $thema => $info) {
        if (strpos($thema, 'fahrzeugN/') === 0) {
            $name = substr($thema, 10);
            if (!empty($info['text'])) {
                $soll_text[] = $name;
            } else {
                $soll_zahl[] = $name;
            }
        } else {
            $soll_oben[] = $thema;
        }
    }
    $mangel = array();
    foreach (array(array('Zahlen', $soll_zahl, $dienst['felder']),
                   array('Texte', $soll_text, $dienst['text']),
                   array('oben', $soll_oben, $dienst['oben'])) as $paar) {
        $nur_liste = array_values(array_diff($paar[1], $paar[2]));
        $nur_dienst = array_values(array_diff($paar[2], $paar[1]));
        if ($nur_liste) {
            $mangel[] = sprintf(vw_t('TEST.A_THEMEN_NUR_LISTE'), $paar[0],
                vw_e(implode(', ', $nur_liste)));
        }
        if ($nur_dienst) {
            $mangel[] = sprintf(vw_t('TEST.A_THEMEN_NUR_DIENST'), $paar[0],
                vw_e(implode(', ', $nur_dienst)));
        }
    }
    $n = count($soll_zahl) + count($soll_text) + count($soll_oben);
    return vw_pruefzeile($mangel ? 0 : 1, vw_t('TEST.F_THEMEN'),
        $mangel ? implode(' ', $mangel) : sprintf(vw_t('TEST.A_THEMEN_OK'), $n));
}

/**
 * Sagt die Spalte "zurueckbehalten?" dasselbe wie der Dienst?
 *
 * Die Entscheidung je Thema steht an zwei Stellen: in MQTT_OHNE_RETAIN
 * (bin/vw.py, entscheidet beim Senden) und in vw_mqtt_themen() (die Spalte,
 * die der Anwender liest). Laufen sie auseinander, sagt die Oberflaeche
 * etwas an, das nie eintritt - genau der Befund, den Bewaesserung 0.9.26 am
 * Broker hinterlassen hat (Regeln/07). Diese Zeile haelt beide gegeneinander.
 *
 * Massstab ist die Entscheidung vom 19.09.2026: Aussagen des Dienstes ueber
 * sich selbst und Messwerte mit Zeitbezug sind nie zurueckbehalten,
 * Aussagen ueber das Geraet schon.
 *
 * Der Dienst entscheidet ueber den Teil HINTER dem letzten Schraegstrich
 * (mqtt_ohne_retain()); die Tabelle wird deshalb genauso gelesen. Eine
 * Konstante, die sich nicht lesen laesst, ist ein Hinweis (-1), kein Kreuz.
 */
function vw_retain_zeile()
{
    $dienst = vw_mqtt_themen_im_dienst();
    if ($dienst === null || !isset($dienst['ohne_retain'])) {
        return vw_pruefzeile(-1, vw_t('TEST.F_RETAIN'), vw_t('TEST.A_RETAIN_UNKLAR'));
    }
    $ohne = array_flip($dienst['ohne_retain']);
    $falsch_retain = array();   // Tabelle sagt retain, der Dienst sendet fluechtig
    $falsch_fluechtig = array();
    foreach (vw_mqtt_themen() as $thema => $info) {
        $kurz = strrchr($thema, '/');
        $kurz = $kurz === false ? $thema : substr($kurz, 1);
        $dienst_retain = !isset($ohne[$kurz]);
        $tabelle_retain = !empty($info['r']);
        if ($dienst_retain && !$tabelle_retain) {
            $falsch_fluechtig[] = $thema;
        } elseif (!$dienst_retain && $tabelle_retain) {
            $falsch_retain[] = $thema;
        }
    }
    $mangel = array();
    if ($falsch_retain) {
        $mangel[] = sprintf(vw_t('TEST.A_RETAIN_NUR_TABELLE'),
            vw_e(implode(', ', $falsch_retain)));
    }
    if ($falsch_fluechtig) {
        $mangel[] = sprintf(vw_t('TEST.A_RETAIN_NUR_DIENST'),
            vw_e(implode(', ', $falsch_fluechtig)));
    }
    $n = count(vw_mqtt_themen());
    $f = count($dienst['ohne_retain']);
    return vw_pruefzeile($mangel ? 0 : 1, vw_t('TEST.F_RETAIN'),
        $mangel ? implode(' ', $mangel) : sprintf(vw_t('TEST.A_RETAIN_OK'), $n, $f));
}

/**
 * Sind alle erzeugbaren Vorlagen wohlgeformt?
 *
 * Geprueft wird das ERZEUGNIS, nicht der Quelltext: jede Vorlage wird gebaut
 * und durch den XML-Parser geschickt. Dazu die drei Merkmale des
 * Hausstandards, die bis 0.9.9 fehlten.
 */
function vw_vorlagen_zeile()
{
    $mangel = array();
    $anzahl = 0;
    $frueher = libxml_use_internal_errors(true);
    foreach (array_merge(vw_vorlagenarten(), array('befehle', 'mqtt')) as $art) {
        if ($art === 'befehle') {
            list($name, $xml) = vw_vorlage_vo(1);
        } elseif ($art === 'mqtt') {
            list($name, $xml) = vw_vorlage_mqtt(1);
        } else {
            list($name, $xml) = vw_vorlage(1, $art);
        }
        $anzahl++;
        libxml_clear_errors();
        $doc = simplexml_load_string($xml);
        if ($doc === false) {
            $e = libxml_get_errors();
            $mangel[] = sprintf(vw_t('TEST.A_VORLAGE_KAPUTT'), vw_e($art),
                vw_e($e ? trim($e[0]->message) : '?'));
            continue;
        }
        if (strpos($xml, '<Info templateType=') === false) {
            $mangel[] = sprintf(vw_t('TEST.A_VORLAGE_OHNE_INFO'), vw_e($art));
        }
        if (strpos($xml, 'HintText=""') === false) {
            $mangel[] = sprintf(vw_t('TEST.A_VORLAGE_OHNE_HINT'), vw_e($art));
        }
        // CRLF ueberall, keine nackte LF. Loxone Config nimmt beides an, der
        // Abgleich gegen die Ausfuhren der Anlage aber nicht.
        if (preg_match('/(?<!\r)\n/', $xml)) {
            $mangel[] = sprintf(vw_t('TEST.A_VORLAGE_LF'), vw_e($art));
        }
    }
    libxml_clear_errors();
    libxml_use_internal_errors($frueher);
    return vw_pruefzeile($mangel ? 0 : 1, vw_t('TEST.F_VORLAGEN'),
        $mangel ? implode(' ', $mangel) : sprintf(vw_t('TEST.A_VORLAGEN_OK'), $anzahl));
}

/**
 * Welche Reiternamen kennen Liste, Beschriftungstabelle und Bereiche?
 *
 * Gelesen wird der QUELLTEXT der Oberflaeche, nicht der Zustand zur Laufzeit.
 * Nur so faellt ein Bereich auf, den es in der Datei gibt und den zur Laufzeit
 * niemand oeffnet.
 *
 * Die Reiterleiste WIRD verglichen, seit sie ausgeschrieben ist (0.9.12).
 * Vorher entstand sie in einer Schleife ueber dieselbe Liste und konnte
 * nicht abweichen - dafuer war sie fuer jedes Werkzeug unsichtbar, das
 * woertliche Namen sucht, und diese Pruefung mass nur eine Richtung.
 * Jetzt sind es beide: ein Eintrag in der Leiste, den die Liste nicht kennt,
 * UND ein Reiter der Liste, den die Leiste nicht zeigt - der waere
 * unerreichbar, und genau dieser Fall ist im Haus schon einmal gruen
 * durchgelaufen.
 */
function vw_reiter_lesen()
{
    $f = __DIR__ . '/index.php';
    if (!is_file($f)) {
        return null;
    }
    $t = (string) @file_get_contents($f);
    $aus = array('liste' => array(), 'text' => array(),
                 'bereiche' => array(), 'leiste_fest' => array());
    if (preg_match('/\$vw_reiter_ids\s*=\s*array\((.*?)\);/s', $t, $m)) {
        preg_match_all("/'([a-z0-9]+)'/", $m[1], $x);
        $aus['liste'] = $x[1];
    }
    if (preg_match('/\$vw_beschriftung\s*=\s*array\((.*?)\);/s', $t, $m)) {
        preg_match_all("/'([a-z0-9]+)'\s*=>/", $m[1], $x);
        $aus['text'] = $x[1];
    }
    preg_match_all('/id="tab-([a-z0-9]+)"/', $t, $z);
    $aus['bereiche'] = $z[1];
    preg_match_all('/data-ziel="tab-([a-z0-9]+)"/', $t, $y);
    $aus['leiste_fest'] = $y[1];
    return $aus;
}

/** Die Zeile der Sprachausgabe: Ausgabeart, letzte Ansage und die eingeschalteten Anlaesse. */
function vw_ansage_zeile($netz)
{
    $cfg = vw_config();
    list($st, $html) = ansage_pruefzeile(vw_ansage_pruefblock(), (bool) $netz, vw_ansage_k());
    $an = array();
    foreach (vw_ansage_anlaesse() as $a) {
        if (!empty($cfg[$a[0]])) {
            $an[] = vw_e(vw_t($a[1]));
        }
    }
    $html .= ' ' . sprintf(vw_t('TEST.A_ANSAGE_ANLAESSE'), count($an),
                           $an ? implode('; ', $an) : vw_e(vw_t('TEST.A_ANSAGE_KEINE')));
    // -2 (aus, nicht gefragt) ist hier ein Hinweis, kein Haken.
    return vw_pruefzeile($st === -2 ? -1 : $st, vw_t('TEST.F_ANSAGE'), $html);
}

/**
 * Fuehrt eine Aktion des Reiters Test aus.
 * Rueckgabe: array(stand, Meldung) - stand wie bei vw_befehl_absetzen.
 */
function vw_test_aktion($aktion)
{
    $nr = isset($_POST['test_fahrzeug']) ? (string) $_POST['test_fahrzeug'] : '1';
    if (!preg_match('/^[0-9]{1,2}$/', $nr)) {
        return array(0, vw_t('TEST.M_FAHRZEUG_UNGUELTIG'));
    }

    switch ($aktion) {
        case 'abruf':
            return vw_befehl_absetzen(array('aktion' => 'abruf'), 10);

        case 'klima_start':
            $temp = isset($_POST['test_temp']) ? str_replace(',', '.', (string) $_POST['test_temp']) : '';
            if (!preg_match('/^[0-9]{1,2}(\.[05])?$/', $temp)) {
                return array(0, vw_t('TEST.M_TEMP_UNGUELTIG'));
            }
            return vw_befehl_absetzen(array('aktion' => 'klima_start', 'fahrzeug' => $nr, 'temp' => $temp));

        case 'klima_stop':
            return vw_befehl_absetzen(array('aktion' => 'klima_stop', 'fahrzeug' => $nr));

        case 'laden_start':
            return vw_befehl_absetzen(array('aktion' => 'laden_start', 'fahrzeug' => $nr));

        case 'laden_stop':
            return vw_befehl_absetzen(array('aktion' => 'laden_stop', 'fahrzeug' => $nr));

        case 'ladegrenze':
            $p = isset($_POST['test_prozent']) ? (string) $_POST['test_prozent'] : '';
            if (!preg_match('/^[0-9]{1,3}$/', $p)) {
                return array(0, vw_t('TEST.M_PROZENT_UNGUELTIG'));
            }
            return vw_befehl_absetzen(array('aktion' => 'ladegrenze', 'fahrzeug' => $nr, 'prozent' => (int) $p));

        case 'ladestrom':
            $a = isset($_POST['test_ampere']) ? (string) $_POST['test_ampere'] : '';
            if (!preg_match('/^[0-9]{1,2}$/', $a)) {
                return array(0, vw_t('TEST.M_AMPERE_UNGUELTIG'));
            }
            return vw_befehl_absetzen(array('aktion' => 'ladestrom', 'fahrzeug' => $nr, 'ampere' => (int) $a));

        case 'scheibe_ein':
            return vw_befehl_absetzen(array('aktion' => 'scheibe_ein', 'fahrzeug' => $nr));

        case 'scheibe_aus':
            return vw_befehl_absetzen(array('aktion' => 'scheibe_aus', 'fahrzeug' => $nr));

        case 'wecken':
            return vw_befehl_absetzen(array('aktion' => 'wecken', 'fahrzeug' => $nr));

        case 'zieltemperatur':
            $temp = isset($_POST['test_temp']) ? str_replace(',', '.', (string) $_POST['test_temp']) : '';
            if (!preg_match('/^[0-9]{1,2}(\.[05])?$/', $temp)) {
                return array(0, vw_t('TEST.M_TEMP_UNGUELTIG'));
            }
            return vw_befehl_absetzen(array('aktion' => 'zieltemperatur',
                                            'fahrzeug' => $nr, 'temp' => $temp));

        case 'verriegeln':
        case 'entriegeln':
        case 'blinken':
        case 'hupen':
            return vw_befehl_absetzen(array('aktion' => $aktion, 'fahrzeug' => $nr));

        case 'einstellung_ein':
        case 'einstellung_aus':
            $name = isset($_POST['test_schalter']) && is_string($_POST['test_schalter'])
                  ? (string) $_POST['test_schalter'] : '';
            if (!isset(vw_schalter()[$name])) {
                return array(0, vw_t('TEST.M_SCHALTER_UNGUELTIG'));
            }
            return vw_befehl_absetzen(array('aktion' => 'einstellung', 'fahrzeug' => $nr,
                'name' => $name, 'wert' => $aktion === 'einstellung_ein' ? 1 : 0));

        default:
            return array(0, vw_t('TEST.M_UNBEKANNT'));
    }
}

/**
 * Mini-SVG: Fuellstand ueber EINEN Tag (0 bis 24 h, 0 bis 100 %).
 *
 * $tag ist 'YYYYMMDD'; ohne Angabe gilt heute.
 *
 * Bis 0.9.11 kannte die Funktion nur 'today 00:00'. Die Tagwahl kam in
 * 0.9.10 dazu, die Zeitachse wurde nicht mitgezogen: fuer jeden
 * zurueckliegenden Tag lagen alle Zeitstempel vor dem Nullpunkt, jeder Punkt
 * fiel durch die Bereichspruefung, und die Grafik zeigte "noch keine
 * Messpunkte fuer heute" - direkt ueber der Zeile "288 Messpunkte am
 * 01.09.2026". Zwei einander widersprechende Aussagen auf einem Bildschirm.
 */
function vw_soc_svg($punkte, $tag = null)
{
    $w = 720; $h = 120; $x0 = 34; $y0 = 8; $pw = $w - $x0 - 8; $ph = $h - $y0 - 20;
    $tag0 = ($tag !== null && preg_match('/^[0-9]{8}$/', (string) $tag))
          ? (int) mktime(0, 0, 0, (int) substr($tag, 4, 2), (int) substr($tag, 6, 2),
                         (int) substr($tag, 0, 4))
          : strtotime('today 00:00');
    $heute = ($tag === null || (string) $tag === date('Ymd'));
    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" style="width:100%;max-width:' . $w
         . 'px;height:auto;background:#fafafa;border:1px solid #e0e0e0;border-radius:8px;"'
         . ' xmlns="http://www.w3.org/2000/svg">';
    foreach (array(0, 25, 50, 75, 100) as $pct) {
        $y = $y0 + $ph - $ph * $pct / 100;
        $svg .= '<line x1="' . $x0 . '" y1="' . $y . '" x2="' . ($x0 + $pw) . '" y2="' . $y
              . '" stroke="#e5e5e5" stroke-width="1"/>';
        $svg .= '<text x="' . ($x0 - 5) . '" y="' . ($y + 3)
              . '" font-size="9" fill="#999" text-anchor="end">' . $pct . '</text>';
    }
    foreach (array(0, 6, 12, 18, 24) as $hh) {
        $x = $x0 + $pw * $hh / 24;
        $svg .= '<line x1="' . $x . '" y1="' . $y0 . '" x2="' . $x . '" y2="' . ($y0 + $ph)
              . '" stroke="#eeeeee" stroke-width="1"/>';
        $svg .= '<text x="' . $x . '" y="' . ($h - 6)
              . '" font-size="9" fill="#999" text-anchor="middle">' . $hh . ':00</text>';
    }
    $poly = array();
    foreach ($punkte as $pt) {
        $anteil = ($pt[0] - $tag0) / 86400;
        if ($anteil < 0 || $anteil > 1) {
            continue;
        }
        $poly[] = round($x0 + $pw * $anteil, 1) . ','
                . round($y0 + $ph - $ph * max(0, min(100, $pt[1])) / 100, 1);
    }
    if (count($poly) >= 2) {
        $erst = explode(',', $poly[0]);
        $letzt = explode(',', $poly[count($poly) - 1]);
        $svg .= '<polygon points="' . $erst[0] . ',' . ($y0 + $ph) . ' ' . implode(' ', $poly) . ' '
              . $letzt[0] . ',' . ($y0 + $ph) . '" fill="#6dac20" opacity="0.15"/>';
        $svg .= '<polyline points="' . implode(' ', $poly) . '" fill="none" stroke="#6dac20" stroke-width="2"/>';
        $svg .= '<circle cx="' . $letzt[0] . '" cy="' . $letzt[1] . '" r="3" fill="#6dac20"/>';
    } else {
        $svg .= '<text x="' . ($x0 + $pw / 2) . '" y="' . ($y0 + $ph / 2)
              . '" font-size="11" fill="#aaa" text-anchor="middle">'
              . vw_e(vw_t($heute ? 'TEST.KEINE_MESSPUNKTE'
                                 : 'TEST.KEINE_MESSPUNKTE_TAG')) . '</text>';
    }
    return $svg . '</svg>';
}
