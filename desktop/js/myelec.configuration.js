function myelec_postSaveConfiguration() {
    $.ajax({
        type: "POST",
        url: "plugins/myelec/core/ajax/myelec.ajax.php",
        data: { action: "saveConfig", config: $('#pluginConfiguration').getValues('.configKey')[0] },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                $('#div_alert').showAlert({ message: data.result, level: 'danger' });
                return;
            }
            window.location.reload();
        }
    });
}
