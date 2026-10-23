{!! Form::model($holiday, ['route' => ['admin.holidays.update', $holiday], 'method' => 'PUT', 'class' => 'frmHoliday']) !!}
@include('admin.holidays.template.form')
<div class="d-flex justify-content-end flex-wrap gap-2 mt-4 holiday-form-actions">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
        <i class="bi bi-x-lg"></i> Cancelar
    </button>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-floppy-fill"></i> Guardar
    </button>
</div>
{!! Form::close() !!}
