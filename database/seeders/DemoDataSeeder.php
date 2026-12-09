<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\SchoolSetting;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data so a fresh install has something to look at: sections, classes,
 * subjects, a session and terms, staff, parents, students, attendance,
 * announcements and calendar events. Run it on its own:
 *
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Every demo account uses the password in PASSWORD below.
 */
class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'Password@123';

    private const MALE = ['Chukwuemeka', 'Obinna', 'Tunde', 'Ibrahim', 'Emeka', 'Segun', 'Chidi', 'Musa', 'Kelechi', 'Daniel', 'Samuel', 'David', 'Ifeanyi', 'Yusuf', 'Chinedu', 'Michael', 'Tobi', 'Victor', 'Joseph', 'Peter', 'Uche', 'Femi', 'Ahmed', 'Kingsley'];
    private const FEMALE = ['Adaeze', 'Chiamaka', 'Folake', 'Aisha', 'Ngozi', 'Blessing', 'Funmilayo', 'Zainab', 'Ifunanya', 'Grace', 'Esther', 'Amaka', 'Halima', 'Temitope', 'Chioma', 'Precious', 'Bukola', 'Mary', 'Ruth', 'Kehinde', 'Oluchi', 'Hauwa', 'Favour', 'Sandra'];
    private const SURNAMES = ['Okafor', 'Adeyemi', 'Bello', 'Nwosu', 'Okonkwo', 'Balogun', 'Eze', 'Ogunleye', 'Abubakar', 'Ibe', 'Afolabi', 'Danjuma', 'Obi', 'Lawal', 'Chukwu', 'Adebayo', 'Uzor', 'Musa', 'Onyeka', 'Williams', 'Johnson', 'Akinola', 'Ndukwe', 'Umeh', 'Salako', 'Mohammed', 'Okoro', 'Ajayi'];

    /** section => [classes] */
    private const STRUCTURE = [
        'Nursery' => ['Pre-Nursery', 'Nursery 1', 'Nursery 2'],
        'Primary' => ['Primary 1', 'Primary 2', 'Primary 3', 'Primary 4', 'Primary 5', 'Primary 6'],
        'Junior Secondary' => ['JSS 1', 'JSS 2', 'JSS 3'],
        'Senior Secondary' => ['SS 1', 'SS 2', 'SS 3'],
    ];

    private const SUBJECTS = [
        'Nursery' => ['Numeracy', 'Literacy', 'Rhymes and Songs', 'Social Habits', 'Creative Arts'],
        'Primary' => ['English Language', 'Mathematics', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Christian Religious Studies', 'Cultural and Creative Arts', 'Physical and Health Education', 'Verbal Reasoning'],
        'Junior Secondary' => ['English Language', 'Mathematics', 'Basic Science', 'Basic Technology', 'Social Studies', 'Civic Education', 'Business Studies', 'Computer Studies', 'Christian Religious Studies', 'Cultural and Creative Arts', 'Agricultural Science', 'Music', 'Physical and Health Education'],
        'Senior Secondary' => ['English Language', 'Mathematics', 'Physics', 'Chemistry', 'Biology', 'Economics', 'Government', 'Literature in English', 'Geography', 'Further Mathematics', 'Computer Studies', 'Civic Education', 'Agricultural Science', 'Commerce', 'Financial Accounting'],
    ];

    public function run(): void
    {
        if (User::where('email', 'like', '%@stmarksacademy.test')->where('user_type', 3)->exists()) {
            $this->command?->warn('Demo data already present - nothing done.');

            return;
        }

        $adminId = User::where('user_type', 1)->value('id') ?? 1;
        $now = now();
        $hash = Hash::make(self::PASSWORD);
        mt_srand(2026); // same demo data every run

        DB::transaction(function () use ($adminId, $now, $hash) {
            $this->settings();

            /* ---- structure ---- */
            $sectionIds = $classIds = $courseIds = [];
            foreach (self::STRUCTURE as $section => $classes) {
                $sid = DB::table('sections')->insertGetId(['section_name' => $section, 'created_by' => $adminId, 'created_at' => $now, 'updated_at' => $now]);
                $sectionIds[$section] = $sid;

                foreach (self::SUBJECTS[$section] as $subject) {
                    $courseIds[$section][$subject] = DB::table('courses')->insertGetId(['course_name' => $subject, 'section_id' => $sid, 'added_by' => $adminId, 'created_at' => $now, 'updated_at' => $now]);
                }

                foreach ($classes as $class) {
                    $cid = DB::table('school_classes')->insertGetId(['name' => $class, 'section_id' => $sid, 'added_by' => $adminId, 'created_at' => $now, 'updated_at' => $now]);
                    $classIds[$section][$class] = $cid;

                    foreach ($courseIds[$section] as $courseId) {
                        DB::table('class_course')->insert(['school_class_id' => $cid, 'course_id' => $courseId, 'created_at' => $now, 'updated_at' => $now]);
                    }
                }
            }

            /* ---- session and terms ---- */
            $sessionId = DB::table('school_sessions')->insertGetId(['name' => '2026/2027', 'section_id' => null, 'is_current' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $termIds = [];
            foreach (['First Term' => 1, 'Second Term' => 0, 'Third Term' => 0] as $name => $current) {
                $termIds[$name] = DB::table('terms')->insertGetId(['session_id' => $sessionId, 'name' => $name, 'is_current' => $current, 'created_at' => $now, 'updated_at' => $now]);
            }
            $termId = $termIds['First Term'];

            /* ---- leadership and support staff ---- */
            $this->user('Mrs. Ngozi Okafor', 'principal', 7, 'Female', $hash);
            $this->user('Mr. Tunde Adeyemi', 'vice.principal', 8, 'Male', $hash);
            $this->user('Mrs. Grace Bello', 'counsellor', 10, 'Female', $hash);

            /* ---- teachers, assigned to subjects and classes ---- */
            $teachers = [];
            $names = [
                ['Chinedu Eze', 'Male'], ['Adaeze Nwosu', 'Female'], ['Ibrahim Danjuma', 'Male'], ['Folake Ogunleye', 'Female'],
                ['Emeka Obi', 'Male'], ['Blessing Okonkwo', 'Female'], ['Segun Balogun', 'Male'], ['Aisha Abubakar', 'Female'],
                ['Kelechi Ibe', 'Male'], ['Chiamaka Uzor', 'Female'], ['David Afolabi', 'Male'], ['Esther Lawal', 'Female'],
                ['Victor Chukwu', 'Male'], ['Amaka Ndukwe', 'Female'], ['Yusuf Mohammed', 'Male'], ['Ruth Williams', 'Female'],
            ];
            foreach ($names as $i => [$name, $gender]) {
                $teachers[] = $this->user($name, strtolower(str_replace(' ', '.', $name)), 3, $gender, $hash, [
                    'phone' => '080' . mt_rand(10000000, 99999999),
                    'is_active' => 1,
                ]);
            }

            // Nursery/Primary: one teacher per class (form teacher); Secondary: subject teachers
            $t = 0;
            foreach (['Nursery', 'Primary'] as $section) {
                foreach ($classIds[$section] as $class => $cid) {
                    $teacher = $teachers[$t++ % count($teachers)];
                    DB::table('users')->where('id', $teacher)->update(['is_form_teacher' => 1, 'form_class_id' => $cid]);
                    DB::table('section_user')->updateOrInsert(['user_id' => $teacher, 'section_id' => $sectionIds[$section]], ['created_at' => $now, 'updated_at' => $now]);
                    DB::table('class_user')->insert(['user_id' => $teacher, 'school_class_id' => $cid, 'created_at' => $now, 'updated_at' => $now]);
                    foreach ($courseIds[$section] as $courseId) {
                        DB::table('course_user')->insert(['section_id' => $sectionIds[$section], 'class_id' => $cid, 'course_id' => $courseId, 'user_id' => $teacher, 'created_at' => $now, 'updated_at' => $now]);
                    }
                }
            }
            foreach (['Junior Secondary', 'Senior Secondary'] as $section) {
                $subjectList = array_values($courseIds[$section]);
                foreach ($classIds[$section] as $class => $cid) {
                    foreach ($subjectList as $k => $courseId) {
                        $teacher = $teachers[($k + 8) % count($teachers)];
                        DB::table('section_user')->updateOrInsert(['user_id' => $teacher, 'section_id' => $sectionIds[$section]], ['created_at' => $now, 'updated_at' => $now]);
                        DB::table('course_user')->insert(['section_id' => $sectionIds[$section], 'class_id' => $cid, 'course_id' => $courseId, 'user_id' => $teacher, 'created_at' => $now, 'updated_at' => $now]);
                    }
                }
            }

            /* ---- parents and students ---- */
            $admission = 1;
            $studentRows = [];
            $parentSeq = 0;
            foreach (self::STRUCTURE as $section => $classes) {
                foreach ($classes as $class) {
                    $cid = $classIds[$section][$class];
                    $count = $section === 'Nursery' ? 4 : 5;

                    for ($n = 0; $n < $count; $n++) {
                        $gender = mt_rand(0, 1) ? 'Male' : 'Female';
                        $first = $gender === 'Male' ? self::MALE[array_rand(self::MALE)] : self::FEMALE[array_rand(self::FEMALE)];
                        $surname = self::SURNAMES[array_rand(self::SURNAMES)];
                        $name = strtoupper("$first $surname");
                        $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name)) . '@sms.com';
                        if (User::where('email', $email)->exists()) {
                            $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name)) . $admission . '@sms.com';
                        }

                        // two siblings share a parent every few students
                        $parentId = null;
                        if ($n % 4 !== 3 || !isset($lastParent)) {
                            $parentSeq++;
                            $pg = mt_rand(0, 1) ? 'Male' : 'Female';
                            $pfirst = $pg === 'Male' ? self::MALE[array_rand(self::MALE)] : self::FEMALE[array_rand(self::FEMALE)];
                            $pname = ($pg === 'Male' ? 'Mr. ' : 'Mrs. ') . "$pfirst $surname";
                            $parentId = $this->user($pname, 'parent' . $parentSeq, 5, $pg, $hash, ['phone' => '081' . mt_rand(10000000, 99999999)]);
                            $lastParent = ['id' => $parentId, 'name' => $pname, 'phone' => User::find($parentId)->phone, 'email' => User::find($parentId)->email];
                        }
                        $p = $lastParent;

                        $age = match ($section) {
                            'Nursery' => mt_rand(3, 5),
                            'Primary' => 6 + array_search($class, $classes) + mt_rand(0, 1),
                            'Junior Secondary' => 10 + array_search($class, $classes) + mt_rand(0, 1),
                            default => 13 + array_search($class, $classes) + mt_rand(0, 1),
                        };
                        $dob = Carbon::now()->subYears($age)->subDays(mt_rand(0, 360))->toDateString();

                        $id = DB::table('users')->insertGetId([
                            'name' => $name,
                            'email' => $email,
                            'admission_no' => str_pad($admission++, 4, '0', STR_PAD_LEFT),
                            'dob' => $dob,
                            'gender' => $gender,
                            'password' => Hash::make('12345'),
                            'user_type' => 4,
                            'class_id' => $cid,
                            'section' => $sectionIds[$section],
                            'guardian_name' => $p['name'],
                            'guardian_phone' => $p['phone'],
                            'guardian_email' => $p['email'],
                            'address' => mt_rand(1, 40) . ' ' . ['Unity Road', 'Church Street', 'Market Road', 'Airport Road', 'School Avenue'][mt_rand(0, 4)] . ', Enugu',
                            'is_active' => 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        DB::table('parent_student')->insert(['parent_id' => $p['id'], 'student_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
                        $studentRows[] = ['id' => $id, 'class' => $cid];
                    }
                }
            }

            /* ---- one week of attendance ---- */
            $days = [];
            for ($d = Carbon::today(); count($days) < 5; $d = $d->copy()->subDay()) {
                if ($d->isWeekday()) {
                    $days[] = $d->toDateString();
                }
            }
            foreach ($studentRows as $s) {
                foreach ($days as $date) {
                    $r = mt_rand(1, 100);
                    DB::table('students_attendance')->insert([
                        'student_id' => $s['id'], 'attendance' => $r <= 90 ? 'Present' : ($r <= 96 ? 'Late' : 'Absent'),
                        'date' => $date, 'time' => '08:00:00', 'session_id' => $sessionId, 'session_term' => $termId,
                        'class_id' => $s['class'], 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            $this->announcements($adminId);
            $this->events($adminId);
            $this->gallery();
        });

        $this->command?->info('Demo data created. Staff/parent password: ' . self::PASSWORD . ' - students: 12345');
    }

    private function user(string $name, string $emailLocal, int $type, string $gender, string $hash, array $extra = []): int
    {
        return DB::table('users')->insertGetId($extra + [
            'name' => $name,
            'email' => $emailLocal . '@stmarksacademy.test',
            'gender' => $gender,
            'password' => $hash,
            'user_type' => $type,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function settings(): void
    {
        $school = SchoolSetting::first() ?? new SchoolSetting();
        $school->school_name = "Greenfield Model Academy";
        $school->address = "12 School Avenue, Independence Layout
Enugu, Nigeria";
        $school->save();

        $values = [
            'diocese' => 'Est. 2005',
            'tagline' => 'Academic Excellence, Moral Formation, Service',
            'phone' => '08012345678, 09012345678',
            'hero_image' => 'uploads/site/demo-01-classroom-lesson.jpg',
        ];
        foreach ($values as $k => $v) {
            SiteSetting::put($k, $v);
        }
    }

    /** Demo photos (public/uploads/site). */
    private function gallery(): void
    {
        $photos = [
            ['demo-01-classroom-lesson', 'Classroom lesson'],
            ['demo-02-girls-reading', 'Girls reading together'],
            ['demo-03-secondary-student', 'Secondary school student'],
            ['demo-04-pupil-desk', 'Pupil at her desk'],
            ['demo-05-secondary-class', 'Secondary class in session'],
            ['demo-06-writing', 'Pupils writing'],
            ['demo-07-reading-aloud', 'Reading aloud in class'],
            ['demo-08-exam-hall', 'Students at their desks'],
            ['demo-09-happy-pupils', 'Happy pupils'],
            ['demo-10-assembly', 'Outdoor assembly'],
            ['demo-11-primary-uniform', 'Primary pupils in uniform'],
            ['demo-12-friends', 'Pupils together'],
            ['demo-13-school-building', 'A village school building'],
            ['demo-14-classroom-chairs', 'Children in class'],
        ];
        foreach ($photos as [$file, $caption]) {
            if (is_file(public_path("uploads/site/{$file}.jpg"))) {
                DB::table('site_gallery')->insert(['caption' => $caption, 'album' => 'School life', 'image' => "uploads/site/{$file}.jpg", 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    private function announcements(int $adminId): void
    {
        $items = [
            [true, 1, '<p>Admission in progress</p><p>Admission is in progress into Pre-Nursery, Nursery, Primary, JSS 1 - 3 and SS 1 - 3. Apply online through the Admissions page or call the school office.</p>'],
            [true, 4, '<p>Welcome back to First Term</p><p>We welcome all students and parents to a new term of learning and growth. Please check the school calendar for important dates.</p>'],
            [true, 9, '<p>Inter-house sports: houses announced</p><p>Students have been placed in their houses for this year\'s inter-house sports competition. Practice begins next week.</p>'],
            [false, 2, '<p>Staff meeting on Friday at 2:00 pm in the staff room. All teachers are expected to attend.</p>'],
            [false, 5, '<p>Reminder: continuous assessment scores for the first half of term are due for upload by the end of next week.</p>'],
            [false, 12, '<p>Parents are reminded to update their contact details through the school office.</p>'],
        ];
        foreach ($items as [$public, $daysAgo, $content]) {
            $a = Announcement::create(['content' => $content, 'user_id' => $adminId, 'is_public' => $public]);
            $a->forceFill(['created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo)])->save();
        }
    }

    private function events(int $adminId): void
    {
        $items = [
            ['Entrance assessment for new applicants', '+9 days 09:00', null, true, '#0d1b3e', 'Assessment for children applying to join the school.'],
            ['Parents-Teachers meeting', '+18 days 10:00', null, true, '#28a745', 'Termly meeting to discuss pupils\' progress.'],
            ['Inter-house sports day', '+30 days 08:00', '+30 days 15:00', true, '#dc3545', 'Annual inter-house athletics competition.'],
            ['Mid-term break', '+35 days', '+37 days', true, '#ffc107', 'School closed for mid-term break.'],
            ['First term examinations begin', '+55 days 08:00', null, true, '#17a2b8', 'First term examinations start for all classes.'],
            ['Staff training workshop', '+12 days 13:00', null, false, '#6c757d', 'Internal professional development session.'],
            ['Governing board meeting', '+21 days 11:00', null, false, '#6c757d', 'Quarterly board meeting.'],
        ];
        foreach ($items as [$title, $start, $end, $public, $color, $desc]) {
            $allDay = !str_contains($start, ':');
            Event::create([
                'created_by' => $adminId, 'title' => $title, 'description' => $desc,
                'start_date' => Carbon::parse($start), 'end_date' => $end ? Carbon::parse($end) : null,
                'is_all_day' => $allDay, 'is_public' => $public, 'color' => $color,
            ]);
        }
    }
}
