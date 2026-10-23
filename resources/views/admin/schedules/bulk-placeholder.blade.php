@extends('adminlte::page')

@section('title', 'Programación Masiva')

@section('content')
    <div class="card">
        <div class="card-body">
            <h4>Programación Masiva</h4>
            <p class="text-muted mb-3">Esta opción permitirá generar varias programaciones en un solo proceso. Estará disponible en una siguiente iteración.</p>
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-primary">Volver a la lista</a>
        </div>
    </div>
@stop
