{{-- Layar pembuka singkat: muncul sekali per kunjungan (sessionStorage), dilewati jika pengguna memilih kurangi gerakan.
     Isi halaman tetap dimuat di belakangnya. Ketuk di mana saja untuk melewati. --}}
<div class="tn-splash" id="tnSplash" aria-hidden="true">
    <div class="tn-splash-inner">
        <div class="tn-splash-mark">
            <img src="{{ asset('images/tuntas-logo-mark.svg') }}" alt="" width="56" height="56">
        </div>
        <div class="tn-splash-word">tuntas</div>
        <div class="tn-splash-line"></div>
        <div class="tn-splash-tagline">Lapor sampah, pantau sampai tuntas</div>
    </div>
</div>
<script>
    (function () {
        var splash = document.getElementById('tnSplash');
        if (!splash || document.documentElement.classList.contains('tn-no-splash')) {
            return;
        }
        try { sessionStorage.setItem('tn-splash', '1'); } catch (e) {}
        document.documentElement.classList.add('tn-splash-active');

        function leave() {
            if (splash.classList.contains('is-leaving')) {
                return;
            }
            splash.classList.add('is-leaving');
            window.setTimeout(function () {
                splash.remove();
                document.documentElement.classList.remove('tn-splash-active');
                document.dispatchEvent(new Event('tn:splash-done'));
            }, 650);
        }

        splash.addEventListener('click', leave);
        window.setTimeout(leave, 1700);
    })();
</script>
