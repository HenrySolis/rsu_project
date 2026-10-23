{!! Form::model($schedule, ['route' => ['admin.schedules.update', $schedule], 'method' => 'PUT', 'class' => 'frmSchedule']) !!}
<input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
@include('admin.schedules.template.form')
<div class="d-flex justify-content-end flex-wrap gap-2 mt-4 pt-3 border-top">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
    <button type="submit" class="btn btn-primary" id="btnSaveSchedule" disabled><i class="bi bi-floppy-fill"></i> Guardar</button>
</div>
{!! Form::close() !!}
