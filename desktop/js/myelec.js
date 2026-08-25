var MYELEC_DAY_PATTERN = /^[0-9]+$/;
var MYELEC_SAVE_NOTICE_KEY = 'myelec:eq:saveNotice:v3';
// Fleche Unicode (U+2192) ; repli ASCII possible en une ligne si un probleme
// d'encodage est constate sur un deploiement (constante unique, DD-11).
var MYELEC_ARROW = '\u2192';

// Messages contractuels MSG-V3 (identiques caractere par caractere aux exceptions
// serveur de preSave() - anti-divergence ADR-11).
var MYELEC_MSG_NOT_INTEGER = "Sauvegarde refusee. Le jour de debut du mois doit etre un nombre entier. Saisissez un nombre entre 1 et 31. Aucune modification n'a ete enregistree.";
var MYELEC_MSG_OUT_OF_RANGE = "Sauvegarde refusee. Le jour de debut du mois doit etre compris entre 1 et 31. Aucune modification n'a ete enregistree.";
var MYELEC_MSG_SAVED_FALLBACK = 'Configuration enregistree. Aucun jour de facturation : les indicateurs mensuels restent calcules sur le mois calendaire courant (comportement par defaut).';
var MYELEC_MSG_CLEARED = 'Jour de facturation efface. Les indicateurs mensuels retrouveront le calcul sur le mois calendaire courant au prochain cycle. Vous pouvez sauvegarder pour confirmer.';
var MYELEC_CONFIRM_CLEAR = "Effacer le jour de facturation ?\nAu prochain cycle de calcul, les commandes HP mois, HC mois, Conso mois total et Cout mois retrouveront le calcul sur le mois calendaire courant.";

var MYELEC_MONTHS_FR = ['janvier', 'fevrier', 'mars', 'avril', 'mai', 'juin', 'juillet', 'aout', 'septembre', 'octobre', 'novembre', 'decembre'];

// Valeur persistee relue a chaque chargement d'equipement : distingue l'apercu
// applique de l'apercu simule, et materialise l'effacement en attente.
var myelecPersistedBillingDay = '';

function myelecPad2(value) {
    return String(value).padStart(2, '0');
}

function myelecFormatPartsFr(year, month, day) {
    return myelecPad2(day) + '/' + myelecPad2(month) + '/' + year;
}

// Miroir de computeBillingCycleStart (core/class/myelec.class.php) : meme regle que PHP
// (jour effectif/clamp, arithmetique annee/mois explicite). Toute modification doit etre
// repercutee des deux cotes + test d'equivalence QA (ADR-09 / ADR-11).
function myelecComputeBillingCycleStart(day, now) {
    function daysInMonth(year, month) {
        return new Date(year, month, 0).getDate();
    }
    function boundAtMidnight(year, month) {
        return new Date(year, month - 1, Math.min(day, daysInMonth(year, month)), 0, 0, 0);
    }
    var year = now.getFullYear();
    var month = now.getMonth() + 1;
    var candidate = boundAtMidnight(year, month);
    if (now.getTime() >= candidate.getTime()) {
        return candidate;
    }
    var prevMonth = month - 1;
    var prevYear = year;
    if (prevMonth === 0) {
        prevMonth = 12;
        prevYear--;
    }
    return boundAtMidnight(prevYear, prevMonth);
}

function myelecParseBillingDay(rawVal) {
    if (!MYELEC_DAY_PATTERN.test(rawVal)) {
        return null;
    }
    var day = parseInt(rawVal, 10);
    if (day < 1 || day > 31) {
        return null;
    }
    return day;
}

function myelecClearFieldMessages() {
    $('#msg_billing_day').hide().text('');
}

function myelecShowFieldMessage(message) {
    $('#msg_billing_day').text(message).show();
}

function myelecRefreshClearButton() {
    var rawVal = ($('#in_billing_day').val() || '').toString().trim();
    $('#btn_billing_clear')
        .prop('disabled', rawVal === '')
        .attr('title', rawVal === '' ? 'Aucun jour de facturation configure.' : '');
}

