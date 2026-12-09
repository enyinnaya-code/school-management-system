<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\SchoolClass;
use App\Models\SiteApplication;
use App\Models\SiteGallery;
use App\Models\SiteMessage;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Public school website. Everything here is read from the school management
 * system itself: School Settings (name, logo, address), Announcements ticked
 * "show on public website" (news), the School Calendar (events), Sections and
 * Classes (academics), and live student/staff counts.
 */
class WebsiteController extends Controller
{
    private function upcomingEvents()
    {
        return Event::where('is_public', true)
            ->where(fn ($q) => $q->where('start_date', '>=', now()->startOfDay())->orWhere('end_date', '>=', now()))
            ->orderBy('start_date');
    }

    public function home()
    {
        return view('website.home', [
            'posts' => Announcement::publicNews()->take(3)->get(),
            'events' => $this->upcomingEvents()->take(4)->get(),
            'photos' => SiteGallery::latest()->take(6)->get(),
            'counts' => [
                'Students' => User::where('user_type', 4)->where('is_active', 1)->count(),
                'Teachers' => User::where('user_type', 3)->where('is_active', 1)->count(),
                'Classes' => SchoolClass::count(),
            ],
        ]);
    }

    public function about()
    {
        return view('website.about');
    }

    public function academics()
    {
        return view('website.academics', [
            'subjects' => \App\Models\Course::orderBy('course_name')->get()->groupBy('section_id'),
        ]);
    }

    public function life()
    {
        return view('website.life', ['photos' => SiteGallery::latest()->take(6)->get()]);
    }

    public function admissions()
    {
        return view('website.admissions', ['classes' => SchoolClass::orderBy('id')->pluck('name')]);
    }

    public function news()
    {
        return view('website.news', ['posts' => Announcement::publicNews()->paginate(9)]);
    }

    public function newsShow(Announcement $announcement)
    {
        abort_unless($announcement->is_public, 404);

        return view('website.news_show', [
            'post' => $announcement,
            'more' => Announcement::publicNews()->where('id', '!=', $announcement->id)->take(4)->get(),
        ]);
    }

    public function events()
    {
        return view('website.events', [
            'upcoming' => $this->upcomingEvents()->get(),
            'past' => Event::where('is_public', true)
                ->where('start_date', '<', now()->startOfDay())
                ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '<', now()))
                ->orderByDesc('start_date')->take(10)->get(),
        ]);
    }

    public function gallery()
    {
        return view('website.gallery', ['photos' => SiteGallery::latest()->paginate(24)]);
    }

    public function contact()
    {
        return view('website.contact');
    }

    public function sendMessage(Request $request)
    {
        if ($request->filled('website')) { // honeypot
            return $request->expectsJson() ? response()->json(['ok' => true, 'message' => 'Thank you.']) : back();
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'nullable|string|max:40',
            'subject' => 'required|string|max:160',
            'message' => 'required|string|max:3000',
        ]);

        SiteMessage::create($data);

        $message = 'Thank you. Your message has been received and we will reply shortly.';

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message])
            : redirect()->route('site.contact')->with('sent', $message);
    }

    public function apply(Request $request)
    {
        if ($request->filled('website')) { // honeypot
            return $request->expectsJson() ? response()->json(['ok' => true, 'message' => 'Thank you.']) : back();
        }

        $data = $request->validate([
            'child_name' => 'required|string|max:150',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:Male,Female',
            'class_applying' => 'required|string|max:80',
            'previous_school' => 'nullable|string|max:160',
            'parent_name' => 'required|string|max:150',
            'phone' => 'required|string|max:40',
            'email' => 'required|email|max:160',
            'address' => 'nullable|string|max:500',
            'message' => 'nullable|string|max:2000',
        ]);

        SiteApplication::create($data);

        $message = 'Your application has been received. The admissions office will contact you.';

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message])
            : redirect()->route('site.admissions')->with('sent', $message);
    }
}
