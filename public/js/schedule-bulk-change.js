(function (window, $) {
    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function parseBootstrap(raw) {
        try { return JSON.parse(raw); } catch (e) { return {}; }
    }

    function shiftLabel(s) {
        return s.name + ' (' + String(s.start_time).substring(0, 5) + ' - ' + String(s.end_time).substring(0, 5) + ')';
    }

    function employeeLabel(e) {
        var full = $.trim((e.names || '') + ' ' + (e.last_names || ''));
        var meta = [];
        if (e.dni) meta.push('DNI ' + e.dni);
        if (e.role) meta.push(e.role);
        return meta.length ? full + ' (' + meta.join(' · ') + ')' : full;
    }

    function vehicleLabel(v) {
        var cap = v.occupant_capacity != null ? ' (Cap. ' + v.occupant_capacity + ')' : '';
        return v.code + ' - ' + v.name + cap;
    }

    function shiftOptions(shifts, selected, excludeId) {
        return (shifts || [])
            .filter(function (s) { return !excludeId || String(s.id) !== String(excludeId); })
            .map(function (s) {
                return '<option value="' + s.id + '"' + (String(selected) === String(s.id) ? ' selected' : '') + '>' + esc(shiftLabel(s)) + '</option>';
            }).join('');
    }

    function employeeOptions(employees, selected, emptyText) {
        if (!employees || !employees.length) {
            return '<option value="">' + esc(emptyText || 'Sin personal disponible') + '</option>';
        }
        return employees.map(function (e) {
            return '<option value="' + e.id + '"' + (String(selected) === String(e.id) ? ' selected' : '') + '>' + esc(employeeLabel(e)) + '</option>';
        }).join('');
    }

    function vehicleOptions(vehicles, selected, excludeId) {
        var list = (vehicles || []).filter(function (v) {
            return !excludeId || String(v.id) !== String(excludeId);
        });
        if (!list.length) {
            return '<option value="">Sin vehículos disponibles</option>';
        }
        return list.map(function (v) {
            return '<option value="' + v.id + '"' + (String(selected) === String(v.id) ? ' selected' : '') + '>' + esc(vehicleLabel(v)) + '</option>';
        }).join('');
    }

    function renderLockedOriginField(label, inputName, items, formatFn, emptyLabel) {
        var list = items || [];
        if (list.length === 1) {
            var item = list[0];
            return '<label class="form-label">' + esc(label) + '</label>' +
                '<input type="text" class="form-control bg-light mb-2" value="' + esc(formatFn(item)) + '" readonly disabled>' +
                '<input type="hidden" name="' + esc(inputName) + '" value="' + item.id + '">';
        }

        if (list.length > 1) {
            return '<label class="form-label">' + esc(label) + '</label>' +
                '<select name="' + esc(inputName) + '" class="form-select mb-2 bulk-origin-select" required>' +
                list.map(function (item) {
                    return '<option value="' + item.id + '">' + esc(formatFn(item)) + '</option>';
                }).join('') +
                '</select>' +
                '<small class="text-muted d-block mb-2">Precargado desde las programaciones coincidentes.</small>';
        }

        return '<label class="form-label">' + esc(label) + '</label>' +
            '<input type="text" class="form-control bg-light mb-2 text-muted" value="' + esc(emptyLabel) + '" readonly disabled>' +
            '<input type="hidden" name="' + esc(inputName) + '" value="">';
    }

    function initZoneTagPicker(bootstrap, onChange) {
        var selectedZones = [];
        var $tags = $('#bulkZoneTags');
        var $search = $('#bulkZoneSearch');
        var $results = $('#bulkZoneResults');
        var $hidden = $('#bulkZoneHiddenInputs');

        function renderTags() {
            $tags.empty().toggleClass('mb-2', selectedZones.length > 0);
            $hidden.empty();

            selectedZones.forEach(function (zone) {
                var $tag = $(
                    '<span class="badge bg-primary d-inline-flex align-items-center gap-2 py-2 px-2 fs-6 fw-normal">' +
                    '<span></span>' +
                    '<button type="button" class="btn-close btn-close-white btn-sm" aria-label="Quitar zona"></button>' +
                    '</span>'
                );
                $tag.find('span').text(zone.name);
                $tag.find('button').on('click', function () {
                    selectedZones = selectedZones.filter(function (z) { return String(z.id) !== String(zone.id); });
                    renderTags();
                    renderResults();
                    if (onChange) onChange();
                });
                $tags.append($tag);
                $hidden.append('<input type="hidden" name="zone_ids[]" value="' + zone.id + '">');
            });
        }

        function renderResults() {
            var term = ($search.val() || '').trim().toLowerCase();
            var selectedIds = selectedZones.map(function (z) { return String(z.id); });
            var available = (bootstrap.zones || []).filter(function (z) {
                if (selectedIds.indexOf(String(z.id)) !== -1) return false;
                return !term || String(z.name || '').toLowerCase().indexOf(term) !== -1;
            });

            $results.empty();
            if (!available.length) {
                $results.append('<div class="list-group-item text-muted small">No hay más zonas disponibles</div>');
            } else {
                available.forEach(function (zone) {
                    var $item = $('<button type="button" class="list-group-item list-group-item-action py-2"></button>');
                    $item.text(zone.name);
                    $item.on('click', function () {
                        selectedZones.push(zone);
                        $search.val('');
                        $results.addClass('d-none');
                        renderTags();
                        if (onChange) onChange();
                    });
                    $results.append($item);
                });
            }
        }

        $search.off('.bulkZone').on('focus.bulkZone input.bulkZone', function () {
            renderResults();
            $results.removeClass('d-none');
        });

        $(document).off('click.bulkZone').on('click.bulkZone', function (e) {
            if (!$(e.target).closest('#bulkZonePicker').length) {
                $results.addClass('d-none');
            }
        });

        renderTags();

        return {
            getIds: function () {
                return selectedZones.map(function (z) { return z.id; });
            },
            getNamesText: function () {
                return selectedZones.length
                    ? selectedZones.map(function (z) { return z.name; }).join(', ')
                    : 'Todas las zonas';
            }
        };
    }

    function filterReplacementEmployees(type, context, bootstrap, replaceId, searchTerm) {
        var source = (context && Array.isArray(context.attended_employees))
            ? context.attended_employees
            : (bootstrap.employees || []);
        var term = (searchTerm || '').trim().toLowerCase();

        return source.filter(function (emp) {
            if (replaceId && String(emp.id) === String(replaceId)) {
                return false;
            }
            if (type === 'Conductor' && emp.is_driver === false) {
                return false;
            }
            if (type === 'Ocupante' && emp.is_driver === true) {
                return false;
            }
            if (!term) {
                return true;
            }
            var haystack = [emp.names, emp.last_names, emp.dni, emp.role].join(' ').toLowerCase();
            return haystack.indexOf(term) !== -1;
        });
    }

    function renderDynamicFields(type, bootstrap, context) {
        var ctx = context || {};
        var $shiftWrap = $('#bulkContextShiftWrap');
        var html = '';

        if (type === 'Turno') {
            $shiftWrap.addClass('d-none');
            var originShifts = (ctx.origin_shifts && ctx.origin_shifts.length) ? ctx.origin_shifts : (bootstrap.shifts || []);
            var replaceShiftId = originShifts.length ? originShifts[0].id : '';
            html = renderLockedOriginField('Turno a Reemplazar *', 'replace_shift_id', originShifts, shiftLabel, 'Sin turnos programados en el rango') +
                '<label class="form-label">Nuevo Turno *</label><select name="new_shift_id" class="form-select" required>' +
                shiftOptions(bootstrap.shifts, '', replaceShiftId) + '</select>';
            $('#bulkDynamicFields').html(html);
            return;
        }

        $shiftWrap.removeClass('d-none');

        if (type === 'Conductor' || type === 'Ocupante') {
            var originList = type === 'Conductor' ? (ctx.origin_drivers || []) : (ctx.origin_occupants || []);
            var originLabel = type === 'Conductor' ? 'Conductor a Reemplazar *' : 'Personal a Reemplazar *';
            var newLabel = type === 'Conductor' ? 'Nuevo Conductor *' : 'Nuevo Personal *';
            var emptyOrigin = type === 'Conductor'
                ? 'Sin conductor programado en el rango/zonas'
                : 'Sin ocupante programado en el rango/zonas';

            html = renderLockedOriginField(originLabel, 'replace_employee_id', originList, employeeLabel, emptyOrigin) +
                '<label class="form-label" for="bulkNewEmployeeSearch">' + newLabel + '</label>' +
                '<input type="text" id="bulkNewEmployeeSearch" class="form-control form-control-sm mb-2" autocomplete="off" placeholder="Filtrar por nombre, apellido o DNI...">' +
                '<select name="new_employee_id" id="bulkNewEmployeeSelect" class="form-select" required></select>' +
                '<small id="bulkAttendanceHint" class="text-muted d-block mt-1"></small>';

            $('#bulkDynamicFields').html(html);

            var updateEmployeeSelect = function () {
                var replaceId = $('#bulkDynamicFields [name="replace_employee_id"]').val();
                var searchTerm = $('#bulkNewEmployeeSearch').val();
                var filtered = filterReplacementEmployees(type, ctx, bootstrap, replaceId, searchTerm);
                var currentSelected = $('#bulkNewEmployeeSelect').val();

                $('#bulkNewEmployeeSelect').html(
                    employeeOptions(filtered, currentSelected, 'Sin personal con asistencia Presente en la fecha y turno')
                );

                var hintText = filtered.length
                    ? 'Mostrando ' + filtered.length + ' empleado(s) con asistencia Presente en el día y turno.'
                    : 'No hay personal disponible con asistencia registrada para la fecha y turno seleccionados.';
                $('#bulkAttendanceHint')
                    .toggleClass('text-danger', filtered.length === 0)
                    .toggleClass('text-muted', filtered.length > 0)
                    .text(hintText);
            };

            updateEmployeeSelect();
            $('#bulkNewEmployeeSearch').off('input.bulkEmp').on('input.bulkEmp', updateEmployeeSelect);
            $('#bulkDynamicFields').off('change.bulkOrigin').on('change.bulkOrigin', '.bulk-origin-select', updateEmployeeSelect);
            return;
        }

        if (type === 'Vehículo') {
            var originVehicles = ctx.origin_vehicles || [];
            html = renderLockedOriginField('Vehículo a Reemplazar *', 'replace_vehicle_id', originVehicles, vehicleLabel, 'Sin vehículo programado en el rango/zonas') +
                '<label class="form-label">Nuevo Vehículo *</label><select name="new_vehicle_id" class="form-select" required></select>';
            $('#bulkDynamicFields').html(html);

            var updateVehicleSelect = function () {
                var replaceVehId = $('#bulkDynamicFields [name="replace_vehicle_id"]').val();
                var currentVeh = $('#bulkDynamicFields [name="new_vehicle_id"]').val();
                $('#bulkDynamicFields [name="new_vehicle_id"]').html(
                    vehicleOptions(bootstrap.vehicles, currentVeh, replaceVehId)
                );
            };
            updateVehicleSelect();
            $('#bulkDynamicFields').off('change.bulkOrigin').on('change.bulkOrigin', '.bulk-origin-select', updateVehicleSelect);
        }
    }

    function refreshFullDescription() {
        var reasonText = $('#bulkReason option:selected').val() ? $('#bulkReason option:selected').text() : '';
        var detail = ($('#bulkReasonDetail').val() || '').trim();
        var full = reasonText;
        if (detail && full) full += ' - ' + detail;
        else if (detail) full = detail;
        $('#bulkFullDescription').val(full.trim());
    }

    window.initBulkChangeForm = function () {
        var root = $('.bulk-change-form');
        var bootstrap = parseBootstrap(root.attr('data-bootstrap'));
        var currentContext = null;
        var manualShift = false;
        var zonePicker = initZoneTagPicker(bootstrap, function () {
            if (!manualShift) {
                $('#bulkContextShift').val('');
            }
            loadContext();
        });

        function loadContext() {
            if (!bootstrap.contextUrl) {
                renderDynamicFields($('#bulkChangeType').val(), bootstrap, null);
                return;
            }
            var params = {
                context: 1,
                start_date: $('#bulkStartDate').val(),
                end_date: $('#bulkEndDate').val(),
                zone_ids: zonePicker.getIds(),
                shift_id: $('#bulkContextShift').val(),
                change_type: $('#bulkChangeType').val()
            };
            $.getJSON(bootstrap.contextUrl, params).done(function (ctx) {
                currentContext = ctx;
                if (!manualShift) {
                    $('#bulkContextShift').val(ctx.effective_shift_id ? String(ctx.effective_shift_id) : '');
                }
                renderDynamicFields($('#bulkChangeType').val(), bootstrap, currentContext);
            }).fail(function () {
                renderDynamicFields($('#bulkChangeType').val(), bootstrap, null);
            });
        }

        renderDynamicFields($('#bulkChangeType').val(), bootstrap, null);
        refreshFullDescription();
        loadContext();

        $('#bulkChangeType').off('change.bulk').on('change.bulk', function () {
            renderDynamicFields($(this).val(), bootstrap, currentContext);
        });
        $('#bulkStartDate, #bulkEndDate').off('change.bulk').on('change.bulk', function () {
            if (!manualShift) {
                $('#bulkContextShift').val('');
            }
            loadContext();
        });
        $('#bulkContextShift').off('change.bulk').on('change.bulk', function () {
            manualShift = Boolean($(this).val());
            loadContext();
        });
        $('#bulkReason, #bulkReasonDetail').off('input.bulk change.bulk').on('input.bulk change.bulk', refreshFullDescription);

        function readFieldLabel(name) {
            var $field = $('#bulkDynamicFields [name="' + name + '"]');
            if (!$field.length) return '—';
            if ($field.is('select')) {
                return $.trim($field.find('option:selected').text()) || '—';
            }
            var $visible = $field.prev('input[type="text"]');
            return $.trim($visible.length ? $visible.val() : $field.val()) || '—';
        }

        function currentResourcePair(type) {
            if (type === 'Turno') {
                return { before: readFieldLabel('replace_shift_id'), after: readFieldLabel('new_shift_id') };
            }
            if (type === 'Conductor' || type === 'Ocupante') {
                return { before: readFieldLabel('replace_employee_id'), after: readFieldLabel('new_employee_id') };
            }
            if (type === 'Vehículo') {
                return { before: readFieldLabel('replace_vehicle_id'), after: readFieldLabel('new_vehicle_id') };
            }
            return { before: '—', after: '—' };
        }

        $('#btnBulkPreview').off('click.bulk').on('click.bulk', function () {
            var form = document.getElementById('frmBulkChange');
            if (form && !form.reportValidity()) {
                return;
            }
            refreshFullDescription();

            var typeValue = $('#bulkChangeType').val();
            var typeLabel = $.trim($('#bulkChangeType option:selected').text()) || typeValue;
            var resources = currentResourcePair(typeValue);
            var startDate = $('#bulkStartDate').val() || '—';
            var endDate = $('#bulkEndDate').val() || '—';
            var zonesText = zonePicker.getNamesText();
            var fullDesc = $('#bulkFullDescription').val() || '—';

            var html =
                '<div class="row g-3 mb-3">' +
                    '<div class="col-md-6">' +
                        '<div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">' +
                            '<div class="card-header border-0 text-white fw-semibold py-2 px-3 d-flex align-items-center gap-2" style="background: #0b2c5e;">' +
                                '<i class="bi bi-gear-fill"></i><span>Configuración General</span>' +
                            '</div>' +
                            '<div class="card-body bg-white p-3 text-center">' +
                                '<div class="pb-3 mb-3 border-bottom">' +
                                    '<div class="small text-muted mb-1"><i class="bi bi-arrow-left-right"></i> Tipo de Cambio</div>' +
                                    '<div class="fw-semibold text-primary">' + esc(typeLabel) + '</div>' +
                                '</div>' +
                                '<div class="pb-3 mb-3 border-bottom text-start">' +
                                    '<div class="small text-muted text-center mb-2"><i class="bi bi-calendar3"></i> Periodo</div>' +
                                    '<div class="d-flex justify-content-between small mb-1"><span class="fw-semibold text-dark">Inicio:</span><span class="text-success fw-semibold">' + esc(startDate) + '</span></div>' +
                                    '<div class="d-flex justify-content-between small"><span class="fw-semibold text-dark">Fin:</span><span class="text-success fw-semibold">' + esc(endDate) + '</span></div>' +
                                '</div>' +
                                '<div>' +
                                    '<div class="small text-muted mb-1"><i class="bi bi-geo-alt-fill"></i> Ámbito de Aplicación</div>' +
                                    '<div class="fw-semibold text-warning-emphasis">' + esc(zonesText) + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">' +
                            '<div class="card-header border-0 text-white fw-semibold py-2 px-3 d-flex align-items-center gap-2" style="background: #0284c7;">' +
                                '<i class="bi bi-people-fill"></i><span>Gestión de Recursos</span>' +
                            '</div>' +
                            '<div class="card-body bg-white p-3 text-center">' +
                                '<div class="pb-3 mb-3 border-bottom">' +
                                    '<div class="small text-muted mb-1"><i class="bi bi-person-dash"></i> Recurso a Reemplazar</div>' +
                                    '<div class="fw-semibold text-danger">' + esc(resources.before) + '</div>' +
                                '</div>' +
                                '<div class="pb-3 mb-3 border-bottom">' +
                                    '<div class="small text-muted mb-1"><i class="bi bi-person-check"></i> Nuevo Recurso</div>' +
                                    '<div class="fw-semibold text-success">' + esc(resources.after) + '</div>' +
                                '</div>' +
                                '<div>' +
                                    '<div class="small text-muted mb-2"><i class="bi bi-card-text"></i> Motivo del Cambio</div>' +
                                    '<div class="border rounded-2 bg-light p-2 small fw-semibold text-dark"><i class="bi bi-quote text-secondary me-1"></i>' + esc(fullDesc) + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="alert alert-info mb-0 text-center rounded-3 border">' +
                    '<div class="fw-bold mb-1">Aviso del Sistema</div>' +
                    '<div class="small mb-0">Esta operación modificará las programaciones coincidentes del periodo seleccionado. Los cambios quedarán registrados en el historial y podrán revertirse o eliminarse desde este módulo para devolver las programaciones a su estado original.</div>' +
                '</div>';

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
                $('#confirmModal').modal('hide');
                var msg = window.rsuValidationMessage ? window.rsuValidationMessage(error.responseJSON) : 'No se pudo aplicar el cambio.';
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            });
        });
    };
})(window, jQuery);
