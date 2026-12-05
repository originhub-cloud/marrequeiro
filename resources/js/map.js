import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

function pinIcon(color = '#2563D6') {
    return L.divIcon({
        className: '',
        html: `<span class="map-pin" style="background:${color}"><span style="width:8px;height:8px;border-radius:9999px;background:#fff;display:block"></span></span>`,
        iconSize: [32, 32],
        iconAnchor: [16, 30],
        popupAnchor: [0, -28],
    });
}

function baseMap(el, center) {
    const map = L.map(el, { scrollWheelZoom: false }).setView([center.lat, center.lng], center.zoom);
    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());
    return map;
}

/** Seletor de ponto (formulário de reclamação e formulários administrativos) */
export function createPicker(el, center, onPick) {
    const map = baseMap(el, center);
    let marker = null;

    const setPoint = (lat, lng, fly = false) => {
        if (!marker) {
            marker = L.marker([lat, lng], { icon: pinIcon(), draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const p = marker.getLatLng();
                onPick(p.lat, p.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }
        if (fly) map.flyTo([lat, lng], Math.max(map.getZoom(), 17));
    };

    if (center.pointLat && center.pointLng) setPoint(center.pointLat, center.pointLng, true);

    map.on('click', (e) => {
        setPoint(e.latlng.lat, e.latlng.lng);
        onPick(e.latlng.lat, e.latlng.lng);
    });

    setTimeout(() => map.invalidateSize(), 150);

    return {
        setPoint,
        clear() {
            if (marker) { map.removeLayer(marker); marker = null; }
        },
    };
}

window.VozMap = { createPicker };
window.dispatchEvent(new Event('vozmap:ready'));

/** Auto-inicialização: <div data-map-picker data-lat="#lat" data-lng="#lng" data-center='{"lat":..,"lng":..,"zoom":..}'> */
document.querySelectorAll('[data-map-picker]').forEach((el) => {
    const latInput = document.querySelector(el.dataset.lat);
    const lngInput = document.querySelector(el.dataset.lng);
    const center = JSON.parse(el.dataset.center);
    if (latInput?.value && lngInput?.value) {
        center.pointLat = parseFloat(latInput.value);
        center.pointLng = parseFloat(lngInput.value);
    }
    createPicker(el, center, (lat, lng) => {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
    });
});

/** Mapa de leitura com um único ponto: <div data-map-view data-point='{"lat":..,"lng":..,"zoom":..,"color":".."}'> */
document.querySelectorAll('[data-map-view]').forEach((el) => {
    const p = JSON.parse(el.dataset.point);
    const map = baseMap(el, { lat: p.lat, lng: p.lng, zoom: p.zoom || 16 });
    if (p.radius) {
        L.circle([p.lat, p.lng], { radius: p.radius, color: p.color || '#2563D6', fillOpacity: 0.15, weight: 2 }).addTo(map);
    } else {
        L.marker([p.lat, p.lng], { icon: pinIcon(p.color) }).addTo(map);
    }
    setTimeout(() => map.invalidateSize(), 150);
});
