(function () {
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = Number(el.getAttribute('data-count') || 0);
        if (reduced) {
            el.textContent = String(target);
            return;
        }

        var start = 0;
        var duration = 700;
        var began = performance.now();

        function tick(now) {
            var p = Math.min(1, (now - began) / duration);
            var value = Math.round(start + (target - start) * p);
            el.textContent = String(value);
            if (p < 1) {
                requestAnimationFrame(tick);
            }
        }

        requestAnimationFrame(tick);
    });

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        document.querySelectorAll('.rsu-stat[data-reveal]').forEach(function (node, index) {
            node.style.transitionDelay = (index * 80) + 'ms';
            io.observe(node);
        });
    } else {
        document.querySelectorAll('.rsu-stat[data-reveal]').forEach(function (node) {
            node.classList.add('is-visible');
        });
    }

    document.querySelectorAll('[data-carousel]').forEach(function (wrap) {
        var track = wrap.querySelector('.rsu-carousel');
        var prev = wrap.querySelector('.rsu-carousel-btn.prev');
        var next = wrap.querySelector('.rsu-carousel-btn.next');
        if (!track) {
            return;
        }

        var step = function (dir) {
            var card = track.querySelector('.rsu-vcard');
            var amount = card ? card.getBoundingClientRect().width + 14 : 280;
            track.scrollBy({ left: dir * amount, behavior: reduced ? 'auto' : 'smooth' });
        };

        prev && prev.addEventListener('click', function () { step(-1); });
        next && next.addEventListener('click', function () { step(1); });
    });

    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k') {
            return;
        }
        e.preventDefault();
        var input = document.querySelector('.sidebar-menu-search input, .sidebar-search-input, input[type="search"]');
        if (input) {
            input.focus();
            input.select && input.select();
        }
    });
})();
