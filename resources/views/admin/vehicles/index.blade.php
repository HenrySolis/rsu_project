@extends('adminlte::page')

@section('title', 'Proyecto RSU')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Vehículos</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                @can('vehicles.create')
                <button type="button" class="btn btn-success" id="btnNuevoVehiculo">
                    <i class="bi bi-cloud-plus"></i> Nuevo vehículo
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped" id="DataTable">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Año</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Tipo</th>
                            <th>Color</th>
                            <th>Ocupantes</th>
                            <th>Imágenes</th>
                            <th width="20">Editar</th>
                            <th width="20">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="formModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Vehículo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-0 text-center">
                    <div id="vehicleCarousel" class="carousel slide" data-bs-ride="false">
                        <div class="carousel-inner" id="carouselImages">
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#vehicleCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Anterior</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#vehicleCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Siguiente</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #formModal .modal-dialog {
            max-width: min(980px, calc(100vw - 2rem));
        }

        #formModal .modal-content,
        #formModal .modal-body,
        .brand-form,
        .brand-form>[class*="col-"] {
            min-width: 0;
        }

        .brand-form .form-control {
            border-radius: 8px;
        }

        .brand-preview {
            width: 100%;
            max-width: 100%;
            min-height: 0;
            padding: 16px;
            border: 1px solid #e6e8ee;
            border-radius: 14px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            overflow: hidden;
            text-align: center;
        }

        .brand-preview-label,
        .vehicle-preview-code {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
        }

        .vehicle-photo-stage {
            position: relative;
            flex: 0 0 200px;
            width: 100%;
            height: 200px;
            min-height: 200px;
            max-height: 200px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            overflow: hidden;
        }

        #vehiclePhotoPreview {
            position: absolute;
            top: 0;
            left: 0;
            display: block;
            width: 100% !important;
            height: 200px !important;
            max-width: 100% !important;
            max-height: 200px !important;
            object-fit: contain !important;
            object-position: center;
        }

        .vehicle-photo-empty {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #94a3b8;
            font-size: 13px;
        }

        .vehicle-photo-empty i {
            font-size: 28px;
        }

        .vehicle-preview-thumbs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            width: 100%;
            max-height: 92px;
            overflow: hidden;
        }

        .vehicle-preview-thumb {
            width: 52px;
            height: 40px;
            padding: 0;
            border: 2px solid transparent;
            border-radius: 8px;
            background: #fff;
            overflow: hidden;
        }

        .vehicle-preview-thumb img {
            display: block;
            width: 48px !important;
            height: 36px !important;
            max-width: 48px !important;
            max-height: 36px !important;
            object-fit: contain !important;
        }

        .vehicle-preview-thumb.is-active,
        .vehicle-gallery figure.is-selected {
            border-color: #0f172a;
        }

        .vehicle-gallery figure {
            cursor: pointer;
            border: 2px solid transparent;
        }

        .brand-preview-name {
            color: #0f172a;
            font-size: 18px;
            font-weight: 700;
        }

        .type-preview-description {
            color: #64748b;
            font-size: 13px;
        }

        .vehicle-color-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }

        .vehicle-color-chip i,
        .color-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 1px solid #cbd5e1;
            display: inline-block;
        }

        .frmVehiculo .form-actions {
            margin-top: 16px;
        }

        .vehicle-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(96px, 1fr));
            gap: 8px;
            margin-top: 10px;
        }

        .vehicle-gallery figure {
            position: relative;
            margin: 0;
            height: 72px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fff;
            overflow: hidden;
        }

        .vehicle-gallery img {
            display: block;
            width: 100% !important;
            height: 72px !important;
            max-height: 72px !important;
            object-fit: contain !important;
        }

        .vehicle-thumb {
            display: block;
            width: 42px !important;
            height: 28px !important;
            max-width: 42px !important;
            max-height: 28px !important;
            object-fit: contain !important;
            border-radius: 4px;
            background: #fff;
        }

        .btn-remove-image {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 22px;
            height: 22px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: rgba(15, 23, 42, .72);
            color: #fff;
            line-height: 22px;
            font-size: 14px;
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

        function catalogo() {
            try {
                return JSON.parse($('#vehicleCatalog').text() || '{}');
            } catch (e) {
                return { brands: [], models: [], colors: [] };
            }
        }

        function filtrarModelos() {
            var data = catalogo();
            var brandId = String($('#brand_id').val() || '');
            var selected = String($('#model_id').data('selected') || $('#model_id').val() || '');
            var select = $('#model_id');

            select.empty().append('<option value="">Seleccione un modelo</option>');
            (data.models || []).filter(function(model) {
                return String(model.brand_id) === brandId;
            }).forEach(function(model) {
                select.append('<option value="' + model.id + '">' + escapeHtml(model.name) + '</option>');
            });

            if (selected && select.find('option[value="' + selected + '"]').length) {
                select.val(selected);
            }

            $('#model_id').data('selected', '');
        }

        function actualizarVista() {
            var data = catalogo();
            var brand = (data.brands || []).find(function(item) {
                return String(item.id) === String($('#brand_id').val() || '');
            });
            var model = (data.models || []).find(function(item) {
                return String(item.id) === String($('#model_id').val() || '');
            });
            var color = (data.colors || []).find(function(item) {
                return String(item.id) === String($('#color_id').val() || '');
            });
            var name = ($('#vehicleName').val() || '').trim();
            var code = ($('#vehicleCode').val() || '').trim();
            var year = ($('#vehicleYear').val() || '').trim();

            mostrarFoto($('#vehiclePhotoPreview').attr('src') || '');
            $('#vehiclePreviewCode').text(code || 'SIN CÓDIGO');
            $('#vehiclePreviewName').text(name || 'Nuevo vehículo');
            $('#vehiclePreviewMeta').text([brand ? brand.name : '', model ? model.name : '', year].filter(Boolean).join(' · ') || 'Complete los datos');
            $('#vehicleColorSwatch').css('background', color && color.hex ? color.hex : '#e2e8f0');
            $('#vehicleColorName').text(color ? color.name : 'Sin color');
        }

        function fotosVehiculo() {
            return $('#vehicleGallery figure img').map(function() {
                return $(this).attr('src');
            }).get().filter(Boolean);
        }

        function mostrarFoto(src) {
            var photos = fotosVehiculo();

            if (!src || photos.indexOf(src) === -1) {
                src = photos[0] || '';
            }

            if (!src) {
                $('#vehiclePhotoPreview').addClass('d-none').removeAttr('src');
                $('#vehiclePhotoEmpty').removeClass('d-none');
            } else {
                $('#vehiclePhotoEmpty').addClass('d-none');
                $('#vehiclePhotoPreview').removeClass('d-none').attr('src', src);
            }

            $('#vehicleGallery figure').removeClass('is-selected');
            $('#vehicleGallery img').filter(function() {
                return $(this).attr('src') === src;
            }).first().closest('figure').addClass('is-selected');

            var thumbs = $('#vehiclePreviewThumbs').empty();

            photos.forEach(function(url) {
                thumbs.append(
                    '<button type="button" class="vehicle-preview-thumb' + (url === src ? ' is-active' : '') + '" data-src="' + url + '">' +
                    '<img src="' + url + '" alt="">' +
                    '</button>'
                );
            });
        }

        var vehiclesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.vehicles.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [{
                    data: 'code'
                },
                {
                    data: 'name'
                },
                {
                    data: 'year'
                },
                {
                    data: 'brand',
                    render: function(data, type, row) {
                        return '<span class="d-inline-flex align-items-center gap-2"><img src="' + escapeHtml(row.logo) +
                            '" alt="" style="width:36px;height:24px;object-fit:contain;">' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: 'model'
                },
                {
                    data: 'type'
                },
                {
                    data: 'color',
                    render: function(data, type, row) {
                        return '<span class="d-inline-flex align-items-center gap-2"><i class="color-dot" style="background:' +
                            escapeHtml(row.color_hex) + '"></i>' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: 'occupant_capacity'
                },
                {
                    data: 'images',
                    orderable: false,
                    render: function(data, type, row) {
                        if (!data || !data.length) {
                            return '<span class="text-muted">Sin imágenes</span>';
                        }

                        var thumbs = data.slice(0, 3).map(function(image) {
                            return '<img class="vehicle-thumb btn-view-gallery" src="' + escapeHtml(image.url) + '" alt="" data-vehicle-id="' + row.id + '" style="cursor: pointer;" title="Ver galería">';
                        }).join('');

                        if (data.length > 3) {
                            thumbs += '<span class="text-muted">+' + (data.length - 3) + '</span>';
                        }

                        return '<span class="d-inline-flex align-items-center gap-1">' + thumbs + '</span>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('vehicles.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('vehicles.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data +
                            '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('vehicles.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('vehicles.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data +
                            '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevoVehiculo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.vehicles.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo vehículo');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                    filtrarModelos();
                    actualizarVista();
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');

            $.ajax({
                url: "{{ route('admin.vehicles.edit', ['vehicle' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar vehículo');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                    filtrarModelos();
                    actualizarVista();
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('change', '#brand_id', function() {
            filtrarModelos();
            actualizarVista();
        });

        $(document).on('change input', '#model_id, #color_id, #vehicleCode, #vehicleName, #vehicleYear', actualizarVista);

        $(document).on('change', '#vehicleImages', function() {
            var gallery = $('#vehicleGallery');
            gallery.find('.is-pending').remove();

            Array.from(this.files || []).forEach(function(file, index) {
                var url = URL.createObjectURL(file);
                gallery.append(
                    '<figure class="is-pending" data-index="' + index + '">' +
                    '<img src="' + url + '" alt="">' +
                    '<button type="button" class="btn-remove-image btnQuitarPendiente" data-index="' + index + '" aria-label="Quitar imagen">&times;</button>' +
                    '</figure>'
                );
            });

            var primeraNueva = gallery.find('.is-pending img').first().attr('src') || '';
            mostrarFoto(primeraNueva);
        });

        $(document).on('click', '#vehicleGallery figure', function(e) {
            if ($(e.target).closest('.btn-remove-image').length) {
                return;
            }

            mostrarFoto($(this).find('img').attr('src'));
        });

        $(document).on('click', '.vehicle-preview-thumb', function() {
            mostrarFoto($(this).attr('data-src'));
        });

        $(document).on('click', '.btnQuitarPendiente', function() {
            var input = document.getElementById('vehicleImages');
            var removeAt = Number($(this).data('index'));
            var transfer = new DataTransfer();

            Array.from(input.files || []).forEach(function(file, index) {
                if (index !== removeAt) {
                    transfer.items.add(file);
                }
            });

            input.files = transfer.files;
            $(input).trigger('change');
        });

        $(document).on('click', '.btnEliminarImagen', function() {
            var button = $(this);
            var imageId = button.data('id');
            var vehicleId = $('#vehicleGallery').data('vehicle-id');

            Swal.fire({
                title: '¿Quitar esta imagen?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed || !vehicleId) {
                    return;
                }

                $.ajax({
                    url: "{{ url('admin/vehicles') }}/" + vehicleId + "/images/" + imageId,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        var siguiente = button.closest('figure').next('figure').find('img').attr('src')
                            || button.closest('figure').prev('figure').find('img').attr('src')
                            || '';

                        button.closest('figure').remove();
                        mostrarFoto(siguiente);
                        vehiclesTable.ajax.reload(null, false);

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            timer: 1400,
                            showConfirmButton: false,
                            icon: 'success',
                            title: fotosVehiculo().length ? (response.message || 'Imagen eliminada') : 'Sin imágenes'
                        });
                    },
                    error: function(err) {
                        Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                    }
                });
            });
        });

        $(document).on('submit', '#formModal .frmVehiculo', function(e) {
            e.preventDefault();

            var form = this;
            var $button = $(form).find('[type="submit"]');

            $button.prop('disabled', true);

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    $('#formModal').modal('hide');
                    vehiclesTable.ajax.reload(null, false);
                    Swal.fire({
                        title: 'Proceso exitoso',
                        text: response.message || 'Operación realizada correctamente.',
                        icon: 'success'
                    });
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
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
                    url: "{{ url('admin/vehicles') }}/" + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        vehiclesTable.ajax.reload(null, false);
                        Swal.fire({
                            title: 'Proceso exitoso',
                            text: response.message || 'Vehículo eliminado',
                            icon: 'success'
                        });
                    },
                    error: function(err) {
                        Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                    }
                });
            });
        });

        // Mostrar modal con carrusel al hacer clic en una miniatura
        $(document).on('click', '.btn-view-gallery', function() {
            var vehicleId = $(this).data('vehicle-id');
            var clickedSrc = $(this).attr('src');
            
            var rowData = vehiclesTable.rows().data().toArray().find(r => r.id === vehicleId);
            
            if (!rowData || !rowData.images || !rowData.images.length) return;

            var carouselInner = $('#carouselImages').empty();

            rowData.images.forEach(function(image, index) {
                var isActive = (image.url === clickedSrc) ? 'active' : '';
                carouselInner.append(
                    '<div class="carousel-item ' + isActive + '">' +
                        '<img src="' + image.url + '" class="d-block w-100" style="max-height: 80vh; object-fit: contain;" alt="Imagen del vehículo">' +
                    '</div>'
                );
            });

            if (rowData.images.length === 1) {
                $('.carousel-control-prev, .carousel-control-next').hide();
            } else {
                $('.carousel-control-prev, .carousel-control-next').show();
            }

            $('#galleryModal').modal('show');
        });
    </script>
@stop