function myelecUpdateCyclePreview() {
    var $preview = $('#cycle_preview');
    var $clamp = $('#cycle_preview_clamp');
    var $tag = $('#tag_billing_state');
    var rawVal = ($('#in_billing_day').val() || '').toString().trim();
    var today = new Date();

    $clamp.hide().text('');
    $tag.hide().text('').removeClass('label-success label-warning label-default');

    var day = myelecParseBillingDay(rawVal);
    if (day === null && rawVal !== '') {
        $preview.removeClass('text-primary').addClass('text-muted')
            .text('Corrigez la valeur pour visualiser le cycle.');
        return;
    }

    if (day === null) {
        var calendarStart = new Date(today.getFullYear(), today.getMonth(), 1, 0, 0, 0);
        $preview.removeClass('text-primary').addClass('text-muted').text(
            'Aucun jour defini : calcul sur le mois calendaire courant. Fenetre : '
            + myelecFormatPartsFr(calendarStart.getFullYear(), calendarStart.getMonth() + 1, calendarStart.getDate())
            + ' ' + MYELEC_ARROW + " aujourd'hui."
        );
        if (myelecPersistedBillingDay !== '') {
            $tag.addClass('label-default').text('Effacement en attente de sauvegarde').show();
        }
        return;
    }

    var cycleStart = myelecComputeBillingCycleStart(day, today);
    var daysInCycleMonth = new Date(cycleStart.getFullYear(), cycleStart.getMonth() + 1, 0).getDate();
    $preview.removeClass('text-muted').addClass('text-primary').text(
        'Cycle en cours : ' + myelecFormatPartsFr(cycleStart.getFullYear(), cycleStart.getMonth() + 1, cycleStart.getDate())
        + ' ' + MYELEC_ARROW + " aujourd'hui."
    );
    if (day > daysInCycleMonth) {
        $clamp.text('Le ' + day + " n'existe pas en " + MYELEC_MONTHS_FR[cycleStart.getMonth()]
            + ' ' + cycleStart.getFullYear() + ' : borne de debut ramenee au dernier jour de ce mois.').show();
    }
    if (rawVal === myelecPersistedBillingDay) {
        $tag.addClass('label-success').text('Applique').show();
    } else {
        $tag.addClass('label-warning').text('Simule - non enregistre').show();
    }
}

