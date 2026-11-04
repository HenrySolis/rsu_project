@auth
<script>
    window.RSU_AUTH_USER_ID = @json(auth()->id());
    window.RSU_SIDEBAR_URL = @json(route('admin.session.sidebar'));
    window.RSU_PERMISSIONS = @json(rsu_permission_names());
    window.rsuCan = function (permission) {
        return Array.isArray(window.RSU_PERMISSIONS) && window.RSU_PERMISSIONS.includes(permission);
    };

    window.refreshRsuPermissions = function () {
        return fetch(@json(route('admin.session.permissions')), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                if (data && Array.isArray(data.permissions)) {
                    window.RSU_PERMISSIONS = data.permissions;
                }
                if (typeof window.rsuReloadSidebar === 'function') {
                    return window.rsuReloadSidebar().then(function () { return window.RSU_PERMISSIONS; });
                }
                return window.RSU_PERMISSIONS;
            })
            .catch(function () { return window.RSU_PERMISSIONS; });
    };

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && typeof window.refreshRsuPermissions === 'function') {
            window.refreshRsuPermissions();
        }
    });
</script>
@endauth
