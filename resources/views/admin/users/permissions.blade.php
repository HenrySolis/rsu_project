@extends('adminlte::page')

@section('title', 'Permisos de Usuario')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/user-permissions.css') }}">
@stop

@section('content')
    <div class="rsu-perm-page">
        <div class="perm-head">
            <div>
                <h1><i class="bi bi-shield-lock-fill"></i> Permisos de Usuario</h1>
                <div class="user-meta">
                    {{ $user->name }} {{ $user->surnames }} — {{ $user->email }}
                </div>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver a Usuarios
            </a>
        </div>

        <form id="formPermisos" onsubmit="return false;">
            @csrf
            <div class="rsu-perm-banner">
                <span><i class="bi bi-sliders"></i> Configurar Permisos de Acceso</span>
                <label>
                    <input type="checkbox" id="selectAllGlobal" class="form-check-input">
                    Seleccionar Todos
                </label>
            </div>

            @if (! empty($isAdminUser))
                <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-shield-lock-fill fs-5"></i>
                    <div>
                        <strong>Rol Administrador protegido:</strong> Los permisos críticos de gestión de usuarios y permisos están bloqueados para evitar la revocación accidental del acceso administrativo.
                    </div>
                </div>
            @endif

            @foreach($modules as $module)
                @php
                    $modulePermNames = collect($module['groups'])
                        ->flatMap(fn ($g) => collect($g['permissions'])->pluck('name'))
                        ->all();
                @endphp
                <section class="rsu-perm-module" data-module-perms="{{ implode(',', $modulePermNames) }}">
                    <div class="rsu-perm-module-head">
                        <h3><i class="bi {{ $module['icon'] }} text-primary"></i> {{ $module['title'] }}</h3>
                        <label class="mb-0 small fw-semibold">
                            <input type="checkbox" class="form-check-input select-module-all me-1">
                            Todo
                        </label>
                    </div>

                    @foreach($module['groups'] as $group)
                        <div class="rsu-perm-group-title">{{ $group['title'] }}</div>
                        <div class="rsu-perm-grid">
                            @foreach($group['permissions'] as $perm)
                                @php
                                    $tone = $perm['tone'] ?? 'view';
                                    $icon = match ($tone) {
                                        'create' => 'bi-plus-lg',
                                        'edit' => 'bi-pencil-square',
                                        'delete' => 'bi-trash3',
                                        'manage' => 'bi-gear-fill',
                                        default => 'bi-eye-fill',
                                    };
                                    $isProtected = ! empty($isAdminUser) && in_array($perm['name'], $criticalAdminPermissions ?? [], true);
                                    $checked = $isProtected || in_array($perm['name'], $assigned, true);
                                @endphp
                                <label class="rsu-perm-card mb-0" @if($isProtected) title="Permiso crítico protegido para el rol Administrador" @endif>
                                    <span class="rsu-perm-icon tone-{{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                                    <span class="rsu-perm-copy">
                                        <strong>
                                            {{ $perm['label'] }}
                                            @if ($isProtected)
                                                <i class="bi bi-lock-fill text-muted ms-1"></i>
                                            @endif
                                        </strong>
                                        <small>{{ $perm['name'] }}</small>
                                    </span>
                                    @if ($isProtected)
                                        <input type="hidden" name="permissions[]" value="{{ $perm['name'] }}">
                                    @endif
                                    <input type="checkbox" class="form-check-input rsu-perm-check perm-checkbox"
                                           @if (! $isProtected) name="permissions[]" @endif
                                           value="{{ $perm['name'] }}"
                                           @checked($checked)
                                           @disabled($isProtected)>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </section>
            @endforeach

            <div class="text-end mb-4">
                <button type="button" class="btn btn-primary btn-lg" id="btnGuardarPermisos">
                    <i class="bi bi-check2-circle"></i> Guardar permisos
                </button>
            </div>
        </form>
    </div>
@stop

@section('js')
<script>
$(function () {
    function syncModuleAll($module) {
        const names = ($module.data('module-perms') || '').split(',').filter(Boolean);
        const $boxes = $module.find('.perm-checkbox');
        const allOn = names.length && names.every(n => $module.find(`.perm-checkbox[value="${n}"]`).is(':checked'));
        $module.find('.select-module-all').prop('checked', allOn);
    }

    function syncGlobalAll() {
        const $boxes = $('.perm-checkbox');
        $('#selectAllGlobal').prop('checked', $boxes.length && $boxes.filter(':checked').length === $boxes.length);
    }

    $('.select-module-all').on('change', function () {
        const on = $(this).is(':checked');
        $(this).closest('.rsu-perm-module').find('.perm-checkbox:not(:disabled)').prop('checked', on);
        syncModuleAll($(this).closest('.rsu-perm-module'));
        syncGlobalAll();
    });

    $('#selectAllGlobal').on('change', function () {
        const on = $(this).is(':checked');
        $('.perm-checkbox:not(:disabled)').prop('checked', on);
        $('.rsu-perm-module').each(function () { syncModuleAll($(this)); });
        syncGlobalAll();
    });

    $(document).on('change', '.perm-checkbox', function () {
        syncModuleAll($(this).closest('.rsu-perm-module'));
        syncGlobalAll();
    });

    $('.rsu-perm-module').each(function () { syncModuleAll($(this)); });
    syncGlobalAll();

    const targetUserId = {{ (int) $user->id }};
    const authUserId = {{ (int) auth()->id() }};
    const isOwnPermissions = targetUserId === authUserId;

    function rsuClearSidebarSyncOnly() {
        document.getElementById('adminlte-sidebar-menu')?.classList.remove('rsu-sidebar-syncing');
    }

    function rsuUnlockUiAfterToast() {
        rsuClearSidebarSyncOnly();
        document.body.classList.remove('swal2-shown', 'swal2-height-auto');
        document.body.style.removeProperty('padding-right');
        document.querySelector('.swal2-backdrop')?.remove();
    }

    function rsuToastSuccess(title, text) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: title,
            text: text || '',
            backdrop: false,
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
            didClose: rsuUnlockUiAfterToast,
        });
    }

    $('#btnGuardarPermisos').on('click', function () {
        const btn = $(this);
        btn.prop('disabled', true).addClass('is-saving')
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Guardando...');

        $.ajax({
            url: "{{ route('admin.users.permissions.update', $user->id) }}",
            type: 'POST',
            data: $('#formPermisos').serialize(),
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                const msg = res.message || 'Permisos actualizados correctamente.';
                rsuToastSuccess('Permisos aplicados', msg);

                if (isOwnPermissions) {
                    if (Array.isArray(res.permissions)) {
                        window.RSU_PERMISSIONS = res.permissions;
                    }
                    if (typeof window.rsuApplyPermissionsPayload === 'function') {
                        window.rsuApplyPermissionsPayload(res);
                    }
                } else if (typeof window.refreshRsuPermissions === 'function') {
                    window.refreshRsuPermissions();
                }
            },
            error: function (err) {
                const msg = err.responseJSON?.message || 'No se pudieron guardar los permisos.';
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: msg,
                    backdrop: false,
                    showConfirmButton: false,
                    timer: 4000,
                    didClose: rsuUnlockUiAfterToast,
                });
            },
            complete: function () {
                btn.prop('disabled', false).removeClass('is-saving')
                    .html('<i class="bi bi-check2-circle"></i> Guardar permisos');
                rsuClearSidebarSyncOnly();
            }
        });
    });
});
</script>
@stop
