{!! Form::model($employee, ['route' => ['admin.employees.update', $employee], 'method' => 'put', 'files' => true, 'class' => 'frmEmployee']) !!}
@include('admin.employees.template.form')
<div class="form-group form-actions mt-3">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}