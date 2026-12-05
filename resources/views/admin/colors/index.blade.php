@extends('adminlte::page')

@section('title', 'Proyecto RSU')

@section('content')
    <div class="card rsu-colors-card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <div class="flex-grow-1">
                <h4 class="mb-0">Colores</h4>
                <small class="text-muted">Paleta del catálogo RSU</small>
            </div>
            @can('colors.create')
            <button type="button" class="btn btn-success" id="btnNuevoColor">
                <i class="bi bi-palette-fill"></i> Nuevo color
            </button>
            @endcan
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped w-100" id="DataTable">
                <thead>
                    <tr>
                        <th width="56">Muestra</th>
                        <th>Nombre</th>
                        <th>Hex</th>
                        <th>Vehículos</th>
                        <th>Creación</th>
                        <th>Actualización</th>
                        <th width="20">Editar</th>
                        <th width="20">Eliminar</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="formModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Color</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #formModal .modal-dialog {
            max-width: min(760px, calc(100vw - 2rem));
        }

        #formModal .modal-content,
        #formModal .modal-body,
        .brand-form,
        .brand-form > [class*="col-"] {
            min-width: 0;
            max-width: 100%;
        }

        .rsu-colors-card .card-header {
            border-bottom: 1px solid rgba(148, 163, 184, .25);
        }

        .color-swatch {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, .9);
            box-shadow: 0 0 0 1px rgba(15, 23, 42, .12), 0 4px 12px -4px rgba(15, 23, 42, .35);
            display: inline-block;
            vertical-align: middle;
        }

        .color-hex-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .color-picker-input {
            width: 52px;
            height: 42px;
            padding: 4px;
            flex: none;
            border-radius: 10px;
            cursor: pointer;
        }

        .color-preview-panel {
            min-height: 240px;
        }

        .color-preview-swatch {
            width: 100%;
            max-width: 200px;
            aspect-ratio: 1;
            border-radius: 24px;
            border: 3px solid rgba(255, 255, 255, .85);
            box-shadow: 0 12px 32px -12px rgba(15, 23, 42, .45);
            transition: background .2s ease;
        }

        .color-preview-hex {
            font-family: ui-monospace, monospace;
            font-size: 13px;
            color: #64748b;
            letter-spacing: .04em;
        }

        [data-bs-theme="dark"] .color-preview-hex {
            color: #94a3b8;
        }

        .frmColor .form-actions {
            margin-top: 16px;
        }
    </style>
@stop

@section('js')
    <script>
        function escapeHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function mensajeError(err) {
            var response = err.responseJSON || {};

            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }

            return response.message || 'Ocurrió un error inesperado.';
        }

        function normalizeHex(value) {
            var hex = (value || '').trim();
            if (!hex.startsWith('#')) {
                hex = '#' + hex;
            }
            if (/^#[0-9A-Fa-f]{6}$/.test(hex)) {
                return hex.toLowerCase();
            }
            return null;
        }

        function actualizarVistaColor(e) {
            var name = ($('#colorName').val() || '').trim();
            var origin = e && e.target ? e.target.id : null;
            var hex;

            if (origin === 'colorHexPicker') {
                hex = $('#colorHexPicker').val();
                $('#colorHex').val(hex);
            } else {
                hex = normalizeHex($('#colorHex').val());
                if (hex) {
                    $('#colorHexPicker').val(hex);
                }
            }

            var validHex = hex || normalizeHex($('#colorHex').val()) || '#2563eb';

            $('#colorPreviewName').text(name || 'Nuevo color');
            $('#colorPreviewHex').text(validHex.toUpperCase());
            $('#colorPreviewSwatch').css('background', validHex);
        }

        $(document).on('input change', '#colorName, #colorHex, #colorHexPicker', function(e) {
            actualizarVistaColor(e);
        });

        var colorsTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.colors.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [{
                    data: 'hex',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        var hex = escapeHtml(data || '#64748b');
                        return '<span class="color-swatch" style="background:' + hex + ';" title="' + hex + '"></span>';
                    }
                },
                {
                    data: 'name'
                },
                {
                    data: 'hex',
                    render: function(data) {
                        return '<code class="text-body">' + escapeHtml((data || '').toUpperCase()) + '</code>';
                    }
                },
                {
                    data: 'vehicles_count',
                    defaultContent: '0'
                },
                {
                    data: 'created_at'
                },
                {
                    data: 'updated_at'
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('colors.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('colors.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data +
                            '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('colors.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('colors.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data +
                            '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevoColor').on('click', function() {
            $.ajax({
                url: "{{ route('admin.colors.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo color');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                    actualizarVistaColor();
                },
                error: function(err) {
                    Swal.fire({
                        title: 'Ocurrió un error',
                        text: mensajeError(err),
                        icon: 'error'
                    });
                }
            });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');

            $.ajax({
                url: "{{ route('admin.colors.edit', ['color' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar color');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                    actualizarVistaColor();
                },
                error: function(err) {
                    Swal.fire({
                        title: 'Ocurrió un error',
                        text: mensajeError(err),
                        icon: 'error'
                    });
                }
            });
        });

        $(document).on('input change', '#colorName, #colorHex, #colorHexPicker', actualizarVistaColor);

        $(document).on('submit', '#formModal .frmColor', function(e) {
            e.preventDefault();

            var form = this;
            var $button = $(form).find('[type="submit"]');
            var hex = normalizeHex($('#colorHex').val());

            if (!hex) {
                Swal.fire({
                    title: 'Hex inválido',
                    text: 'Use un código como #2563eb',
                    icon: 'warning'
                });
                return;
            }

            $('#colorHex').val(hex);

            $button.prop('disabled', true);

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    $('#formModal').modal('hide');
                    colorsTable.ajax.reload(null, false);
                    Swal.fire({
                        title: 'Proceso exitoso',
                        text: response.message || 'Operación realizada correctamente.',
                        icon: 'success'
                    });
                },
                error: function(err) {
                    Swal.fire({
                        title: 'Ocurrió un error',
                        text: mensajeError(err),
                        icon: 'error'
                    });
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');

            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: "{{ url('admin/colors') }}/" + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        colorsTable.ajax.reload(null, false);
                        Swal.fire({
                            title: 'Proceso exitoso',
                            text: response.message || 'Color eliminado',
                            icon: 'success'
                        });
                    },
                    error: function(err) {
                        Swal.fire({
                            title: 'Ocurrió un error',
                            text: mensajeError(err),
                            icon: 'error'
                        });
                    }
                });
            });
        });
    </script>
@stop
