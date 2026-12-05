/**
 * Formulario "Modificar programación" (Avance 05): turno, vehículo y personal con motivo obligatorio.
 */
(function (window, $) {
    'use strict';

    function esc(value) { return $('<div>').text(value == null ? '' : value).html(); }

    window.initScheduleModify = function () {
        var $root = $('.schedule-modify');
        if (!$root.length) return;

        var boot = JSON.parse($root.attr('data-bootstrap') || '{}');
        var $vehicle = $('#modify_vehicle_id');
        var $alert = $('#modifyAvailabilityAlert');

        function capacityHelpers() {
            var capacity = parseInt($vehicle.find(':selected').data('capacity'), 10) || 0;
            return Math.max(0, capacity - 1);
        }

        var driverPicker = RsuEmployeePicker.mount($('#modifyDriverPicker'), {
            url: boot.searchUrl, role: 'conductor', multiple: false,
            selected: boot.driver ? [boot.driver] : [],
            exclude: function () { return helperPicker ? helperPicker.getSelected().map(function (e) { return e.id; }) : []; },
            onChange: sync
        });
        var helperPicker = RsuEmployeePicker.mount($('#modifyHelpersPicker'), {
            url: boot.searchUrl, role: 'helper', multiple: true, max: capacityHelpers(),
            selected: boot.helpers || [],
            onChange: sync
        });

        function sync() {
            $('#modify_driver_employee_id').val((driverPicker.getSelected()[0] || {}).id || '');
            var $holder = $('#modifyHelperInputs').empty();
            helperPicker.getSelected().forEach(function (employee) {
                $holder.append($('<input type="hidden" name="helper_ids[]">').val(employee.id));
            });
            $('#modifyHelperCounter').text(helperPicker.getSelected().length + ' / ' + capacityHelpers());
        }

        $vehicle.on('change', function () {
            helperPicker.setMax(capacityHelpers());
            sync();
        });

        // Mostrar inconsistencias devueltas por el servidor (vacaciones, contrato, cruces).
        $(document).off('ajaxError.scheduleModify').on('ajaxError.scheduleModify', function (event, xhr) {
            var response = xhr.responseJSON || {};
            var availability = response.availability;
            if (!availability || !$root.length || !$.contains(document, $root[0])) return;
            var html = '<div class="alert alert-danger mb-0"><strong>' + esc(response.message || 'Hay inconsistencias.') + '</strong><ul class="mb-0 mt-2">';
            (availability.errors || []).forEach(function (error) {
                html += '<li>' + (error.employee_name ? '<strong>' + esc(error.employee_name) + ':</strong> ' : '') + esc(error.message) + '</li>';
            });
            html += '</ul>';
            (availability.suggestions || []).forEach(function (suggestion) {
                html += '<div class="small text-muted mt-1"><i class="bi bi-lightbulb"></i> ' + esc(suggestion.message) + '</div>';
            });
            html += '</div>';
            $alert.removeClass('d-none').html(html);
        });

        $root.closest('form').on('submit', function () { $alert.addClass('d-none').empty(); });

        sync();
    };
})(window, jQuery);
