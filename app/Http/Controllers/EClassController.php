<?php

namespace App\Http\Controllers;

use App\Models\EClassSession;
use App\Models\EClassParticipant;
use App\Models\SchoolClass;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\MeetingService;

class EClassController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (in_array($user->user_type, [1, 2, 3])) { // Admin or Teacher
            $sessions = EClassSession::with(['teacher', 'schoolClass', 'course'])
                ->where('teacher_id', $user->id)
                ->orWhereIn('class_id', $user->classes()->pluck('school_classes.id'))
                ->latest()
                ->paginate(15);
        } elseif ($user->user_type == 4) { // Student
            $sessions = EClassSession::with(['teacher', 'schoolClass', 'course'])
                ->where('class_id', $user->class_id)
                ->orWhereNull('class_id')
                ->latest()
                ->paginate(15);
        } else { // principal, vice principal, dean, counsellor ...: can see every class
            $sessions = EClassSession::with(['teacher', 'schoolClass', 'course'])->latest()->paginate(15);
        }

        return view('eclass.index', compact('sessions'));
    }

    public function create()
    {
        abort_unless(in_array(Auth::user()->user_type, [1, 2, 3]), 403);

        $classes = SchoolClass::all();
        $courses = Course::all();

        $provider = MeetingService::active();

        return view('eclass.create', compact('classes', 'courses', 'provider'));
    }

    public function store(Request $request)
    {
        abort_unless(in_array(Auth::user()->user_type, [1, 2, 3]), 403);

        $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'class_id'       => 'nullable|exists:school_classes,id',
            'course_id'      => 'nullable|exists:courses,id',
            'start_time'     => 'required|date|after:now',
            'duration_minutes' => 'required|integer|min:15|max:300',
            'password'       => 'nullable|string|max:50',
            'meeting_url'    => [MeetingService::active() === 'link' ? 'required' : 'nullable', 'url', 'max:500'],
        ]);

        if ($problem = app(\App\Services\EClassLimits::class)->bookingProblem(Carbon::parse($request->start_time), (int) $request->duration_minutes)) {
            return back()->withInput()->withErrors(['limit' => $problem]);
        }

        $roomName = Str::random(10) . '-' . time();

        $session = new EClassSession([
            'teacher_id'       => Auth::id(),
            'title'            => $request->title,
            'description'      => $request->description,
            'class_id'         => $request->class_id,
            'course_id'        => $request->course_id,
            'room_name'        => $roomName,
            'password'         => $request->password,
            'start_time'       => $request->start_time,
            'duration_minutes' => $request->duration_minutes,
            'is_active'        => 1,
        ]);

        try {
            app(MeetingService::class)->prepare($session, $request);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['video' => $e->getMessage()]);
        }
        $session->save();

        return redirect()->route('eclass.index')->with('success', 'E-Class session created successfully.');
    }

    private function isHost(EClassSession $session, $user): bool
    {
        return $user->user_type == 3 ? $session->teacher_id == $user->id : in_array($user->user_type, [1, 2]);
    }

    /** Opens the BigBlueButton room for this person (create on first use, then redirect to their join link). */
    public function enter($id)
    {
        $session = EClassSession::findOrFail($id);
        $user = Auth::user();
        $this->authorizeJoin($session, $user);
        if (app(\App\Services\EClassLimits::class)->isFullFor($session, $user)) {
            return redirect()->route('eclass.index')->with('error', 'This class is full (' . \App\Services\EClassLimits::maxStudents() . ' students). Please ask your teacher.');
        }

        try {
            return redirect()->away(app(MeetingService::class)->bbbJoinUrl($session, $user, $this->isHost($session, $user)));
        } catch (\Throwable $e) {
            return redirect()->route('eclass.join', $session->id)->with('error', $e->getMessage());
        }
    }

    private function authorizeJoin(EClassSession $session, $user): void
    {
        $allowed = in_array($user->user_type, [1, 2, 3, 7, 8, 9, 10, 11])
            || ($user->user_type == 4 && ($session->class_id == $user->class_id || is_null($session->class_id)));
        abort_unless($allowed, 403);
    }

    public function join($id)
    {
        $session = EClassSession::findOrFail($id);

        // Security: Teachers (1,2,3) and students in the class (or no class specified)
        $user = Auth::user();

        $allowed = false;
        if (in_array($user->user_type, [1, 2, 3, 7, 8, 9, 10, 11])) {
            $allowed = true;
        } elseif ($user->user_type == 4 && ($session->class_id == $user->class_id || is_null($session->class_id))) {
            $allowed = true;
        }

        if (!$allowed) {
            abort(403);
        }

        if (app(\App\Services\EClassLimits::class)->isFullFor($session, $user)) {
            return redirect()->route('eclass.index')->with('error', 'This class is full (' . \App\Services\EClassLimits::maxStudents() . ' students). Please ask your teacher.');
        }

        // Record participation
        EClassParticipant::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $user->id],
            ['joined_at' => now(), 'role' => $user->user_type == 3 ? 'teacher' : 'student']
        );

        $host = $this->isHost($session, $user);
        $plan = app(MeetingService::class)->plan($session, $user, $host);

        return view('eclass.join', compact('session', 'plan', 'host'));
    }

    public function end($id)
    {
        $session = EClassSession::where('teacher_id', Auth::id())->findOrFail($id);
        $session->update(['is_active' => 0]);

        return redirect()->route('eclass.index')->with('success', 'Session ended.');
    }
}