<?php

namespace App\Http\Controllers;

use App\Models\ReportSignature;
use App\Support\ReportSignatures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportSignatureController extends Controller
{
    private function authorizeAdmin(): void
    {
        if (!in_array(Auth::user()->user_type, [1, 2])) {
            abort(403, 'Unauthorized access.');
        }
    }

    public function index()
    {
        $this->authorizeAdmin();

        $signatures = ReportSignature::whereIn('level', ReportSignatures::LEVELS)->get()->keyBy('level');

        return view('settings.signatures', [
            'levels' => ReportSignatures::LEVELS,
            'defaultTitles' => ReportSignatures::DEFAULT_TITLES,
            'signatures' => $signatures,
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'signatures' => 'required|array',
            'signatures.*.file' => 'nullable|image|mimes:png|mimetypes:image/png|max:2048',
            'signatures.*.title' => 'nullable|string|max:255',
            'signatures.*.name' => 'nullable|string|max:255',
            'signatures.*.remove' => 'nullable|boolean',
        ]);

        $warnings = [];

        foreach (ReportSignatures::LEVELS as $level) {
            $data = $request->input('signatures.' . $level, []);
            $file = $request->file('signatures.' . $level . '.file');

            if (!empty($data['remove'])) {
                ReportSignatures::remove($level);
            } elseif ($file) {
                $isTransparent = ReportSignatures::store($level, $file);
                if (!$isTransparent) {
                    $warnings[] = ucfirst($level) . "'s uploaded image isn't transparent - it will print as a white box.";
                }
            }

            ReportSignatures::saveDetails($level, $data['title'] ?? null, $data['name'] ?? null);
        }

        $redirect = redirect()->route('settings.signatures')->with('success', 'Report signatures saved.');

        if ($warnings) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }
}
