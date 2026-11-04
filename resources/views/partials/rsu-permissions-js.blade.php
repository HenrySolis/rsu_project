@auth
<script>
    window.RSU_PERMISSIONS = @json(rsu_permission_names());
    window.rsuCan = function (permission) {
        return Array.isArray(window.RSU_PERMISSIONS) && window.RSU_PERMISSIONS.includes(permission);
    };
</script>
@endauth
