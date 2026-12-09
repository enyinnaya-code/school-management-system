<?php

namespace App\Http\Controllers;

use App\Models\AppSetting as S;
use App\Support\ReportSignatures;
use Illuminate\Http\Request;

/** Settings > Report Signatures: the signature pictures printed on report cards (administrators only). */
class ReportSignatureController extends Controller
{
    private function guard(): void
    {
        abort_unless(in_array(auth()->user()->user_type, [1, 2]), 403);
    }

    public function index()
    {
        $this->guard();

        $rows = [];
        foreach (ReportSignatures::LEVELS as $key => $label) {
            $rows[$key] = [
                'label' => $label,
                'uri' => ReportSignatures::dataUri($key),
                'title' => S::get("sig_{$key}_title", ''),
                'name' => S::get("sig_{$key}_name", ''),
                'defaultTitle' => ReportSignatures::DEFAULT_TITLES[$key],
            ];
        }

        return view('settings.signatures', ['rows' => $rows]);
    }

    public function save(Request $request)
    {
        $this->guard();

        $rules = [];
        foreach (array_keys(ReportSignatures::LEVELS) as $k) {
            $rules["sig_{$k}"] = 'nullable|file|mimes:png|mimetypes:image/png|max:2048';
            $rules["title_{$k}"] = 'nullable|string|max:80';
            $rules["name_{$k}"] = 'nullable|string|max:80';
        }
        $request->validate($rules, ['*.mimes' => 'The signature must be a PNG file (a transparent PNG prints best).', '*.mimetypes' => 'The signature must be a PNG file.', '*.max' => 'The signature file is too large (limit 2 MB).']);

        $solid = [];
        foreach (ReportSignatures::LEVELS as $k => $label) {
            S::put("sig_{$k}_title", trim((string) $request->input("title_{$k}")) ?: null);
            S::put("sig_{$k}_name", trim((string) $request->input("name_{$k}")) ?: null);

            if ($request->boolean("remove_{$k}")) {
                ReportSignatures::remove($k);
            } elseif ($request->hasFile("sig_{$k}")) {
                if (!ReportSignatures::store($k, $request->file("sig_{$k}"))) {
                    $solid[] = $label;
                }
            }
        }

        $back = redirect()->route('settings.signatures')->with('success', 'Report signatures saved.');

        return $solid
            ? $back->with('warning', implode(' and ', $solid) . ': this PNG has a solid background, so it will print as a white box. Upload a PNG with a transparent background for the best result.')
            : $back;
    }
}
