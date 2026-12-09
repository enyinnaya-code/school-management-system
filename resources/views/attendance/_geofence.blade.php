@if(\App\Services\Geofence::appliesTo(auth()->user()))
<div id="geoBar" class="alert alert-info d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
    <span id="geoText">Checking your location... please allow location access when the browser asks.</span>
    <button type="button" class="btn btn-sm btn-outline-primary" id="geoRetry">Check again</button>
</div>
<input type="hidden" name="geo_lat" id="geo_lat"><input type="hidden" name="geo_lng" id="geo_lng"><input type="hidden" name="geo_accuracy" id="geo_acc">
<script>
(function () {
    var centre = [{{ \App\Services\Geofence::centre()[0] }}, {{ \App\Services\Geofence::centre()[1] }}], radius = {{ \App\Services\Geofence::radius() }}, maxAcc = {{ \App\Services\Geofence::MAX_ACCURACY }};
    var fixed = false;
    function dist(a, b, c, d) { var R = 6371000, r = Math.PI / 180, x = (c - a) * r, y = (d - b) * r;
        var h = Math.sin(x / 2) * Math.sin(x / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(y / 2) * Math.sin(y / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(h))); }
    function say(cls, t) { document.getElementById('geoBar').className = 'alert alert-' + cls + ' d-flex justify-content-between align-items-center flex-wrap'; document.getElementById('geoText').textContent = t; }
    function locate() {
        fixed = false; say('info', 'Checking your location...');
        if (!navigator.geolocation) { say('danger', 'This browser cannot share its location, so attendance cannot be marked from it.'); return; }
        navigator.geolocation.getCurrentPosition(function (p) {
            var m = Math.round(dist(centre[0], centre[1], p.coords.latitude, p.coords.longitude));
            document.getElementById('geo_lat').value = p.coords.latitude;
            document.getElementById('geo_lng').value = p.coords.longitude;
            document.getElementById('geo_acc').value = p.coords.accuracy;
            if (p.coords.accuracy > maxAcc) { say('warning', 'Your location is too vague (about ' + Math.round(p.coords.accuracy) + ' m). Move outside or near a window and check again.'); return; }
            if (m > radius) { say('danger', 'You are about ' + m + ' m from the school. Attendance can only be marked within ' + radius + ' m.'); return; }
            fixed = true; say('success', 'You are at the school (' + m + ' m from the centre). You can mark attendance.');
        }, function (err) {
            say('danger', err.code === 1 ? 'Location access is blocked. Allow it in the browser address bar, then press Check again.' : 'Could not get your location. Try again.');
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    }
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('geoBar').closest('form');
        document.getElementById('geoRetry').addEventListener('click', locate);
        if (form) {
            // runs before the page's other submit handlers (capture phase)
            form.addEventListener('submit', function (e) {
                if (!fixed) { e.preventDefault(); e.stopImmediatePropagation(); if (window.toastr) { toastr.error(document.getElementById('geoText').textContent); } }
            }, true);
        }
        locate();
    });
})();
</script>
@endif
