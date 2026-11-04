(function () {
    function clearSidebarSyncState() {
        var menu = document.getElementById('adminlte-sidebar-menu');
        if (menu) {
            menu.classList.remove('rsu-sidebar-syncing');
        }
    }

    function reinitSidebarTree() {
        if (typeof window.adminlte !== 'undefined' && typeof window.adminlte.Treeview === 'function') {
            document.querySelectorAll('[data-lte-toggle="treeview"]').forEach(function (el) {
                try {
                    window.adminlte.Treeview(el);
                } catch (e) {
                    /* ignore */
                }
            });
        }
    }

    window.rsuReloadSidebar = function () {
        var url = window.RSU_SIDEBAR_URL;
        if (!url) {
            return Promise.resolve(false);
        }

        var menu = document.getElementById('adminlte-sidebar-menu');
        if (menu) {
            menu.classList.add('rsu-sidebar-syncing');
        }

        return fetch(url, {
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('sidebar');
                }
                return response.text();
            })
            .then(function (html) {
                if (menu) {
                    menu.innerHTML = html;
                    reinitSidebarTree();
                }
                return true;
            })
            .catch(function () {
                return false;
            })
            .finally(function () {
                clearSidebarSyncState();
            });
    };

    window.rsuApplyPermissionsPayload = function (payload) {
        if (payload && Array.isArray(payload.permissions)) {
            window.RSU_PERMISSIONS = payload.permissions;
        }
        var authId = window.RSU_AUTH_USER_ID;
        if (!authId || !payload || payload.user_id !== authId) {
            return Promise.resolve(false);
        }
        return window.rsuReloadSidebar();
    };
})();
