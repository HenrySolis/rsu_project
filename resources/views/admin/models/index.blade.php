@extends('adminlte::page')

@section('title', 'Proyecto RSU')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Marcas</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                <button type="button" class="btn btn-success" id="btnNuevo">
                    <i class="bi bi-cloud-plus"></i> Nueva Marca
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Creación</th>
                        <th>Actualización</th>
                        <th width="20">Edit</th>
                        <th Width="20">Elim</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($brands as $brand)
                        @php
                            $brandLogo = null;
                            if (!empty($brand->logo)) {
                                $brandLogo = preg_match('/^[A-Za-z]:[\\\\\/]/', $brand->logo) ? '' : $brand->logo;
                            }
                        @endphp
                        <tr>
                            <td>
                                <img src="{{ !empty($brandLogo) ? $brandLogo : asset('images/no-logo.svg') }}"
                                    alt="{{ $brand->name }}" style="width: 60px;height: 50px;">
                            </td>
                            <td>{{ $brand->name }}</td>
                            <td>{{ $brand->description }}</td>
                            <td>{{ $brand->created_at }}</td>
                            <td>{{ $brand->updated_at }}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary btnEditar" data-id="{{ $brand->id }}"><i
                                        class="bi bi-pencil-square"></i></button>
                            </td>
                            <td>
                                <form action="{{ route('admin.brands.destroy', $brand->id) }}" method="POST"
                                    class="frmEliminar">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i
                                            class="bi bi-trash3-fill"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <!-- Modal -->
    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Modal title</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ...
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    {{-- Add here extra stylesheets --}}
    {{-- <link rel="stylesheet" href="/css/admin_custom.css"> --}}
@stop

@section('js')

    <script>
        $(document).ready(function() {
            var table = $('#DataTable').DataTable({
                "language": {
                    "url": "https://cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
                }
            });
        });

        $('#btnNuevo').click(function() {
            $.ajax({
                url: "{{ route('admin.brands.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModal #formModalLabel').html('Nueva Marca');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');

                    $('#formModal form').on('submit', function() {
                        var form = $(this);
                        var formData = new FormData(this);

                        $.ajax({
                            url: form.attr('action'),
                            type: form.attr('method'),
                            data: formData,
                            processData: false,
                            contentType: false,
                            success: function(response) {
                                $('#formModal').modal('hide');
                                location.reload();
                                Swal.fire({
                                    title: 'Proceso exitoso',
                                    text: response.message ||
                                        'Operación realizada correctamente.',
                                    icon: 'success',
                                    draggable: true
                                });
                            },
                            error: function(err) {
                                var response = err.responseJSON || {};
                                var errorMessage = response.message ||
                                    'Ocurrió un error inesperado.';

                                Swal.fire({
                                    title: 'Ocurrió un error',
                                    text: errorMessage,
                                    icon: 'error',
                                    draggable: true
                                });
                            }
                        });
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
                    $('#formModal #formModalLabel').html('Editar Marca');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');

                    $('#formModal form').on('submit', function(e) {
                        e.preventDefault();
                        var form = $(this);
                        var formData = new FormData(this);

                        $.ajax({
                            url: form.attr('action'),
                            type: form.attr('method'),
                            data: formData,
                            processData: false,
                            contentType: false,
                            success: function(response) {
                                $('#formModal').modal('hide');
                                location.reload();
                                Swal.fire({
                                    title: 'Proceso exitoso',
                                    text: response.message ||
                                        'Operación realizada correctamente.',
                                    icon: 'success',
                                    draggable: true
                                });
                            },
                            error: function(err) {
                                var response = err.responseJSON || {};
                                var errorMessage = response.message ||
                                    'Ocurrió un error inesperado.';

                                Swal.fire({
                                    title: 'Ocurrió un error',
                                    text: errorMessage,
                                    icon: 'error',
                                    draggable: true
                                });
                            }
                        });
                    });
                }
            });
        });

        $(document).on('submit', '.frmEliminar', function(e) {
            e.preventDefault();
            var form = $(this);

            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>



    @if (session('success') != null)
        <script>
            Swal.fire({
                title: "Proceso exitoso",
                text: '{{ session('success') }}',
                icon: "success",
                draggable: true
            });
        </script>
    @endif

    @if (session('error') != null)
        <script>
            Swal.fire({
                title: "Ocurrio un error",
                text: '{{ session('error') }}',
                icon: "error",
                draggable: true
            });
        </script>
    @endif
@stop
