{!! Form::model($vehicle, ['route' => ['admin.vehicles.update', $vehicle], 'method' => 'put', 'class' => 'frmVehiculo', 'files' => true]) !!}
@include('admin.vehicles.template.form')
<div class="form-group form-actions">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}
