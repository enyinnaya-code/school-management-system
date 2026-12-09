<?php

namespace App\Http\Controllers;

use App\Models\ReportCommentBand;
use App\Support\ReportComments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportCommentSettingsController extends Controller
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

        $bands = ReportCommentBand::orderByDesc('min_average')->get();

        return view('settings.comments', compact('bands'));
    }

    public function update(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'bands' => 'required|array',
            'bands.*.teacher_remark' => 'required|string|max:1000',
            'bands.*.head_remark' => 'required|string|max:1000',
            'bands.*.principal_remark' => 'required|string|max:1000',
        ]);

        foreach ($request->input('bands') as $id => $data) {
            ReportCommentBand::where('id', $id)->update([
                'teacher_remark' => $data['teacher_remark'],
                'head_remark' => $data['head_remark'],
                'principal_remark' => $data['principal_remark'],
            ]);
        }

        ReportComments::forget();

        return redirect()->route('settings.comments')->with('success', 'Report comments saved.');
    }
}
