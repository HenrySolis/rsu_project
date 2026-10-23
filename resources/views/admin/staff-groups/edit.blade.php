{!! Form::model($staffGroup, [
    'route' => ['admin.staff-groups.update', $staffGroup],
    'method' => 'PUT',
    'class' => 'frmStaffGroup',
    'data-bootstrap' => json_encode($formBootstrap),
]) !!}
@include('admin.staff-groups.template.form')
<div class="d-flex justify-content-end flex-wrap gap-2 mt-4 pt-3 border-top">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
        <i class="bi bi-x-lg"></i> Cancelar
    </button>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-floppy-fill"></i> Actualizar Grupo
    </button>
</div>
{!! Form::close() !!}
