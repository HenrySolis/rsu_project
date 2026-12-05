@extends('adminlte::page')
@section('title', 'Lista de Motivos')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Lista de Motivos</h4>
        @can('reasons.create')
        <button type="button" class="btn btn-primary" id="btnNuevo"><i class="bi bi-plus-lg"></i> Nuevo Motivo</button>
        @endcan
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle" id="DataTable" style="width:100%">
            <thead><tr><th>Nombre</th><th>Descripción</th><th>Fecha creación</th><th>Fecha actualización</th><th>Acciones</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="formModal" data-bs-backdrop="static"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="formModalLabel"><i class="bi bi-list-check"></i> Nuevo Motivo</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"></div>
</div></div></div>
@stop
@section('js')
<script>
var table = $('#DataTable').DataTable({
    ajax: { url: "{{ route('admin.change-reasons.index') }}", dataSrc: 'data' },
    language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
    columns: [
        { data: 'name' }, { data: 'description' }, { data: 'created_at' }, { data: 'updated_at' },
        { data: 'id', orderable: false, visible: typeof rsuCan === 'function' && (rsuCan('reasons.edit') || rsuCan('reasons.delete')), render: function(id) {
            var html = '';
            if (typeof rsuCan === 'function' && rsuCan('reasons.edit')) {
                html += '<button class="btn btn-sm btn-warning btnEdit" data-id="'+id+'"><i class="bi bi-pencil-square"></i></button>';
            }
            if (typeof rsuCan === 'function' && rsuCan('reasons.delete')) {
                html += '<button class="btn btn-sm btn-danger btnDelete" data-id="'+id+'"><i class="bi bi-trash3"></i></button>';
            }
            return html ? '<div class="d-flex gap-1">'+html+'</div>' : '<span class="text-muted">-</span>';
        }}
    ]
});
function openForm(url, title){
    $.get(url).done(function(html){
        $('#formModalLabel').html(title);
        $('#formModal .modal-body').html(html);
        $('#formModal').modal('show');
    }).fail(function(err){
        var msg = window.rsuValidationMessage ? window.rsuValidationMessage(err.responseJSON) : ((err.responseJSON && err.responseJSON.message) || 'No se pudo cargar el formulario.');
        Swal.fire('Error', msg, 'error');
    });
}
$('#btnNuevo').on('click', function(){ openForm("{{ route('admin.change-reasons.create') }}", '<i class="bi bi-list-check"></i> Nuevo Motivo'); });
$(document).on('click', '.btnEdit', function(){ openForm("{{ url('admin/change-reasons') }}/"+$(this).data('id')+'/edit', '<i class="bi bi-list-check"></i> Editar Motivo'); });
$(document).on('submit', '.frmChangeReason', function(e){ e.preventDefault(); var f=this; $.ajax({ url:$(f).attr('action'), type:'POST', data:new FormData(f), processData:false, contentType:false })
    .done(function(r){ $('#formModal').modal('hide'); table.ajax.reload(null,false); Swal.fire('Proceso exitoso', r.message, 'success'); })
    .fail(function(err){ Swal.fire('Error', window.rsuValidationMessage(err.responseJSON), 'error'); }); });
$(document).on('click', '.btnDelete', function(){
    var id=$(this).data('id');
    Swal.fire({title:'¿Eliminar motivo?', icon:'warning', showCancelButton:true}).then(function(res){
        if(!res.isConfirmed) return;
        $.post("{{ url('admin/change-reasons') }}/"+id, {_method:'DELETE', _token:'{{ csrf_token() }}'}).done(function(r){
            table.ajax.reload(null,false); Swal.fire('Proceso exitoso', r.message, 'success');
        }).fail(function(err){ Swal.fire('Error', window.rsuValidationMessage(err.responseJSON), 'error'); });
    });
});
</script>
@stop
