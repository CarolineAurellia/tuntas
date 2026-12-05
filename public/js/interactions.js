/*
 * Interaksi umum di semua halaman:
 * - Kartu muncul halus (naik + memudar) saat di-scroll ke layar, berurutan dalam satu baris.
 * - Bar progres terisi dari 0 saat terlihat.
 * Tanpa JavaScript, atau jika pengguna memilih kurangi gerakan, semua tampil biasa.
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) {
        return;
    }

    var REVEAL_SELECTOR = [
        '.dash-card', '.feature-card', '.step-item', '.attention-card', '.task-card', '.success-card',
        '.reward-card', '.stat-tile', '.my-report', '.support-card', '.empty-state', '.settings-list',
        '.points-panel', '.card', '.page-head', '.support-steps', '.podium', '.auth-card',
        '.review-card', '.volunteer-row', '.volunteer-status', '.leader-panel', '.claim-card', '.action-panel',
        '.greet-hero', '.rank-hero', '.report-row', '.hbar-row',
    ].join(',');

    // Elemen yang posisinya diatur khusus jangan digeser
    var SKIP_SELECTOR = '.place-detail, .modal, .dropdown-menu, .offcanvas, [data-no-reveal]';

    function init() {
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var element = entry.target;
                    element.classList.add('is-visible');
                    revealObserver.unobserve(element);
                    // Setelah selesai muncul, lepas kelasnya supaya efek hover kartu kembali normal
                    var delay = parseInt(element.style.getPropertyValue('--reveal-delay'), 10) || 0;
                    window.setTimeout(function () {
                        element.classList.remove('reveal', 'is-visible');
                        element.style.removeProperty('--reveal-delay');
                    }, 750 + delay);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

        var lastParent = null;
        var indexInParent = 0;

        Array.prototype.forEach.call(document.querySelectorAll(REVEAL_SELECTOR), function (element) {
            // Lewati yang ada di dalam elemen lain yang juga dianimasikan, supaya tidak dobel
            if (element.closest(SKIP_SELECTOR) || element.parentElement.closest(REVEAL_SELECTOR)) {
                return;
            }
            // Yang sudah terlihat saat halaman dibuka tetap diam (misalnya saat pindah tab status),
            // hanya kartu di bawah layar yang muncul halus ketika di-scroll.
            if (element.getBoundingClientRect().top < window.innerHeight) {
                return;
            }
            // Kartu dalam satu kelompok muncul bergantian
            var group = element.closest('.row') || element.parentElement;
            indexInParent = group === lastParent ? indexInParent + 1 : 0;
            lastParent = group;
            element.style.setProperty('--reveal-delay', Math.min(indexInParent, 5) * 70 + 'ms');
            element.classList.add('reveal');
            revealObserver.observe(element);
        });

        // Bar progres: mulai dari 0 lalu terisi ke nilai sebenarnya
        var bars = Array.prototype.slice.call(document.querySelectorAll('.progress-bar'));
        var barObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var bar = entry.target;
                    window.requestAnimationFrame(function () {
                        bar.style.width = bar.dataset.targetWidth;
                    });
                    barObserver.unobserve(bar);
                }
            });
        }, { threshold: 0.3 });

        // Batang grafik di landing tumbuh dari bawah saat terlihat
        Array.prototype.forEach.call(document.querySelectorAll('.landing-bars'), function (chart) {
            chart.classList.add('is-waiting');
            var chartObserver = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    window.requestAnimationFrame(function () { chart.classList.remove('is-waiting'); });
                    chartObserver.disconnect();
                }
            }, { threshold: 0.3 });
            chartObserver.observe(chart);
        });

        bars.forEach(function (bar) {
            var width = bar.style.width;
            if (!width) {
                return;
            }
            bar.dataset.targetWidth = width;
            bar.style.transition = 'none';
            bar.style.width = '0%';
            // Paksa browser menggambar posisi 0 dulu, baru aktifkan transisi
            void bar.offsetWidth;
            bar.style.transition = '';
            barObserver.observe(bar);
        });
    }

    // ---------- Sentuhan kreatif ----------
    var SPOTLIGHT_SELECTOR = '.dash-card, .feature-card, .card, .reward-card, .support-card, .my-report, .step-item, .stat-tile, .attention-card';
    var canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;

    /** Sorotan cahaya yang mengikuti kursor di atas kartu. */
    function initSpotlight() {
        if (!canHover) {
            return;
        }
        Array.prototype.forEach.call(document.querySelectorAll(SPOTLIGHT_SELECTOR), function (card) {
            if (card.closest(SKIP_SELECTOR)) {
                return;
            }
            card.classList.add('has-spotlight');
            card.addEventListener('pointermove', function (event) {
                var box = card.getBoundingClientRect();
                card.style.setProperty('--spot-x', (event.clientX - box.left) + 'px');
                card.style.setProperty('--spot-y', (event.clientY - box.top) + 'px');
            });
        });
    }

    /** Riak air dari titik yang ditekan pada tombol. */
    function initRipple() {
        document.addEventListener('pointerdown', function (event) {
            var button = event.target.closest('.btn');
            if (!button || button.disabled) {
                return;
            }
            var box = button.getBoundingClientRect();
            var ripple = document.createElement('span');
            ripple.className = 'btn-ripple';
            ripple.style.left = (event.clientX - box.left) + 'px';
            ripple.style.top = (event.clientY - box.top) + 'px';
            button.appendChild(ripple);
            window.setTimeout(function () { ripple.remove(); }, 650);
        });
    }

    /** Garis stabilo di bawah judul kecil bagian, digambar saat terlihat. */
    function initEyebrows() {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-drawn');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 1 });
        Array.prototype.forEach.call(document.querySelectorAll('.eyebrow'), function (el) { observer.observe(el); });
    }

    /** Foto hero bergeser pelan dan garis progres baca di atas layar. */
    function initScrollEffects() {
        var hero = document.querySelector('.hero-photo');
        var progress = null;
        if (document.documentElement.scrollHeight > window.innerHeight * 1.6) {
            progress = document.createElement('div');
            progress.className = 'scroll-progress';
            progress.setAttribute('aria-hidden', 'true');
            document.body.appendChild(progress);
        }
        if (!hero && !progress) {
            return;
        }

        var ticking = false;
        function update() {
            ticking = false;
            var y = window.scrollY;
            if (progress) {
                var max = document.documentElement.scrollHeight - window.innerHeight;
                progress.style.setProperty('--scroll', max > 0 ? (y / max).toFixed(4) : 0);
            }
        }
        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    /** Hati kecil beterbangan dari sebuah elemen (dipakai saat berhasil mendukung). */
    function burst(element) {
        var box = element.getBoundingClientRect();
        var originX = box.left + box.width / 2;
        var originY = box.top + box.height / 2;
        for (var i = 0; i < 10; i++) {
            var piece = document.createElement('i');
            var angle = (Math.PI * 2 * i) / 10 + Math.random() * 0.5;
            var distance = 40 + Math.random() * 36;
            piece.className = 'burst-piece ph-fill ' + (i % 3 === 0 ? 'ph-leaf' : 'ph-heart');
            piece.style.left = originX + 'px';
            piece.style.top = originY + 'px';
            piece.style.setProperty('--dx', Math.cos(angle) * distance + 'px');
            piece.style.setProperty('--dy', Math.sin(angle) * distance - 20 + 'px');
            piece.style.setProperty('--rot', (Math.random() * 60 - 30) + 'deg');
            document.body.appendChild(piece);
            window.setTimeout(piece.remove.bind(piece), 950);
        }
    }

    /** Tombol Dukung yang berubah jadi "Didukung" otomatis memicu efek hati. */
    function initSupportBurst() {
        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                var target = mutation.target;
                var was = (mutation.oldValue || '').indexOf('is-supported') !== -1;
                if (!was && target.classList && target.classList.contains('is-supported')) {
                    burst(target);
                }
            });
        });
        observer.observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true });
    }

    /** Papan peringkat: podium naik dan garis skor terisi saat terlihat. */
    function initRankBoards() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-rank-board]'), function (board) {
            board.classList.add('is-waiting');
            var observer = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    window.requestAnimationFrame(function () { board.classList.remove('is-waiting'); });
                    observer.disconnect();
                }
            }, { threshold: 0.2 });
            observer.observe(board);
        });
    }

    window.TuntasFx = { burst: burst };

    function initAll() {
        init();
        initSpotlight();
        initRipple();
        initEyebrows();
        initScrollEffects();
        initSupportBurst();
        initRankBoards();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
