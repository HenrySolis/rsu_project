/**
 * Programación masiva (Avance 05).
 * Flujo: cargar grupos del rango -> (opcional) cambiar conductor/ayudantes -> validar -> generar.
 */
(function (window, $) {
    'use strict';

    var cfg = window.BULK_CONFIG;
    var groups = [];          // estado de cada fila
    var filters = { shifts: {}, zones: {}, search: '' };
    var validated = false;    // true solo si la última validación fue correcta y no hubo cambios
    var editingIndex = null;
    var driverPicker = null;
    var helpersPicker = null;

    function esc(value) { return $('<div>').text(value == null ? '' : value).html(); }
    function ajaxJson(url, method, payload) {
        return $.ajax({
            url: url, type: method,
            data: payload ? JSON.stringify(payload) : undefined,
            contentType: 'application/json', dataType: 'json',
            headers: { 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
    }
    function errorText(xhr) {
        var r = xhr.responseJSON || {};
        if (r.errors) {
            var unique = [];
            Object.values(r.errors).flat().forEach(function (msg) {
                if (unique.indexOf(msg) === -1) unique.push(msg);
            });
            return unique.join('\n');
        }
        return r.message || 'Ocurrió un error inesperado.';
    }
    function isVisible(g) {
        var shiftsOn = Object.keys(filters.shifts).filter(function (k) { return filters.shifts[k]; });
        var zonesOn = Object.keys(filters.zones).filter(function (k) { return filters.zones[k]; });
        if (shiftsOn.length && shiftsOn.indexOf(String(g.shift_id)) === -1) return false;
        if (zonesOn.length && zonesOn.indexOf(String(g.zone_id)) === -1) return false;
        if (filters.search) {
            var hay = [g.name, g.vehicle, g.zone, g.shift, g.driver ? g.driver.full_name : '']
                .join(' ').toLowerCase();
            if (hay.indexOf(filters.search.toLowerCase()) === -1) return false;
        }
        return true;
    }
    function isIncluded(g) { return g.selected && g.dates_count > 0 && isVisible(g); }

    function renderFilterChips() {
        var shifts = {}, zones = {};
        groups.forEach(function (g) {
            shifts[g.shift_id] = g.shift + ' (' + g.shift_start + '-' + g.shift_end + ')';
            if (g.zone_id) zones[g.zone_id] = g.zone;
        });
        function chips(map, type) {
            return Object.keys(map).map(function (id) {
                var on = !!filters[type][id];
                return '<label class="badge ' + (on ? 'bg-primary' : 'bg-light text-dark border') + ' bulk-chip fs-6 fw-normal">' +
                    '<input type="checkbox" class="bulk-filter-chip" data-type="' + type + '" data-id="' + id + '"' + (on ? ' checked' : '') + '>' + esc(map[id]) + '</label>';
            }).join('') || '<span class="text-muted small">—</span>';
        }
        $('#bulkShiftChips').html(chips(shifts, 'shifts'));
        $('#bulkZoneChips').html(chips(zones, 'zones'));
        $('#bulkClientFilters').toggleClass('d-none', !groups.length);
    }

    function updateCounters() {
        var included = groups.filter(isIncluded).length;
        var visible = groups.filter(function (g) { return isVisible(g) && g.dates_count > 0; });
        $('#bulkSelectedCount').text(included + ' seleccionado(s)');
        $('#bulkSelectAll').prop('checked', visible.length > 0 && visible.every(function (g) { return g.selected; }));
    }

    function range() { return { start_date: $('#bulkStart').val(), end_date: $('#bulkEnd').val() }; }

    function invalidate() {
        validated = false;
        $('#btnBulkSave').prop('disabled', true);
    }

    // ---------- Render ----------
    function renderHolidays(holidays) {
        var $box = $('#bulkHolidays');
        if (!holidays.length) {
            $box.removeClass('d-none').html('<span class="text-muted small"><i class="bi bi-calendar-event"></i> No hay feriados registrados en el rango seleccionado.</span>');
            return;
        }
        var html = '<div class="small fw-semibold mb-1"><i class="bi bi-calendar-event"></i> Feriados en el rango (los activos no se programan):</div>';
        holidays.forEach(function (h) {
            html += '<span class="badge ' + (h.active ? 'bg-danger' : 'bg-secondary') + ' me-1 mb-1" title="' + esc(h.status) + '">' +
                esc(h.date_label) + ' · ' + esc(h.description) + (h.active ? '' : ' (inactivo)') + '</span>';
        });
        $box.removeClass('d-none').html(html);
    }

    function statusBadge(group) {
        if (group.dates_count > 0 && !group.selected) return '<span class="badge bg-light text-dark border">No seleccionado</span>';
        if (group.dates_count === 0) return '<span class="badge bg-secondary">Sin fechas</span>';
        if (!group.result) return '<span class="badge bg-light text-dark border">Pendiente</span>';
        if (group.result.status === 'ok') return '<span class="badge bg-success">Correcto</span>';
        if (group.result.status === 'skipped') return '<span class="badge bg-secondary">Sin fechas</span>';
        return '<span class="badge bg-danger">' + group.result.errors.length + ' inconsistencia(s)</span>';
    }

    function renderTable() {
        var $body = $('#bulkGroupsBody').empty();
        groups.forEach(function (g, index) {
            if (!isVisible(g)) return;
            var cls = g.dates_count === 0 ? 'bulk-row-skipped'
                : (g.result ? (g.result.status === 'ok' ? 'bulk-row-ok' : (g.result.status === 'error' ? 'bulk-row-error' : '')) : '');
            var helpers = g.helpers.length
                ? '<div class="bulk-helpers-box">' + g.helpers.map(function (h) { return esc(h.full_name); }).join('<br>') + '</div>'
                : '—';
            var $tr = $('<tr>').addClass(cls).html(
                '<td><input type="checkbox" class="form-check-input bulkRowCheck" data-index="' + index + '"' + (g.selected ? ' checked' : '') + (g.dates_count === 0 ? ' disabled' : '') + '></td>' +
                '<td><strong>' + esc(g.name) + '</strong></td>' +
                '<td>' + esc(g.zone || '—') + '</td>' +
                '<td><span class="badge bg-warning text-dark">' + esc(g.shift || '—') + '</span><br><small class="text-muted">' + esc(g.shift_start) + ' - ' + esc(g.shift_end) + '</small></td>' +
                '<td>' + esc(g.vehicle || '—') + '</td>' +
                '<td class="text-center">' + g.dates_count + '</td>' +
                '<td>' + (g.driver ? esc(g.driver.full_name) : '<span class="text-danger">Sin conductor</span>') + '</td>' +
                '<td>' + helpers + '</td>' +
                '<td>' + statusBadge(g) + '</td>' +
                '<td><button type="button" class="btn btn-sm btn-warning btnBulkEdit" data-index="' + index + '" title="Cambiar conductor / ayudantes"' + (g.dates_count === 0 ? ' disabled' : '') + '><i class="bi bi-person-gear"></i></button></td>'
            );
            $body.append($tr);
        });
        var shown = groups.filter(isVisible).length;
        $('#bulkGroupsTitle').text('Grupos a programar (' + shown + ' visibles / ' + groups.length + ' en total)');
        updateCounters();
    }

    function renderValidation(validation) {
        var $panel = $('#bulkValidationPanel');
        var summary = validation.summary;
        var failing = validation.results.filter(function (r) { return r.status === 'error'; });

        if (!failing.length) {
            $panel.removeClass('d-none').html(
                '<div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Todo está correcto. ' +
                summary.ok + ' grupo(s) listo(s) para programar' + (summary.skipped ? ' y ' + summary.skipped + ' sin fechas disponibles (se omitirán)' : '') + '.</div>'
            );
            return;
        }

        var html = '<div class="alert alert-danger mb-0">' +
            '<strong><i class="bi bi-exclamation-triangle"></i> Se detectaron inconsistencias en ' + failing.length + ' grupo(s). Corríjalas para poder generar la programación:</strong>' +
            '<div class="mt-2 d-flex flex-column gap-2">';

        failing.forEach(function (result) {
            var metaParts = [];
            if (result.zone) metaParts.push('Zona: ' + result.zone);
            if (result.shift) metaParts.push('Turno: ' + result.shift);
            var metaText = metaParts.length ? ' <span class="text-muted small ms-2">(' + esc(metaParts.join(' · ')) + ')</span>' : '';

            html += '<div class="bg-white text-dark border border-danger-subtle rounded p-2 px-3">' +
                '<div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-1">' +
                '<div><span class="badge bg-dark">' + esc(result.group) + '</span>' + metaText + '</div>' +
                '<span class="badge bg-danger">' + result.errors.length + ' inconsistencia(s)</span>' +
                '</div>' +
                '<ul class="mb-1 ps-3">';

            var seen = {};
            result.errors.forEach(function (error) {
                var key = (error.employee_id || '') + '|' + (error.message || '');
                if (seen[key]) return;
                seen[key] = true;
                html += '<li>' + (error.employee_name ? '<strong>' + esc(error.employee_name) + ':</strong> ' : '') + esc(error.message) + '</li>';
            });

            html += '</ul>';
            (result.suggestions || []).forEach(function (s) {
                html += '<button type="button" class="btn btn-sm btn-outline-dark me-1 mt-1 btnApplySuggestion" data-group="' + result.staff_group_id + '" data-replace="' + s.replace_employee_id + '" data-with="' + s.with_employee_id + '" data-with-name="' + esc(s.with_employee_name) + '">' +
                    '<i class="bi bi-lightbulb"></i> ' + esc(s.message) + ' — aplicar</button>';
            });
            html += '</div>';
        });

        html += '</div></div>';
        $panel.removeClass('d-none').html(html);
    }

    // ---------- Acciones ----------
    function loadGroups() {
        var params = range();
        $('#btnLoadGroups').prop('disabled', true);
        $.getJSON(cfg.groupsUrl, params).done(function (response) {
            groups = (response.groups || []).map(function (g) { g.result = null; g.selected = g.dates_count > 0; return g; });
            filters = { shifts: {}, zones: {}, search: $('#bulkSearch').val() || '' };
            renderFilterChips();
            renderHolidays(response.holidays || []);
            $('#bulkValidationPanel').addClass('d-none').empty();
            $('#bulkGroupsCard').removeClass('d-none');
            invalidate();
            renderTable();
            if (!groups.length) {
                Swal.fire({ icon: 'info', title: 'Sin grupos', text: 'No hay grupos activos para el filtro seleccionado.' });
            }
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Error', text: errorText(xhr) });
        }).always(function () { $('#btnLoadGroups').prop('disabled', false); });
    }

    function payload() {
        return $.extend(range(), {
            groups: groups.filter(isIncluded).map(function (g) {
                return {
                    staff_group_id: g.id,
                    driver_employee_id: g.driver ? g.driver.id : null,
                    helper_ids: g.helpers.map(function (h) { return h.id; })
                };
            })
        });
    }

    function applyResults(validation) {
        var byId = {};
        validation.results.forEach(function (r) { byId[r.staff_group_id] = r; });
        groups.forEach(function (g) { g.result = byId[g.id] || null; });
        renderTable();
        renderValidation(validation);
    }

    function validateAll() {
        var body = payload();
        if (!body.groups.length) {
            Swal.fire({ icon: 'info', title: 'Sin grupos seleccionados', text: 'Seleccione al menos un grupo con fechas laborables para validar.' });
            return;
        }
        $('#btnBulkValidate').prop('disabled', true);
        ajaxJson(cfg.validateUrl, 'POST', body).done(function (validation) {
            applyResults(validation);
            validated = validation.ok;
            $('#btnBulkSave').prop('disabled', !validated);
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Error', text: errorText(xhr) });
        }).always(function () { $('#btnBulkValidate').prop('disabled', false); });
    }

    function save() {
        if (!validated) return;
        Swal.fire({
            title: '¿Generar la programación?',
            text: 'Se crearán las programaciones de todos los grupos del rango seleccionado.',
            icon: 'question', showCancelButton: true, confirmButtonText: 'Sí, generar', cancelButtonText: 'Cancelar'
        }).then(function (confirm) {
            if (!confirm.isConfirmed) return;
            $('#btnBulkSave').prop('disabled', true);
            ajaxJson(cfg.storeUrl, 'POST', payload()).done(function (response) {
                Swal.fire({ icon: 'success', title: 'Proceso exitoso', text: response.message }).then(function () {
                    window.location.href = cfg.indexUrl;
                });
            }).fail(function (xhr) {
                var r = xhr.responseJSON || {};
                if (r.validation) { applyResults(r.validation); validated = false; }
                Swal.fire({ icon: 'error', title: 'No se pudo generar', text: errorText(xhr) });
                $('#btnBulkSave').prop('disabled', !validated);
            });
        });
    }

    // ---------- Cambiar personal ----------
    function openEdit(index) {
        editingIndex = index;
        var g = groups[index];
        var maxHelpers = Math.max(0, g.vehicle_capacity - 1);
        $('#bulkPersonnelTitle').text('Cambiar personal — ' + g.name);
        driverPicker = RsuEmployeePicker.mount($('#bulkDriverPicker'), {
            url: cfg.searchUrl, role: 'conductor', multiple: false, selected: g.driver ? [g.driver] : []
        });
        helpersPicker = RsuEmployeePicker.mount($('#bulkHelpersPicker'), {
            url: cfg.searchUrl, role: 'helper', multiple: true, max: maxHelpers, selected: g.helpers.slice(),
            onChange: function (list) { $('#bulkHelperCounter').text(list.length + ' / ' + maxHelpers); }
        });
        $('#bulkHelperCounter').text(g.helpers.length + ' / ' + maxHelpers);
        $('#bulkPersonnelModal').modal('show');
    }

    function applyEdit() {
        var g = groups[editingIndex];
        var driver = driverPicker.getSelected()[0] || null;
        var helpers = helpersPicker.getSelected();
        if (!driver) { Swal.fire({ icon: 'warning', title: 'Conductor requerido', text: 'Seleccione un conductor.' }); return; }
        g.driver = driver;
        g.helpers = helpers;
        g.result = null;
        invalidate();
        $('#bulkPersonnelModal').modal('hide');
        renderTable();
    }

    function applySuggestion() {
        var $btn = $(this);
        var group = groups.filter(function (g) { return g.id === parseInt($btn.data('group'), 10); })[0];
        if (!group) return;
        var replaceId = parseInt($btn.data('replace'), 10);
        var withCard = { id: parseInt($btn.data('with'), 10), full_name: String($btn.data('with-name')), dni: '—', role: 'Personal' };
        if (group.driver && group.driver.id === replaceId) {
            group.driver = withCard;
        } else {
            group.helpers = group.helpers.map(function (h) { return h.id === replaceId ? withCard : h; });
        }
        group.result = null;
        invalidate();
        renderTable();
        validateAll();
    }

    $(function () {
        $('#bulkFilters').on('submit', function (event) { event.preventDefault(); loadGroups(); });
        $(document).on('change', '.bulkRowCheck', function () {
            groups[parseInt($(this).data('index'), 10)].selected = this.checked;
            invalidate();
            updateCounters();
            renderTable();
        });
        $('#bulkSelectAll').on('change', function () {
            var checked = this.checked;
            groups.forEach(function (g) { if (isVisible(g) && g.dates_count > 0) g.selected = checked; });
            invalidate();
            renderTable();
        });
        $(document).on('change', '.bulk-filter-chip', function () {
            filters[$(this).data('type')][String($(this).data('id'))] = this.checked;
            invalidate();
            renderFilterChips();
            renderTable();
        });
        $('#bulkSearch').on('input', function () {
            filters.search = $(this).val();
            invalidate();
            renderTable();
        });
        $('#bulkStart, #bulkEnd').on('change', function () { if (groups.length) loadGroups(); });
        $('#btnBulkValidate').on('click', validateAll);
        $('#btnBulkSave').on('click', save);
        $('#btnBulkPersonnelApply').on('click', applyEdit);
        $(document).on('click', '.btnBulkEdit', function () { openEdit(parseInt($(this).data('index'), 10)); });
        $(document).on('click', '.btnApplySuggestion', applySuggestion);
        loadGroups();
    });
})(window, jQuery);
