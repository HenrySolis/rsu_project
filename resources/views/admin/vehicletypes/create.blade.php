{!! Form::open(['route' => 'admin.vehicletypes.store', 'class' => 'frmTipo']) !!}
@include('admin.vehicletypes.template.form')
<div class="form-group form-actions">
    <button type="submit" class="btn btn-success"><i class="bi bi-floppy-fill"></i> Registrar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}
