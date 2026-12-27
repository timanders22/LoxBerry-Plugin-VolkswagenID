<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Volkswagen ID',
    'bibliothek' => 'html/vw_lib.php',
    'lage' => 'vw_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('vw.json' => '.backup.vw.json', 'zugang.json' => '.backup.zugang.json'),
);
