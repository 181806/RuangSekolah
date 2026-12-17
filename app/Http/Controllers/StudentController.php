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

        $classes = $store->getStudentClasses($data, $student['id']);
        $classIds = array_column($classes, 'id');
        $classesById = [];
        foreach ($data['classes'] as $c) {
            $classesById[$c['id']] = $c;
        }

        $grades = $this->sortDesc($store->getStudentGrades($data, $student['id']), fn ($g) => $g['graded_at'] ?? '');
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
                'progress_status' => $sub['status'] ?? 'Belum Mulai',
                'submission' => $sub,
                'grade' => $gradesByAsg[$a['id']] ?? null,
            ]);
        }, array_filter($data['assignments'], fn ($a) => in_array($a['class_id'], $classIds, true)));
        $assignments = $this->sortAsc($assignments, fn ($a) => $a['due_date'] ?? '');

        $attendance = $this->sortDesc(array_map(function ($att) use ($classesById) {
            return array_merge($att, [
                'class_name' => $classesById[$att['class_id']]['name'] ?? '-',
            ]);
        }, array_filter($data['attendance'], fn ($a) => $a['student_id'] === $student['id'])), fn ($a) => ($a['date'] ?? '').' '.($a['time'] ?? '00:00'));

        $todayStr = Carbon::now()->format('Y-m-d');
        $checkedInTodayClassIds = array_column(
            array_filter($attendance, fn ($a) => $a['date'] === $todayStr),
            'class_id'
        );

        $reflections = $this->sortDesc(array_map(function ($r) use ($classesById) {
            return array_merge($r, [
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                'time_human' => Carbon::parse($r['created_at'])->locale('id')->diffForHumans(),
            ]);
        }, array_filter($data['reflections'], fn ($r) => $r['student_id'] === $student['id'])), fn ($r) => $r['created_at'] ?? '');

        // Teacher-Verified or Auto-Escalated Reports forwarded to Student Hub
        $visibleStatuses = ['approved', 'escalated'];
        $reports = $this->sortDesc(array_map(function ($r) use ($classesById) {
            return array_merge($r, [
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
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

        $completedTasks = count(array_filter($assignments, fn ($a) => $a['progress_status'] === 'Selesai'));
        $activities = $smartSchedule['activities'] ?? [];
        $actDone = count(array_filter($activities, fn ($act) => !empty($act['completed'])));
        $actTotal = count($activities);
        $activityStats = [
            'completed' => $actDone,
            'total' => $actTotal,
            'percent' => $actTotal > 0 ? (int) round(($actDone / $actTotal) * 100) : 0,
        ];
        $recommendedTask = $smartSchedule['priority'][0] ?? null;
        $school = $data['school'] ?? ['name' => 'SMK 1', 'kkm_default' => 75];
        $todayLabel = Carbon::now()->locale('id')->translatedFormat('d F Y');

        return view('student.dashboard', [
            'school' => $school,
            'todayLabel' => $todayLabel,
            'student' => $student,
            'activeTab' => $activeTab,
            'classes' => $classes,
            'assignments' => $assignments,
            'grades' => $grades,
            'attendance' => $attendance,
            'checkedInTodayClassIds' => $checkedInTodayClassIds,
            'reflections' => $reflections,
            'reports' => $reports,
            'priorityTasks' => $smartSchedule['priority'],
            'activities' => $activities,
            'activityStats' => $activityStats,
            'recommendedTask' => $recommendedTask,
            'risk' => $risk,
            'metrics' => [
                'total_classes' => count($classes),
                'avg_score' => $risk['avg_score'],
                'attendance_rate' => $risk['attendance_rate'],
                'completed_tasks' => $completedTasks,
                'total_tasks' => count($assignments),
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
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];
        $data['submissions'] = $data['submissions'] ?? [];

        $updated = false;
        foreach ($data['submissions'] as &$sub) {
            if ($sub['assignment_id'] === $assignmentId && $sub['student_id'] === $studentId) {
                $sub['status'] = $validated['status'];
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
        ]);

        $data = $store->read();
        $studentId = $request->session()->get('rs_user')['id'];

        $data['schedules'][] = [
            'id' => 'sch_' . strtolower(Str::random(6)),
            'student_id' => $studentId,
            'title' => trim($validated['title']),
            'time_slot' => trim($validated['time_slot']),
            'category' => trim($validated['category']),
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
            'mood' => ['required', 'in:Semangat,Fokus,Lelah,Butuh Bantuan'],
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
