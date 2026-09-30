{!! Form::model($brand, ['route' => ['admin.brands.update', $brand], 'method' => 'put', 'files' => true, 'class' => 'frmMarca']) !!}
@include('admin.brands.template.form')
<div class="form-group form-actions">
    <button type="submit" class="btn btn-success"><i class="bi bi-pencil-square"></i> Actualizar</button>
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i>
        Cancelar</button>
</div>
{!! Form::close() !!}