$(document).ready(function() {
    try {
        var rawNotice = sessionStorage.getItem(MYELEC_SAVE_NOTICE_KEY);
        if (rawNotice) {
            sessionStorage.removeItem(MYELEC_SAVE_NOTICE_KEY);
            var saveNotice = JSON.parse(rawNotice);
            if (saveNotice && saveNotice.message) {
                $('#div_alert').showAlert({message: saveNotice.message, level: saveNotice.level || 'info'});
            }
        }
    } catch (e) {}

    $('#in_billing_day').on('input change', function() {
        myelecRefreshClearButton();
        myelecUpdateCyclePreview();
    });
    myelecRefreshClearButton();
    myelecUpdateCyclePreview();

    $(document).on('click', '#btn_billing_clear', function() {
        var rawVal = ($('#in_billing_day').val() || '').toString().trim();
        if (rawVal === '') return;
        if (!confirm(MYELEC_CONFIRM_CLEAR)) {
            return;
        }
        $('#in_billing_day').val('');
        myelecClearFieldMessages();
        myelecRefreshClearButton();
        myelecUpdateCyclePreview();
        $('#div_alert').showAlert({message: MYELEC_MSG_CLEARED, level: 'info'});
        $('#in_billing_day').focus();
    });

    $(document).on('click', '.eqLogicAction[data-action="add"]', function() {
        var md = $('#md_modal');
        md.empty();
        md.html(
            '<div class="panel-body">' +
            '<form class="form-horizontal">' +
            '<div class="form-group">' +
            '<label class="col-sm-3 control-label">Nom</label>' +
            '<div class="col-sm-6"><input id="in_myelec_new_name" class="form-control" placeholder="Nom de l equipement" value="MyElec #1"></div>' +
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
            jeedom.eqLogic.save({
                type: 'myelec',
                eqLogics: [{ eqType_name: 'myelec', name: name, object_id: '' }],
                success: function(data) {
                    md.dialog('close');
                    window.location.reload();
                },
                error: function(error) {
                    $('#div_alert').showAlert({message: error.message || error, level: 'danger'});
                }
            });
        });
    });

    $(document).on('click', '.eqLogicAction[data-action="save"]', function() {
        var eqLogicId = $('.eqLogicAttr[data-l1key=id]').value();
        var eqLogicName = $('.eqLogicAttr[data-l1key=name]').val();
        var eqLogicEnabled = $('.eqLogicAttr[data-l1key=isEnable]').is(':checked') ? 1 : 0;
        var eqLogicVisible = $('.eqLogicAttr[data-l1key=isVisible]').is(':checked') ? 1 : 0;
        var eqLogicObjectId = $('#sel_object').val() || '';
        var billingDay = ($('#in_billing_day').val() || '').toString().trim();
        myelecClearFieldMessages();
        if (billingDay !== '') {
            if (!MYELEC_DAY_PATTERN.test(billingDay)) {
                myelecShowFieldMessage(MYELEC_MSG_NOT_INTEGER);
                $('#div_alert').showAlert({message: MYELEC_MSG_NOT_INTEGER, level: 'danger'});
                $('#in_billing_day').focus();
                return;
            }
            var dayNum = parseInt(billingDay, 10);
            if (dayNum < 1 || dayNum > 31) {
                myelecShowFieldMessage(MYELEC_MSG_OUT_OF_RANGE);
                $('#div_alert').showAlert({message: MYELEC_MSG_OUT_OF_RANGE, level: 'danger'});
                $('#in_billing_day').focus();
                return;
            }
            billingDay = String(dayNum);
        }
        var cmds = [];
        $('#table_cmd tbody tr.cmd').each(function() {
            var cmd = {};
            var id = $(this).find('.cmdAttr[data-l1key=id]').text().trim();
            if (id) cmd.id = id;
            cmd.name = $(this).find('.cmdAttr[data-l1key=name]').val();
            cmd.type = $(this).find('select[data-l1key=type]').val();
            cmd.subType = $(this).find('select[data-l1key=subType]').val();
            cmd.isVisible = $(this).find('.cmdAttr[data-l1key=isVisible]').is(':checked') ? 1 : 0;
            cmd.isHistorized = $(this).find('.cmdAttr[data-l1key=isHistorized]').is(':checked') ? 1 : 0;
            cmd.unite = $(this).find('.cmdAttr[data-l1key=unite]').val();
            cmd.configuration = {};
            var minVal = $(this).find('.cmdAttr[data-l2key=minValue]').val();
            var maxVal = $(this).find('.cmdAttr[data-l2key=maxValue]').val();
            if (minVal) cmd.configuration.minValue = minVal;
            if (maxVal) cmd.configuration.maxValue = maxVal;
            cmds.push(cmd);
        });
        var eqLogicData = {
            eqType_name: 'myelec',
            name: eqLogicName,
            isEnable: eqLogicEnabled,
            isVisible: eqLogicVisible,
            object_id: eqLogicObjectId,
            configuration: {
                billingDay: billingDay
            },
            cmd: cmds
        };
        if (eqLogicId) eqLogicData.id = eqLogicId;
        jeedom.eqLogic.save({
            type: 'myelec',
            eqLogics: [eqLogicData],
            success: function(data) {
                var successMessage;
                if (billingDay !== '') {
                    var cycleStartDate = myelecComputeBillingCycleStart(parseInt(billingDay, 10), new Date());
                    successMessage = 'Jour de facturation enregistre. Cycle en cours : du '
                        + myelecFormatPartsFr(cycleStartDate.getFullYear(), cycleStartDate.getMonth() + 1, cycleStartDate.getDate())
                        + " a aujourd'hui. Les commandes HP mois, HC mois, Conso mois total et Cout mois seront recalculees automatiquement.";
                } else {
                    successMessage = MYELEC_MSG_SAVED_FALLBACK;
                }
                try {
                    sessionStorage.setItem(MYELEC_SAVE_NOTICE_KEY, JSON.stringify({message: successMessage, level: 'success'}));
                } catch (e) {}
                window.location.reload();
            },
            error: function(error) {
                $('#div_alert').showAlert({message: error.message || error, level: 'danger'});
            }
        });
    });

    $(document).on('click', '.eqLogicAction[data-action="remove"]', function() {
        var eqLogicId = $('.eqLogicAttr[data-l1key=id]').value();
        if (!eqLogicId) return;
        if (confirm('Supprimer cet equipement ?')) {
            jeedom.eqLogic.remove({
                type: 'myelec',
                id: eqLogicId,
                success: function() {
                    window.location.reload();
                },
                error: function(error) {
                    $('#div_alert').showAlert({message: error.message || error, level: 'danger'});
                }
            });
        }
    });

    $(document).on('click', '.eqLogicAction[data-action="returnToThumbnailDisplay"]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('.eqLogic').hide();
        $('.eqLogicThumbnailDisplay').show();
    });

    $(document).on('click', '.eqLogicAction[data-action="gotoPluginConf"]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        window.location.href = 'index.php?v=d&p=plugin&id=myelec';
    });

    $(document).on('click', '.eqLogicDisplayCard', function() {
        var eqLogicId = $(this).data('eqlogic_id');
        if (!eqLogicId) return;
        loadEqLogic(eqLogicId);
    });
});

