/*
 * Foto bukti petugas (Daftar laporan & Detail laporan).
 *
 * Dua pilihan seperti di halaman Lapor: "Buka kamera" dan "Pilih dari galeri".
 * "Buka kamera" membuka kamera langsung di halaman (seperti halaman Lapor), karena atribut capture
 * diabaikan browser laptop/komputer dan malah membuka pemilih file. Jika kamera tidak bisa dibuka
 * (tidak ada izin/perangkat), muncul pesan untuk memilih dari galeri. Input capture tetap dipakai
 * jika browser tidak mendukung kamera langsung.
 * Foto apa pun yang bisa dibaca browser (JPG, JFIF, PNG, WebP, GIF, BMP, AVIF, HEIC di Safari, dll.)
 * diperkecil jadi JPG maks. 1600 px sebelum dikirim. Dengan begitu foto dari HP yang besar tidak lagi
 * gagal di batas unggah server, dan formatnya selalu bisa dibaca server.
 *
 * Pemakaian:
 *   TuntasProof.attach({
 *       input: <input type="file" name="proof">,   // input yang dikirim bersama formulir (juga dipakai untuk galeri)
 *       camera: <input type="file" capture>,       // input kamera, tanpa name
 *       onChange: function (file) {},              // file JPG siap kirim, atau null jika dikosongkan
 *       onBusy: function (busy) {},                // sedang memproses foto
 *       onError: function (message) {},           // pesan kesalahan untuk ditampilkan
 *   });
 */
window.TuntasProof = (function () {
    const MAX_SIDE = 1600;
    const QUALITY = 0.85;

    function shrink(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function () {
                const scale = Math.min(1, MAX_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
                canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
                const context = canvas.getContext('2d');
                // Latar putih supaya PNG transparan tidak berubah hitam saat jadi JPG
                context.fillStyle = '#FFFFFF';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) {
                    blob ? resolve(new File([blob], 'foto-bukti.jpg', { type: 'image/jpeg', lastModified: Date.now() })) : reject(new Error('gagal'));
                }, 'image/jpeg', QUALITY);
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('tidak terbaca'));
            };
            image.src = url;
        });
    }

    function setFile(input, file) {
        const transfer = new DataTransfer();
        if (file) {
            transfer.items.add(file);
        }
        input.files = transfer.files;
    }

    function attach(options) {
        const input = options.input;
        const camera = options.camera;
        const noop = function () {};
        const onChange = options.onChange || noop;
        const onBusy = options.onBusy || noop;
        const onError = options.onError || noop;
        let busy = false;

        function handle(source) {
            const file = source.files && source.files[0];
            if (!file) {
                // Batal memilih: foto sebelumnya tetap dipakai
                return;
            }
            process(file, source);
        }

        function process(file, source) {
            busy = true;
            onBusy(true);
            onError('');

            shrink(file)
                .then(function (small) {
                    setFile(input, small);
                    onChange(input.files[0]);
                })
                .catch(function () {
                    setFile(input, null);
                    onChange(null);
                    onError('Foto ini tidak bisa dibaca. Ambil ulang dengan kamera, atau pilih foto lain dari galeri.');
                })
                .finally(function () {
                    if (source && source !== input) {
                        source.value = '';
                    }
                    busy = false;
                    onBusy(false);
                });
        }

        input.addEventListener('change', function () { handle(input); });
        if (camera) {
            camera.addEventListener('change', function () { handle(camera); });
        }
        const live = camera ? liveCamera(camera, function (file) { process(file, null); }, onError) : null;

        // Jangan kirim formulir selagi foto masih diproses
        if (input.form) {
            input.form.addEventListener('submit', function (event) {
                if (busy) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            }, true);
        }

        return {
            reset: function () {
                if (live) {
                    live.close();
                }
                setFile(input, null);
                if (camera) {
                    camera.value = '';
                }
                onError('');
                onChange(null);
            },
            isBusy: function () { return busy; },
        };
    }

    /*
     * Kamera langsung di halaman. Tombol "Buka kamera" (label untuk input capture) dicegat:
     * tampilan kamera menggantikan kotak foto sampai foto dijepret atau dibatalkan.
     */
    function liveCamera(camera, onShot, onError) {
        const trigger = document.querySelector('label[for="' + camera.id + '"]');
        const drop = trigger && trigger.closest('.photo-drop');
        if (!trigger || !drop || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return null; // pakai input capture biasa
        }

        const view = document.createElement('div');
        view.className = 'camera-view proof-camera d-none';
        view.innerHTML = '<video playsinline muted></video>'
            + '<div class="camera-hud-top"><span class="camera-hint">Arahkan kamera ke lokasi yang sudah bersih</span></div>'
            + '<div class="camera-dock">'
            + '<button type="button" class="camera-text-btn" data-cam="cancel">Batal</button>'
            + '<button type="button" class="camera-shutter" data-cam="shot" aria-label="Ambil foto"><span></span></button>'
            + '<button type="button" class="camera-icon-btn" data-cam="switch" aria-label="Ganti kamera"><i class="ph-bold ph-arrows-clockwise"></i></button>'
            + '</div>';
        drop.insertAdjacentElement('beforebegin', view);
        const video = view.querySelector('video');
        let stream = null;
        let facing = 'environment';

        function stop() {
            if (stream) {
                stream.getTracks().forEach(function (track) { track.stop(); });
            }
            stream = null;
        }

        function close() {
            stop();
            view.classList.add('d-none');
            drop.classList.remove('d-none');
        }

        async function open() {
            onError('');
            try {
                stop();
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: facing, width: { ideal: 1920 } }, audio: false });
                video.srcObject = stream;
                view.classList.remove('d-none');
                drop.classList.add('d-none');
                await video.play();
            } catch (error) {
                close();
                // Tanpa izin atau tanpa kamera: arahkan ke galeri
                onError('Kamera tidak dapat dibuka. Izinkan akses kamera di browser, atau pilih foto dari galeri.');
            }
        }

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            open();
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });
        view.querySelector('[data-cam="cancel"]').addEventListener('click', close);
        view.querySelector('[data-cam="switch"]').addEventListener('click', function () {
            facing = facing === 'environment' ? 'user' : 'environment';
            open();
        });
        view.querySelector('[data-cam="shot"]').addEventListener('click', function () {
            if (!video.videoWidth) {
                return;
            }
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            canvas.toBlob(function (blob) {
                close();
                if (blob) {
                    onShot(new File([blob], 'foto-bukti.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                }
            }, 'image/jpeg', 0.9);
        });

        // Matikan kamera saat modal ditutup atau halaman ditinggalkan
        const modal = drop.closest('.modal');
        if (modal) {
            modal.addEventListener('hide.bs.modal', close);
        }
        window.addEventListener('pagehide', stop);

        return { close: close };
    }

    return { attach: attach, shrink: shrink };
})();
