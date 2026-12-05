{!! Form::model($vehicleType, ['route' => ['admin.vehicletypes.update', $vehicleType], 'method' => 'put', 'class' => 'frmTipo']) !!}
@include('admin.vehicletypes.template.form')
<div class="form-group form-actions mt-3 border-top pt-3 d-flex justify-content-end flex-wrap gap-2">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}
