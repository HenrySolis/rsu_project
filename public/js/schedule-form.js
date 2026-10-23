(function (window, $) {
    'use strict';

    function parseBootstrap(raw) {
        if (!raw) return {};
        if (typeof raw === 'object') return raw;
        try { return JSON.parse(raw); } catch (e) { return {}; }
    }

    function renderSelectedCard(employee, availabilityText, onRemove) {
        var $card = $(
            '<div class="staff-group-worker-card">' +
            '<button type="button" class="staff-group-worker-remove" title="Quitar">&times;</button>' +
            '<div class="staff-group-worker-check"><i class="bi bi-check-lg"></i></div>' +
            '<div class="staff-group-worker-body">' +
            '<div class="staff-group-worker-name"></div>' +
            '<div class="staff-group-worker-meta"></div>' +
            '<div class="staff-group-worker-role"></div>' +
            '<div class="staff-group-worker-availability"></div>' +
            '</div></div>'
        );
        $card.find('.staff-group-worker-name').text(employee.full_name);
        $card.find('.staff-group-worker-meta').text('DNI: ' + employee.dni);
        $card.find('.staff-group-worker-role').text(employee.role);
        $card.find('.staff-group-worker-availability').text(availabilityText || '');
        $card.find('.staff-group-worker-remove').on('click', onRemove);
        return $card;
    }

    function bindEmployeeSearch(config) {
        var debounceTimer = null;
        function clearSelection() {
            config.$hidden.val('');
            config.$selected.empty().addClass('d-none');
            config.$input.prop('disabled', false).val('').show();
            if (config.onClear) config.onClear();
        }
        function pickEmployee(employee) {
            config.$input.val('').hide();
            config.$results.empty().addClass('d-none');
            config.$selected.removeClass('d-none').empty().append(
                renderSelectedCard(employee, '', clearSelection)
            );
            config.$hidden.val(employee.id);
            if (config.onSelect) config.onSelect(employee);
        }
        function runSearch() {
            var term = (config.$input.val() || '').trim();
            if (term.length < 2) {
                config.$results.empty().addClass('d-none');
                return;
            }
            $.get(config.searchUrl, {
                q: term,
                role: config.role,
                exclude: (config.excludeIds() || []).join(',')
            }).done(function (response) {
                config.$results.empty();
                (response.data || []).forEach(function (employee) {
                    var $item = $('<button type="button" class="staff-group-search-item"><span class="staff-group-search-name"></span><span class="staff-group-search-meta"></span></button>');
                    $item.find('.staff-group-search-name').text(employee.full_name);
                    $item.find('.staff-group-search-meta').text('DNI ' + employee.dni + ' · ' + employee.role);
                    $item.on('click', function () { pickEmployee(employee); });
                    config.$results.append($item);
                });
                if (!(response.data || []).length) {
                    config.$results.append('<div class="staff-group-search-empty">No se encontraron resultados.</div>');
                }
                config.$results.removeClass('d-none');
            });
        }
        config.$input.on('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(runSearch, 260);
        });
        return { pick: pickEmployee, clear: clearSelection, hiddenVal: function () { return config.$hidden.val(); } };
    }

    window.initScheduleForm = function () {
        var form = $('#formModal .frmSchedule');
        var root = $('#formModal .schedule-form');
        if (!form.length || !root.length) return;

        var bootstrap = parseBootstrap(root.attr('data-bootstrap'));
        var validatedOk = false;
        var vehicleCapacity = 0;
        var state = { driver: null, helpers: [] };

        function invalidateValidation(message) {
            validatedOk = false;
            $('#btnSaveSchedule').prop('disabled', true);
            if (message) {
                showValidationAlert('info', '<i class="bi bi-info-circle"></i> ' + message);
            }
        }

        function showValidationAlert(type, html) {
            var classes = {
                success: 'alert-success',
                danger: 'alert-danger',
                info: 'alert-info'
            };
            $('#scheduleValidationAlert')
                .removeClass('d-none alert-success alert-danger alert-info')
                .addClass('alert ' + (classes[type] || 'alert-info'))
                .html(html);
        }

        function collectFormPayload() {
            form.find('input[name="helper_ids[]"]').each(function () {
                var $input = $(this);
                $input.prop('disabled', !$input.val());
            });

            var payload = new FormData(form[0]);

            form.find('input[name="helper_ids[]"]').prop('disabled', false);

            if (bootstrap.scheduleId) {
                payload.append('schedule_id', bootstrap.scheduleId);
            }
            return payload;
        }

        function setGroupPreview(group) {
            if (!group) {
                $('#scheduleGroupPreview').addClass('d-none');
                return;
            }
            $('#scheduleGroupPreview').removeClass('d-none');
            $('#scheduleGroupPreview [data-field="name"]').text(group.name || '—');
            $('#scheduleGroupPreview [data-field="zone"]').text(group.zone || '—');
            var shiftLabel = group.shift || '—';
            if (group.shift_start && group.shift_end) {
                shiftLabel += ' (' + String(group.shift_start).substring(0, 8) + ' - ' + String(group.shift_end).substring(0, 8) + ')';
            }
            $('#scheduleGroupPreview [data-field="shift"]').text(shiftLabel);
            $('#scheduleGroupPreview [data-field="vehicle"]').text(group.vehicle || '—');
        }

        function renderGroupTag(group) {
            var $tag = $('<span class="badge bg-primary fs-6 p-2"><span></span> <button type="button" class="btn-close btn-close-white btn-sm ms-2" aria-label="Quitar"></button></span>');
            $tag.find('span').first().text(group.name);
            $tag.find('.btn-close').on('click', function () {
                $('#staff_group_id').val('');
                $('#staffGroupSelectedTag').empty();
                setGroupPreview(null);
                invalidateValidation('Seleccione un grupo de personal.');
            });
            $('#staffGroupSelectedTag').html($tag);
        }

        function rebuildHelperSlots(maxHelpers, presetHelpers) {
            var $container = $('#scheduleHelperSlots');
            $container.empty();
            state.helpers = [];
            for (var i = 0; i < maxHelpers; i += 1) {
                (function (index) {
                    var $slot = $(
                        '<div class="col-md-6"><label class="form-label">Ayudante ' + (index + 1) + (index === 0 ? ' *' : '') + '</label>' +
                        '<div class="staff-group-search-wrap"><input type="text" class="form-control schedule-helper-search" placeholder="Buscar ayudante..." autocomplete="off">' +
                        '<div class="staff-group-search-results d-none"></div></div>' +
                        '<input type="hidden" name="helper_ids[]" value="">' +
                        '<div class="staff-group-worker-selected d-none mt-2"></div></div>'
                    );
                    $container.append($slot);
                    var controller = bindEmployeeSearch({
                        $input: $slot.find('.schedule-helper-search'),
                        $results: $slot.find('.staff-group-search-results'),
                        $selected: $slot.find('.staff-group-worker-selected'),
                        $hidden: $slot.find('input[name="helper_ids[]"]'),
                        role: 'helper',
                        searchUrl: bootstrap.employeeSearchUrl,
                        excludeIds: function () {
                            var ids = [];
                            var driverId = parseInt($('#driver_employee_id').val() || '0', 10);
                            if (driverId) ids.push(driverId);
                            state.helpers.forEach(function (ctrl, idx) {
                                if (idx === index) return;
                                var val = parseInt(ctrl.hiddenVal(), 10);
                                if (val) ids.push(val);
                            });
                            return ids;
                        },
                        onSelect: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); },
                        onClear: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); }
                    });
                    state.helpers.push(controller);
                    if (presetHelpers && presetHelpers[index]) {
                        controller.pick(presetHelpers[index]);
                    }
                })(i);
            }
        }

        function applyStaffGroup(group) {
            $('#staff_group_id').val(group.id);
            $('#schedule_shift_id').val(group.shift_id);
            $('#schedule_zone_id').val(group.zone_id);
            $('#schedule_vehicle_id').val(group.vehicle_id);
            vehicleCapacity = parseInt(group.vehicle_capacity || 0, 10);
            renderGroupTag(group);
            setGroupPreview(group);

            if (state.driver) state.driver.clear();
            state.driver = bindEmployeeSearch({
                $input: $('#scheduleDriverSearch'),
                $results: $('#scheduleDriverResults'),
                $selected: $('#scheduleDriverSelected'),
                $hidden: $('#driver_employee_id'),
                role: 'conductor',
                searchUrl: bootstrap.employeeSearchUrl,
                excludeIds: function () {
                    return state.helpers.map(function (c) { return parseInt(c.hiddenVal(), 10); }).filter(Boolean);
                },
                onSelect: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); },
                onClear: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); }
            });
            if (group.driver) state.driver.pick(group.driver);

            rebuildHelperSlots(Math.max(0, vehicleCapacity - 1), group.helpers || []);

            $('.schedule-weekday').each(function () {
                var day = parseInt($(this).val(), 10);
                $(this).prop('checked', (group.weekdays || []).map(Number).indexOf(day) !== -1);
            });

            invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.');
        }

        $('#staff_group_search').on('input', function () {
            var term = ($(this).val() || '').trim();
            var $results = $('#staffGroupPickerResults');
            if (term.length < 1) {
                $results.addClass('d-none').empty();
                return;
            }
            $.get(bootstrap.groupSearchUrl, { q: term }).done(function (response) {
                $results.empty();
                (response.data || []).forEach(function (group) {
                    var $item = $('<button type="button" class="staff-group-search-item"><span class="staff-group-search-name"></span><span class="staff-group-search-meta"></span></button>');
                    $item.find('.staff-group-search-name').text(group.name);
                    $item.find('.staff-group-search-meta').text((group.zone || '') + ' · ' + (group.shift || ''));
                    $item.on('click', function () {
                        $results.addClass('d-none').empty();
                        $('#staff_group_search').val('');
                        $.get(bootstrap.groupTemplateUrl + '/' + group.id + '/template').done(function (payload) {
                            applyStaffGroup(payload.group);
                        });
                    });
                    $results.append($item);
                });
                $results.removeClass('d-none');
            });
        });

        state.driver = bindEmployeeSearch({
            $input: $('#scheduleDriverSearch'),
            $results: $('#scheduleDriverResults'),
            $selected: $('#scheduleDriverSelected'),
            $hidden: $('#driver_employee_id'),
            role: 'conductor',
            searchUrl: bootstrap.employeeSearchUrl,
            excludeIds: function () {
                return state.helpers.map(function (c) { return parseInt(c.hiddenVal(), 10); }).filter(Boolean);
            },
            onSelect: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); },
            onClear: function () { invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.'); }
        });

        if (bootstrap.selectedDriver) {
            state.driver.pick(bootstrap.selectedDriver);
        }
        if (bootstrap.selectedGroup) {
            renderGroupTag(bootstrap.selectedGroup);
            if (bootstrap.groupPreview) {
                setGroupPreview({
                    name: bootstrap.groupPreview.name,
                    zone: bootstrap.groupPreview.zone,
                    shift: bootstrap.groupPreview.shift,
                    vehicle: bootstrap.groupPreview.vehicle
                });
            }
            rebuildHelperSlots(Math.max(0, (bootstrap.selectedHelpers || []).length + 1), bootstrap.selectedHelpers || []);
        } else {
            rebuildHelperSlots(2, []);
        }

        form.on('input change', 'input, select, textarea', function () {
            if ($(this).attr('id') === 'staff_group_search') return;
            invalidateValidation('Los datos han cambiado. Valide la disponibilidad nuevamente.');
        });

        $('#btnValidateAvailability').on('click', function () {
            if (!$('#staff_group_id').val()) {
                showValidationAlert('info', '<i class="bi bi-info-circle"></i> Seleccione un grupo de personal antes de validar.');
                return;
            }
            if (!$('#driver_employee_id').val()) {
                showValidationAlert('info', '<i class="bi bi-info-circle"></i> Seleccione el conductor antes de validar.');
                return;
            }
            if (!$('input[name="weekdays[]"]:checked').length) {
                showValidationAlert('info', '<i class="bi bi-info-circle"></i> Seleccione al menos un día de trabajo.');
                return;
            }

            var button = $(this);
            button.prop('disabled', true);
            $.ajax({
                url: bootstrap.validateUrl,
                type: 'POST',
                data: collectFormPayload(),
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function (response) {
                if (response.ok) {
                    validatedOk = true;
                    $('#btnSaveSchedule').prop('disabled', false);
                    showValidationAlert('success', '<i class="bi bi-check-circle"></i> ' + response.message);
                } else {
                    validatedOk = false;
                    $('#btnSaveSchedule').prop('disabled', true);
                    var html = '<strong><i class="bi bi-exclamation-triangle"></i> ' + (response.message || 'Hay errores que corregir') + '</strong><ul class="mb-0 mt-2">';
                    (response.errors || []).forEach(function (error) {
                        var label = error.employee_name ? error.employee_name + ': ' : '';
                        html += '<li>' + label + error.message + '</li>';
                    });
                    html += '</ul>';
                    if ((response.suggestions || []).length) {
                        html += '<div class="mt-2"><strong>Sugerencias:</strong><ul class="mb-0">';
                        response.suggestions.forEach(function (item) {
                            html += '<li>' + item.message + '</li>';
                        });
                        html += '</ul></div>';
                    }
                    showValidationAlert('danger', html);
                }
            }).fail(function (error) {
                validatedOk = false;
                $('#btnSaveSchedule').prop('disabled', true);
                var response = error.responseJSON || {};
                var message = window.rsuValidationMessage
                    ? window.rsuValidationMessage(response)
                    : (response.message || 'No se pudo validar la disponibilidad.');
                showValidationAlert('danger', message.replace(/\n/g, '<br>'));
            }).always(function () {
                button.prop('disabled', false);
            });
        });

        form.on('submit', function (event) {
            if (!validatedOk) {
                event.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Validación requerida', text: 'Debe validar la disponibilidad antes de guardar.' });
            }
        });
    };
})(window, jQuery);
