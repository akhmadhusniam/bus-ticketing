/* Tiketku — lapisan gerak "Papan Terminal" (DESIGN.md §7). Vanilla, tanpa dependensi. */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var canHover = window.matchMedia('(hover: hover)').matches;
    var FLAP_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    function randomChar() {
        return FLAP_CHARS.charAt(Math.floor(Math.random() * FLAP_CHARS.length));
    }

    /* Reveal sekali saat masuk viewport. */
    function initReveal() {
        var targets = document.querySelectorAll('.reveal, .section-title, [data-countup], [data-footer], [data-board]');
        if (!('IntersectionObserver' in window) || reduceMotion) {
            targets.forEach(function (el) { el.classList.add('is-in'); onEnter(el); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-in');
                onEnter(entry.target);
                io.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -10% 0px' });
        targets.forEach(function (el) { io.observe(el); });
    }

    function onEnter(el) {
        if (el.hasAttribute('data-countup')) countUp(el);
        if (el.hasAttribute('data-board')) startBoard(el);
    }

    /* Header mengecil + paralaks garis hero, di-throttle rAF. */
    function initScroll() {
        var header = document.querySelector('.site-header');
        var lines = document.querySelector('.hero-lines');
        var ticking = false;
        function update() {
            if (header) header.classList.toggle('is-scrolled', window.scrollY > 8);
            if (lines && !reduceMotion) lines.style.setProperty('--py', (window.scrollY * 0.25).toFixed(1) + 'px');
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(update);
        }, { passive: true });
        update();
    }

    /* H1 split-flap: bungkus tiap huruf; kata tetap utuh agar tidak patah baris. */
    function initFlipTitle() {
        document.querySelectorAll('.flip-title').forEach(function (title) {
            var label = title.textContent.replace(/\s+/g, ' ').trim();
            var index = 0;
            title.setAttribute('aria-label', label);

            function split(node) {
                Array.prototype.slice.call(node.childNodes).forEach(function (child) {
                    if (child.nodeType === Node.ELEMENT_NODE) { split(child); return; }
                    if (child.nodeType !== Node.TEXT_NODE) return;
                    var frag = document.createDocumentFragment();
                    child.textContent.replace(/\s+/g, ' ').split(/(\s)/).forEach(function (part) {
                        if (part === '') return;
                        if (part === ' ') { frag.appendChild(document.createTextNode(' ')); return; }
                        var word = document.createElement('span');
                        word.className = 'word';
                        word.setAttribute('aria-hidden', 'true');
                        Array.prototype.forEach.call(part, function (ch) {
                            var span = document.createElement('span');
                            span.className = 'ch';
                            span.style.setProperty('--i', index++);
                            span.textContent = ch;
                            word.appendChild(span);
                        });
                        frag.appendChild(word);
                    });
                    node.replaceChild(frag, child);
                });
            }

            if (!reduceMotion) split(title);
            title.classList.add('is-ready');
        });
    }

    /* Scramble: huruf acak lalu mengunci ke teks asli. */
    function scramble(el, duration) {
        var finalText = el.getAttribute('data-text') || el.textContent;
        el.setAttribute('data-text', finalText);
        if (reduceMotion) { el.textContent = finalText; return; }
        var start = null;
        var total = duration || 600;
        function frame(now) {
            if (start === null) start = now;
            var progress = Math.min(1, (now - start) / total);
            var locked = Math.floor(finalText.length * progress);
            var out = '';
            for (var i = 0; i < finalText.length; i++) {
                var ch = finalText.charAt(i);
                out += (i < locked || /[\s·→,.-]/.test(ch)) ? ch : randomChar();
            }
            el.textContent = out;
            if (progress < 1) window.requestAnimationFrame(frame);
        }
        window.requestAnimationFrame(frame);
    }

    function initScramble() {
        document.querySelectorAll('.hero-eyebrow[data-scramble]').forEach(function (el) { scramble(el, 700); });
    }

    /* Ubin split-flap untuk jam di papan. */
    function buildFlaps(el) {
        var text = el.getAttribute('data-text') || el.textContent.trim();
        el.setAttribute('data-text', text);
        el.textContent = '';
        var label = document.createElement('span');
        label.className = 'visually-hidden';
        label.textContent = text;
        el.appendChild(label);
        Array.prototype.forEach.call(text, function (ch) {
            var tile = document.createElement('span');
            tile.className = ch === ':' ? 'flap flap-sep' : 'flap';
            tile.setAttribute('aria-hidden', 'true');
            tile.textContent = ch;
            el.appendChild(tile);
        });
    }

    function flipTiles(el) {
        var tiles = el.querySelectorAll('.flap:not(.flap-sep)');
        var text = (el.getAttribute('data-text') || '').replace(':', '');
        tiles.forEach(function (tile, i) {
            var spins = reduceMotion ? 0 : 3 + (i % 3);
            var target = text.charAt(i);
            (function spin(left) {
                tile.classList.remove('is-flipping');
                void tile.offsetWidth;
                tile.textContent = left > 0 ? String(Math.floor(Math.random() * 10)) : target;
                tile.classList.add('is-flipping');
                if (left > 0) window.setTimeout(function () { spin(left - 1); }, 70);
            })(spins);
        });
    }

    function startBoard(board) {
        var list = board.querySelector('[data-board-rows]');
        if (!list || board.getAttribute('data-started')) return;
        board.setAttribute('data-started', '1');

        list.querySelectorAll('[data-flap]').forEach(function (el) { buildFlaps(el); flipTiles(el); });
        list.querySelectorAll('[data-scramble]').forEach(function (el, i) {
            window.setTimeout(function () { scramble(el, 650); }, i * 90);
        });

        var rows = list.children;
        var visible = 5;
        if (reduceMotion || rows.length <= visible) return;

        // Rotasi tiap 6 detik, hanya saat tab aktif dan papan terlihat.
        var inView = true;
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) { inView = entries[0].isIntersecting; }).observe(board);
        }
        window.setInterval(function () {
            if (!inView || document.visibilityState !== 'visible') return;
            var first = rows[0];
            list.appendChild(first);
            Array.prototype.forEach.call(rows, function (row, i) { row.hidden = i >= visible; });
            var entering = rows[visible - 1];
            entering.querySelectorAll('[data-flap]').forEach(flipTiles);
            entering.querySelectorAll('[data-scramble]').forEach(function (el) { scramble(el, 500); });
            entering.classList.remove('is-entering');
            void entering.offsetWidth;
            entering.classList.add('is-entering');
        }, 6000);
    }

    /* Jam papan, dalam zona tampilan. */
    function initClock() {
        var clock = document.querySelector('[data-clock]');
        if (!clock) return;
        var zone = clock.getAttribute('data-timezone') || undefined;
        function tick() {
            try {
                clock.textContent = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: zone })
                    .format(new Date()).replace('.', ':');
            } catch (error) { /* zona tidak dikenal: biarkan nilai server */ }
        }
        tick();
        window.setInterval(tick, 15000);
    }

    /* Angka statistik menghitung naik. */
    function countUp(root) {
        root.querySelectorAll('.trust-item strong').forEach(function (el) {
            var textNode = el.firstChild;
            if (!textNode || textNode.nodeType !== Node.TEXT_NODE) return;
            var raw = textNode.textContent.trim();
            var target = parseFloat(raw.replace(',', '.'));
            if (isNaN(target) || reduceMotion) return;
            var decimals = (raw.split(/[.,]/)[1] || '').length;
            var start = null;
            function frame(now) {
                if (start === null) start = now;
                var p = Math.min(1, (now - start) / 900);
                var eased = 1 - Math.pow(1 - p, 3);
                textNode.textContent = (target * eased).toFixed(decimals);
                if (p < 1) window.requestAnimationFrame(frame);
                else textNode.textContent = raw;
            }
            window.requestAnimationFrame(frame);
        });
    }

    /* Sorotan kursor pada kartu rute. */
    function initSpotlight() {
        if (!canHover || reduceMotion) return;
        document.querySelectorAll('.spot').forEach(function (card) {
            var pending = null;
            card.addEventListener('pointermove', function (event) {
                pending = event;
                if (card._raf) return;
                card._raf = window.requestAnimationFrame(function () {
                    var rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', (pending.clientX - rect.left) + 'px');
                    card.style.setProperty('--my', (pending.clientY - rect.top) + 'px');
                    card._raf = null;
                });
            });
        });
    }

    /* E-tiket: klik kode booking untuk menyalin, muncul cap stempel. */
    function initCopyStamp() {
        document.querySelectorAll('[data-copy-code]').forEach(function (button) {
            button.addEventListener('click', function () {
                var code = button.getAttribute('data-copy-code');
                var done = function () {
                    button.classList.remove('is-stamped');
                    void button.offsetWidth;
                    button.classList.add('is-stamped');
                    if (window.TiketkuToast) window.TiketkuToast.show('Kode ' + code + ' disalin.', 'success');
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(code).then(done, done);
                } else {
                    var helper = document.createElement('textarea');
                    helper.value = code;
                    helper.setAttribute('readonly', '');
                    helper.style.position = 'fixed';
                    helper.style.opacity = '0';
                    document.body.appendChild(helper);
                    helper.select();
                    try { document.execCommand('copy'); } catch (error) { /* abaikan */ }
                    document.body.removeChild(helper);
                    done();
                }
            });
        });
    }

    function init() {
        document.documentElement.classList.add('js');
        initFlipTitle();
        initScramble();
        initScroll();
        initReveal();
        initClock();
        initSpotlight();
        initCopyStamp();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
