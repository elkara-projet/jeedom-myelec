<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
    include_file('desktop', '404', 'php');
    die();
}

try {
    $daemonInfo = myelec::deamon_info();
} catch (Exception $e) {
    $daemonInfo = ['state' => 'nok', 'launchable' => 'nok', 'launchable_message' => $e->getMessage()];
}
?>
<form class="form-horizontal">
    <fieldset>
        <legend><i class="fas fa-plug"></i> {{Configuration du modem Teleinfo}}</legend>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Port serie}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Port du modem USB — ex: /dev/ttyUSB0}}"></i></sup>
            </label>
            <div class="col-md-4">
                <input class="configKey form-control" data-l1key="port" placeholder="/dev/ttyUSB0"/>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Vitesse (baud)}}</label>
            <div class="col-md-4">
                <select class="configKey form-control" data-l1key="speed">
                    <option value="9600">9600</option>
                    <option value="1200">1200</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Cycle de lecture (secondes)}}</label>
            <div class="col-md-4">
                <input type="number" class="configKey form-control" data-l1key="cycle" placeholder="5"/>
            </div>
        </div>

        <legend><i class="fas fa-calculator"></i> {{Tarification}}</legend>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Tarif HC (EUR/kWh)}}</label>
            <div class="col-md-4">
                <input type="number" step="0.0001" class="configKey form-control" data-l1key="tarif_hc" placeholder="0.0833"/>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Tarif HP (EUR/kWh)}}</label>
            <div class="col-md-4">
                <input type="number" step="0.0001" class="configKey form-control" data-l1key="tarif_hp" placeholder="0.1096"/>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Cos phi (conversion VA vers W)}}</label>
            <div class="col-md-4">
                <input type="number" step="0.01" class="configKey form-control" data-l1key="cos_phi" placeholder="0.95"/>
            </div>
        </div>

        <legend><i class="fas fa-exclamation-triangle"></i> {{Alertes}}</legend>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Activer les alertes}}</label>
            <div class="col-md-4">
                <input type="checkbox" class="configKey" data-l1key="alert_enabled"/>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Seuil alerte (W)}}</label>
            <div class="col-md-4">
                <input type="number" class="configKey form-control" data-l1key="alert_threshold_w" placeholder="6000"/>
            </div>
        </div>

        <legend><i class="fas fa-tv"></i> {{Widget}}</legend>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Type d'affichage}}</label>
            <div class="col-md-4">
                <select class="configKey form-control" data-l1key="widget_type">
                    <option value="tesla">{{Tesla}}</option>
                    <option value="detail">{{Detaille}}</option>
                    <option value="compact">{{Compact}}</option>
                    <option value="gauge">{{Jauge}}</option>
                </select>
            </div>
        </div>

        <legend><i class="fas fa-info-circle"></i> {{Etat}}</legend>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Daemon}}</label>
            <div class="col-md-4">
                <span class="label label-<?php echo $daemonInfo['state'] === 'ok' ? 'success' : 'danger'; ?>">
                    <?php echo $daemonInfo['state'] === 'ok' ? 'En cours' : 'Arrete'; ?>
                </span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Lancable}}</label>
            <div class="col-md-4">
                <span class="label label-<?php echo $daemonInfo['launchable'] === 'ok' ? 'success' : 'warning'; ?>">
                    <?php echo $daemonInfo['launchable'] === 'ok' ? 'OK' : ($daemonInfo['launchable_message'] ?: 'Non'); ?>
                </span>
            </div>
        </div>
    </fieldset>
</form>

<?php include_file('desktop', 'myelec.configuration', 'js', 'myelec'); ?>
