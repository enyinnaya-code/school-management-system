@extends('layouts.portal')
@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="card">
    <div class="card-header d-flex justify-content-between"><h4>Attendance location check</h4>
        <span class="badge badge-{{ $enabled ? 'success' : 'secondary' }}">{{ $enabled ? 'ON' : 'OFF' }}</span></div>
    <div class="card-body">
        <p>When this is on, attendance (students and staff) can only be saved by someone whose phone or computer is <strong>inside the school's circle</strong> on the map. Stand inside the school and press <em>Use my current location</em>, or click the map to place the school, then choose the radius.</p>

        <form method="POST" action="{{ route('attendance.geofence.save') }}" id="geoForm">
            @csrf
            <input type="hidden" name="lat" id="lat" value="{{ old('lat', $lat) }}">
            <input type="hidden" name="lng" id="lng" value="{{ old('lng', $lng) }}">

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" class="custom-control-input" id="enabled" name="enabled" value="1" {{ old('enabled', $enabled) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enabled"><strong>Only allow marking attendance at the school</strong></label>
            </div>

            <div class="mb-2 d-flex flex-wrap" style="gap:.5rem">
                <button type="button" class="btn btn-outline-primary btn-sm" id="useMe">Use my current location</button>
                <span id="geoMsg" class="align-self-center"></span>
            </div>
            <div id="map" style="height:380px" class="border rounded mb-3"></div>

            <div class="row">
                <div class="form-group col-md-4"><label>Radius around the school (metres)</label>
                    <input type="number" name="radius" id="radius" class="form-control" min="20" max="5000" value="{{ old('radius', $radius) }}" required>
                    <small class="text-muted">100 to 300 m suits most campuses. GPS can be off by 10 to 50 m, so don't set it too tight.</small></div>
                <div class="form-group col-md-8 d-flex align-items-center">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="admin_exempt" name="admin_exempt" value="1" {{ old('admin_exempt', $exempt) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="admin_exempt">Let administrators mark attendance from anywhere</label>
                    </div></div>
            </div>
            <button class="btn btn-primary">Save settings</button>
        </form>

        <hr>
        <h6>Good to know</h6>
        <ul class="mb-0">
            <li>The browser must be allowed to use the location. This only works on a secure address (<code>https://</code>) or on <code>localhost</code>.</li>
            <li>The location is checked on the server too, and it is not saved: only the attendance itself is.</li>
            <li>Phones give the best accuracy. A location that is vaguer than {{ \App\Services\Geofence::MAX_ACCURACY }} m is refused.</li>
            <li>The map uses OpenStreetMap through Leaflet, which is free and needs no key.</li>
        </ul>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
$(function () {
    var lat = parseFloat($('#lat').val()), lng = parseFloat($('#lng').val());
    var has = !isNaN(lat) && !isNaN(lng);
    var map = L.map('map').setView(has ? [lat, lng] : [5.48, 7.03], has ? 17 : 6);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    var marker = null, circle = null;

    function radius() { return Math.max(20, parseInt($('#radius').val(), 10) || 150); }
    function place(la, ln, zoom) {
        $('#lat').val(la.toFixed(7)); $('#lng').val(ln.toFixed(7));
        if (!marker) {
            marker = L.marker([la, ln], { draggable: true }).addTo(map);
            marker.on('dragend', function () { var p = marker.getLatLng(); place(p.lat, p.lng); });
            circle = L.circle([la, ln], { radius: radius(), color: '#0d1b3e', fillColor: '#0d1b3e', fillOpacity: 0.12, weight: 2 }).addTo(map);
        } else { marker.setLatLng([la, ln]); circle.setLatLng([la, ln]); }
        if (zoom) { map.setView([la, ln], zoom); }
    }
    if (has) { place(lat, lng); map.fitBounds(circle.getBounds().pad(0.3)); }
    map.on('click', function (e) { place(e.latlng.lat, e.latlng.lng); });
    $('#radius').on('input', function () { if (circle) { circle.setRadius(radius()); } });

    $('#useMe').on('click', function () {
        var $m = $('#geoMsg').text('Finding your location...');
        if (!navigator.geolocation) { $m.text('This browser cannot give its location.'); return; }
        navigator.geolocation.getCurrentPosition(function (p) {
            place(p.coords.latitude, p.coords.longitude, 18);
            $m.text('Placed at your location (accurate to about ' + Math.round(p.coords.accuracy) + ' m).');
        }, function (err) {
            $m.text(err.code === 1 ? 'Location access was blocked. Allow it in the browser address bar and try again.' : 'Could not get your location. Try again outdoors.');
        }, { enableHighAccuracy: true, timeout: 20000 });
    });

    $('#geoForm').on('submit', function (e) {
        if ($('#enabled').is(':checked') && !marker) { e.preventDefault(); toastr.error('Pick the school location on the map first.'); }
    });
});
</script>
@endpush
