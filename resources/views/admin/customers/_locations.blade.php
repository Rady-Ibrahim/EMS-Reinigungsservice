@php
    $initialLocations = old('locations', $existingLocations ?? []);
@endphp

<hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
    <h2 style="font-size:1rem;color:var(--text-muted)">{{ __('customer.locations') }}</h2>
    <button type="button" class="btn btn-secondary btn-sm" onclick="addLocation()">+ {{ __('customer.add_location') }}</button>
</div>

<div id="locationsContainer"></div>
<p style="color:var(--text-faint);font-size:.8rem" id="noLocationsHint">{{ __('customer.no_locations') }}</p>

<template id="locationTemplate">
    <div class="location-row" style="border:1px solid var(--border);border-radius:10px;padding:1rem;margin-bottom:.75rem;background:var(--bg-soft)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
            <strong style="font-size:.85rem;color:var(--gold-light)">{{ __('customer.location') }} <span class="loc-index"></span></strong>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeLocation(this.closest('.location-row'))">✕</button>
        </div>
        <input type="hidden" data-field="id">
        <div class="form-row">
            <div class="form-group"><label>{{ __('locations.name') }}</label><input type="text" data-field="name"></div>
            <div class="form-group"><label>{{ __('locations.contact_person') }}</label><input type="text" data-field="contact_person"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>{{ __('locations.street') }}</label><input type="text" data-field="street"></div>
            <div class="form-group"><label>{{ __('locations.house_number') }}</label><input type="text" data-field="house_number"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>{{ __('locations.postal_code') }}</label><input type="text" data-field="postal_code"></div>
            <div class="form-group"><label>{{ __('locations.city') }}</label><input type="text" data-field="city"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>{{ __('locations.latitude') }}</label><input type="number" step="any" data-field="latitude" min="-90" max="90" placeholder="z. B. 50.110924"></div>
            <div class="form-group"><label>{{ __('locations.longitude') }}</label><input type="number" step="any" data-field="longitude" min="-180" max="180" placeholder="z. B. 8.682127"></div>
        </div>
        <div class="form-group">
            <label>{{ __('locations.coordinates') }}</label>
            <div class="location-map" style="height:240px;border:1px solid var(--border);border-radius:10px;overflow:hidden;background:var(--bg-soft)"></div>
            <p style="margin-top:.5rem;font-size:.8rem;color:var(--text-faint)">{{ __('locations.map_hint') }}</p>
        </div>
        <div class="form-row">
            <div class="form-group"><label>{{ __('locations.contact_phone') }}</label><input type="tel" data-field="contact_phone"></div>
            <div class="form-group"><label>{{ __('locations.security_code') }}</label><input type="text" data-field="security_code"></div>
        </div>
        <div class="form-group"><label>{{ __('locations.access_instructions') }}</label><textarea data-field="access_instructions" rows="2"></textarea></div>
    </div>
</template>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
const initialLocations = @json($initialLocations ?? []);

function initializeLocationMap(row) {
    const latInput = row.querySelector('[data-field="latitude"]');
    const lngInput = row.querySelector('[data-field="longitude"]');
    const mapEl = row.querySelector('.location-map');
    if (!latInput || !lngInput || !mapEl || typeof L === 'undefined') return;

    const defaultCenter = [51.1657, 10.4515];
    const hasInitial = latInput.value !== '' && lngInput.value !== ''
        && !Number.isNaN(parseFloat(latInput.value))
        && !Number.isNaN(parseFloat(lngInput.value));
    const start = hasInitial ? [parseFloat(latInput.value), parseFloat(lngInput.value)] : defaultCenter;
    const map = L.map(mapEl, { scrollWheelZoom: true }).setView(start, hasInitial ? 16 : 6);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = null;

    function roundCoord(value) {
        return Math.round(value * 100000000) / 100000000;
    }

    function setInputs(lat, lng) {
        latInput.value = roundCoord(lat).toFixed(8).replace(/\.?0+$/, '');
        lngInput.value = roundCoord(lng).toFixed(8).replace(/\.?0+$/, '');
    }

    function placeMarker(lat, lng, pan) {
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;
        if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return;
        const pos = [lat, lng];
        if (!marker) {
            marker = L.marker(pos, { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                const position = marker.getLatLng();
                setInputs(position.lat, position.lng);
            });
        } else {
            marker.setLatLng(pos);
        }
        if (pan) map.setView(pos, Math.max(map.getZoom(), 16));
    }

    function syncFromInputs(pan) {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (latInput.value === '' || lngInput.value === '' || Number.isNaN(lat) || Number.isNaN(lng)) return;
        placeMarker(lat, lng, pan);
    }

    if (hasInitial) placeMarker(start[0], start[1], false);

    map.on('click', function (event) {
        setInputs(event.latlng.lat, event.latlng.lng);
        placeMarker(event.latlng.lat, event.latlng.lng, false);
    });

    ['change', 'blur'].forEach(function (eventName) {
        latInput.addEventListener(eventName, function () { syncFromInputs(true); });
        lngInput.addEventListener(eventName, function () { syncFromInputs(true); });
    });

    row._locationMap = map;
    setTimeout(function () { map.invalidateSize(); }, 50);
}

function addLocation(data) {
    const tpl = document.getElementById('locationTemplate').content.cloneNode(true);
    const row = tpl.querySelector('.location-row');
    document.getElementById('locationsContainer').appendChild(row);
    const index = document.querySelectorAll('.location-row').length - 1;
    row.dataset.index = index;

    if (data) {
        Object.keys(data).forEach(k => {
            const el = row.querySelector(`[data-field="${k}"]`);
            if (el && data[k] !== null) el.value = data[k];
        });
    }
    initializeLocationMap(row);
    refreshLocationIndexes();
}

function removeLocation(row) {
    if (row._locationMap) row._locationMap.remove();
    row.remove();
    refreshLocationIndexes();
}

function refreshLocationIndexes() {
    const rows = document.querySelectorAll('.location-row');
    rows.forEach((row, i) => {
        row.dataset.index = i;
        row.querySelectorAll('[data-field]').forEach(el => {
            el.name = `locations[${i}][${el.dataset.field}]`;
        });
        row.querySelector('.loc-index').textContent = '#' + (i + 1);
    });
    document.getElementById('noLocationsHint').style.display = rows.length ? 'none' : 'block';
}

initialLocations.forEach(addLocation);
refreshLocationIndexes();
</script>
