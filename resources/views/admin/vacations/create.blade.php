{!! Form::open(['route' => 'admin.vacations.store', 'class' => 'frmVacation vacation-form']) !!}
@include('admin.vacations.template.form')
<div class="form-group form-actions">
    <button type="submit" class="btn btn-success"><i class="bi bi-floppy-fill"></i> Registrar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}