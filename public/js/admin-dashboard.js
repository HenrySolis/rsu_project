(function () {
    'use strict';

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var typingGeneration = 0;

    function runTypingAnimation() {
        var scope = document.querySelector('.rsu-dash-full');
        if (!scope) {
            return;
        }

        var nodes = Array.prototype.slice.call(scope.querySelectorAll('[data-typing-text]'));
        if (!nodes.length) {
            return;
        }

        nodes.sort(function (a, b) {
            return Number(a.getAttribute('data-typing-order') || 0) - Number(b.getAttribute('data-typing-order') || 0);
        });

        // El saludo siempre se anima (también con "reducir movimiento" del SO).
        var generation = ++typingGeneration;
        var charMs = reduced ? 65 : 105;
        var gapMs = 650;
        var holdMs = 3200;

        function resetTypingNodes() {
            nodes.forEach(function (node) {
                node.classList.remove('rsu-typing-active', 'rsu-typing-done', 'rsu-typing-last');
            });
        }

        function typeLine(node, isLast) {
            return new Promise(function (resolve) {
                if (generation !== typingGeneration) {
                    resolve();
                    return;
                }

                var full = node.getAttribute('data-typing-text') || '';
                var textEl = document.createElement('span');
                textEl.className = 'rsu-typing-text';
                var cursor = document.createElement('span');
                cursor.className = 'rsu-typing-cursor';
                cursor.setAttribute('aria-hidden', 'true');

                node.textContent = '';
                node.appendChild(textEl);
                node.appendChild(cursor);
                node.classList.add('rsu-typing-active');

                var index = 0;

                function tick() {
                    if (generation !== typingGeneration) {
                        resolve();
                        return;
                    }

                    if (index < full.length) {
                        index += 1;
                        textEl.textContent = full.slice(0, index);
                        window.setTimeout(tick, charMs);
                        return;
                    }

                    node.classList.remove('rsu-typing-active');
                    node.classList.add('rsu-typing-done');
                    if (isLast) {
                        node.classList.add('rsu-typing-last');
                    }
                    window.setTimeout(resolve, gapMs);
                }

                tick();
            });
        }

        function runCycle() {
            if (generation !== typingGeneration) {
                return;
            }

            resetTypingNodes();
            nodes.forEach(function (node) {
                node.textContent = '';
            });

            nodes.reduce(function (chain, node, index) {
                return chain.then(function () {
                    return typeLine(node, index === nodes.length - 1);
                });
            }, Promise.resolve()).then(function () {
                if (generation !== typingGeneration) {
                    return;
                }
                window.setTimeout(runCycle, holdMs);
            });
        }

        runCycle();
    }

    function initCounts() {
        document.querySelectorAll('.rsu-dash-full [data-count]').forEach(function (el) {
            if (el.dataset.rsuCounted === '1') {
                return;
            }
            el.dataset.rsuCounted = '1';

            var target = Number(el.getAttribute('data-count') || 0);
            if (reduced) {
                el.textContent = String(target);
                return;
            }

            var duration = 700;
            var began = performance.now();

            function tick(now) {
                var p = Math.min(1, (now - began) / duration);
                el.textContent = String(Math.round(target * p));
                if (p < 1) {
                    requestAnimationFrame(tick);
                }
            }

            requestAnimationFrame(tick);
        });
    }

    function initReveal() {
        if (!('IntersectionObserver' in window)) {
            document.querySelectorAll('.rsu-dash-full .rsu-stat[data-reveal]').forEach(function (node) {
                node.classList.add('is-visible');
            });
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        document.querySelectorAll('.rsu-dash-full .rsu-stat[data-reveal]').forEach(function (node, index) {
            node.style.transitionDelay = (index * 80) + 'ms';
            io.observe(node);
        });
    }

    function initCarousel() {
        document.querySelectorAll('.rsu-dash-full [data-carousel]').forEach(function (wrap) {
            if (wrap.dataset.rsuCarouselBound === '1') {
                return;
            }
            wrap.dataset.rsuCarouselBound = '1';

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

            if (prev) {
                prev.addEventListener('click', function () { step(-1); });
            }
            if (next) {
                next.addEventListener('click', function () { step(1); });
            }
        });
    }

    function initDashboard() {
        if (!document.querySelector('.rsu-dash-full')) {
            return;
        }
        runTypingAnimation();
        initCounts();
        initReveal();
        initCarousel();
    }

    if (typeof window._AdminLTE_Ready === 'function') {
        window._AdminLTE_Ready(initDashboard);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboard, { once: true });
    } else {
        initDashboard();
    }

    document.addEventListener('turbo:load', initDashboard);
    document.addEventListener('turbo:render', initDashboard);
})();
