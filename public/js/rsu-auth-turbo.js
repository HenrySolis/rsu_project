(function () {
    function clearTurboCache() {
        if (typeof window.Turbo !== 'undefined' && window.Turbo.cache) {
            window.Turbo.cache.clear();
        }
    }

    document.addEventListener('turbo:load', function () {
        if (document.body && document.body.dataset.rsuClearTurbo === '1') {
            clearTurboCache();
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.id === 'logout-form') {
            clearTurboCache();
        }
    });
})();
