@if(isset($customers))
<div class="form-group">
    <label>{{ __('messages.customers.title') }}</label>
    <select name="customer_id" required>
        <option value="">—</option>
        @foreach($customers as $customerOption)
            <option value="{{ $customerOption->id }}"
                {{ old('customer_id', $location->customer_id ?? '') == $customerOption->id ? 'selected' : '' }}>
                {{ $customerOption->name }}
            </option>
        @endforeach
    </select>
    @error('customer_id')<p class="field-error">{{ $message }}</p>@enderror
</div>
@endif

<h2 style="font-size:1rem;margin-bottom:.75rem;color:var(--text-muted)">{{ __('locations.basics') }}</h2>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.name') }} *</label>
        <input type="text" name="name" value="{{ old('name', $location->name ?? '') }}" required>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label>{{ __('locations.status') }}</label>
        <select name="is_active">
            <option value="1" {{ old('is_active', $location->is_active ?? true) ? 'selected' : '' }}>{{ __('locations.active') }}</option>
            <option value="0" {{ old('is_active', $location->is_active ?? true) ? '' : 'selected' }}>{{ __('locations.inactive') }}</option>
        </select>
    </div>
</div>

<h2 style="font-size:1rem;margin:1rem 0 .75rem;color:var(--text-muted)">{{ __('locations.address') }}</h2>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.street') }} *</label>
        <input type="text" name="street" value="{{ old('street', $location->street ?? '') }}" required>
        @error('street')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label>{{ __('locations.house_number') }} *</label>
        <input type="text" name="house_number" value="{{ old('house_number', $location->house_number ?? '') }}" required>
        @error('house_number')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.postal_code') }} *</label>
        <input type="text" name="postal_code" value="{{ old('postal_code', $location->postal_code ?? '') }}" required>
        @error('postal_code')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label>{{ __('locations.city') }} *</label>
        <input type="text" name="city" value="{{ old('city', $location->city ?? '') }}" required>
        @error('city')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>

<h2 style="font-size:1rem;margin:1rem 0 .75rem;color:var(--text-muted)">{{ __('locations.coordinates') }}</h2>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.latitude') }}</label>
        <input type="number" step="any" name="latitude" id="locationLatitude" value="{{ old('latitude', $location->latitude ?? '') }}" min="-90" max="90" placeholder="z. B. 50.110924">
        @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label>{{ __('locations.longitude') }}</label>
        <input type="number" step="any" name="longitude" id="locationLongitude" value="{{ old('longitude', $location->longitude ?? '') }}" min="-180" max="180" placeholder="z. B. 8.682127">
        @error('longitude')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin:-.25rem 0 .75rem">
    <button type="button" class="btn btn-secondary btn-sm" id="geocodeLocationBtn">{{ __('locations.geocode_from_address') }}</button>
    <button type="button" class="btn btn-secondary btn-sm" id="clearCoordinatesBtn">{{ __('locations.clear_coordinates') }}</button>
    <span id="geocodeStatus" style="font-size:.8rem;color:var(--text-faint);align-self:center"></span>
</div>
<div id="locationMap" style="height:320px;border:1px solid var(--border);border-radius:10px;overflow:hidden;background:var(--bg-soft)"></div>
<p style="margin-top:.5rem;font-size:.8rem;color:var(--text-faint)">{{ __('locations.map_hint') }}</p>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    const latInput = document.getElementById('locationLatitude');
    const lngInput = document.getElementById('locationLongitude');
    const statusEl = document.getElementById('geocodeStatus');
    const geocodeBtn = document.getElementById('geocodeLocationBtn');
    const clearBtn = document.getElementById('clearCoordinatesBtn');
    const mapEl = document.getElementById('locationMap');
    if (!latInput || !lngInput || !mapEl || typeof L === 'undefined') return;

    const defaultCenter = [51.1657, 10.4515];
    const hasInitial = latInput.value !== '' && lngInput.value !== '' && !Number.isNaN(parseFloat(latInput.value)) && !Number.isNaN(parseFloat(lngInput.value));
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
                const p = marker.getLatLng();
                setInputs(p.lat, p.lng);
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

    if (hasInitial) {
        placeMarker(start[0], start[1], false);
    }

    map.on('click', function (e) {
        setInputs(e.latlng.lat, e.latlng.lng);
        placeMarker(e.latlng.lat, e.latlng.lng, false);
        statusEl.textContent = '';
    });

    ['change', 'blur'].forEach(function (evt) {
        latInput.addEventListener(evt, function () { syncFromInputs(true); });
        lngInput.addEventListener(evt, function () { syncFromInputs(true); });
    });

    clearBtn.addEventListener('click', function () {
        latInput.value = '';
        lngInput.value = '';
        if (marker) {
            map.removeLayer(marker);
            marker = null;
        }
        map.setView(defaultCenter, 6);
        statusEl.textContent = '';
    });

    geocodeBtn.addEventListener('click', async function () {
        const street = document.querySelector('[name="street"]')?.value?.trim() || '';
        const house = document.querySelector('[name="house_number"]')?.value?.trim() || '';
        const postal = document.querySelector('[name="postal_code"]')?.value?.trim() || '';
        const city = document.querySelector('[name="city"]')?.value?.trim() || '';
        const query = [street + (house ? ' ' + house : ''), postal, city, 'Germany'].filter(Boolean).join(', ');
        if (!street && !postal && !city) {
            statusEl.textContent = @json(__('locations.geocode_missing_address'));
            return;
        }
        statusEl.textContent = @json(__('locations.geocode_loading'));
        geocodeBtn.disabled = true;
        try {
            const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(query);
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            if (Array.isArray(data) && data[0] && data[0].lat && data[0].lon) {
                const lat = parseFloat(data[0].lat);
                const lng = parseFloat(data[0].lon);
                setInputs(lat, lng);
                placeMarker(lat, lng, true);
                statusEl.textContent = @json(__('locations.geocode_found'));
            } else {
                statusEl.textContent = @json(__('locations.geocode_not_found'));
            }
        } catch (e) {
            statusEl.textContent = @json(__('locations.geocode_failed'));
        } finally {
            geocodeBtn.disabled = false;
        }
    });

    setTimeout(function () { map.invalidateSize(); }, 50);
})();
</script>

<h2 style="font-size:1rem;margin:1rem 0 .75rem;color:var(--text-muted)">{{ __('locations.access_heading') }}</h2>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.contact_person') }}</label>
        <input type="text" name="contact_person" value="{{ old('contact_person', $location->contact_person ?? '') }}">
    </div>
    <div class="form-group">
        <label>{{ __('locations.contact_phone') }}</label>
        <input type="tel" name="contact_phone" value="{{ old('contact_phone', $location->contact_phone ?? '') }}">
    </div>
</div>
<div class="form-group">
    <label>{{ __('locations.access_instructions') }}</label>
    <textarea name="access_instructions" rows="3">{{ old('access_instructions', $location->access_instructions ?? '') }}</textarea>
</div>
<div class="form-row">
    <div class="form-group">
        <label>{{ __('locations.security_code') }}</label>
        <input type="text" name="security_code" value="{{ old('security_code', $location->security_code ?? '') }}">
        @error('security_code')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label>{{ __('locations.working_hours') }}</label>
        <div style="display:flex;gap:.5rem">
            <input type="time" name="working_hours_start" value="{{ old('working_hours_start', $location->working_hours_start ?? '') }}">
            <input type="time" name="working_hours_end" value="{{ old('working_hours_end', $location->working_hours_end ?? '') }}">
        </div>
    </div>
</div>
