(function (window, $) {
    function parseBootstrap(raw) {
        try { return JSON.parse(raw); } catch (e) { return {}; }
    }

    function shiftOptions(shifts, selected) {
        return shifts.map(function (s) {
            var label = s.name + ' (' + String(s.start_time).substring(0, 8) + ' - ' + String(s.end_time).substring(0, 8) + ')';
            return '<option value="' + s.id + '"' + (String(selected) === String(s.id) ? ' selected' : '') + '>' + label + '</option>';
        }).join('');
    }

    function employeeOptions(employees) {
        return employees.map(function (e) {
            return '<option value="' + e.id + '">' + e.names + ' ' + e.last_names + '</option>';
        }).join('');
    }

    function vehicleOptions(vehicles) {
        return vehicles.map(function (v) {
            return '<option value="' + v.id + '">' + v.code + ' - ' + v.name + '</option>';
        }).join('');
    }

    function renderDynamicFields(type, bootstrap) {
        var html = '';
        if (type === 'Turno') {
            html = '<label class="form-label">Turno a Reemplazar *</label><select name="replace_shift_id" class="form-select mb-2" required>' +
                shiftOptions(bootstrap.shifts) + '</select>' +
                '<label class="form-label">Nuevo Turno *</label><select name="new_shift_id" class="form-select" required>' +
                shiftOptions(bootstrap.shifts) + '</select>';
        } else if (type === 'Conductor' || type === 'Ocupante') {
            html = '<label class="form-label">Personal a Reemplazar *</label><select name="replace_employee_id" class="form-select mb-2" required>' +
                employeeOptions(bootstrap.employees) + '</select>' +
                '<label class="form-label">Nuevo Personal *</label><select name="new_employee_id" class="form-select" required>' +
                employeeOptions(bootstrap.employees) + '</select>';
        } else if (type === 'Vehículo') {
            html = '<label class="form-label">Vehículo a Reemplazar *</label><select name="replace_vehicle_id" class="form-select mb-2" required>' +
                vehicleOptions(bootstrap.vehicles) + '</select>' +
                '<label class="form-label">Nuevo Vehículo *</label><select name="new_vehicle_id" class="form-select" required>' +
                vehicleOptions(bootstrap.vehicles) + '</select>';
        }
        $('#bulkDynamicFields').html(html);
    }

    function refreshFullDescription() {
        var reasonText = $('#bulkReason option:selected').text() || '';
        var detail = ($('#bulkReasonDetail').val() || '').trim();
        var full = reasonText;
        if (detail) full += ' - ' + detail;
        $('#bulkFullDescription').val(full.trim());
    }

    window.initBulkChangeForm = function () {
        var root = $('.bulk-change-form');
        var bootstrap = parseBootstrap(root.attr('data-bootstrap'));
        renderDynamicFields($('#bulkChangeType').val(), bootstrap);
        refreshFullDescription();

        $('#bulkChangeType').off('change.bulk').on('change.bulk', function () {
            renderDynamicFields($(this).val(), bootstrap);
        });
        $('#bulkReason, #bulkReasonDetail').off('input.bulk change.bulk').on('input.bulk change.bulk', refreshFullDescription);

        $('#btnBulkPreview').off('click.bulk').on('click.bulk', function () {
            refreshFullDescription();
            var form = document.getElementById('frmBulkChange');
            var html = '<div class="alert alert-warning"><strong>Advertencia del Sistema</strong><br>Esta operación modificará múltiples programaciones existentes. La acción es irreversible y requiere confirmación expresa.</div>' +
                '<p><strong>Tipo:</strong> ' + $('#bulkChangeType').val() + '</p>' +
                '<p><strong>Periodo:</strong> ' + $('input[name=start_date]').val() + ' al ' + $('input[name=end_date]').val() + '</p>' +
                '<p><strong>Descripción:</strong> ' + $('#bulkFullDescription').val() + '</p>';
            $('#confirmBody').html(html);
            $('#confirmModal').modal('show');
        });

        $('#btnConfirmSave').off('click.bulk').on('click.bulk', function () {
            var form = document.getElementById('frmBulkChange');
            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false
            }).done(function (response) {
                $('#confirmModal').modal('hide');
                $('#formModal').modal('hide');
                if (window.changesTable) window.changesTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function (error) {
                var msg = window.rsuValidationMessage ? window.rsuValidationMessage(error.responseJSON) : 'No se pudo aplicar el cambio.';
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            });
        });
    };
})(window, jQuery);
