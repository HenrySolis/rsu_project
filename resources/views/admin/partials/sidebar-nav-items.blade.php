@foreach ($sidebarMenuItems as $item)
    @include('adminlte::partials.sidebar.menu-item', ['item' => $item])
@endforeach
