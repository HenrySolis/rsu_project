{!! Form::model($zone, ['route' => ['admin.zones.update', $zone], 'method' => 'put', 'class' => 'frmZone zone-form']) !!}
@include('admin.zones.template.form')
<div class="form-group form-actions">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}