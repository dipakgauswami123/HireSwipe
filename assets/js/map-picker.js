/**
 * HireSwipe — Leaflet + OpenStreetMap Interactive Map Picker
 */
window.hsMaps = {};

window.initMapPicker = function (container) {
  if (!container || typeof L === 'undefined') return null;
  const mapId = container.dataset.mapId;
  if (window.hsMaps[mapId]) return window.hsMaps[mapId];

  const latInput = document.getElementById(mapId + '_lat');
  const lngInput = document.getElementById(mapId + '_lng');
  const addrInput = document.getElementById(mapId + '_address');
  const coordsLabel = document.getElementById(mapId + '_coords_label');
  const searchBtn = document.getElementById(mapId + '_search_btn');

  let lat = parseFloat(container.dataset.lat) || -33.8688;
  let lng = parseFloat(container.dataset.lng) || 151.2093;

  // Fix local marker icon paths
  L.Icon.Default.mergeOptions({
    iconUrl: HireSwipe.url('assets/vendor/leaflet/images/marker-icon.png'),
    iconRetinaUrl: HireSwipe.url('assets/vendor/leaflet/images/marker-icon-2x.png'),
    shadowUrl: HireSwipe.url('assets/vendor/leaflet/images/marker-shadow.png'),
  });

  const map = L.map(mapId).setView([lat, lng], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  const marker = L.marker([lat, lng], { draggable: true }).addTo(map);

  function setCoords(newLat, newLng, pan = false) {
    lat = Number(newLat);
    lng = Number(newLng);
    marker.setLatLng([lat, lng]);
    if (latInput) latInput.value = lat.toFixed(7);
    if (lngInput) lngInput.value = lng.toFixed(7);
    if (coordsLabel) coordsLabel.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
    if (pan) map.setView([lat, lng], 14);
  }

  marker.on('dragend', () => {
    const pos = marker.getLatLng();
    setCoords(pos.lat, pos.lng, false);
  });

  map.on('click', (e) => {
    setCoords(e.latlng.lat, e.latlng.lng, false);
  });

  async function searchAddress() {
    if (!addrInput) return;
    const query = addrInput.value.trim();
    if (!query) {
      HireSwipe.toast('Enter an address to search on the map.', 'warning');
      return;
    }
    try {
      const resp = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`);
      const data = await resp.json();
      if (data && data.length > 0) {
        setCoords(parseFloat(data[0].lat), parseFloat(data[0].lon), true);
        HireSwipe.toast('Location pinned on map!', 'success');
      } else {
        HireSwipe.toast('Address not found on map. Click directly on the map to pin.', 'info');
      }
    } catch (err) {
      HireSwipe.toast('Map search unavailable right now. Click directly on the map to set coordinates.', 'warning');
    }
  }

  if (searchBtn) searchBtn.addEventListener('click', searchAddress);
  if (addrInput) {
    addrInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        searchAddress();
      }
    });
  }

  const instance = { map, marker, setCoords };
  window.hsMaps[mapId] = instance;
  setTimeout(() => map.invalidateSize(), 150);
  return instance;
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.hs-map-picker').forEach((el) => {
    window.initMapPicker(el);
  });
});
