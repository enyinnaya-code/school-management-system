<?php

namespace App\Support;

use App\Models\User;

/**
 * Portal navigation.
 *
 * The sidebar has one entry per area ("Students", "Attendance", ...). Each
 * entry opens a "hub": a row of tabs at the top of the page (Classes /
 * Sections / Subjects, ...) plus a context button such as "+ Add Student".
 * Every page keeps its own address; this class only decides what to show to
 * whom and which tab is active.
 *
 * Access: 'roles' lists user_type values; 'or' lets form teachers / librarians
 * in as well; 'not' hides an item from librarians.
 */
class PortalMenu
{
    private const LEAD = [1, 2, 7, 8, 11];          // admins, principal, vice principal, headmaster
    private const SCHOOL = [1, 2, 7, 8, 9, 11];     // + dean of studies
    private const STAFF = [1, 2, 3, 7, 8, 9, 10, 11];
    private const LEAD_PLUS = [1, 2, 7, 8, 9, 11];     // can approve and schedule tests
    private const LIBRARY = [1, 2, 3, 4, 7, 8, 9, 10, 11];

    /** Sidebar layout: header => entries (each points at a hub). */
    private const SIDEBAR = [
        '' => [
            ['label' => 'Dashboard', 'icon' => 'monitor', 'dashboard' => true],
        ],
        'PEOPLE' => [
            ['label' => 'Students', 'icon' => 'users', 'hub' => 'students'],
            ['label' => 'Parents', 'icon' => 'user-check', 'hub' => 'parents'],
            ['label' => 'Staff', 'icon' => 'briefcase', 'hub' => 'staff'],
        ],
        'SCHOOL' => [
            ['label' => 'Classes & Subjects', 'icon' => 'layers', 'hub' => 'classes'],
            ['label' => 'Timetable', 'icon' => 'clock', 'hub' => 'timetable'],
            ['label' => 'My Students', 'icon' => 'user', 'hub' => 'my_students'],
            ['label' => 'Attendance', 'icon' => 'check-square', 'hub' => 'attendance'],
            ['label' => 'Exams & Results', 'icon' => 'file-text', 'hub' => 'exams'],
            ['label' => 'CBT', 'icon' => 'monitor', 'hub' => 'cbt'],
            ['label' => 'E-Classroom', 'icon' => 'video', 'hub' => 'eclass'],
            ['label' => 'My Timetable', 'icon' => 'clock', 'hub' => 'student_timetable'],
            ['label' => 'Report Cards', 'icon' => 'award', 'hub' => 'student_results'],
            ['label' => 'My Wards', 'icon' => 'users', 'hub' => 'wards'],
            ['label' => 'Library', 'icon' => 'book', 'hub' => 'library'],
        ],
        'COMMUNICATION' => [
            ['label' => 'Announcements', 'icon' => 'message-circle', 'hub' => 'announcements'],
            ['label' => 'Messages', 'icon' => 'send', 'hub' => 'messages'],
            ['label' => 'Finance', 'icon' => 'credit-card', 'hub' => 'fees_admin'],
            ['label' => 'Finance', 'icon' => 'credit-card', 'hub' => 'fees_family'],
            ['label' => 'Calendar', 'icon' => 'calendar', 'hub' => 'calendar'],
            ['label' => 'Website', 'icon' => 'globe', 'hub' => 'website'],
        ],
        'SETTINGS' => [
            ['label' => 'Settings', 'icon' => 'settings', 'hub' => 'settings'],
        ],
    ];

