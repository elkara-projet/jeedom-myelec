<?php
require_once dirname(__FILE__) . '/myelec.inc.php';
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

if (!jeedom::apiAccess(init('apikey'), 'myelec')) {
    die('Acces refuse : cle API invalide');
}

$result = json_decode(file_get_contents('php://input'), true);

if (!is_array($result)) {
    die('Pas de donnees recues');
}

foreach ($result as $key => $value) {
    if (strpos($key, '::') === false) {
        continue;
    }
    $parts = explode('::', $key);
    if (count($parts) < 3 || $parts[0] !== 'myelec') {
        continue;
    }
    $equipment_id = intval($parts[1]);
    $logical_id = $parts[2];
    $eqLogic = eqLogic::byId($equipment_id);
    if (!is_object($eqLogic)) {
        continue;
    }
    $cmd = $eqLogic->getCmd(null, $logical_id);
    if (!is_object($cmd)) {
        continue;
    }
    $cmd->event($value);
}