<?php

namespace App\Http\Controllers;

use App\Services\CumulativeAverageCalculator;
use Illuminate\Http\Request;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Models\Result;
use App\Models\Course;
use App\Models\Session;
use App\Models\Term;
use App\Models\StudentAttendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;



class StudentController extends Controller
{

    public function dashboard()
    {
        if (Auth::user()->user_type != 4) {
            abort(403, 'Unauthorized access.');
        }

        $student = User::with(['class.section', 'hostel'])->findOrFail(Auth::id());

        // Get current session and term
        $currentSession = \App\Models\Session::where('is_current', true)->first();
        $currentTerm = \App\Models\Term::where('is_current', true)->first();

        // Calculate attendance statistics for current term
        $attendanceStats = null;
        if ($student->class_id && $currentSession && $currentTerm) {
            $totalDays = StudentAttendance::where('student_id', $student->id)
                ->where('class_id', $student->class_id)
                ->where('session_id', $currentSession->id)
                ->where('session_term', $currentTerm->id)
                ->count();

            $presentDays = StudentAttendance::where('student_id', $student->id)
                ->where('class_id', $student->class_id)
                ->where('session_id', $currentSession->id)
                ->where('session_term', $currentTerm->id)
                ->where('attendance', 'Present')
                ->count();

            $attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;

            $attendanceStats = [
                'total_days' => $totalDays,
                'present_days' => $presentDays,
                'absent_days' => $totalDays - $presentDays,
                'attendance_rate' => $attendanceRate
            ];
        }

        // Get recent grades (last 5)
        $recentGrades = Result::with(['course'])
            ->where('student_id', $student->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Calculate average grade (only if currentTerm exists)
        $allGrades = collect();
        if ($currentTerm) {
            $allGrades = Result::where('student_id', $student->id)
                ->where('term_id', $currentTerm->id)
                ->get();
        } else {
            // If no current term, get all results for the student
            $allGrades = Result::where('student_id', $student->id)->get();
        }

        $averageScore = $allGrades->count() > 0 ? round($allGrades->avg('total'), 1) : 0;

        // Determine letter grade
        $letterGrade = 'N/A';
        if ($averageScore >= 90) $letterGrade = 'A+';
        elseif ($averageScore >= 85) $letterGrade = 'A';
        elseif ($averageScore >= 80) $letterGrade = 'A-';
        elseif ($averageScore >= 75) $letterGrade = 'B+';
        elseif ($averageScore >= 70) $letterGrade = 'B';
        elseif ($averageScore >= 65) $letterGrade = 'C+';
        elseif ($averageScore >= 60) $letterGrade = 'C';
        elseif ($averageScore >= 55) $letterGrade = 'D';
        elseif ($averageScore > 0) $letterGrade = 'F';

        // Chart data for grade trend
        $chartLabels = $recentGrades->pluck('course.course_name')->reverse()->toArray();
        $chartData = $recentGrades->pluck('total')->reverse()->toArray();

        // Get subjects enrolled in
        $enrolledSubjects = collect();
        if ($student->class && $student->class->section) {
            $enrolledSubjects = Course::where('section_id', $student->class->section->id)->get();
        }

        return view('student_dashboard', compact(
            'student',
            'currentSession',
            'currentTerm',
            'attendanceStats',
            'recentGrades',
            'averageScore',
            'letterGrade',
            'chartLabels',
            'chartData',
            'enrolledSubjects'
        ));
    }

    public function create(Request $request)
    {
        $sections = Section::all();

        // Coming from the website's Admission Applications list: pre-fill the form.
        $prefill = null;
        if ($request->filled('application')) {
            $application = \App\Models\SiteApplication::findOrFail($request->application);
            $class = SchoolClass::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($application->class_applying))])->first();

