window.rsuValidationMessage = function (response) {
    response = response || {};
    if (response.errors) {
        return Object.values(response.errors).flat().join('\n');
    }
    return response.message || 'Ocurrió un error inesperado.';
};

(function () {
    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k') {
            return;
        }
        e.preventDefault();
        var input = document.querySelector('.sidebar-menu-search input, .sidebar-search-input, .app-header input[type="search"]');
        if (input) {
            input.focus();
            if (input.select) {
                input.select();
            }
        }
    });

    var header = document.querySelector('.app-header .container-fluid, .app-header .navbar');
    if (header && !document.querySelector('[data-rsu-search]')) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'rsu-top-search';
        btn.setAttribute('data-rsu-search', '');
        btn.innerHTML = '<i class="bi bi-search"></i><span>Buscar en el catálogo...</span><kbd>Ctrl + K</kbd>';
        btn.addEventListener('click', function () {
            var input = document.querySelector('.sidebar-menu-search input, .sidebar-search-input');
            if (input) {
                input.focus();
            }
        });
        var nav = header.querySelector('.navbar-nav');
        if (nav && nav.parentNode) {
            nav.parentNode.insertBefore(btn, nav);
        }
    }
})();
