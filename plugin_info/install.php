<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function myelec_install()
{
    log::add('myelec', 'info', 'Installation du plugin MyElec');
    message::add('myelec', 'Plugin MyElec installe avec succes');
}

function myelec_update()
{
    log::add('myelec', 'info', 'Mise a jour du plugin MyElec');
    message::add('myelec', 'Plugin MyElec mis a jour');
}

function myelec_remove()
{
    log::add('myelec', 'info', 'Suppression du plugin MyElec');
}