function loadEqLogic(eqLogicId) {
    jeedom.eqLogic.print({
        type: 'myelec',
        id: eqLogicId,
        status: 1,
        getCmdState: 1,
        error: function(error) {
            $('#div_alert').showAlert({message: error.message, level: 'danger'});
        },
        success: function(data) {
            $('.eqLogicThumbnailDisplay').hide();
            $('.eqLogic').show();
            $('.eqLogicDisplayCard').removeClass('active');
            $('.eqLogicDisplayCard[data-eqlogic_id="' + eqLogicId + '"]').addClass('active');
            document.getElementById('div_mainContainer').setJeeValues(data, '.eqLogicAttr');
            myelecPersistedBillingDay = ($('#in_billing_day').val() || '').toString().trim();
            myelecClearFieldMessages();
            myelecRefreshClearButton();
            myelecUpdateCyclePreview();
            if (typeof printEqLogic === 'function') printEqLogic(data);
            $('#table_cmd tbody').empty();
            for (var i in data.cmd) {
                if (data.cmd[i].type == 'info') {
                    data.cmd[i].htmlstate = '<span class="cmdTableState" data-cmd_id="' + data.cmd[i].id + '" title="' + data.cmd[i].state + '">' + String(data.cmd[i].state).substring(0, 50) + ' ' + (data.cmd[i].unite || '') + '</span>';
                } else {
                    data.cmd[i].htmlstate = '';
                }
                if (typeof addCmdToTable === 'function') addCmdToTable(data.cmd[i]);
            }
        }
    });
}

function printEqLogic(_eqLogic) {
    return _eqLogic;
}

function saveEqLogic(_eqLogic) {
    return _eqLogic;
}

function removeEqLogic(_eqLogic) {
    return _eqLogic;
}

function addCmdToTable(_cmd) {
    if (!isset(_cmd)) { var _cmd = { configuration: {} } }
    if (!isset(_cmd.configuration)) { _cmd.configuration = {} }
    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">'
    tr += '<td class="hidden-xs"><span class="cmdAttr" data-l1key="id"></span></td>'
    tr += '<td><div class="input-group">'
    tr += '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="{{Nom de la commande}}">'
    tr += '<span class="input-group-btn"><a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon"><i class="fas fa-icons"></i></a></span>'
    tr += '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>'
    tr += '</div><select class="cmdAttr form-control input-sm" data-l1key="value" style="display:none;margin-top:5px;">'
    tr += '<option value="">Aucune</option></select></td>'
    tr += '<td><span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>'
    tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span></td>'
    tr += '<td><label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>Afficher</label> '
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>Historiser</label> '
    tr += '<div style="margin-top:7px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="Min" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="Max" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="Unite" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '</div></td>'
    tr += '<td><span class="cmdAttr" data-l1key="htmlstate"></span></td>'
    tr += '<td>'
    if (is_numeric(_cmd.id)) {
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> '
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> Tester</a>'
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