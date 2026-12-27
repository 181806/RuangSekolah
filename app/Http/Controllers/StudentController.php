<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request, RuangSekolahStore $store)
    {
        $store->runEscalation(false);
        $data = $store->read();
        $sessionUser = $request->session()->get('rs_user');
        $student = $store->findUserById($sessionUser['id']) ?? $sessionUser;
        $activeTab = $request->query('tab', 'today');
        if (!in_array($activeTab, ['today', 'tasks', 'feedback'], true)) {
            $activeTab = 'today';
        }

        $usersById = [];
        foreach ($data['users'] as $u) {
            $usersById[$u['id']] = $u;
        }
        $shortTeacher = function (?string $fullName): string {
            if (!$fullName) return 'Guru';
            $clean = trim(preg_replace('/,.*/', '', $fullName));
            $parts = preg_split('/\s+/', $clean);
            $first = $parts[0] ?? 'Guru';
            $female = ['Sari', 'Rina', 'Ratna', 'Dewi', 'Nadia', 'Alya', 'Citra', 'Maya', 'Intan', 'Putri', 'Siti', 'Ani', 'Winda', 'Hana'];
            $prefix = in_array($first, $female, true) ? 'Bu' : 'Pak';
            return "{$prefix} {$first}";
        };
        $subjectHex = [
            'Dasar Desain Grafis' => '#1769AA',
            'Matematika' => '#4F46E5',
            'Bahasa Indonesia' => '#059669',
            'Bahasa Inggris' => '#D97706',
            'Informatika' => '#0284C7',
        ];

        $classes = array_map(function ($c) use ($usersById, $shortTeacher) {
            $tName = $usersById[$c['teacher_id']]['name'] ?? 'Guru';
            return array_merge($c, [
                'teacher_name' => $tName,
                'teacher_short' => $shortTeacher($tName),
            ]);
        }, $store->getStudentClasses($data, $student['id']));
        $classIds = array_column($classes, 'id');
        $classesById = [];
        foreach ($data['classes'] as $c) {
            $tName = $usersById[$c['teacher_id']]['name'] ?? 'Guru';
            $classesById[$c['id']] = array_merge($c, [
                'teacher_name' => $tName,
                'teacher_short' => $shortTeacher($tName),
            ]);
        }

        $grades = $this->sortDesc(array_map(function ($g) use ($classesById) {
            $cls = $classesById[$g['class_id'] ?? ''] ?? null;
            return array_merge($g, [
                'class_name' => $cls['name'] ?? ($g['class_name'] ?? '-'),
                'subject' => $cls['subject'] ?? ($g['subject'] ?? 'Umum'),
                'teacher_name' => $cls['teacher_name'] ?? 'Guru',
            ]);
        }, $store->getStudentGrades($data, $student['id'])), fn ($g) => $g['graded_at'] ?? '');
        $risk = $store->evaluateStudentRisk($data, $student['id']);

        $submissionsByAsg = [];
        foreach ($data['submissions'] ?? [] as $sub) {
            if ($sub['student_id'] === $student['id']) {
                $submissionsByAsg[$sub['assignment_id']] = $sub;
            }
        }
        $gradesByAsg = [];
        foreach ($grades as $g) {
            $gradesByAsg[$g['assignment_id']] = $g;
        }

        $assignments = array_map(function ($a) use ($classesById, $submissionsByAsg, $gradesByAsg) {
            $sub = $submissionsByAsg[$a['id']] ?? null;
            return array_merge($a, [
                'class_name' => $classesById[$a['class_id']]['name'] ?? '-',
                'subject' => $classesById[$a['class_id']]['subject'] ?? '-',
                'teacher_name' => $classesById[$a['class_id']]['teacher_name'] ?? 'Guru',
                'teacher_short' => $classesById[$a['class_id']]['teacher_short'] ?? 'Guru',
                'progress_status' => $sub['status'] ?? 'Belum Mulai',
                'submission' => $sub,
                'grade' => $gradesByAsg[$a['id']] ?? null,
            ]);
        }, array_filter($data['assignments'], fn ($a) => in_array($a['class_id'], $classIds, true)));
        $assignments = $this->sortAsc($assignments, fn ($a) => $a['due_date'] ?? '');

        $attendance = $this->sortDesc(array_map(function ($att) use ($classesById) {
            return array_merge($att, [
                'class_name' => $classesById[$att['class_id']]['name'] ?? '-',
                'subject' => $classesById[$att['class_id']]['subject'] ?? 'Umum',
            ]);
        }, array_filter($data['attendance'], fn ($a) => $a['student_id'] === $student['id'])), fn ($a) => ($a['date'] ?? '').' '.($a['time'] ?? '00:00'));

        $todayStr = Carbon::now()->format('Y-m-d');
        $todayRecords = array_values(array_filter($attendance, fn ($a) => ($a['date'] ?? '') === $todayStr));
        $checkedInTodayClassIds = array_column($todayRecords, 'class_id');
        $todayAttendance = $todayRecords[0] ?? null;
        $pendingCheckInClasses = array_values(array_filter(
            $classes,
            fn ($c) => !in_array($c['id'], $checkedInTodayClassIds, true)
        ));

        $reflections = $this->sortDesc(array_map(function ($r) use ($classesById) {
            return array_merge($r, [
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                'subject' => $classesById[$r['class_id']]['subject'] ?? 'Umum',
                'teacher_name' => $classesById[$r['class_id']]['teacher_name'] ?? 'Guru',
                'time_human' => Carbon::parse($r['created_at'])->locale('id')->diffForHumans(),
            ]);
        }, array_filter($data['reflections'], fn ($r) => $r['student_id'] === $student['id'])), fn ($r) => $r['created_at'] ?? '');

        // Teacher-Verified (approved / adjusted) or Auto-Escalated Reports forwarded to Student Hub
        $visibleStatuses = ['approved', 'adjusted', 'escalated'];
        $reports = $this->sortDesc(array_map(function ($r) use ($classesById) {
            return array_merge($r, [
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                'subject' => $classesById[$r['class_id']]['subject'] ?? 'Umum',
                'teacher_name' => $classesById[$r['class_id']]['teacher_name'] ?? 'Guru',
                'time_human' => Carbon::parse($r['verified_at'] ?? $r['escalated_at'] ?? $r['created_at'])->locale('id')->diffForHumans(),
            ]);
        }, array_filter(
            $data['reports'],
            fn ($r) => $r['student_id'] === $student['id'] && in_array($r['status'], $visibleStatuses, true)
        )), fn ($r) => $r['verified_at'] ?? $r['escalated_at'] ?? $r['created_at'] ?? '');

        $smartSchedule = $store->buildSmartSchedule($data, $student['id']);
        $attSeries = $store->buildAttendanceSeries($data, $student['id']);

        $chartGrades = $this->sortAsc($grades, fn ($g) => $g['graded_at'] ?? '');
        $gradeChart = [
            'labels' => array_map(fn ($g) => Str::limit($g['assignment_title'], 18), $chartGrades),
            'scores' => array_map(fn ($g) => (int) $g['score'], $chartGrades),
            'kkm' => (int) ($data['school']['kkm_default'] ?? 75),
        ];

        $school = $data['school'] ?? ['name' => 'SMK 1', 'kkm_default' => 75];
        $kkm = (int) ($school['kkm_default'] ?? 75);

        // Kartu 5 Mata Pelajaran Saya & grafik perbandingan per mapel
        $subjectCards = [];
        $subjLabels = [];
        $subjScores = [];
        $subjColors = [];
        foreach ($classes as $cls) {
            $subj = $cls['subject'] ?? 'Umum';
            $clsGrades = array_values(array_filter($grades, fn ($g) => ($g['class_id'] ?? '') === $cls['id']));
            $avg = count($clsGrades) > 0 ? round(array_sum(array_column($clsGrades, 'score')) / count($clsGrades), 1) : null;
            $pendingCount = count(array_filter($assignments, fn ($a) => $a['class_id'] === $cls['id'] && $a['progress_status'] !== 'Selesai'));
            $status = 'netral';
            if ($avg !== null) {
                $status = $avg >= $kkm ? 'aman' : ($avg >= ($kkm - 5) ? 'pantau' : 'risiko');
            }
            $subjectCards[] = [
                'class_id' => $cls['id'],
                'class_name' => $cls['name'],
                'subject' => $subj,
                'teacher_name' => $cls['teacher_name'],
                'teacher_short' => $cls['teacher_short'],
                'avg_score' => $avg,
                'pending_tasks' => $pendingCount,
                'status' => $status,
            ];
            $subjLabels[] = $subj === 'Dasar Desain Grafis' ? 'Desain Grafis' : $subj;
            $subjScores[] = $avg ?? 0;
            $subjColors[] = $subjectHex[$subj] ?? '#1769AA';
        }
        $subjectChart = [
            'labels' => $subjLabels,
            'scores' => $subjScores,
            'colors' => $subjColors,
            'kkm' => $kkm,
        ];

        $completedTasks = count(array_filter($assignments, fn ($a) => $a['progress_status'] === 'Selesai'));
        $totalTasks = count($assignments);
        $taskPercent = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $activities = $smartSchedule['activities'] ?? [];
        $actDone = count(array_filter($activities, fn ($act) => !empty($act['completed'])));
        $actTotal = count($activities);
        $activityStats = [
            'completed' => $actDone,
            'total' => $actTotal,
            'percent' => $actTotal > 0 ? (int) round(($actDone / $actTotal) * 100) : 0,
        ];

        // Rekomendasi belajar prioritas berbasis peringkat SAW tertinggi
        $recommendedTask = null;
        if (!empty($smartSchedule['priority'][0])) {
            $p0 = $smartSchedule['priority'][0];
            $recommendedTask = [
                'title' => $p0['title'],
                'reason' => ($p0['saw_label'] ?? '') . ' · ' . ($p0['reason'] ?? ''),
                'slot' => $p0['slot'] ?? '18.30 - 19.15',
                'subject' => $p0['subject'] ?? ($classes[0]['subject'] ?? 'Umum'),
                'priority' => $p0['priority'] ?? 'Tinggi',
                'saw_score' => $p0['saw_score'] ?? null,
                'saw_label' => $p0['saw_label'] ?? null,
            ];
        } elseif (!empty($reports[0])) {
            $recommendedTask = [
                'title' => $reports[0]['title'],
                'reason' => $reports[0]['action_steps'] ?? $reports[0]['message'] ?? '',
                'slot' => '16.00 - 16.30',
                'subject' => $reports[0]['subject'] ?? 'Umum',
                'priority' => $reports[0]['risk_level'] ?? 'Sedang',
            ];
        }

        // Statistik non-risiko siswa; risk_level HANYA dari laporan visible (approved/adjusted/escalated)
        $avgScoreNonRisk = count($grades) > 0
            ? round(array_sum(array_column($grades, 'score')) / count($grades), 1)
            : 0;
        $attPresentCount = count(array_filter($attendance, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
        $attRateNonRisk = count($attendance) > 0 ? round(($attPresentCount / count($attendance)) * 100, 1) : 0;
        $visibleRiskLevel = $reports[0]['risk_level'] ?? null;
        $studentVisibleRisk = [
            'avg_score' => $avgScoreNonRisk,
            'attendance_rate' => $attRateNonRisk,
            'risk_level' => $visibleRiskLevel,
        ];

        $todayLabel = Carbon::now()->locale('id')->translatedFormat('d F Y');
        $primaryClass = $classes[0] ?? null;
        $studentSubtitle = $primaryClass
            ? $primaryClass['name'] . ' · ' . count($classes) . ' Mata Pelajaran'
            : 'Belum tergabung di kelas';

        return view('student.dashboard', [
            'school' => $school,
            'todayLabel' => $todayLabel,
            'studentSubtitle' => $studentSubtitle,
            'student' => $student,
            'activeTab' => $activeTab,
            'classes' => $classes,
            'subjectCards' => $subjectCards,
            'subjectChart' => $subjectChart,
            'assignments' => $assignments,
            'grades' => $grades,
            'attendance' => $attendance,
            'todayAttendance' => $todayAttendance,
            'checkedInTodayClassIds' => $checkedInTodayClassIds,
            'pendingCheckInClasses' => $pendingCheckInClasses,
            'reflections' => $reflections,
            'reports' => $reports,
            'priorityTasks' => $smartSchedule['priority'],
            'activities' => $activities,
            'activityStats' => $activityStats,
            'recommendedTask' => $recommendedTask,
            'risk' => $studentVisibleRisk,
            'metrics' => [
                'total_classes' => count($classes),
                'avg_score' => $avgScoreNonRisk,
                'attendance_rate' => $attRateNonRisk,
                'completed_tasks' => $completedTasks,
                'total_tasks' => $totalTasks,
                'task_percent' => $taskPercent,
            ],
            'gradeChart' => $gradeChart,
            'attChart' => $attSeries,
        ]);
    }

    public function joinClass(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'class_code' => ['required', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim($validated['class_code']));
        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];

        $found = false;
        foreach ($data['classes'] as &$cls) {
            if (strtoupper($cls['code']) === $code) {
                $found = true;
                if (in_array($studentId, $cls['student_ids'], true)) {
                    return back()->with('error', "Anda sudah terdaftar di kelas {$cls['name']}.");
                }
                if ($cls['is_locked']) {
                    return back()->with('error', "Kode kelas {$code} sedang dikunci oleh guru.");
                }
                $cls['student_ids'][] = $studentId;
                $className = $cls['name'];
                break;
            }
        }
        unset($cls);

        if (!$found) {
            return back()->with('error', "Kode kelas {$code} tidak ditemukan.");
        }

        $store->write($data);

        return back()->with('success', "Berhasil bergabung ke kelas {$className}.");
    }

    public function checkInAttendance(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'string'],
            'status' => ['required', 'in:Hadir,Izin'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];
        $now = Carbon::now();
        $today = $now->format('Y-m-d');

        foreach ($data['attendance'] as $att) {
            if ($att['student_id'] === $studentId && $att['class_id'] === $validated['class_id'] && $att['date'] === $today) {
                return back()->with('error', 'Smart Attendance untuk kelas ini sudah tercatat hari ini.');
            }
        }

        $data['attendance'][] = [
            'id' => 'att_' . strtolower(Str::random(6)),
            'student_id' => $studentId,
            'class_id' => $validated['class_id'],
            'date' => $today,
            'time' => $now->format('H:i'),
            'status' => $validated['status'],
            'note' => trim($validated['note'] ?? ($validated['status'] === 'Hadir' ? 'Check-in mandiri via Smart Attendance.' : 'Izin berhalangan hadir.')),
        ];

        $store->write($data);

        return back()->with('success', 'Smart Attendance tercatat dan langsung tersinkron ke Teacher Hub.');
    }

    public function updateAssignmentProgress(Request $request, string $assignmentId, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Belum Mulai,Dikerjakan,Selesai'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $numericProgress = isset($validated['progress'])
            ? (int) $validated['progress']
            : match ($validated['status']) {
                'Selesai' => 100,
                'Dikerjakan' => 50,
                default => 0,
            };

        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];
        $data['submissions'] = $data['submissions'] ?? [];

        $updated = false;
        foreach ($data['submissions'] as &$sub) {
            if ($sub['assignment_id'] === $assignmentId && $sub['student_id'] === $studentId) {
                $sub['status'] = $validated['status'];
                $sub['progress'] = $numericProgress;
                if (!empty($validated['note'])) {
                    $sub['note'] = trim($validated['note']);
                }
                $sub['updated_at'] = Carbon::now()->toIso8601String();
                $updated = true;
                break;
            }
        }
        unset($sub);

        if (!$updated) {
            $data['submissions'][] = [
                'id' => 'sub_' . strtolower(Str::random(6)),
                'assignment_id' => $assignmentId,
                'student_id' => $studentId,
                'status' => $validated['status'],
                'progress' => $numericProgress,
                'note' => trim($validated['note'] ?? 'Pembaruan progres belajar.'),
                'updated_at' => Carbon::now()->toIso8601String(),
            ];
        }

        $store->write($data);

        return back()->with('success', "Progres tugas diperbarui menjadi {$validated['status']} dan tersinkron ke Teacher Hub.");
    }

    public function addActivity(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'time_slot' => ['required', 'string', 'max:60'],
            'category' => ['required', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:60'],
        ]);

        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];

        $data['schedules'][] = [
            'id' => 'sch_' . strtolower(Str::random(6)),
            'student_id' => $studentId,
            'title' => trim($validated['title']),
            'time_slot' => trim($validated['time_slot']),
            'category' => trim($validated['category']),
            'subject' => trim($validated['subject'] ?? 'Umum'),
            'completed' => false,
        ];

        $store->write($data);

        return back()->with('success', 'Aktivitas ditambahkan ke Smart Scheduler.');
    }

    public function toggleScheduleItem(Request $request, string $itemId, RuangSekolahStore $store)
    {
        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];

        foreach ($data['schedules'] as &$item) {
            if ($item['id'] === $itemId && $item['student_id'] === $studentId) {
                $item['completed'] = !$item['completed'];
                break;
            }
        }
        unset($item);

        $store->write($data);

        return back()->with('success', 'Status jadwal diperbarui.');
    }

    public function storeReflection(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'string'],
            'mood' => ['required', 'in:Semangat,Biasa Saja,Fokus,Lelah,Butuh Bantuan'],
            'understanding' => ['required', 'integer', 'min:1', 'max:5'],
            'note' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $data = $store->read();
        $sessionUser = $request->session()->get('rs_user');
        $studentId = $sessionUser['id'];

        $data['reflections'][] = [
            'id' => 'ref_' . strtolower(Str::random(6)),
            'student_id' => $studentId,
            'class_id' => $validated['class_id'],
            'mood' => $validated['mood'],
            'understanding' => (int) $validated['understanding'],
            'note' => trim($validated['note']),
            'created_at' => Carbon::now()->toIso8601String(),
        ];

        $extraMsg = '';
        if ($validated['mood'] === 'Butuh Bantuan' || (int) $validated['understanding'] <= 2) {
            $store->createAnalysisReport(
                $data,
                $studentId,
                $validated['class_id'],
                'Sinyal Refleksi: Siswa Membutuhkan Bimbingan',
                "{$sessionUser['name']} melaporkan kondisi '{$validated['mood']}' dengan pemahaman {$validated['understanding']}/5. Catatan: \"{$validated['note']}\"",
                'Berikan sesi pendampingan singkat pada materi yang masih membingungkan sebelum penilaian berikutnya.',
                'Memastikan kendala belajar segera teratasi sehingga siswa kembali percaya diri.',
                'Siswa bersikap terbuka menyampaikan kesulitan belajar melalui Reflection Check-in.',
                'Tinggi'
            );
            $extraMsg = ' Sinyal perhatian telah diteruskan ke Teacher Hub.';
        }

        $store->write($data);

        return back()->with('success', 'Reflection Check-in tersimpan.' . $extraMsg);
    }

    private function sortDesc(array $rows, callable $key): array
    {
        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => strcmp((string) $key($b), (string) $key($a)));
        return $rows;
    }

    private function sortAsc(array $rows, callable $key): array
    {
        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => strcmp((string) $key($a), (string) $key($b)));
        return $rows;
    }
}
