{!! Form::open(['route' => 'admin.change-reasons.store', 'class' => 'frmChangeReason']) !!}
@include('admin.change-reasons.template.form')
<div class="d-flex justify-content-end gap-2 mt-3">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button>
</div>
{!! Form::close() !!}
