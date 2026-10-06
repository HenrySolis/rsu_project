{!! Form::model($employeeType, ['route' => ['admin.employeetypes.update', $employeeType], 'method' => 'put', 'class' => 'frmEmployeeType']) !!}
@include('admin.employeetypes.template.form')
<div class="form-group form-actions mt-3">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}