            $prefill = [
                'application_id' => $application->id,
                'student_name' => $application->child_name,
                'dob' => $application->date_of_birth->format('Y-m-d'),
                'gender' => $application->gender,
                'address' => $application->address,
                'guardian_name' => $application->parent_name,
                'guardian_phone' => $application->phone,
                'guardian_email' => $application->email,
                'guardian_address' => $application->address,
                'section_id' => $class?->section_id,
                'class_id' => $class?->id,
                'class_applying' => $application->class_applying,
            ];
        }

        return view('add_student', compact('sections', 'prefill'));
    }

    public function getClasses($section_id)
    {
        $classes = SchoolClass::where('section_id', $section_id)
            ->orderBy('name', 'asc')
            ->get();

        return response()->json(['classes' => $classes]);
    }


   public function resetAllPasswords()
{
    if (!in_array(Auth::user()->user_type, [1, 2])) {
        abort(403, 'Unauthorized access.');
    }

    $count = User::where('user_type', 4)->count();

    // Hash once, reuse for all — avoids timeout from hashing per row
    $hashedPassword = bcrypt('12345');

    User::where('user_type', 4)->update([
        'password'   => $hashedPassword,
        'updated_at' => now(),
    ]);

    return redirect()->route('students.index')
        ->with('success', "{$count} student password(s) have been reset to 12345.");
}

    /**
     * Helper: build the filter query string array from request for redirect persistence
     */
    private function getFilterParams(?Request $request = null)
    {
        $req = $request ?? request();
        return array_filter([
            'filter_name'       => $req->get('filter_name'),
            'filter_section'    => $req->get('filter_section'),
            'filter_class'      => $req->get('filter_class'),
            'filter_gender'     => $req->get('filter_gender'),
            'filter_date_added' => $req->get('filter_date_added'),
            'filter_status'     => $req->get('filter_status'),
            'filter_student_id' => $req->get('filter_student_id'),
        ]);
    }

    public function index()
    {
        if (!in_array(Auth::user()->user_type, [1, 2, 3, 7, 8, 9, 10])) {
            abort(403, 'Unauthorized access.');
        }

        $sections = Section::all();
        $selectedSection = request('filter_section');

        // Load classes: if section filtered, only those in the section; otherwise all
        $classes = $selectedSection
            ? SchoolClass::where('section_id', $selectedSection)->orderBy('name', 'asc')->get()
            : SchoolClass::orderBy('name', 'asc')->get();

        // Base query for students
        $query = User::where('user_type', 4)->notTransferred()->with('class.section')->orderBy('id', 'desc');

        if ($filterName = request('filter_name')) {
            $query->where('name', 'like', "%{$filterName}%");
        }

        // Filter by student ID (admission_no)
        if ($filterStudentId = request('filter_student_id')) {
            $query->where('admission_no', 'like', "%{$filterStudentId}%");
        }

        // Filter students by section through their class's section_id
        if ($selectedSection) {
            $query->whereHas('class', function ($q) use ($selectedSection) {
                $q->where('section_id', $selectedSection);
            });
        }

        if ($filterStatus = request('filter_status')) {
            if ($filterStatus === 'active') {
                $query->where('is_active', 1);
            } elseif ($filterStatus === 'suspended') {
                $query->where('is_active', 0);
            }
        }

        if ($filterClass = request('filter_class')) {
            $query->where('class_id', $filterClass);
        }

        if ($filterGender = request('filter_gender')) {
            $query->where('gender', $filterGender);
        }

        if ($filterDateAdded = request('filter_date_added')) {
            $query->whereDate('created_at', $filterDateAdded);
        }

        $students = $query->paginate(20);

        return view('manage_students', compact('students', 'classes', 'sections'));
    }


    public function reactivateAll()
    {
        if (!in_array(Auth::user()->user_type, [1, 2])) {
            abort(403, 'Unauthorized access.');
        }

        // Students who transferred to another school stay inactive; they come
        // back only through Transfer Students > Revert.
        $transferredIds = DB::table('student_transfers')
            ->where('status', 'transferred')
            ->pluck('student_id');

        $count = User::where('user_type', 4)
            ->where('is_active', 0)
            ->whereNotIn('id', $transferredIds)
            ->count();

        User::where('user_type', 4)
            ->where('is_active', 0)
            ->whereNotIn('id', $transferredIds)
            ->update([
                'is_active'      => 1,
                'login_attempts' => 3,
            ]);

        return redirect()->route('students.index')
            ->with('success', "{$count} suspended student account(s) have been reactivated.");
    }

    public function suspend(User $student)
    {
        $student->is_active = 0;
        $student->save();

        $filters = $this->getFilterParams();
        return redirect()->route('students.index', $filters)->with('success', 'Student suspended.');
    }

    public function activate(User $student)
    {
        if (DB::table('student_transfers')->where('student_id', $student->id)->where('status', 'transferred')->exists()) {
            $filters = $this->getFilterParams();
            return redirect()->route('students.index', $filters)
                ->with('error', 'This student has transferred to another school. Revert the transfer under Students > Transfer Students to re-admit them.');
        }

        $student->is_active       = 1;
        $student->login_attempts  = 3;
        $student->save();

        $filters = $this->getFilterParams();
        return redirect()->route('students.index', $filters)->with('success', 'Student activated.');
    }

    public function resetPassword(User $student)
    {
        $student->password = bcrypt('12345');
        $student->save();

        $filters = $this->getFilterParams();
        return redirect()->route('students.index', $filters)->with('success', 'Password reset to 12345.');
    }

    public function destroy(User $student)
    {
        if ($student->is_active) {
            $filters = $this->getFilterParams();
            return redirect()->route('students.index', $filters)
                ->with('error', 'Active students cannot be deleted. Please suspend them first.');
        }

        $student->delete();

        $filters = $this->getFilterParams();
        return redirect()->route('students.index', $filters)->with('success', 'Student deleted successfully.');
    }

    /**
     * Helper: Normalize student email to end with @sms.com
     */
    private function normalizeStudentEmail($email)
    {
        $email = trim(strtolower($email));

        // If empty, return null (optional field)
        if (empty($email)) {
            return null;
        }

        // Remove any whitespace
        $email = preg_replace('/\s+/', '', $email);

        // If already ends with @sms.com, return as-is
        if (str_ends_with($email, '@sms.com')) {
            return $email;
        }

        // If contains @gmail.com, replace it
        if (str_contains($email, '@gmail.com')) {
            return str_replace('@gmail.com', '@sms.com', $email);
        }

        // If no @ at all, or invalid domain, append @sms.com
        if (!str_contains($email, '@')) {
            return $email . '@sms.com';
        }

        // Otherwise, replace everything after @ with sms.com
        return preg_replace('/@.+$/', '@sms.com', $email);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'nullable|exists:site_applications,id',
            'student_name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'dob' => 'required|date',
            'phone' => 'nullable|string|max:20',
            'gender' => 'required|string|in:Male,Female',
            'address' => 'nullable|string',

            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:20',
            'guardian_email' => 'nullable|email',
            'guardian_address' => 'nullable|string',

            'section_id' => 'required|exists:sections,id',
            'class_id' => 'required|exists:school_classes,id',
        ]);

        // The same student sent twice within minutes (double click, retry, no token) is one student, not two.
        $recent = User::where('user_type', 4)
            ->where('name', strtoupper($validated['student_name']))
            ->where('dob', $validated['dob'])
            ->where('class_id', $validated['class_id'])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->first();
        if ($recent) {
            if (!empty($validated['application_id'])) {
                \App\Models\SiteApplication::whereKey($validated['application_id'])->update(['status' => 'admitted']);
            }

            return redirect()->route(!empty($validated['application_id']) ? 'admin.site.applications' : 'students.create')
                ->with('success', "This student was already added (admission no. {$recent->admission_no}).");
        }

        // The form fills the email in by itself; if it ever arrives blank, build it from the name the same way.
        if (empty($validated['email'])) {
            $validated['email'] = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $validated['student_name'])) . '@sms.com';
        }

        // Normalize email
        $normalizedEmail = $this->normalizeStudentEmail($validated['email']);

        // Ensure email is unique (after normalization)
        if ($normalizedEmail) {
            $exists = User::where('email', $normalizedEmail)->exists();
            if ($exists) {
                return back()->withErrors(['email' => 'This email (after normalization) is already taken.'])->withInput();
            }
        }

        // Two people adding students at the same moment must never get the same admission number:
        // the unique index decides, and the loser simply takes the next number.
        $student = null;
        for ($attempt = 0; $attempt < 5 && !$student; $attempt++) {
            $lastAdmission = User::whereNotNull('admission_no')
                ->orderByRaw("LPAD(admission_no, 4, '0') DESC")
                ->first();
            $newNumber = $lastAdmission && is_numeric($lastAdmission->admission_no)
                ? (int)$lastAdmission->admission_no + 1
                : 1;
            $newAdmissionNo = str_pad($newNumber, 4, '0', STR_PAD_LEFT);

            try {
                $student = User::create([
                    'name' => strtoupper($validated['student_name']),
                    'email' => $normalizedEmail,
                    'admission_no' => $newAdmissionNo,
                    'dob' => $validated['dob'],
                    'phone' => $validated['phone'],
                    'gender' => $validated['gender'],
                    'address' => $validated['address'],
                    'guardian_name' => $validated['guardian_name'],
                    'guardian_phone' => $validated['guardian_phone'],
                    'guardian_email' => $validated['guardian_email'],
                    'guardian_address' => $validated['guardian_address'],
                    'section' => $validated['section_id'],
                    'class_id' => $validated['class_id'],
                    'user_type' => 4,
                    'password' => bcrypt('12345'),
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                if (!str_contains($e->getMessage(), 'admission_no') || $attempt === 4) {
                    throw $e;
                }
            }
        }

        if (!empty($validated['application_id'])) {
            \App\Models\SiteApplication::whereKey($validated['application_id'])->update(['status' => 'admitted']);

            return redirect()->route('admin.site.applications')
                ->with('success', "Student created (admission no. {$student->admission_no}) and the application marked admitted.");
        }

        return redirect()->route('students.create')->with('success', 'Student added successfully.');
    }


    public function exportStudentsPdf(Request $request)
    {
        if (!in_array(Auth::user()->user_type, [1, 2])) {
            abort(403, 'Unauthorized access.');
        }

        $query = User::where('user_type', 4)
            ->with('class.section')
            ->where('is_active', 1);

        if ($filterSection = $request->get('filter_section')) {
            $query->whereHas('class', function ($q) use ($filterSection) {
                $q->where('section_id', $filterSection);
            });
        }

        if ($filterClass = $request->get('filter_class')) {
            $query->where('class_id', $filterClass);
        }

        $students = $query
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        $groupedByClass = $students->groupBy(function ($student) {
            return $student->class->name ?? 'No Class Assigned';
        })->sortKeys();

        return view('students.export_credentials', [
            'groupedByClass' => $groupedByClass,
            'generatedAt'    => now()->format('d M Y, h:i A'),
            'generatedBy'    => Auth::user()->name,
            'grandTotal'     => $students->count(),
        ]);
    }

    public function profile($id)
    {
        $authUser = Auth::user();
        \App\Services\TransferGuard::deny((int) $id);

        if ($authUser->user_type == 4 && $authUser->id != $id) {
            abort(403, 'You are not authorized to view this profile.');
        }

        if ($authUser->user_type == 5) {
            $isOwnProfile  = $authUser->id == $id;
            $isLinkedChild = $authUser->students()->where('users.id', $id)->exists();

            if (!$isOwnProfile && !$isLinkedChild) {
                abort(403, 'You are not authorized to view this profile.');
            }
        }

        if ($authUser->user_type == 3) {
            $isOwnProfile      = $authUser->id == $id;
            $assignedClassIds  = $authUser->classes()->pluck('school_classes.id')->toArray();
            $isAssignedStudent = User::where('id', $id)
                ->where('user_type', 4)
                ->whereIn('class_id', $assignedClassIds)
                ->exists();

            if (!$isOwnProfile && !$isAssignedStudent) {
                abort(403, 'You are not authorized to view this profile.');
            }
        }

        $user = User::with([
            'class.section',
            'classes.section',
            'courses.section',
            'students.class.section',
        ])->findOrFail($id);

        return view('profile', compact('user'));
    }

    public function performance($id, Request $request)
    {
        if (!in_array(Auth::user()->user_type, [1, 2, 3, 7, 8, 9, 10])) {
            abort(403, 'Unauthorized access.');
        }

        \App\Services\TransferGuard::deny((int) $id);
        $student = User::where('user_type', 4)->with(['class.section'])->findOrFail($id);

        $subjects = collect();
        if ($student->class && $student->class->section) {
            $subjects = Course::where('section_id', $student->class->section->id)->get();
        }

        // Get all sessions and terms for dropdowns
        $sessions = \App\Models\Session::orderBy('id', 'desc')->get();
        $terms = Term::with('session')->orderBy('id', 'desc')->get();

        $resultsQuery = Result::with(['course', 'student', 'uploader'])
            ->where('student_id', $id);

        // Filter by session
        if ($sessionId = $request->get('session_id')) {
            $resultsQuery->where('session_id', $sessionId);
        }

        // Filter by term
        if ($termId = $request->get('term_id')) {
            $resultsQuery->where('term_id', $termId);
        }

        // Filter by subject
        if ($subjectId = $request->get('subject_id')) {
            $resultsQuery->where('course_id', $subjectId);
        }

        $results = $resultsQuery->orderBy('course_id')->get();

        $totalScores = $results->sum('total');
        $average = $results->count() > 0 ? $totalScores / $results->count() : 0;

        $chartData = [];
        $chartLabels = [];
        if ($results->isNotEmpty()) {
            $grouped = $results->groupBy(function ($result) {
                return $result->created_at->format('Y-m');
            })->map->avg('total');

            $chartLabels = $grouped->keys()->toArray();
            $chartData = $grouped->values()->toArray();
        }

        return view('student_performance', compact(
            'student',
            'results',
            'average',
            'sessionId',
            'termId',
            'subjectId',
            'subjects',
            'sessions',
            'terms',
            'chartLabels',
            'chartData'
        ));
    }

    public function edit($id)
    {
        if (!in_array(Auth::user()->user_type, [1, 2, 3, 7, 8, 9, 10])) {
            abort(403, 'Unauthorized access.');
        }

        $student = User::where('user_type', 4)->findOrFail($id);
        $classes = SchoolClass::all();
        $sections = Section::all();

        $studentClass = SchoolClass::find($student->class_id);
        $studentSectionId = $studentClass?->section_id;

        return view('edit_student', compact('student', 'classes', 'sections', 'studentSectionId'));
    }

    public function update(Request $request, $id)
    {
        if (!in_array(Auth::user()->user_type, [1, 2, 3, 7, 8, 9, 10])) {
            abort(403, 'Unauthorized access.');
        }

        $student = User::where('user_type', 4)->findOrFail($id);

        $validated = $request->validate([
            'student_name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'dob' => 'required|date',
            'phone' => 'nullable|string|max:20',
            'gender' => 'required|in:Male,Female',
            'address' => 'nullable|string',

            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:20',
            'guardian_email' => 'nullable|email',
            'guardian_address' => 'nullable|string',

            'section_id' => 'required|exists:sections,id',
            'class_id' => 'required|exists:school_classes,id',
        ]);

        // Normalize email
        $normalizedEmail = $this->normalizeStudentEmail($validated['email']);

        // Check uniqueness (excluding current student)
        if ($normalizedEmail && $normalizedEmail !== $student->email) {
            $exists = User::where('email', $normalizedEmail)->where('id', '!=', $id)->exists();
            if ($exists) {
                return back()->withErrors(['email' => 'This email (after normalization) is already taken.'])->withInput();
            }
        }

        $student->update([
            'name' => strtoupper($validated['student_name']),
            'email' => $normalizedEmail,
            'dob' => $validated['dob'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'address' => $validated['address'],
            'guardian_name' => $validated['guardian_name'],
            'guardian_phone' => $validated['guardian_phone'],
            'guardian_email' => $validated['guardian_email'],
            'guardian_address' => $validated['guardian_address'],
            'section' => $validated['section_id'],
            'class_id' => $validated['class_id'],
        ]);

        // Restore filters after edit if they were passed along
        $filters = array_filter([
            'filter_name'       => $request->get('_filter_name'),
            'filter_section'    => $request->get('_filter_section'),
            'filter_class'      => $request->get('_filter_class'),
            'filter_gender'     => $request->get('_filter_gender'),
            'filter_date_added' => $request->get('_filter_date_added'),
            'filter_student_id' => $request->get('_filter_student_id'),
        ]);

        return redirect()->route('students.index', $filters)->with('success', 'Student updated successfully.');
    }


    public function myStudents()
    {
        $teacher = Auth::user();

        // Load teacher's assigned classes (with section for display)
        $assignedClasses = $teacher->classes()->with('section')->get();

        $assignedClassIds = $assignedClasses->pluck('id')->toArray();

        // Base query: only students in teacher's assigned classes
        $query = User::where('user_type', 4)
            ->tap(fn ($q) => \App\Services\TransferGuard::hide($q))
            ->whereIn('class_id', $assignedClassIds);

        // Apply class filter if selected
        if ($filterClass = request('filter_class')) {
            $query->where('class_id', $filterClass);
        }

        $students = $query->with('class.section')
            ->orderBy('name')
            ->paginate(20);

        return view('teachers.my_students', compact('students', 'assignedClasses'));
    }

    /**
     * Show the class promotion form
     */
    public function promoteForm()
    {
        $sections = Section::all();
        $sessions = Session::orderBy('id', 'desc')->get();
        $terms = Term::orderBy('id', 'desc')->get();

        // Get current session and term
        $currentSession = Session::where('is_current', 1)->first();
        $currentTerm = Term::where('is_current', 1)->first();

        return view('students.promote', compact('sections', 'sessions', 'terms', 'currentSession', 'currentTerm'));
    }

    /**
     * Get third term ID for a given session
     */
    public function getThirdTerm($sessionId)
    {
        // Find the third term for this session
        $thirdTerm = Term::where('session_id', $sessionId)
            ->where(function ($query) {
                $query->where('name', 'LIKE', '%Third%')
                    ->orWhere('name', 'LIKE', '%3rd%')
                    ->orWhere('name', 'LIKE', '%3%');
            })
            ->first();

        if (!$thirdTerm) {
            // Alternative: get the term with the highest ID (last term) for the session
            $thirdTerm = Term::where('session_id', $sessionId)
                ->orderBy('id', 'desc')
                ->first();
        }

        return response()->json([
            'term_id' => $thirdTerm ? $thirdTerm->id : null,
            'term_name' => $thirdTerm ? $thirdTerm->name : null
        ]);
    }

    /**
     * Get students for promotion preview with cumulative average calculation
     */
    public function getPromotionPreview(Request $request)
    {
        Log::info('Promotion Preview Request:', $request->all());

        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'current_class_id' => 'required|exists:school_classes,id',
            'session_id' => 'required|integer',
            'term_id' => 'required|integer',
        ]);

        $sessionId = $request->session_id;
        $termId = $request->term_id;

        $session = Session::find($sessionId);
        $term = Term::find($termId);

        if (!$session) {
            return response()->json(['error' => 'Invalid session selected.'], 400);
        }

        if (!$term) {
            return response()->json(['error' => 'Invalid term selected.'], 400);
        }

        $currentClass = SchoolClass::where('id', $request->current_class_id)
            ->where('section_id', $request->section_id)
            ->first();

        if (!$currentClass) {
            return response()->json([
                'error' => 'The selected class does not belong to the selected section.'
            ], 400);
        }

        $roster = User::where('user_type', 4)
            ->where('class_id', $request->current_class_id)
            ->where('is_active', 1)
            ->with(['class.section'])
            ->get();

        // Same maths as the Cumulative Results report, so the numbers match.
        $calcs = app(CumulativeAverageCalculator::class)
            ->forStudents($roster->pluck('class_id', 'id')->all(), (int) $sessionId);

        $students = $roster
            ->map(function ($student) use ($calcs) {
                $calc = $calcs[$student->id];
                $termAverages = array_values($calc['term_averages']);
                $cumulativeAverage = $calc['average'];


                return [
                    'id' => $student->id,
                    'admission_number' => $student->admission_no,
                    'admission_no' => $student->admission_no,
                    'first_name' => $student->name,
                    'middle_name' => '',
                    'last_name' => '',
                    'name' => $student->name,
                    'school_class' => $student->class,
                    'class' => $student->class,
                    'cumulative_average' => $cumulativeAverage,
                    'terms_calculated' => count($termAverages),
                    'term_averages' => $termAverages
                ];
            });

        $nextClasses = SchoolClass::where('section_id', $request->section_id)
            ->where('id', '!=', $request->current_class_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'students' => $students,
            'current_class' => $currentClass,
            'next_classes' => $nextClasses,
            'total_students' => $students->count()
        ]);
    }

    /**
     * Process class promotion with cumulative average-based or bulk promotion
     */
    public function processPromotion(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:sessions,id',
            'term_id' => 'required|exists:terms,id',
            'section_id' => 'required|exists:sections,id',
            'current_class_id' => 'required|exists:school_classes,id',
            'promotion_type' => 'required|in:bulk,performance',
            'promotion_config' => 'required|json',
            'students' => 'required|array',
            'students.*.student_id' => 'required|exists:users,id',
            'students.*.next_class_id' => 'nullable|exists:school_classes,id',
        ]);

        DB::beginTransaction();
        try {
            $promotedCount = 0;
            $repeatingCount = 0;
            $config = json_decode($request->promotion_config, true);

            foreach ($request->students as $studentData) {
                $student = User::where('user_type', 4)
                    ->where('id', $studentData['student_id'])
                    ->where('is_active', 1)
                    ->first();

                if ($student) {
                    if (!empty($studentData['next_class_id'])) {
                        $student->class_id = $studentData['next_class_id'];
                        $student->save();
                        $promotedCount++;
                    } else {
                        $repeatingCount++;
                    }
                }
            }

            DB::commit();

            $message = "Successfully processed promotion: {$promotedCount} student(s) promoted";
            if ($repeatingCount > 0) {
                $message .= ", {$repeatingCount} student(s) repeating current class";
            }

            return redirect()->route('students.promote')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error promoting students: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get promotion preview for multiple classes
     */
    public function getPromotionPreviewMultiple(Request $request)
    {
        Log::info('Multiple Class Promotion Preview Request:', $request->all());

        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'class_ids' => 'required|array',
            'class_ids.*' => 'required|exists:school_classes,id',
            'session_id' => 'required|integer',
            'term_id' => 'required|integer',
        ]);

        $sessionId = $request->session_id;
        $termId = $request->term_id;
        $classIds = $request->class_ids;

        $session = Session::find($sessionId);
        $term = Term::find($termId);

        if (!$session) {
            return response()->json(['error' => 'Invalid session selected.'], 400);
        }

        if (!$term) {
            return response()->json(['error' => 'Invalid term selected.'], 400);
        }

        $validClasses = SchoolClass::where('section_id', $request->section_id)
            ->whereIn('id', $classIds)
            ->count();

        if ($validClasses !== count($classIds)) {
            return response()->json([
                'error' => 'Some selected classes do not belong to the selected section.'
            ], 400);
        }

        $roster = User::where('user_type', 4)
            ->whereIn('class_id', $classIds)
            ->where('is_active', 1)
            ->with(['class.section'])
            ->get();

        // Same maths as the Cumulative Results report, so the numbers match.
        $calcs = app(CumulativeAverageCalculator::class)
            ->forStudents($roster->pluck('class_id', 'id')->all(), (int) $sessionId);

        $students = $roster
            ->map(function ($student) use ($calcs) {
                $calc = $calcs[$student->id];
                $termAverages = array_values($calc['term_averages']);
                $cumulativeAverage = $calc['average'];


                return [
                    'id' => $student->id,
                    'admission_number' => $student->admission_no,
                    'admission_no' => $student->admission_no,
                    'first_name' => $student->name,
                    'middle_name' => '',
                    'last_name' => '',
                    'name' => $student->name,
                    'school_class' => $student->class,
                    'class' => $student->class,
                    'cumulative_average' => $cumulativeAverage,
                    'terms_calculated' => count($termAverages),
                    'term_averages' => $termAverages
                ];
            });

        $nextClasses = SchoolClass::where('section_id', $request->section_id)
            ->whereNotIn('id', $classIds)
            ->orderBy('name')
            ->get();

        $classEnrollments = User::where('user_type', 4)
            ->where('is_active', 1)
            ->whereIn('class_id', $nextClasses->pluck('id'))
            ->select('class_id', DB::raw('count(*) as student_count'))
            ->groupBy('class_id')
            ->get()
            ->keyBy('class_id');

        $nextClasses = $nextClasses->map(function ($class) use ($classEnrollments) {
            return [
                'id' => $class->id,
                'name' => $class->name,
                'current_enrollment' => $classEnrollments->get($class->id)?->student_count ?? 0
            ];
        });

        return response()->json([
            'students' => $students,
            'source_classes' => SchoolClass::whereIn('id', $classIds)->get(),
            'next_classes' => $nextClasses,
            'total_students' => $students->count()
        ]);
    }

    /**
     * Process promotion for multiple classes with capacity management and tracking
     */
    /** Early warning for the promotion screen: would these destination classes be refused? */
    public function checkPromotionDestinations(Request $request)
    {
        $data = $request->validate([
            'session_id' => 'required|integer',
            'source_ids' => 'required|array',
            'source_ids.*' => 'integer',
            'dest_ids' => 'nullable|array',
            'dest_ids.*' => 'integer',
        ]);
        $guard = app(\App\Services\PromotionGuard::class);
        $inBatch = User::where('user_type', 4)->where('is_active', 1)->whereIn('class_id', $data['source_ids'])->pluck('id')->all();
        $blocked = $guard->pendingByClass((int) $data['session_id'], $data['dest_ids'] ?? [], $inBatch);

        return response()->json([
            'ok' => !$blocked,
            'blocked' => $blocked,
            'message' => $blocked ? 'These classes still have students who have not been promoted, so they cannot receive new students yet: ' . $guard->describe($blocked) . '. Promote those classes first (start from the top class and work down), or select them in this promotion too.' : '',
        ]);
    }

    public function processPromotionEnhanced(Request $request)
    {
        $request->validate([
            'session_id' => 'required|integer',
            'term_id' => 'required|integer',
            'section_id' => 'required|exists:sections,id',
            'current_class_ids' => 'required|json',
            'promotion_type' => 'required|in:bulk,performance,direct',
            'promotion_config' => 'required|json',
            'students' => 'required|array',
            'students.*.student_id' => 'required|exists:users,id',
            // 'GRADUATE' is a sentinel (not a real class id) used by the "direct"
            // promotion type to mark students as graduating rather than moving
            // to another class - validated against school_classes below instead.
            'students.*.next_class_id' => 'nullable|string',
            // Set when the user manually promoted a student past a full class.
            'students.*.override' => 'nullable|boolean',
        ]);

        // A class can only receive promoted students once everyone already in it has been promoted for this session
        // (the students in this very batch are being dealt with now, so they don't count).
        $destinationIds = collect($request->students)->pluck('next_class_id')
            ->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->unique()->values()->all();
        if ($destinationIds) {
            $guard = app(\App\Services\PromotionGuard::class);
            $blocked = $guard->pendingByClass((int) $request->session_id, $destinationIds, collect($request->students)->pluck('student_id')->map(fn ($i) => (int) $i)->all());
            if ($blocked) {
                return redirect()->back()->withInput()->with('error', 'Promotion stopped. These classes still have students who have not been promoted, so they cannot receive new students yet: '
                    . $guard->describe($blocked) . '. Promote those classes first (start from the top class and work down), or include them in this promotion.');
            }
        }

        DB::beginTransaction();
        try {
            $config = json_decode($request->promotion_config, true);
            $currentClassIds = json_decode($request->current_class_ids, true);

            $promotionBatchId = 'PROMO_' . date('Y') . '_' . str_pad(
                DB::table('promotions')->whereYear('created_at', date('Y'))->count() + 1,
                4,
                '0',
                STR_PAD_LEFT
            );

            $sourceClasses = SchoolClass::whereIn('id', $currentClassIds)->pluck('name')->toArray();
            $sourceClassNames = implode(', ', $sourceClasses);

            $promotionId = DB::table('promotions')->insertGetId([
                'promotion_batch_id' => $promotionBatchId,
                'session_id' => $request->session_id,
                'term_id' => $request->term_id,
                'section_id' => $request->section_id,
                'source_class_ids' => json_encode($currentClassIds),
                'source_class_names' => $sourceClassNames,
                'promotion_type' => $request->promotion_type,
                'promotion_config' => $request->promotion_config,
                'total_students' => count($request->students),
                'promoted_count' => 0,
                'repeating_count' => 0,
                'destination_classes_count' => count($config['destination_classes'] ?? []),
                'status' => 'pending',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $capacityUsed = [];
            $capacityRecords = [];

            if (isset($config['capacities'])) {
                foreach ($config['capacities'] as $classId => $capacity) {
                    $capacityUsed[$classId] = 0;

                    $initialEnrollment = User::where('user_type', 4)
                        ->where('class_id', $classId)
                        ->where('is_active', 1)
                        ->count();

                    $className = SchoolClass::find($classId)->name ?? 'Unknown';

                    $capacityRecords[$classId] = [
                        'promotion_id' => $promotionId,
                        'class_id' => $classId,
                        'class_name' => $className,
                        'max_capacity' => $capacity['max'],
                        'students_assigned' => 0,
                        'available_slots' => $capacity['max'],
                        'initial_enrollment' => $initialEnrollment,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            $promotedCount = 0;
            $repeatingCount = 0;
            $graduatedCount = 0;
            $promotionRecords = [];

            // Load everything the loop needs up front (one query each) instead of
            // querying per student, and score every student before any class moves.
            $studentIds = collect($request->students)->pluck('student_id')->unique()->all();
            $activeStudents = User::where('user_type', 4)
                ->where('is_active', 1)
                ->whereIn('id', $studentIds)
                ->get()
                ->keyBy('id');

            $classNames = SchoolClass::pluck('name', 'id');

            $scores = app(CumulativeAverageCalculator::class)->forStudents(
                $activeStudents->pluck('class_id', 'id')->all(),
                (int) $request->session_id
            );

            $movesByClass = [];   // destination class id => student ids
            $graduatingIds = [];

            foreach ($request->students as $studentData) {
                $student = $activeStudents->get($studentData['student_id']);

                if (!$student) {
                    continue;
                }

                $originalClassId = $student->class_id;
                $originalClassName = $classNames[$originalClassId] ?? null;

                $cumulativeAverage = $scores[$student->id]['average'];

                $promotionStatus = 'repeating';
                $newClassId = null;
                $newClassName = null;
                $promotionReason = 'No available slots or did not meet criteria';

                if (($studentData['next_class_id'] ?? null) === 'GRADUATE') {
                    // Terminal class (e.g. SSS3): the student leaves the active
                    // roster rather than moving to another class.
                    $graduatingIds[] = $student->id;

                    $promotionStatus = 'graduated';
                    $newClassId = null;
                    $newClassName = 'Graduated';
                    $promotionReason = "Graduated - met minimum average requirement (Avg: {$cumulativeAverage}%)";
                    $graduatedCount++;
                } elseif (!empty($studentData['next_class_id'])) {
                    $nextClassId = $studentData['next_class_id'];

                    $canPromote = true;
                    $isOverride = !empty($studentData['override']);
                    // Manual overrides deliberately bypass the capacity limit.
                    if (!$isOverride && isset($config['capacities'][$nextClassId])) {
                        $maxCapacity = $config['capacities'][$nextClassId]['max'];

                        if (!isset($capacityUsed[$nextClassId])) {
                            $capacityUsed[$nextClassId] = 0;
                        }

                        if ($capacityUsed[$nextClassId] >= $maxCapacity) {
                            $canPromote = false;
                            $promotionReason = 'Class capacity exceeded';
                            Log::warning("Capacity exceeded for class {$nextClassId}, student {$student->id} will repeat");
                        }
                    }

                    if ($canPromote) {
                        $movesByClass[$nextClassId][] = $student->id;

                        $newClassId = $nextClassId;
                        $newClassName = $classNames[$nextClassId] ?? 'Unknown';
                        $promotionStatus = 'promoted';
                        $promotionReason = match ($request->promotion_type) {
                            'performance' => "Met performance criteria (Avg: {$cumulativeAverage}%)",
                            'direct' => "Met minimum average requirement (Avg: {$cumulativeAverage}%)",
                            default => 'Bulk promotion',
                        };

                        if (isset($capacityUsed[$nextClassId])) {
                            // Overrides don't consume the capacity counter, so they
                            // can't push later in-capacity students into "repeating".
                            if (!$isOverride) {
                                $capacityUsed[$nextClassId]++;
                                $capacityRecords[$nextClassId]['available_slots']--;
                            }
                            $capacityRecords[$nextClassId]['students_assigned']++;
                        }

                        if ($isOverride) {
                            $promotionReason = "Promoted by manual override of class capacity (Avg: {$cumulativeAverage}%)";
                        }

                        $promotedCount++;
                    } else {
                        $repeatingCount++;
                    }
                } else {
                    $repeatingCount++;
                }

                $promotionRecords[] = [
                    'promotion_id' => $promotionId,
                    'student_id' => $student->id,
                    'original_class_id' => $originalClassId,
                    'original_class_name' => $originalClassName,
                    'new_class_id' => $newClassId,
                    'new_class_name' => $newClassName,
                    'cumulative_average' => $cumulativeAverage,
                    'term_averages' => json_encode($scores[$student->id]['term_averages']),
                    'promotion_status' => $promotionStatus,
                    'promotion_reason' => $promotionReason,
                    'is_rolled_back' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Apply the moves in bulk: one UPDATE per destination class.
            foreach ($movesByClass as $classId => $ids) {
                User::whereIn('id', $ids)->update(['class_id' => $classId]);
            }
            if (!empty($graduatingIds)) {
                User::whereIn('id', $graduatingIds)->update(['is_active' => 0]);
            }

            foreach (array_chunk($promotionRecords, 200) as $chunk) {
                DB::table('promotion_records')->insert($chunk);
            }

            if (!empty($capacityRecords)) {
                DB::table('promotion_class_capacities')->insert(array_values($capacityRecords));
            }

            DB::table('promotions')->where('id', $promotionId)->update([
                // No dedicated column for graduates - they count as "promoted"
                // (they successfully advanced off the roster); the per-student
                // promotion_records row still distinguishes 'graduated' from
                // 'promoted' for the detail/rollback views.
                'promoted_count' => $promotedCount + $graduatedCount,
                'repeating_count' => $repeatingCount,
                'status' => 'completed',
                'updated_at' => now(),
            ]);

            DB::commit();

            $message = "Successfully completed promotion batch {$promotionBatchId}: " .
                "{$promotedCount} student(s) promoted, " .
                ($graduatedCount > 0 ? "{$graduatedCount} student(s) graduated, " : '') .
                "{$repeatingCount} student(s) repeating current class";

            Log::info("Promotion completed: {$message}");

            return redirect()->route('students.promote')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Promotion error: " . $e->getMessage());
            Log::error($e->getTraceAsString());

            if (isset($promotionId)) {
                DB::table('promotions')->where('id', $promotionId)->update([
                    'status' => 'failed',
                    'notes' => 'Error: ' . $e->getMessage(),
                    'updated_at' => now(),
                ]);
            }

            return redirect()->back()
                ->with('error', 'Error promoting students: ' . $e->getMessage())
                ->withInput();
        }
    }


    /**
     * View promotion history
     */
    public function promotionHistory()
    {
        $promotions = DB::table('promotions as p')
            ->leftJoin('school_sessions as s', 'p.session_id', '=', 's.id')
            ->leftJoin('terms as t', 'p.term_id', '=', 't.id')
            ->leftJoin('sections as sec', 'p.section_id', '=', 'sec.id')
            ->leftJoin('users as u', 'p.processed_by', '=', 'u.id')
            ->leftJoin('users as rb_user', 'p.rolled_back_by', '=', 'rb_user.id')
            ->select(
                'p.id',
                'p.promotion_batch_id',
                'p.session_id',
                DB::raw('COALESCE(s.name, CONCAT("Unknown Session (ID: ", p.session_id, ")")) as session_name'),
                'p.term_id',
                DB::raw('COALESCE(t.name, CONCAT("Unknown Term (ID: ", p.term_id, ")")) as term_name'),
                'p.section_id',
                DB::raw('COALESCE(sec.section_name, CONCAT("Unknown Section (ID: ", p.section_id, ")")) as section_name'),
                'p.source_class_ids',
                'p.source_class_names',
                'p.promotion_type',
                'p.promotion_config',
                'p.total_students',
                'p.promoted_count',
                'p.repeating_count',
                'p.destination_classes_count',
                'p.status',
                'p.processed_by',
                DB::raw('COALESCE(u.name, CONCAT("Unknown User (ID: ", p.processed_by, ")")) as processed_by_name'),
                'p.processed_at',
                'p.rolled_back_by',
                DB::raw('COALESCE(rb_user.name, NULL) as rolled_back_by_name'),
                'p.rolled_back_at',
                'p.rollback_reason',
                'p.notes',
                'p.created_at',
                'p.updated_at',
                DB::raw('CASE WHEN p.total_students > 0 THEN ROUND((p.promoted_count / p.total_students) * 100, 1) ELSE 0 END as promotion_rate')
            )
            ->orderBy('p.processed_at', 'desc')
            ->paginate(20);

        return view('students.promotion_history', compact('promotions'));
    }

    /**
     * View specific promotion details
     */
    public function viewPromotionDetails($promotionId)
    {
        $promotion = DB::table('promotions as p')
            ->join('school_sessions as s', 'p.session_id', '=', 's.id')
            ->join('terms as t', 'p.term_id', '=', 't.id')
            ->join('sections as sec', 'p.section_id', '=', 'sec.id')
            ->join('users as u', 'p.processed_by', '=', 'u.id')
            ->leftJoin('users as rb_user', 'p.rolled_back_by', '=', 'rb_user.id')
            ->where('p.id', $promotionId)
            ->select(
                'p.*',
                's.name as session_name',
                't.name as term_name',
                'sec.section_name',
                'u.name as processed_by_name',
                'rb_user.name as rolled_back_by_name',
                DB::raw('ROUND((p.promoted_count / p.total_students) * 100, 2) as promotion_rate')
            )
            ->first();

        if (!$promotion) {
            abort(404, 'Promotion not found');
        }

        $students = DB::table('promotion_records as pr')
            ->join('promotions as p', 'pr.promotion_id', '=', 'p.id')
            ->join('school_sessions as s', 'p.session_id', '=', 's.id')
            ->join('terms as t', 'p.term_id', '=', 't.id')
            ->join('users as u', 'pr.student_id', '=', 'u.id')
            ->join('users as processor', 'p.processed_by', '=', 'processor.id')
            ->where('pr.promotion_id', $promotionId)
            ->select(
                'pr.*',
                'p.promotion_batch_id',
                'p.session_id',
                's.name as session_name',
                'p.term_id',
                't.name as term_name',
                'u.admission_no',
                'u.name as student_name',
                'u.gender',
                'p.promotion_type',
                'p.status as promotion_batch_status',
                'p.processed_at',
                'p.processed_by',
                'processor.name as processed_by_name'
            )
            ->orderBy('u.name')
            ->get();

        $capacities = DB::table('promotion_class_capacities as pcc')
            ->join('promotions as p', 'pcc.promotion_id', '=', 'p.id')
            ->join('school_sessions as s', 'p.session_id', '=', 's.id')
            ->where('pcc.promotion_id', $promotionId)
            ->select(
                'pcc.*',
                'p.promotion_batch_id',
                'p.session_id',
                's.name as session_name',
                'p.processed_at',
                'p.status as promotion_status',
                DB::raw('ROUND((pcc.students_assigned / pcc.max_capacity) * 100, 2) as utilization_percentage'),
                DB::raw('(pcc.initial_enrollment + pcc.students_assigned) as final_enrollment')
            )
            ->get();

        return view('students.promotion_details', compact('promotion', 'students', 'capacities'));
    }

    /**
     * Rollback a promotion
     */
    public function rollbackPromotion(Request $request, $promotionId)
    {
        $request->validate([
            'rollback_reason' => 'required|string|max:500'
        ]);

        DB::beginTransaction();
        try {
            $promotion = DB::table('promotions')->where('id', $promotionId)->first();

            if (!$promotion) {
                throw new \Exception('Promotion not found');
            }

            if ($promotion->status === 'rolled_back') {
                throw new \Exception('This promotion has already been rolled back');
            }

            $records = DB::table('promotion_records')
                ->where('promotion_id', $promotionId)
                ->where('is_rolled_back', false)
                ->get();

            $rolledBackCount = 0;

            foreach ($records as $record) {
                if ($record->promotion_status === 'promoted' && $record->new_class_id) {
                    User::where('id', $record->student_id)
                        ->update(['class_id' => $record->original_class_id]);

                    DB::table('promotion_records')
                        ->where('id', $record->id)
                        ->update([
                            'is_rolled_back' => true,
                            'rolled_back_at' => now(),
                            'updated_at' => now(),
                        ]);

                    $rolledBackCount++;
                } elseif ($record->promotion_status === 'graduated') {
                    // Graduated students keep their original class_id (it was
                    // never changed) - just bring them back onto the active roster.
                    User::where('id', $record->student_id)
                        ->update(['is_active' => 1]);

                    DB::table('promotion_records')
                        ->where('id', $record->id)
                        ->update([
                            'is_rolled_back' => true,
                            'rolled_back_at' => now(),
                            'updated_at' => now(),
                        ]);

                    $rolledBackCount++;
                }
            }

            DB::table('promotions')->where('id', $promotionId)->update([
                'status' => 'rolled_back',
                'rolled_back_by' => Auth::id(),
                'rolled_back_at' => now(),
                'rollback_reason' => $request->rollback_reason,
                'updated_at' => now(),
            ]);

            DB::commit();

            Log::info("Promotion {$promotion->promotion_batch_id} rolled back by " . Auth::user()->name);

            return redirect()->route('students.promotion.history')
                ->with('success', "Promotion rolled back successfully. {$rolledBackCount} students restored to their original classes.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Rollback error: " . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error rolling back promotion: ' . $e->getMessage());
        }
    }
}
