(function (window, $) {
    'use strict';

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    function selectedWeekdays(form) {
        return form.find('input[name="weekdays[]"]:checked').map(function () {
            return parseInt($(this).val(), 10);
        }).get();
    }

    function availabilityMessage(form) {
        return selectedWeekdays(form).length
            ? '✓ Disponible para los días seleccionados'
            : 'Seleccione al menos un día de trabajo';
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
                '</div>' +
            '</div>'
        );

        $card.find('.staff-group-worker-name').text(employee.full_name);
        $card.find('.staff-group-worker-meta').text('DNI: ' + employee.dni);
        $card.find('.staff-group-worker-role').text(employee.role);
        $card.find('.staff-group-worker-availability').text(availabilityText);

        $card.find('.staff-group-worker-remove').on('click', onRemove);

        return $card;
    }

    function renderSearchResult(employee, onPick) {
        var $item = $(
            '<button type="button" class="staff-group-search-item">' +
                '<span class="staff-group-search-name"></span>' +
                '<span class="staff-group-search-meta"></span>' +
            '</button>'
        );
        $item.find('.staff-group-search-name').text(employee.full_name);
        $item.find('.staff-group-search-meta').text('DNI ' + employee.dni + ' · ' + employee.role);
        $item.on('click', function () {
            onPick(employee);
        });
        return $item;
    }

    function bindEmployeeSearch(config) {
        var $input = config.$input;
        var $results = config.$results;
        var $selected = config.$selected;
        var $hidden = config.$hidden;
        var form = config.form;
        var role = config.role;
        var searchUrl = config.searchUrl;
        var excludeIds = config.excludeIds || function () { return []; };
        var onSelect = config.onSelect;
        var onClear = config.onClear;
        var debounceTimer = null;

        function clearSelection() {
            $hidden.val('');
            $selected.empty().addClass('d-none');
            $input.prop('disabled', false).val('').show();
            if (onClear) onClear();
        }

        function pickEmployee(employee) {
            $input.val('').hide();
            $results.empty().addClass('d-none');
            $selected.removeClass('d-none').empty().append(
                renderSelectedCard(employee, availabilityMessage(form), clearSelection)
            );
            $hidden.val(employee.id);
            if (onSelect) onSelect(employee);
        }

        function runSearch() {
            var term = ($input.val() || '').trim();
            if (term.length < 2) {
                $results.empty().addClass('d-none');
                return;
            }

            $.get(searchUrl, {
                q: term,
                role: role,
                exclude: excludeIds().join(',')
            }).done(function (response) {
                var items = response.data || [];
                $results.empty();
                if (!items.length) {
                    $results.append('<div class="staff-group-search-empty">No se encontraron resultados.</div>');
                } else {
                    items.forEach(function (employee) {
                        $results.append(renderSearchResult(employee, pickEmployee));
                    });
                }
                $results.removeClass('d-none');
            });
        }

        $input.on('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(runSearch, 280);
        });

        $input.on('focus', function () {
            if (($input.val() || '').trim().length >= 2) {
                runSearch();
            }
        });

        $(document).on('click.staffGroupSearch', function (event) {
            if ($(event.target).closest($input.parent()).length === 0) {
                $results.addClass('d-none');
            }
        });

        return {
            pick: pickEmployee,
            clear: clearSelection,
            refreshAvailability: function () {
                $selected.find('.staff-group-worker-availability').text(availabilityMessage(form));
            }
        };
    }

    function updateVehicleCapacity(form) {
        var $select = form.find('#staff_group_vehicle_id');
        var $hint = form.find('#staffGroupVehicleCapacityHint');
        var $option = $select.find('option:selected');
        var capacity = parseInt($option.data('capacity') || 0, 10);
        var maxHelpers = Math.max(0, capacity - 1);

        if (!$select.val()) {
            $hint.text('Seleccione un vehículo para ver la capacidad de personal.');
            return maxHelpers;
        }

        $hint.html(
            '<i class="bi bi-info-circle"></i> Capacidad: <strong>' + capacity + ' personas</strong> ' +
            '(1 conductor + ' + maxHelpers + ' ayudante' + (maxHelpers === 1 ? '' : 's') + ' obligatorios)'
        );

        return maxHelpers;
    }

    function rebuildHelperSlots(form, bootstrap, state) {
        var maxHelpers = updateVehicleCapacity(form);
        var $container = form.find('#staffGroupHelperSlots');
        $container.empty();

        if (maxHelpers === 0) {
            $container.append('<p class="text-muted small mb-0">Este vehículo no admite ayudantes adicionales.</p>');
            state.helperControllers = [];
            return;
        }

        state.helperControllers = [];

        for (var index = 0; index < maxHelpers; index += 1) {
            (function (slotIndex) {
                var slotId = 'helper_slot_' + slotIndex;
                var $slot = $(
                    '<div class="col-md-6 staff-group-helper-slot">' +
                        '<label class="form-label fw-semibold">Ayudante ' + (slotIndex + 1) + ' *</label>' +
                        '<div class="staff-group-search-wrap">' +
                            '<input type="text" class="form-control staff-group-helper-search" autocomplete="off" placeholder="Buscar ayudante...">' +
                            '<div class="staff-group-search-results d-none"></div>' +
                        '</div>' +
                        '<input type="hidden" name="helper_ids[]" value="">' +
                        '<div class="staff-group-worker-selected d-none"></div>' +
                    '</div>'
                );

                $container.append($slot);

                var controller = bindEmployeeSearch({
                    $input: $slot.find('.staff-group-helper-search'),
                    $results: $slot.find('.staff-group-search-results'),
                    $selected: $slot.find('.staff-group-worker-selected'),
                    $hidden: $slot.find('input[name="helper_ids[]"]'),
                    form: form,
                    role: 'helper',
                    searchUrl: bootstrap.searchUrl,
                    excludeIds: function () {
                        var ids = [];
                        var driverId = parseInt(form.find('#driver_employee_id').val() || 0, 10);
                        if (driverId) ids.push(driverId);
                        state.helperControllers.forEach(function (ctrl, idx) {
                            if (idx === slotIndex) return;
                            var val = parseInt(ctrl.hiddenVal(), 10);
                            if (val) ids.push(val);
                        });
                        return ids;
                    },
                    onSelect: function () {
                        state.helperControllers.forEach(function (ctrl) {
                            ctrl.refreshAvailability();
                        });
                    },
                    onClear: function () {
                        state.helperControllers.forEach(function (ctrl) {
                            ctrl.refreshAvailability();
                        });
                    }
                });

                controller.hiddenVal = function () {
                    return $slot.find('input[name="helper_ids[]"]').val();
                };
                controller.refreshAvailability = function () {
                    $slot.find('.staff-group-worker-availability').text(availabilityMessage(form));
                };

                var preset = (bootstrap.selectedHelpers || [])[slotIndex];
                if (preset) {
                    controller.pick(preset);
                }

                state.helperControllers.push(controller);
            })(index);
        }
    }

    window.initStaffGroupForm = function () {
        var form = $('#formModal .frmStaffGroup');
        if (!form.length) return;

        var bootstrap = form.data('bootstrap') || {};
        if (typeof bootstrap === 'string') {
            try {
                bootstrap = JSON.parse(bootstrap);
            } catch (error) {
                bootstrap = {};
            }
        }

        form.off('.staffGroupForm');
        $(document).off('click.staffGroupSearch');

        var state = { helperControllers: [], driverController: null };

        var driverController = bindEmployeeSearch({
            $input: form.find('#staffGroupDriverSearch'),
            $results: form.find('#staffGroupDriverResults'),
            $selected: form.find('#staffGroupDriverSelected'),
            $hidden: form.find('#driver_employee_id'),
            form: form,
            role: 'conductor',
            searchUrl: bootstrap.searchUrl,
            excludeIds: function () {
                var ids = [];
                state.helperControllers.forEach(function (ctrl) {
                    var val = parseInt(ctrl.hiddenVal(), 10);
                    if (val) ids.push(val);
                });
                return ids;
            },
            onSelect: function () {
                rebuildHelperSlots(form, bootstrap, state);
            },
            onClear: function () {
                rebuildHelperSlots(form, bootstrap, state);
            }
        });

        state.driverController = driverController;

        if (bootstrap.selectedDriver) {
            driverController.pick(bootstrap.selectedDriver);
        }

        form.on('change.staffGroupForm', '#staff_group_vehicle_id', function () {
            rebuildHelperSlots(form, bootstrap, state);
        });

        form.on('change.staffGroupForm', 'input[name="weekdays[]"]', function () {
            driverController.refreshAvailability();
            state.helperControllers.forEach(function (ctrl) {
                ctrl.refreshAvailability();
            });
        });

        rebuildHelperSlots(form, bootstrap, state);
        updateVehicleCapacity(form);

        form.on('submit.staffGroupForm', function (event) {
            if (!form.find('#driver_employee_id').val()) {
                event.preventDefault();
                event.stopPropagation();
                Swal.fire({ icon: 'warning', title: 'Conductor requerido', text: 'Seleccione un conductor para el grupo.' });
                return;
            }

            if (!selectedWeekdays(form).length) {
                event.preventDefault();
                event.stopPropagation();
                Swal.fire({ icon: 'warning', title: 'Días requeridos', text: 'Seleccione al menos un día de trabajo.' });
                return;
            }

            var requiredHelpers = updateVehicleCapacity(form);
            var rawHelpers = form.find('input[name="helper_ids[]"]').map(function () {
                return parseInt($(this).val() || 0, 10);
            }).get().filter(function (id) { return id > 0; });

            var uniqueHelpers = [];
            var hasDuplicate = false;
            rawHelpers.forEach(function (id) {
                if (uniqueHelpers.indexOf(id) !== -1) {
                    hasDuplicate = true;
                } else {
                    uniqueHelpers.push(id);
                }
            });

            var driverId = parseInt(form.find('#driver_employee_id').val() || 0, 10);
            if (driverId && uniqueHelpers.indexOf(driverId) !== -1) {
                event.preventDefault();
                event.stopPropagation();
                Swal.fire({ icon: 'warning', title: 'Personal repetido', text: 'El conductor no puede repetirse como ayudante.' });
                return;
            }

            if (hasDuplicate) {
                event.preventDefault();
                event.stopPropagation();
                Swal.fire({ icon: 'warning', title: 'Personal repetido', text: 'No se puede asignar a la misma persona repetida dentro del grupo.' });
                return;
            }

            if (uniqueHelpers.length < requiredHelpers) {
                event.preventDefault();
                event.stopPropagation();
                var missing = requiredHelpers - uniqueHelpers.length;
                var msg = missing === 1
                    ? 'Falta asignar 1 ayudante para completar la capacidad del vehículo.'
                    : 'Faltan asignar ' + missing + ' ayudantes para completar la capacidad del vehículo.';
                Swal.fire({ icon: 'warning', title: 'Ayudantes requeridos', text: msg });
            }
        });
    };
})(window, jQuery);
