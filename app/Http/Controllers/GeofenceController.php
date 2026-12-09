<?php

namespace App\Http\Controllers;

use App\Models\AppSetting as S;
use App\Services\Geofence;
use Illuminate\Http\Request;

/** Admin settings for the attendance geofence. */
class GeofenceController extends Controller
{
    public function index()
    {
        abort_unless(in_array(auth()->user()->user_type, [1, 2]), 403);

        return view('attendance.geofence', [
            'enabled' => S::get('geofence_enabled') === '1',
            'lat' => S::get('geofence_lat'),
            'lng' => S::get('geofence_lng'),
            'radius' => Geofence::radius(),
            'exempt' => Geofence::adminsExempt(),
        ]);
    }

    public function save(Request $request)
    {
        abort_unless(in_array($request->user()->user_type, [1, 2]), 403);
        $data = $request->validate([
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'radius' => 'required|integer|between:20,5000',
        ]);
        $enabled = $request->boolean('enabled');
        if ($enabled && ($data['lat'] === null || $data['lng'] === null)) {
            return back()->withInput()->with('error', 'Pick the school\'s location on the map before turning the location check on.');
        }

        S::put('geofence_lat', $data['lat'] ?? '');
        S::put('geofence_lng', $data['lng'] ?? '');
        S::put('geofence_radius', (string) $data['radius']);
        S::put('geofence_enabled', $enabled ? '1' : '0');
        S::put('geofence_admin_exempt', $request->boolean('admin_exempt') ? '1' : '0');

        return redirect()->route('attendance.geofence')->with('success', $enabled ? 'Location check is ON. Attendance can only be marked within ' . $data['radius'] . ' m of the school.' : 'Settings saved. Location check is OFF.');
    }
}
