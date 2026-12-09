<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Session;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\TransferGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Students who have left for another school. This is separate from promotion:
 * a transferred student is taken off the active roster (is_active = 0) so they
 * no longer fill a class place and are skipped by promotion, but their class_id
 * and results are kept, and the transfer can be reverted.
 */
class StudentTransferController extends Controller
{
    private function authorizeAdmin(): void
    {
        if (!in_array(Auth::user()->user_type, [1, 2])) {
            abort(403, 'Unauthorized access.');
        }
    }

    /**
     * Form to transfer students out.
     */
    public function create()
    {
        $this->authorizeAdmin();

        $sections = Section::with(['classes' => fn($q) => $q->orderBy('name')])->get();

        return view('students.transfer', compact('sections'));
    }

    /**
     * The Transferred Students list (currently transferred by default).
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $status = $request->input('status', 'transferred');
        $classes = SchoolClass::orderBy('name')->get(['id', 'name']);

        $transfers = DB::table('student_transfers as t')
            ->join('users as u', 'u.id', '=', 't.student_id')
            ->leftJoin('users as p', 'p.id', '=', 't.processed_by')
            ->when(in_array($status, ['transferred', 'reverted']), fn($q) => $q->where('t.status', $status))
            ->when($request->filled('class_id'), fn($q) => $q->where('t.class_id', $request->class_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn($w) => $w->where('u.name', 'like', $term)
                    ->orWhere('u.admission_no', 'like', $term)
                    ->orWhere('t.destination_school', 'like', $term));
            })
            ->orderByDesc('t.id')
            ->select([
                't.*',
                'u.name as student_name',
                'u.admission_no',
                'p.name as processed_by_name',
            ])
            ->paginate(20)
            ->withQueryString();

        return view('students.transferred', compact('transfers', 'classes', 'status'));
    }

    /**
     * Active students of a class, for the transfer picker.
     */
    public function classStudents(SchoolClass $class)
    {
        $this->authorizeAdmin();

        $students = User::where('user_type', 4)
            ->where('class_id', $class->id)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'admission_no']);

        return response()->json(['students' => $students]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'required|integer|exists:users,id',
            'transfer_date' => 'required|date',
            'destination_school' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:1000',
        ], [
            'student_ids.required' => 'Select at least one student to transfer.',
            'student_ids.min' => 'Select at least one student to transfer.',
        ]);

        $session = Session::where('is_current', 1)->first();
        $term = Term::where('is_current', 1)->first();

        DB::beginTransaction();
        try {
            $count = 0;

            foreach (array_unique($data['student_ids']) as $studentId) {
                $student = User::where('user_type', 4)
                    ->where('id', $studentId)
                    ->where('is_active', 1)
                    ->lockForUpdate()
                    ->first();

                if (!$student) {
                    continue;
                }

                DB::table('student_transfers')->insert([
                    'student_id' => $student->id,
                    'class_id' => $student->class_id,
                    'class_name' => SchoolClass::where('id', $student->class_id)->value('name'),
                    'session_id' => $session?->id,
                    'term_id' => $term?->id,
                    'transfer_date' => $data['transfer_date'],
                    'destination_school' => $data['destination_school'] ?? null,
                    'reason' => $data['reason'] ?? null,
                    'status' => 'transferred',
                    'processed_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $student->is_active = 0;
                $student->save();
                $count++;
            }

            if ($count === 0) {
                throw new \Exception('None of the selected students are active, so nothing was transferred.');
            }

            DB::commit();
            TransferGuard::forget();

            Log::info("{$count} student(s) transferred out by " . Auth::user()->name);

            return redirect()->route('students.transfers.index')
                ->with('success', "{$count} student(s) marked as transferred. They no longer occupy a place in their class.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student transfer error: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', $e->getMessage());        }
    }

    /**
     * Undo a transfer: the student returns to the class they left.
     */
    public function revert(Request $request, $id)
    {
        $this->authorizeAdmin();

        $request->validate(['revert_reason' => 'nullable|string|max:255']);

        DB::beginTransaction();
        try {
            $transfer = DB::table('student_transfers')->where('id', $id)->lockForUpdate()->first();

            if (!$transfer) {
                throw new \Exception('Transfer record not found.');
            }
            if ($transfer->status === 'reverted') {
                throw new \Exception('This transfer has already been reverted.');
            }

            User::where('id', $transfer->student_id)->update([
                'is_active' => 1,
                'login_attempts' => 3,
            ]);

            DB::table('student_transfers')->where('id', $id)->update([
                'status' => 'reverted',
                'reverted_by' => Auth::id(),
                'reverted_at' => now(),
                'revert_reason' => $request->revert_reason,
                'updated_at' => now(),
            ]);

            DB::commit();
            TransferGuard::forget();

            return redirect()->route('students.transfers.index')
                ->with('success', 'Transfer reverted. The student is active again in their class.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