    private static function hubs(): array
    {
        $studentRoutes = ['students.create', 'students.index', 'students.store', 'students.edit', 'students.update', 'students.destroy', 'students.profile', 'students.performance', 'students.suspend', 'students.activate', 'students.reset_password', 'students.export.pdf', 'students.search', 'students.reactivate_all', 'students.reset_all_passwords', 'student.analytics', 'student.guardian'];

        return [
            'students' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Students', 'route' => 'students.index', 'match' => $studentRoutes, 'action' => ['+ Add Student', 'students.create']],
                ['label' => 'Transfer Student', 'route' => 'students.transfers.create', 'match' => ['students.transfers.create', 'students.transfers.store', 'students.transfers.class_students']],
                ['label' => 'Transferred', 'route' => 'students.transfers.index', 'match' => ['students.transfers.index', 'students.transfers.revert']],
            ]],
            'parents' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Parents', 'route' => 'parents.index', 'match' => ['parent.*', 'parents.index'], 'action' => ['+ Add Parent', 'parent.add']],
            ]],
            'staff' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Teachers & Staff', 'route' => 'teachers.index', 'match' => ['teacher.*', 'teachers.index', 'teachers.edit', 'teachers.update', 'teachers.destroy', 'teachers.reset', 'teachers.toggleActive'], 'action' => ['+ Add Staff', 'teacher.add']],
                ['label' => 'Administrators', 'route' => 'users.index', 'match' => ['user.*', 'users.*'], 'action' => ['+ Add Admin', 'user.add']],
            ]],
            'classes' => ['roles' => self::SCHOOL, 'tabs' => [
                ['label' => 'Classes', 'route' => 'schoolClass.manage', 'match' => ['schoolClass.*'], 'action' => ['+ Add Class', 'schoolClass.add']],
                ['label' => 'Sections', 'route' => 'section.index', 'match' => ['section.*', 'sections.*', 'add_section', 'edit_section'], 'action' => ['+ Add Section', 'section.create']],
                ['label' => 'Subjects', 'route' => 'course.manage', 'match' => ['course.*'], 'action' => ['+ Add Subject', 'course.create']],
            ]],
            'timetable' => ['roles' => self::STAFF, 'tabs' => [
                ['label' => 'Timetables', 'route' => 'timetables.index', 'roles' => self::SCHOOL, 'match' => ['timetables.*'], 'action' => ['+ New Timetable', 'timetables.create']],
                ['label' => 'My Teaching Schedule', 'route' => 'teachers.timetable', 'roles' => [3, 7, 8, 9, 10, 11], 'match' => ['teachers.timetable']],
                ['label' => "All Teachers' Schedules", 'route' => 'admin.teaching-schedules', 'roles' => [1, 2], 'match' => ['admin.teaching-schedules']],
            ]],
            'my_students' => ['roles' => [3, 9, 10], 'tabs' => [
                ['label' => 'My Students', 'route' => 'teachers.my_students', 'match' => ['teachers.my_students']],
            ]],
            'attendance' => ['roles' => self::LEAD, 'or' => 'form_teacher', 'tabs' => [
                ['label' => 'Student Attendance', 'route' => 'attendance.students.index', 'match' => ['attendance.students.*'], 'action' => ['+ Mark Attendance', 'attendance.students.mark']],
                ['label' => 'Location Check', 'route' => 'attendance.geofence', 'roles' => [1, 2], 'match' => ['attendance.geofence', 'attendance.geofence.*']],
                ['label' => 'Staff Attendance', 'route' => 'attendance.teachers.index', 'roles' => self::LEAD, 'match' => ['attendance.teachers.*'], 'action' => ['+ Mark Attendance', 'attendance.teachers.mark']],
            ]],
            'exams' => ['roles' => self::STAFF, 'tabs' => [
                ['label' => 'Exam Questions', 'route' => 'exam_questions.index', 'match' => ['exam_questions.index', 'exam_questions.create', 'exam_questions.edit', 'exam_questions.show', 'exam_questions.print', 'exam_questions.store', 'exam_questions.update', 'exam_questions.destroy', 'exam_questions.duplicate', 'ajax.sessions', 'ajax.terms', 'ajax.classes', 'ajax.subjects'], 'action' => ['+ Create Exam', 'exam_questions.create']],
                ['label' => 'Upload Results', 'route' => 'results.upload', 'match' => ['results.upload', 'results.uploadResult', 'results.saveResult', 'results.index', 'results.selectClass', 'results.selectClass.get', 'results.getTermsBySession', 'results.remarks.*', 'results.savePrimaryStudent', 'student.result.upload', 'student.results.*', 'student.result_sheet.save']],
                ['label' => 'Print Results', 'route' => 'results.print', 'roles' => self::LEAD, 'or' => 'form_teacher', 'match' => ['results.print', 'results.selectClassForPrint', 'results.printStudent', 'results.printStudentSheet', 'results.masterList', 'results.exportMasterList', 'results.class.*', 'results.cumulative', 'results.levelCumulative', 'results.transcript']],
                ['label' => 'Promote Students', 'route' => 'students.promote', 'roles' => self::LEAD, 'or' => 'form_teacher', 'match' => ['students.promote', 'students.promote.*']],
                ['label' => 'Promotion History', 'route' => 'students.promotion.history', 'roles' => self::LEAD, 'or' => 'form_teacher', 'match' => ['students.promotion.*']],
            ]],
            'cbt' => ['roles' => self::LIBRARY, 'tabs' => [
                ['label' => 'CBT Dashboard', 'route' => 'cbt.dashboard', 'roles' => self::LEAD_PLUS, 'match' => ['cbt.dashboard']],
                ['label' => 'My Tests', 'route' => 'tests.index', 'roles' => self::STAFF, 'match' => ['tests.create', 'tests.store', 'tests.index', 'tests.edit', 'tests.update', 'tests.destroy', 'tests.show', 'tests.classes-by-section', 'tests.setQuestions', 'tests.submitForApproval'], 'action' => ['+ Create Test', 'tests.create']],
                ['label' => 'Question Bank', 'route' => 'questions.index', 'roles' => self::STAFF, 'match' => ['questions.*']],
                ['label' => 'Approve Tests', 'route' => 'tests.view', 'roles' => self::LEAD_PLUS, 'match' => ['tests.view', 'tests.approve', 'tests.check', 'tests.delete', 'tests.comment']],
                ['label' => 'Schedule Tests', 'route' => 'tests.schedule', 'roles' => self::LEAD_PLUS, 'match' => ['tests.schedule', 'tests.saveSchedule', 'tests.cancelSchedule']],
                ['label' => 'Take a Test', 'route' => 'tests.start', 'roles' => [1, 2, 4], 'match' => ['tests.start', 'tests.take', 'tests.submit', 'tests.saveAnswer', 'tests.forceStop', 'tests.checkSubmitted']],
                ['label' => 'Available Tests', 'route' => 'tests.available', 'roles' => [1, 2, 4], 'match' => ['tests.available', 'tests.submit', 'tests.saveAnswer', 'tests.student', 'tests.forceStop', 'tests.checkSubmitted']],
                ['label' => 'Previous Tests', 'route' => 'tests.past', 'roles' => [1, 2, 4], 'match' => ['tests.past', 'tests.viewPast']],
            ]],
            'eclass' => ['roles' => self::LIBRARY, 'tabs' => [
                ['label' => 'Live Classes', 'route' => 'eclass.index', 'match' => ['eclass.index', 'eclass.join', 'eclass.end']],
                ['label' => 'Schedule a Class', 'route' => 'eclass.create', 'roles' => [1, 2, 3], 'match' => ['eclass.create', 'eclass.store']],
                ['label' => 'Settings', 'route' => 'eclass.settings', 'roles' => [1], 'match' => ['eclass.settings', 'eclass.settings.*']],
            ]],
            'library' => ['roles' => self::LIBRARY, 'tabs' => [
                ['label' => 'Books', 'route' => 'physical_library.manage_books', 'roles' => [1, 2], 'or' => 'librarian', 'match' => ['physical_library.add_book', 'physical_library.edit_book', 'physical_library.manage_books', 'physical_library.members'], 'action' => ['+ Add Book', 'physical_library.add_book']],
                ['label' => 'Borrowing & Returns', 'route' => 'physical_library.borrowing_returns', 'roles' => [1, 2], 'or' => 'librarian', 'match' => ['physical_library.borrowing_returns', 'physical_library.borrow']],
                ['label' => 'Borrow a Book', 'route' => 'physical_library.request_borrow', 'match' => ['physical_library.request_borrow']],
                ['label' => 'My Borrowed Books', 'route' => 'physical_library.my_borrows', 'roles' => [3, 4, 7, 8, 10, 11], 'not' => 'librarian', 'match' => ['physical_library.my_borrows']],
                ['label' => 'Librarians', 'route' => 'physical_library.assign_librarian', 'roles' => [1, 2], 'match' => ['physical_library.assign_librarian']],
                ['label' => 'e-Library', 'route' => 'e_library.view_resources', 'match' => ['e_library.view_resources', 'e_library.view_resource']],
                ['label' => 'Manage e-Library', 'route' => 'e_library.manage_resources', 'roles' => [1, 2, 9], 'or' => 'librarian', 'match' => ['e_library.add_resource', 'e_library.edit_resource', 'e_library.manage_resources', 'e_library.members'], 'action' => ['+ Add Resource', 'e_library.add_resource']],
            ]],
            'student_timetable' => ['roles' => [4], 'tabs' => [
                ['label' => 'My Timetable', 'route' => 'students.timetable', 'match' => ['students.timetable']],
            ]],
            'student_results' => ['roles' => [4], 'tabs' => [
                ['label' => 'Report Cards', 'route' => 'students.reportcards.index', 'match' => ['students.reportcards.*']],
                ['label' => 'My Issued PINs', 'route' => 'students.issuedpins', 'match' => ['students.issuedpins']],
            ]],
            'wards' => ['roles' => [5], 'tabs' => [
                ['label' => 'My Wards', 'route' => 'wards.index', 'match' => ['wards.index']],
                ['label' => 'Report Cards', 'route' => 'parents.wards.reportcards', 'match' => ['parents.wards.reportcards', 'parents.wards.reportcards.*']],
                ['label' => 'Wards PINs', 'route' => 'parents.wards.pins', 'match' => ['parents.wards.pins']],
            ]],
            'announcements' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Announcements', 'route' => 'announcements.index', 'match' => ['announcements.*'], 'action' => ['+ Send Announcement', 'announcements.create']],
            ]],
            'fees_admin' => ['roles' => [1, 2, 6, 7, 8, 11], 'tabs' => [
                ['label' => 'Overview', 'route' => 'fees.admin.overview', 'match' => ['fees.admin.overview']],
                ['label' => 'Fee Structure', 'route' => 'fees.admin.structure', 'match' => ['fees.admin.structure', 'fees.admin.structure.*']],
                ['label' => 'Invoices', 'route' => 'fees.admin.invoices', 'match' => ['fees.admin.invoices', 'fees.admin.invoices.*', 'fees.invoice']],
                ['label' => 'Payments', 'route' => 'fees.admin.payments', 'match' => ['fees.admin.payments', 'fees.admin.payments.*', 'fees.receipt', 'fees.proof']],
                ['label' => 'Settings', 'route' => 'fees.admin.settings', 'roles' => [1, 2, 6], 'match' => ['fees.admin.settings', 'fees.admin.settings.*']],
            ]],
            'fees_family' => ['roles' => [4, 5], 'tabs' => [
                ['label' => 'Pay School Fees', 'route' => 'fees.pay', 'match' => ['fees.pay', 'fees.invoice', 'fees.paystack', 'fees.transfer', 'fees.paystack.callback']],
                ['label' => 'Payment History', 'route' => 'fees.history', 'match' => ['fees.history', 'fees.receipt', 'fees.proof']],
            ]],
            'messages' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Sent Messages', 'route' => 'messages.index', 'match' => ['messages.index', 'messages.show', 'messages.process', 'messages.retry'], 'action' => ['+ Send a Message', 'messages.compose']],
                ['label' => 'Send a Message', 'route' => 'messages.compose', 'match' => ['messages.compose', 'messages.store', 'messages.preview']],
                ['label' => 'Email & SMS Settings', 'route' => 'messages.settings', 'roles' => [1, 2], 'match' => ['messages.settings', 'messages.settings.*']],
            ]],
            'calendar' => ['tabs' => [
                ['label' => 'School Calendar', 'route' => 'events.calendar', 'match' => ['events.calendar']],
            ]],
            'website' => ['roles' => self::LEAD, 'tabs' => [
                ['label' => 'Admission Applications', 'route' => 'admin.site.applications', 'match' => ['admin.site.applications', 'admin.site.applications.*'], 'action' => ['View website', 'site.home', true]],
                ['label' => 'Messages', 'route' => 'admin.site.messages', 'match' => ['admin.site.messages', 'admin.site.messages.*'], 'action' => ['View website', 'site.home', true]],
                ['label' => 'Gallery', 'route' => 'admin.site.gallery', 'match' => ['admin.site.gallery', 'admin.site.gallery.*'], 'action' => ['View website', 'site.home', true]],
            ]],
            'settings' => ['roles' => self::SCHOOL, 'tabs' => [
                ['label' => 'School', 'route' => 'settings.school', 'match' => ['settings.school', 'settings.school.update']],
                ['label' => 'Report Signatures', 'route' => 'settings.signatures', 'roles' => [1, 2], 'match' => ['settings.signatures', 'settings.signatures.*']],
                ['label' => 'Academic Sessions', 'route' => 'sessions.index', 'match' => ['sessions.*'], 'action' => ['+ Set Current Session', 'sessions.create']],
                ['label' => 'Result Sheets', 'route' => 'result_sheets.index', 'match' => ['result_sheets.*', 'results.settings.primaryResultClass', 'results.settings.savePrimaryResultClass', 'results.settings.customSubjectNo', 'results.settings.saveCustomSubjectNo', 'results.settings.getClassesBySection'], 'action' => ['+ Custom Result Sheet', 'result_sheets.create']],
                ['label' => 'Result Access', 'route' => 'results.settings.index', 'roles' => [1, 2], 'match' => ['results.settings.index', 'results.settings.bulkBlock', 'results.settings.bulkUnblock', 'results.settings.saveTermSettings', 'results.settings.toggleBlock']],
                ['label' => 'PINs', 'route' => 'pins.index', 'roles' => [1, 2, 9], 'match' => ['pins.*'], 'action' => ['+ Issue PINs', 'pins.issue']],
                ['label' => 'Activity Log', 'route' => 'activity.log', 'roles' => [1, 2], 'match' => ['activity.log*']],
            ]],
        ];
    }

    private static function flag(string $flag, User $u): bool
    {
        return match ($flag) {
            'form_teacher' => $u->user_type == 3 && (bool) $u->is_form_teacher,
            'librarian' => $u->user_type == 3 && $u->is_librarian == 1,
            default => false,
        };
    }

    private static function inRoles(array $roles, User $u): bool
    {
        return in_array((int) $u->user_type, $roles, true);
    }

    /** Hub-level access. */
    private static function allowed(array $def, User $u): bool
    {
        if (!isset($def['roles'])) {
            return true;
        }

        return self::inRoles($def['roles'], $u) || (isset($def['or']) && self::flag($def['or'], $u));
    }

    /** Hubs the user may open, with their visible tabs. */
    private static function visibleHubs(User $u): array
    {
        $out = [];
        foreach (self::hubs() as $id => $hub) {
            if (!self::allowed($hub, $u)) {
                continue;
            }
            $tabs = array_values(array_filter($hub['tabs'], function ($tab) use ($u) {
                if (isset($tab['not']) && self::flag($tab['not'], $u)) {
                    return false;
                }
                if (!isset($tab['roles'])) {
                    return true; // inherits the hub's access
                }

                return self::inRoles($tab['roles'], $u) || (isset($tab['or']) && self::flag($tab['or'], $u));
            }));
            if ($tabs) {
                $out[$id] = ['tabs' => $tabs];
            }
        }

        return $out;
    }

    private static function tabActive(array $tab): bool
    {
        return $tab['match'] && request()->routeIs(...$tab['match']);
    }

    /** Sidebar sections for the signed-in user. */
    public static function sidebar(User $u): array
    {
        $hubs = self::visibleHubs($u);
        $sections = [];

        foreach (self::SIDEBAR as $header => $entries) {
            $items = [];
            foreach ($entries as $e) {
                if (!empty($e['dashboard'])) {
                    $items[] = $e + [
                        'url' => route('dynamic.dashboard'),
                        'active' => request()->routeIs('dynamic.dashboard', 'dashboard', 'admins.dashboard', 'teachers.dashboard', 'students.dashboard', 'parents.dashboard'),
                    ];
                    continue;
                }
                $hub = $hubs[$e['hub']] ?? null;
                if (!$hub) {
                    continue;
                }
                $active = collect($hub['tabs'])->contains(fn ($t) => self::tabActive($t));
                $items[] = $e + ['url' => route($hub['tabs'][0]['route']), 'active' => $active];
            }
            if ($items) {
                $sections[$header] = $items;
            }
        }

        return $sections;
    }

    /** The hub (tabs + action button) for the page being viewed, or null. */
    public static function activeHub(User $u): ?array
    {
        foreach (self::visibleHubs($u) as $hub) {
            foreach ($hub['tabs'] as $i => $tab) {
                if (!self::tabActive($tab)) {
                    continue;
                }
                $tabs = array_map(fn ($t) => ['label' => $t['label'], 'url' => route($t['route']), 'active' => $t === $tab], $hub['tabs']);
                $action = null;
                if (!empty($tab['action'])) {
                    [$label, $route] = $tab['action'];
                    $action = ['label' => $label, 'url' => route($route), 'new_tab' => $tab['action'][2] ?? false];
                }

                return ['tabs' => $tabs, 'action' => $action, 'show' => count($tabs) > 1 || $action !== null];
            }
        }

        return null;
    }

    /** Flat list of every page the user can jump to (for the sidebar search box). */
    public static function searchIndex(User $u): array
    {
        $hubs = self::visibleHubs($u);
        $out = [];
        foreach (self::SIDEBAR as $entries) {
            foreach ($entries as $e) {
                if (!empty($e['dashboard'])) {
                    $out[] = ['label' => 'Dashboard', 'url' => route('dynamic.dashboard')];
                    continue;
                }
                foreach (($hubs[$e['hub']]['tabs'] ?? []) as $tab) {
                    $out[] = ['label' => $e['label'] === $tab['label'] ? $tab['label'] : $e['label'] . ' - ' . $tab['label'], 'url' => route($tab['route'])];
                    if (!empty($tab['action']) && empty($tab['action'][2])) {
                        $out[] = ['label' => ltrim($tab['action'][0], '+ '), 'url' => route($tab['action'][1])];
                    }
                }
            }
        }

        return $out;
    }
}
