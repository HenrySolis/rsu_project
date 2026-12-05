/**
 * Selector de personal con búsqueda (reutiliza admin.staff-groups.employees.search).
 * RsuEmployeePicker.mount($contenedor, { url, role: 'conductor'|'helper', multiple, max, selected: [], onChange })
 * Devuelve { getSelected(), setSelected(list), setMax(n) }.
 */
(function (window, $) {
    'use strict';

    function esc(value) { return $('<div>').text(value == null ? '' : value).html(); }

    function mount($root, options) {
        var state = {
            selected: (options.selected || []).slice(),
            max: options.multiple ? (options.max == null ? 99 : options.max) : 1
        };
        var timer = null;

        $root.empty().append(
            '<div class="rsu-picker-chips mb-2"></div>' +
            '<div class="position-relative rsu-picker-search">' +
            '<input type="text" class="form-control form-control-sm" autocomplete="off" placeholder="Buscar por DNI o nombre...">' +
            '<div class="rsu-picker-results list-group position-absolute w-100 shadow-sm d-none" style="z-index:2000;max-height:220px;overflow-y:auto"></div>' +
            '</div>'
        );

        var $chips = $root.find('.rsu-picker-chips');
        var $input = $root.find('input');
        var $results = $root.find('.rsu-picker-results');

        function ids() { return state.selected.map(function (e) { return e.id; }); }

        function render() {
            $chips.empty();
            state.selected.forEach(function (employee, index) {
                var $chip = $(
                    '<div class="d-flex align-items-center justify-content-between border rounded px-2 py-1 mb-1 bg-light">' +
                    '<span><i class="bi bi-person-check text-success"></i> <strong></strong> <small class="text-muted"></small></span>' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" title="Quitar">&times;</button></div>'
                );
                $chip.find('strong').text(employee.full_name);
                $chip.find('small').text('DNI ' + (employee.dni || '—'));
                $chip.find('button').on('click', function () {
                    state.selected.splice(index, 1);
                    render();
                    if (options.onChange) options.onChange(state.selected.slice());
                });
                $chips.append($chip);
            });
            var full = state.selected.length >= state.max;
            $input.prop('disabled', full).attr('placeholder', full ? 'Máximo alcanzado' : 'Buscar por DNI o nombre...');
        }

        function search() {
            $.get(options.url, { q: $input.val(), role: options.role, exclude: (options.exclude ? options.exclude() : ids()).join(',') })
                .done(function (response) {
                    var list = response.data || [];
                    $results.empty();
                    if (!list.length) {
                        $results.append('<div class="list-group-item text-muted small">Sin resultados</div>');
                    }
                    list.forEach(function (employee) {
                        var $item = $('<button type="button" class="list-group-item list-group-item-action py-1"></button>');
                        $item.html('<span class="fw-semibold">' + esc(employee.full_name) + '</span><br><small class="text-muted">DNI ' + esc(employee.dni) + ' · ' + esc(employee.role) + '</small>');
                        $item.on('click', function () {
                            if (!options.multiple) state.selected = [];
                            if (state.selected.length < state.max) state.selected.push(employee);
                            $input.val('');
                            $results.addClass('d-none');
                            render();
                            if (options.onChange) options.onChange(state.selected.slice());
                        });
                        $results.append($item);
                    });
                    $results.removeClass('d-none');
                });
        }

        $input.on('input focus', function () {
            clearTimeout(timer);
            timer = setTimeout(search, 250);
        });
        $(document).on('click.rsuPicker', function (event) {
            if (!$(event.target).closest($root).length) $results.addClass('d-none');
        });

        render();

        return {
            getSelected: function () { return state.selected.slice(); },
            setSelected: function (list) { state.selected = (list || []).slice(); render(); },
            setMax: function (max) {
                state.max = max;
                if (state.selected.length > max) state.selected = state.selected.slice(0, max);
                render();
            }
        };
    }

    window.RsuEmployeePicker = { mount: mount };
})(window, jQuery);
