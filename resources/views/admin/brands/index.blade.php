@extends('adminlte::page')

@section('title', 'Proyecto RSU')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Marcas</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                @can('brands.create')
                <button type="button" class="btn btn-success" id="btnNuevo">
                    <i class="bi bi-cloud-plus"></i> Nueva Marca
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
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
                    <h5 class="modal-title" id="formModalLabel">Marca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                </div>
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
        #formModal .modal-body {
            overflow: hidden;
        }

        .brand-form {
            min-width: 0;
        }

        .brand-form > [class*="col-"] {
            min-width: 0;
            max-width: 100%;
        }

        .brand-form .form-control {
            border-radius: 8px;
        }

        .brand-preview {
            height: 100%;
            min-height: 240px;
            max-width: 100%;
            padding: 16px;
            border: 1px solid #e6e8ee;
            border-radius: 14px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            overflow: hidden;
        }

        .brand-preview-label {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
        }

        .brand-preview-frame {
            width: 100%;
            height: 168px;
            max-width: 100%;
            padding: 12px;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .brand-preview.has-logo .brand-preview-frame {
            border-style: solid;
            border-color: #e2e8f0;
        }

        .brand-preview-frame img {
            display: block;
            width: 100% !important;
            height: 144px !important;
            max-width: 100% !important;
            max-height: 144px !important;
            object-fit: contain !important;
        }

        .brand-preview-name {
            max-width: 100%;
            color: #64748b;
            font-size: 12px;
            text-align: center;
            word-break: break-word;
        }

        .frmMarca .form-actions {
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

        var brandsTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.brands.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [{
                    data: 'logo',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        var src = data || "{{ asset('images/no-logo.svg') }}";
                        return '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(row.name) +
                            '" style="width:60px;height:50px;object-fit:contain;background:#f4f4f4;">';
                    }
                },
                {
                    data: 'name'
                },
                {
                    data: 'description',
                    defaultContent: ''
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
                    visible: typeof rsuCan === 'function' && rsuCan('brands.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('brands.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' +
                            data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('brands.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('brands.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' +
                            data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.brands.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nueva Marca');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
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
                url: "{{ route('admin.brands.edit', ['brand' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Marca');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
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

        $(document).on('change', '#logo', function() {
            var file = this.files && this.files[0];
            var $preview = $(this).closest('.brand-form').find('.brand-preview');

            if (!file) {
                return;
            }

            $('#logoFileName').text(file.name);
            $preview.addClass('has-logo');

            var reader = new FileReader();
            reader.onload = function(e) {
                $('#logoPreview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        });

        $(document).on('submit', '#formModal .frmMarca', function(e) {
            e.preventDefault();

            var form = this;
            var $button = $(form).find('[type="submit"]');
            var formData = new FormData(form);

            $button.prop('disabled', true);

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    $('#formModal').modal('hide');
                    brandsTable.ajax.reload(null, false);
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
                    url: "{{ url('admin/brands') }}/" + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        brandsTable.ajax.reload(null, false);
                        Swal.fire({
                            title: 'Proceso exitoso',
                            text: response.message || 'Marca eliminada',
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
