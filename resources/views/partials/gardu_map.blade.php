{{-- Peta gardu beserta SOH dan alarm yang belum ditangani. Butuh elemen #map dan variabel $gardu --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<style>
    #map {
        height: 60vh;
        border-radius: 8px;
    }
    .gardu-marker img {
        width: 30px;
        height: 30px;
    }
    .leaflet-container a.gardu-alarm-badge {
        position: absolute;
        top: -9px;
        left: 19px;
        min-width: 22px;
        height: 22px;
        padding: 0 5px;
        border: 2px solid #fff;
        border-radius: 11px;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        line-height: 18px;
        text-align: center;
        text-decoration: none;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.4);
    }
    .leaflet-container a.gardu-alarm-badge.is-alarm { background: #b42318; }
    .leaflet-container a.gardu-alarm-badge.is-warning { background: #b45309; }
    .leaflet-container a.gardu-alarm-badge.is-sensor { background: #343a40; }
    .gardu-popup-alarms {
        margin-top: 6px;
        padding-top: 6px;
        border-top: 1px solid #e5e7eb;
    }
    .gardu-popup-alarms ul {
        margin: 4px 0 6px;
        padding-left: 16px;
    }
    .leaflet-container .gardu-popup-alarms a.btn {
        color: #fff;
    }
</style>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const garduData = @json($gardu);

    const map = L.map('map').setView([-6.35266, 106.25153], 9);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
    const sohText = soh => soh === null ? '-' : Number(soh).toFixed(1) + '%';
    const typeText = { alarm: 'Alarm', warning: 'Warning', sensor_fault: 'Sensor fault' };

    const garduIcon = g => {
        const alarms = g.alarms;
        const level = alarms.alarm > 0 ? 'is-alarm' : (alarms.warning > 0 ? 'is-warning' : 'is-sensor');
        const badge = alarms.total > 0
            ? `<a class="gardu-alarm-badge ${level}" href="${esc(g.logger_url)}" title="Lihat ${alarms.total} alarm open di data logger">${alarms.total > 99 ? '99+' : alarms.total}</a>`
            : '';

        return L.divIcon({
            className: 'gardu-marker',
            html: `<img src="https://cdn-icons-png.flaticon.com/512/684/684908.png" alt="GT ${esc(g.nama)}">${badge}`,
            iconSize: [30, 30],
            iconAnchor: [15, 30],
            popupAnchor: [0, -28],
        });
    };

    const alarmInfo = g => {
        const alarms = g.alarms;
        if (alarms.total === 0) {
            return '<div class="gardu-popup-alarms">Tidak ada alarm open</div>';
        }

        const counts = Object.keys(typeText)
            .filter(type => alarms[type] > 0)
            .map(type => `${typeText[type]}: <b>${alarms[type]}</b>`)
            .join(' | ');
        const latest = alarms.latest
            .map(item => `<li>${esc(item.time)} - <b>${esc(typeText[item.type] ?? item.type)}</b><br>${esc(item.message)}</li>`)
            .join('');

        return `<div class="gardu-popup-alarms">
            ${counts}
            <ul>${latest}</ul>
            <a class="btn btn-danger btn-sm" href="${esc(g.logger_url)}">Lihat di data logger</a>
        </div>`;
    };

    const bounds = [];

    garduData.forEach((g, i) => {
        if (g.latitude && g.longitude) {

            // offset biar marker tidak numpuk
            const offset = i * 0.0003;

            const lat = parseFloat(g.latitude) + offset;
            const lng = parseFloat(g.longitude) + offset;

            bounds.push([lat, lng]);

            L.marker([lat, lng], { icon: garduIcon(g), zIndexOffset: g.alarms.total > 0 ? 1000 : 0 })
                .addTo(map)
                .bindPopup(`
                    <b>GT ${esc(g.nama)}</b><br>
                    SOH Eksperimen (IR): <b>${sohText(g.avg_soh_ir)}</b><br>
                    SOH Sensor (belum tervalidasi): <b>${sohText(g.avg_soh)}</b><br>
                    Battery: ${esc(g.n_batt)}
                    ${alarmInfo(g)}
                `);
        }
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds);
    }
});
</script>
