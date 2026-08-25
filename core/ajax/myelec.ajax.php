<?php
require_once dirname(__FILE__) . '/../../core/php/myelec.inc.php';

try {
    if (!isConnect('admin')) {
        throw new Exception('401 Unauthorized');
    }

    $action = init('action');
    $result = null;

    switch ($action) {
        case 'getDaemonStatus':
            $result = myelec::deamon_info();
            break;

        case 'daemonControl':
            $daemonAction = init('daemonAction');
            switch ($daemonAction) {
                case 'start':
                    myelec::deamon_start();
                    break;
                case 'stop':
                    myelec::deamon_stop();
                    break;
                case 'restart':
                    myelec::deamon_stop();
                    sleep(2);
                    myelec::deamon_start();
                    break;
                default:
                    throw new Exception('Action daemon inconnue');
            }
            $result = myelec::deamon_info();
            break;

        default:
            throw new Exception('Action inconnue: ' . $action);
    }

    ajax::success($result);
} catch (Exception $e) {
    ajax::error($e->getMessage());
}
