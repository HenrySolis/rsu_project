(function (window, $) {
    'use strict';

    window.initRsuEmployeeSelect = function ($modal) {
        var $targetModal = $modal && $modal.length ? $modal : $('#formModal');
        var $select = $targetModal.find('#employee_id');

        if (!$select.length || !$.fn.select2) {
            return;
        }

        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        var placeholder = $select.find('option[value=""]').text() || 'Buscar por nombre, apellido o DNI...';

        $select.select2({
            width: '100%',
            dropdownParent: $targetModal,
            placeholder: placeholder,
            allowClear: true,
            language: {
                noResults: function () {
                    return 'No se encontraron empleados';
                },
                searching: function () {
                    return 'Buscando...';
                }
            }
        });
    };

    window.destroyRsuEmployeeSelect = function ($modal) {
        var $targetModal = $modal && $modal.length ? $modal : $('#formModal');
        var $select = $targetModal.find('#employee_id');

        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
    };

    $(document).on('select2:open', function () {
        var searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) {
            searchField.focus();
        }
    });
})(window, jQuery);
