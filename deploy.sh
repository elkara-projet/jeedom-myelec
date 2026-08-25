#!/bin/bash
set -e
PLUGIN_DIR="/var/www/html/plugins/myelec"
TMP="/tmp/myelec_deploy"
mkdir -p "$TMP"

# Stop daemon if running
pkill -9 -f myelec_daemon 2>/dev/null || true

# JS files
cat > "$TMP/myelec.js" << 'ENDJS'
$(document).ready(function() {
    $(document).on('click', '.eqLogicAction[data-action="add"]', function() {
        var md = $('#md_modal');
        md.empty();
        md.html(
            '<div class="panel-body">' +
            '<form class="form-horizontal">' +
            '<div class="form-group">' +
            '<label class="col-sm-3 control-label">Nom</label>' +
            '<div class="col-sm-6"><input id="in_myelec_new_name" class="form-control" placeholder="Nom du nouvel equipement" value="MyElec #1"></div>' +
            '</div>' +
            '</form></div>' +
            '<div class="modal-footer">' +
            '<a class="btn btn-default btn-sm" data-dismiss="modal"><i class="fas fa-times"></i> Annuler</a> ' +
            '<a id="btn_myelec_create" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Creer</a>' +
            '</div>'
        );
        md.attr('title', 'Ajouter un equipement MyElec');
        md.dialog({autoOpen: true, width: 500, modal: true});

        $(document).off('click', '#btn_myelec_create').on('click', '#btn_myelec_create', function() {
            var name = $('#in_myelec_new_name').val().trim();
            if (name === '') {
                $('#div_alert').showAlert({message: 'Le nom ne peut pas etre vide', level: 'warning'});
                return;
            }
            $.ajax({
                url: 'core/ajax/eqLogic.ajax.php',
                type: 'POST',
                data: {
                    action: 'save',
                    type: 'myelec',
                    eqLogics: JSON.stringify([{
                        eqType_name: 'myelec',
                        name: name,
                        object_id: ''
                    }])
                },
                dataType: 'json',
                success: function(data) {
                    if (data.state === 'ok') {
                        md.dialog('close');
                        window.location.reload();
                    } else {
                        $('#div_alert').showAlert({message: data.result, level: 'danger'});
                    }
                },
                error: function(xhr) {
                    $('#div_alert').showAlert({message: 'Erreur: ' + xhr.responseText, level: 'danger'});
                }
            });
        });
    });

    $(document).on('click', '.eqLogicAction[data-action="gotoPluginConf"]', function() {
        var md = $('#md_modal');
        var html = '<form class="form-horizontal" id="myelec_config_form">';
        html += '<fieldset>';
        html += '<legend><i class="fas fa-plug"></i> Configuration du modem Teleinfo</legend>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Port serie</label><div class="col-md-4"><input class="configKey form-control" data-l1key="port" placeholder="/dev/ttyUSB0"/></div></div>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Vitesse (baud)</label><div class="col-md-4"><select class="configKey form-control" data-l1key="speed"><option value="9600">9600</option><option value="1200">1200</option></select></div></div>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Cycle de lecture (s)</label><div class="col-md-4"><input type="number" class="configKey form-control" data-l1key="cycle" placeholder="5"/></div></div>';
        html += '<legend><i class="fas fa-calculator"></i> Tarification</legend>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Tarif HC (EUR/kWh)</label><div class="col-md-4"><input type="number" step="0.0001" class="configKey form-control" data-l1key="tarif_hc" placeholder="0.0833"/></div></div>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Tarif HP (EUR/kWh)</label><div class="col-md-4"><input type="number" step="0.0001" class="configKey form-control" data-l1key="tarif_hp" placeholder="0.1096"/></div></div>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Cos phi</label><div class="col-md-4"><input type="number" step="0.01" class="configKey form-control" data-l1key="cos_phi" placeholder="0.95"/></div></div>';
        html += '<legend><i class="fas fa-exclamation-triangle"></i> Alertes</legend>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Activer les alertes</label><div class="col-md-4"><input type="checkbox" class="configKey" data-l1key="alert_enabled"/></div></div>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Seuil alerte (W)</label><div class="col-md-4"><input type="number" class="configKey form-control" data-l1key="alert_threshold_w" placeholder="6000"/></div></div>';
        html += '<legend><i class="fas fa-tv"></i> Widget</legend>';
        html += '<div class="form-group"><label class="col-md-4 control-label">Type d\'affichage</label><div class="col-md-4"><select class="configKey form-control" data-l1key="widget_type"><option value="detail">Detaille</option><option value="compact">Compact</option><option value="gauge">Jauge</option></select></div></div>';
        html += '</fieldset>';
        html += '<div class="modal-footer">';
        html += '<a class="btn btn-default btn-sm" data-dismiss="modal"><i class="fas fa-times"></i> Annuler</a> ';
        html += '<a id="btn_myelec_save_config" class="btn btn-success btn-sm"><i class="fas fa-save"></i> Sauvegarder</a>';
        html += '</div>';
        html += '</form>';
        md.html(html);
        md.dialog({title: 'Configuration MyElec', width: 700, modal: true, open: function() {
            loadMyelecConfig();
        }});

        $(document).off('click', '#btn_myelec_save_config').on('click', '#btn_myelec_save_config', function() {
            saveMyelecConfig();
        });
    });
});

