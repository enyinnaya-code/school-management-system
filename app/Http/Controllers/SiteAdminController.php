<?php

namespace App\Http\Controllers;

use App\Models\SiteApplication;
use App\Models\SiteGallery;
use App\Models\SiteMessage;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Portal-side management of the parts of the public website that have no
 * counterpart elsewhere in the school system. News comes from Announcements,
 * events from the School Calendar, and the name/logo/address from School
 * Settings.
 */
class SiteAdminController extends Controller
{
    private function upload(UploadedFile $file, string $prefix): string
    {
        $name = $prefix . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/site'), $name);

        return 'uploads/site/' . $name;
    }

    private function deleteFile(?string $path): void
    {
        if ($path && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    /* ---------- Website details (form lives on School Settings) ---------- */

    public function saveSettings(Request $request)
    {
        $request->validate([
            'hero_image' => 'nullable|image|max:4096',
            'principal_photo' => 'nullable|image|max:2048',
        ]);

        foreach (array_keys(SiteSetting::FIELDS) as $key) {
            SiteSetting::put($key, $request->input($key));
        }

        foreach (['hero_image', 'principal_photo'] as $key) {
            if ($request->hasFile($key)) {
                $this->deleteFile(SiteSetting::where('key', $key)->value('value'));
                SiteSetting::put($key, $this->upload($request->file($key), $key));
            }
        }

        return redirect()->route('settings.school')->with('success', 'Website details saved.');
    }

    /* ---------- Gallery ---------- */

    public function gallery()
    {
        return view('admin.website.gallery', ['photos' => SiteGallery::latest()->paginate(24)]);
    }

    public function uploadGallery(Request $request)
    {
        $request->validate([
            'images' => 'required|array|max:20',
            'images.*' => 'image|max:4096',
            'caption' => 'nullable|string|max:200',
            'album' => 'nullable|string|max:100',
        ]);

        foreach ($request->file('images') as $file) {
            SiteGallery::create([
                'caption' => $request->caption,
                'album' => $request->album,
                'image' => $this->upload($file, 'gallery'),
            ]);
        }

        return back()->with('success', 'Photos uploaded.');
    }

    public function deleteGallery(SiteGallery $photo)
    {
        $this->deleteFile($photo->image);
        $photo->delete();

        return back()->with('success', 'Photo deleted.');
    }

    /* ---------- Inbox: messages and applications ---------- */

    public function messages()
    {
        return view('admin.website.messages', ['messages' => SiteMessage::latest()->paginate(20)]);
    }

    public function readMessage(SiteMessage $message)
    {
        $message->update(['is_read' => true]);

        return back();
    }

    public function deleteMessage(SiteMessage $message)
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }

    public function applications()
    {
        return view('admin.website.applications', ['applications' => SiteApplication::latest()->paginate(20)]);
    }

    public function applicationStatus(Request $request, SiteApplication $application)
    {
        $request->validate(['status' => 'required|in:' . implode(',', SiteApplication::STATUSES)]);
        $application->update(['status' => $request->status]);

        return back()->with('success', 'Application status updated.');
    }

    public function deleteApplication(SiteApplication $application)
    {
        $application->delete();

        return back()->with('success', 'Application deleted.');
    }
}
