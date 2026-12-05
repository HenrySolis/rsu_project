{!! Form::model($attendance, ['route' => ['admin.attendances.update', $attendance], 'method' => 'put', 'class' => 'frmAttendance']) !!}
@include('admin.attendances.template.form')
<div class="form-group form-actions mt-3 border-top pt-3 d-flex justify-content-end flex-wrap gap-2">
    <button type="submit" class="btn btn-success" @disabled(!empty($editBlockedReason))><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cancelar</button>
</div>
{!! Form::close() !!}