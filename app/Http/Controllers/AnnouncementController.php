<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;
use Illuminate\Support\Facades\Auth;


class AnnouncementController extends Controller
{
    //

    public function index(Request $request)
{
    $query = Announcement::with('user')->latest();

    if ($request->filled('filter_text')) {
        $query->where('content', 'like', '%' . $request->filter_text . '%');
    }

    if ($request->filled('filter_date_from')) {
        $query->whereDate('created_at', '>=', $request->filter_date_from);
    }

    if ($request->filled('filter_date_to')) {
        $query->whereDate('created_at', '<=', $request->filter_date_to);
    }

    $announcements = $query->paginate(15)->withQueryString();

    // Check if user is admin/staff (adjust user_type values as needed)
    $adminTypes = [1, 2, 7, 8];
    if (in_array(Auth::user()->user_type, $adminTypes)) {
        return view('all_announcements', compact('announcements')); // Admin full management view
    }

    return view('announcements.public', compact('announcements')); // Non-admin read-only view
}



    public function create()
    {
        return view('send_announcement');
    }

    public function store(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        Announcement::create([
            'content' => $request->content,
            'user_id' => Auth::id(),
            'is_public' => $request->boolean('is_public'),
        ]);

        // optional: send the same text by email and/or SMS
        $channels = array_values(array_intersect((array) $request->input('also', []), ['email', 'sms']));
        if ($channels) {
            $audience = in_array($request->input('also_audience'), ['all_parents', 'all_staff', 'everyone'], true) ? $request->input('also_audience') : 'all_parents';
            $missing = array_filter([
                in_array('email', $channels) && !\App\Services\Messaging\EmailGateway::configured() ? 'email' : null,
                in_array('sms', $channels) && !\App\Services\Messaging\SmsGateway::configured() ? 'SMS' : null,
            ]);
            if ($missing) {
                return redirect()->route('announcements.index')
                    ->with('success', 'Announcement sent in the portal.')
                    ->with('info', 'It was not sent by ' . implode(' and ', $missing) . ' because that is not set up yet (Messages > Settings).');
            }
            $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>'], "\n", $request->content))));
            $broadcast = app(\App\Services\Messaging\BroadcastService::class)->create(Auth::user(), [
                'audience' => $audience, 'channels' => $channels, 'subject' => \Illuminate\Support\Str::limit(strtok($text, "\n") ?: 'Announcement', 70, ''), 'body' => $text,
            ]);

            return redirect()->route('messages.show', $broadcast)->with('success', 'Announcement posted. Now sending it by ' . implode(' and ', $channels) . '.');
        }


        return redirect()->route('announcements.index')->with('success', 'Announcement sent successfully.');
    }


    public function edit(Announcement $announcement)
    {
        return view('edit_announcement', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $request->validate([
            'content' => 'required|string|max:500',
        ]);

        $announcement->update(['content' => $request->content, 'is_public' => $request->boolean('is_public')]);

        return redirect()->route('announcements.index')->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted successfully.');
    }

    public function markAllRead()
    {
        $user = \App\Models\User::find(Auth::id());
        $user->markAllAnnouncementsAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All announcements marked as read'
        ]);
    }

    /**
     * Mark a specific announcement as read
     */
    public function markAsRead($id)
    {
        $user = \App\Models\User::find(Auth::id());
        $user->markAnnouncementAsRead($id);

        return response()->json([
            'success' => true,
            'message' => 'Announcement marked as read'
        ]);
    }

    public function markAllAsRead()
    {
        Auth::user()->markAllAnnouncementsAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All announcements marked as read'
        ]);
    }

    public function show(Announcement $announcement)
    {
        // Mark this announcement as read for the current user
        Auth::user()->markAnnouncementAsRead($announcement->id);

        // Load the announcer (user who created it)
        $announcement->load('user');

        return view('announcements.show', compact('announcement'));
    }


    public function dashboard()
    {
        $user = \App\Models\User::find(Auth::id());

        // Get recent announcements and track read status for the current user
        $recentAnnouncements = Announcement::latest()
            ->take(5)
            ->get()
            ->map(function ($announcement) use ($user) {
                // Ensure the announcement is associated with the current user
                $pivotRecord = $user->announcements()
                    ->where('announcement_id', $announcement->id)
                    ->first();

                // If no record exists, create one (first time user sees this announcement)
                if (!$pivotRecord) {
                    $user->announcements()->attach($announcement->id);
                }

                return $announcement;
            });

        return view('dashboard', compact('recentAnnouncements'));
    }
}
