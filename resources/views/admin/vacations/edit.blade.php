{!! Form::model($vacation, ['route' => ['admin.vacations.update', $vacation->id], 'method' => 'PUT', 'class' => 'frmVacation']) !!}
@include('admin.vacations.template.form')
<div class="form-group form-actions mt-3 border-top pt-3 text-end">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button>
</div>
{!! Form::close() !!}
