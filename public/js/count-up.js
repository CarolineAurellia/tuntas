/*
 * Animasi saat di-scroll: diputar ulang setiap kali elemen masuk ke layar.
 * - Angka berjalan dari 0: <span data-count-to="1284" data-decimals="1" data-suffix="%">1.284</span>
 * - Lingkaran (donut) terisi hijau: <circle data-ring-from="289" data-ring-to="63" ...>
 * Isi awal di HTML tetap nilai sebenarnya, jadi tanpa JavaScript tampilannya tetap benar.
 * - data-count-once="kunci": berjalan sekali saja per sesi selama nilainya sama (mis. saldo poin saat berpindah tab).
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var RING_DURATION = 1600;

    function format(value, decimals) {
        return value.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }

    function render(element, value) {
        var decimals = parseInt(element.dataset.decimals || '0', 10);
        var number = element.querySelector('[data-count-number]');
        if (number) {
            number.textContent = format(value, decimals);
        } else {
            element.textContent = (element.dataset.prefix || '') + format(value, decimals) + (element.dataset.suffix || '');
        }
    }

    function runNumber(element) {
        var target = parseFloat(element.dataset.countTo);
        // Lebih lama untuk angka besar, tapi tetap terasa cepat
        var duration = Math.min(2000, 1300 + target * 3);
        var start = null;
        var token = {};
        element._countToken = token;

        function step(timestamp) {
            if (element._countToken !== token) {
                return;
            }
            if (start === null) {
                start = timestamp;
            }
            var progress = Math.min(1, (timestamp - start) / duration);
            // easeOutQuart: cepat di awal, melambat halus di akhir
            var eased = 1 - Math.pow(1 - progress, 4);
            render(element, target * eased);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        }

        window.requestAnimationFrame(step);
    }

    function resetNumber(element) {
        element._countToken = null;
        render(element, 0);
    }

    function runRing(element) {
        // Dua frame supaya posisi kosong sudah tergambar sebelum transisi dimulai
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                element.style.transition = 'stroke-dashoffset ' + RING_DURATION + 'ms cubic-bezier(.22, 1, .36, 1)';
                element.setAttribute('stroke-dashoffset', element.dataset.ringTo);
            });
        });
    }

    function resetRing(element) {
        element.style.transition = 'none';
        element.setAttribute('stroke-dashoffset', element.dataset.ringFrom);
    }

    function init() {
        var numbers = Array.prototype.slice.call(document.querySelectorAll('[data-count-to]'));
        var rings = Array.prototype.slice.call(document.querySelectorAll('[data-ring-to]'));
        if ((!numbers.length && !rings.length) || reduceMotion || !('IntersectionObserver' in window)) {
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var element = entry.target;
                var isRing = element.hasAttribute('data-ring-to');
                if (entry.isIntersecting && entry.intersectionRatio >= 0.4 && !element._shown) {
                    element._shown = true;
                    if (isRing) { runRing(element); } else { runNumber(element); }
                } else if (!entry.isIntersecting && element._shown) {
                    // Sudah keluar layar: kembalikan ke awal supaya berjalan lagi saat terlihat
                    element._shown = false;
                    if (isRing) { resetRing(element); } else { resetNumber(element); }
                }
            });
        }, { threshold: [0, 0.4] });

        numbers.forEach(function (element) {
            var once = element.dataset.countOnce;
            if (once) {
                var key = 'tn-count:' + once, seen = null;
                try { seen = window.sessionStorage.getItem(key); window.sessionStorage.setItem(key, element.dataset.countTo); } catch (e) { /* storage tidak tersedia */ }
                // Nilai sama dengan yang terakhir dilihat: angka tetap, tidak dihitung ulang dari 0
                if (seen === element.dataset.countTo) { return; }
            }
            resetNumber(element);
            observer.observe(element);
        });
        rings.forEach(function (element) {
            resetRing(element);
            observer.observe(element);
        });
    }

    // Tunggu layar pembuka selesai supaya angka berjalan saat benar-benar terlihat
    function start() {
        if (document.documentElement.classList.contains('tn-splash-active')) {
            document.addEventListener('tn:splash-done', init, { once: true });
        } else {
            init();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
