@extends('adminlte::page')
@section('title', 'Cambios de Programaciones')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Cambios de Programaciones</h4>
    @can('scheduling-changes.create')
    <button type="button" class="btn btn-primary" id="btnBulk"><i class="bi bi-plus-lg"></i> Nuevo Cambio Masivo</button>
    @endcan
</div>
<div class="card mb-3"><div class="card-body">
    <form id="changeFilters" class="row g-3 align-items-end">
        <div class="col-md-3"><label class="form-label">Fecha inicio</label><input type="date" id="filterStart" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Fecha fin</label><input type="date" id="filterEnd" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Tipo de cambio</label>
            <select id="filterType" class="form-select">
                <option value="all">Todos los tipos</option>
                <option value="Turno">Turno</option>
                <option value="Conductor">Conductor</option>
                <option value="Ocupante">Ocupante</option>
                <option value="Vehículo">Vehículo</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary" id="btnClear"><i class="bi bi-x-circle"></i> Limpiar</button>
        </div>
    </form>
</div></div>
<div class="card"><div class="card-body table-responsive">
    <table class="table table-striped align-middle" id="DataTable" style="width:100%">
        <thead><tr><th>Tipo</th><th>Fecha cambio</th><th>Antes</th><th>Después</th><th>Realizado por</th><th>Acciones</th></tr></thead>
        <tbody></tbody>
    </table>
</div></div>
<div class="modal fade" id="formModal" data-bs-backdrop="static"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title"><i class="bi bi-arrow-left-right"></i> Cambio Masivo</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"></div>
</div></div></div>
<div class="modal fade" id="confirmModal" data-bs-backdrop="static"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0 shadow">
    <div class="modal-header border-bottom bg-white py-3 px-4 position-relative justify-content-center">
        <div class="text-center">
            <h5 class="modal-title fw-bold mb-0">Resumen de la operación</h5>
            <small class="text-muted">Revise cuidadosamente los detalles antes de proceder</small>
        </div>
        <button type="button" class="btn-close position-absolute end-0 me-3" data-bs-dismiss="modal" aria-label="Cerrar"></button>
    </div>
    <div class="modal-body p-4 bg-light-subtle" id="confirmBody"></div>
    <div class="modal-footer border-top bg-white justify-content-end gap-2 py-3"><button type="button" class="btn btn-outline-danger px-4" data-bs-dismiss="modal"><i class="bi bi-slash-circle"></i> Cancelar</button><button type="button" class="btn btn-primary px-4" id="btnConfirmSave"><i class="bi bi-play-circle-fill"></i> Confirmar</button></div>
</div></div></div>
@stop
@section('js')
<script src="{{ asset('js/schedule-bulk-change.js') }}?v={{ filemtime(public_path('js/schedule-bulk-change.js')) }}"></script>
<script>
window.changesTable = $('#DataTable').DataTable({
    ajax: { url: "{{ route('admin.schedule-changes.index') }}", data: function(d){
        d.start_date = $('#filterStart').val(); d.end_date = $('#filterEnd').val(); d.change_type = $('#filterType').val();
    }, dataSrc: 'data' },
    language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
    order: [[1,'desc']],
    columns: [
        { data: 'change_type', render: function(d){ return '<span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> '+d+'</span>'; } },
        { data: 'created_at' },
        { data: 'before_summary' },
        { data: 'after_summary' },
        { data: 'performed_by', render: function(d, t, row){ return '<div><i class="bi bi-person-gear"></i> '+d+'<br><small class="text-muted">'+row.performed_email+'</small></div>'; } },
        { data: 'id', orderable:false, render: function(id){
            var html = '<a class="btn btn-sm btn-primary" href="{{ url('admin/schedule-changes') }}/'+id+'"><i class="bi bi-eye"></i></a>';
            if (typeof rsuCan === 'function' && rsuCan('scheduling-changes.delete')) {
                html += '<button class="btn btn-sm btn-danger btnDeleteChange" data-id="'+id+'"><i class="bi bi-trash3"></i></button>';
            }
            return '<div class="d-flex gap-1">'+html+'</div>';
        }}
    ]
});
$('#changeFilters').on('submit', function(e){ e.preventDefault(); changesTable.ajax.reload(); });
$('#btnClear').on('click', function(){ $('#filterStart,#filterEnd').val(''); $('#filterType').val('all'); changesTable.ajax.reload(); });
$('#btnBulk').on('click', function(){
    $.get("{{ route('admin.schedule-changes.create') }}").done(function(html){
        $('#formModal .modal-body').html(html); $('#formModal').modal('show'); if(window.initBulkChangeForm) window.initBulkChangeForm();
    }).fail(function(err){
        var msg = window.rsuValidationMessage ? window.rsuValidationMessage(err.responseJSON) : ((err.responseJSON && err.responseJSON.message) || 'No se pudo abrir el formulario de cambio masivo.');
        Swal.fire('Error', msg, 'error');
    });
});
$(document).on('click', '.btnDeleteChange', function(){
    var id=$(this).data('id');
    Swal.fire({
        title:'¿Eliminar y revertir este cambio?',
        text:'Se restaurarán los valores anteriores en las programaciones afectadas y se eliminará el registro del cambio.',
        icon:'warning',
        showCancelButton:true,
        confirmButtonText:'Sí, revertir y eliminar',
        cancelButtonText:'Cancelar'
    }).then(function(res){
        if(!res.isConfirmed)return;
        $.post("{{ url('admin/schedule-changes') }}/"+id,{_method:'DELETE',_token:'{{ csrf_token() }}'}).done(function(r){
            changesTable.ajax.reload(null,false); Swal.fire('Proceso exitoso', r.message, 'success');
        }).fail(function(err){
            var msg = window.rsuValidationMessage ? window.rsuValidationMessage(err.responseJSON) : ((err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'No se pudo revertir el cambio.');
            Swal.fire({icon:'error', title:'No se pudo revertir', text:msg});
        });
    });
});
</script>
@stop
