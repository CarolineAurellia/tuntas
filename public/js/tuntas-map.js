/**
 * Peta interaktif Tuntas (Leaflet).
 * - Geser & zoom (tombol + / -). Zoom pakai scroll aktif setelah peta diklik, supaya halaman tetap enak di-scroll.
 * - Klik pin: muncul info laporan.
 * - Tombol "Lokasiku": pusatkan peta ke lokasi pengguna (kalau izin lokasi diberikan).
 * - Daftar laporan dengan atribut data-map="idPeta" data-pin="idTitik": klik -> peta menuju titik itu.
 */
window.TuntasMap = (function () {
    const STATUS = {
        menunggu: ['Menunggu dicek', 'ph-clock'],
        diverifikasi: ['Diverifikasi', 'ph-shield-check'],
        diproses: ['Diproses', 'ph-truck'],
        tuntas: ['Tuntas', 'ph-check-circle'],
        ditolak: ['Ditolak', 'ph-x-circle'],
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function pinIcon(status) {
        return L.divIcon({
            className: '',
            iconSize: [36, 36],
            iconAnchor: [18, 18],
            popupAnchor: [0, -16],
            html: '<span class="mini-pin status-' + status + '"><i class="ph-fill ph-map-pin"></i></span>',
        });
    }

    function popupHtml(point) {
        const status = STATUS[point.status] || [point.status, 'ph-info'];
        let html = '<div class="map-popup">'
            + '<span class="badge-status status-' + point.status + '"><i class="ph-bold ' + status[1] + '"></i>' + status[0] + '</span>'
            + '<div class="map-popup-title">' + escapeHtml(point.title) + '</div>';
        if (point.meta) {
            html += '<div class="map-popup-meta">' + escapeHtml(point.meta) + '</div>';
        }
        if (point.url) {
            html += '<a class="map-popup-link" href="' + escapeHtml(point.url) + '">Lihat detail <i class="ph-bold ph-arrow-right"></i></a>';
        }
        return html + '</div>';
    }

    function create(elementId, options) {
        const points = options.points || [];
        const map = L.map(elementId, { scrollWheelZoom: false, zoomControl: false });
        L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19,
        }).addTo(map);

        // Zoom pakai scroll hanya setelah pengguna klik peta
        map.on('click', function () { map.scrollWheelZoom.enable(); });
        map.getContainer().addEventListener('mouseleave', function () { map.scrollWheelZoom.disable(); });

        const markers = {};
        points.forEach(function (point) {
            const marker = L.marker([point.lat, point.lng], { icon: pinIcon(point.status), title: point.title })
                .bindPopup(popupHtml(point), { closeButton: false, maxWidth: 240 })
                .addTo(map);
            markers[point.id] = marker;
        });

        if (options.center) {
            map.setView(options.center, options.zoom || 15);
        } else if (points.length) {
            map.fitBounds(L.latLngBounds(points.map(function (p) { return [p.lat, p.lng]; })), { padding: [40, 40] });
        }

        // Tombol "Lokasiku"
        const LocateControl = L.Control.extend({
            options: { position: 'topright' },
            onAdd: function () {
                const button = L.DomUtil.create('button', 'map-locate');
                button.type = 'button';
                button.title = 'Pusatkan ke lokasi saya';
                button.setAttribute('aria-label', 'Pusatkan ke lokasi saya');
                button.innerHTML = '<i class="ph-bold ph-crosshair"></i>';
                L.DomEvent.disableClickPropagation(button);
                L.DomEvent.on(button, 'click', function () {
                    if (!navigator.geolocation) {
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(function (position) {
                        const here = [position.coords.latitude, position.coords.longitude];
                        map.flyTo(here, 16);
                        L.circleMarker(here, { radius: 8, color: '#FFFFFF', weight: 3, fillColor: '#064E44', fillOpacity: 1 }).addTo(map);
                    });
                });
                return button;
            },
        });
        new LocateControl().addTo(map);

        function focus(id) {
            const marker = markers[id];
            if (!marker) {
                return;
            }
            map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 16), { duration: 0.6 });
            marker.openPopup();
        }

        function highlight(id, on) {
            const marker = markers[id];
            const el = marker && marker.getElement();
            if (el) {
                el.classList.toggle('is-active', on);
            }
        }

        // Hubungkan daftar laporan dengan pin
        document.querySelectorAll('[data-map="' + elementId + '"][data-pin]').forEach(function (item) {
            const id = item.dataset.pin;
            item.addEventListener('click', function (event) {
                if (event.target.closest('a, button')) {
                    return;
                }
                focus(id);
                map.getContainer().scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
            item.addEventListener('mouseenter', function () { highlight(id, true); });
            item.addEventListener('mouseleave', function () { highlight(id, false); });
        });

        return { map: map, markers: markers, focus: focus };
    }

    return { create: create };
})();