function loadMyelecConfig() {
    $.ajax({
        url: 'core/ajax/config.ajax.php',
        type: 'POST',
        data: { action: 'getKey', plugin: 'myelec' },
        dataType: 'json',
        success: function(data) {
            if (data.state === 'ok' && data.result) {
                var cfg = data.result;
                $.each(cfg, function(key, val) {
                    var el = $('#myelec_config_form').find('[data-l1key="' + key + '"]');
                    if (el.length) {
                        if (el.attr('type') === 'checkbox') {
                            el.prop('checked', val == 1 || val === true);
                        } else {
                            el.val(val);
                        }
                    }
                });
            }
        }
    });
}

function saveMyelecConfig() {
    var cfg = {};
    $('#myelec_config_form').find('.configKey').each(function() {
        var key = $(this).data('l1key');
        if ($(this).attr('type') === 'checkbox') {
            cfg[key] = $(this).is(':checked') ? 1 : 0;
        } else {
            cfg[key] = $(this).val();
        }
    });
    $.ajax({
        url: 'core/ajax/config.ajax.php',
        type: 'POST',
        data: { action: 'save', plugin: 'myelec', configuration: JSON.stringify(cfg) },
        dataType: 'json',
        success: function(data) {
            if (data.state === 'ok') {
                $('#div_alert').showAlert({message: 'Configuration sauvegardee', level: 'success'});
                $('#md_modal').dialog('close');
            } else {
                $('#div_alert').showAlert({message: data.result, level: 'danger'});
            }
        },
        error: function(xhr) {
            $('#div_alert').showAlert({message: 'Erreur: ' + xhr.responseText, level: 'danger'});
        }
    });
}

function printEqLogic(_eqLogic) { return _eqLogic; }
function saveEqLogic(_eqLogic) { return _eqLogic; }
function removeEqLogic(_eqLogic) { return _eqLogic; }

function addCmdToTable(_cmd) {
    if (!isset(_cmd)) { var _cmd = { configuration: {} } }
    if (!isset(_cmd.configuration)) { _cmd.configuration = {} }
    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">'
    tr += '<td class="hidden-xs"><span class="cmdAttr" data-l1key="id"></span></td>'
    tr += '<td><div class="input-group">'
    tr += '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="{{Nom de la commande}}">'
    tr += '<span class="input-group-btn"><a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon" title="{{Choisir une icone}}"><i class="fas fa-icons"></i></a></span>'
    tr += '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>'
    tr += '</div><select class="cmdAttr form-control input-sm" data-l1key="value" style="display:none;margin-top:5px;">'
    tr += '<option value="">{{Aucune}}</option></select></td>'
    tr += '<td><span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>'
    tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span></td>'
    tr += '<td><label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> '
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label> '
    tr += '<div style="margin-top:7px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="{{Min}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="{{Max}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="Unite" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '</div></td>'
    tr += '<td><span class="cmdAttr" data-l1key="htmlstate"></span></td>'
    tr += '<td>'
    if (is_numeric(_cmd.id)) {
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> '
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>'
    }
    tr += '<i class="fas fa-minus-circle pull-right cmdAction cursor" data-action="remove"></i></td></tr>'
    $('#table_cmd tbody').append(tr)
    var tr = $('#table_cmd tbody tr').last()
    jeedom.eqLogic.buildSelectCmd({
        id: $('.eqLogicAttr[data-l1key=id]').value(),
        filter: { type: 'info' },
        error: function(error) { $('#div_alert').showAlert({message: error.message, level: 'danger'}) },
        success: function(result) {
            tr.find('.cmdAttr[data-l1key=value]').append(result)
            tr.setValues(_cmd, '.cmdAttr')
            jeedom.cmd.changeType(tr, init(_cmd.subType))
        }
    })
}
ENDJS

# Deploy JS
docker cp "$TMP/myelec.js" jeedom_test:"$PLUGIN_DIR/desktop/js/myelec.js"
docker exec jeedom_test chown www-data:www-data "$PLUGIN_DIR/desktop/js/myelec.js"

echo "=== DEPLOIEMENT TERMINE ==="
echo "Vider le cache navigateur : Ctrl+Shift+Suppr ou Ctrl+Shift+R"
