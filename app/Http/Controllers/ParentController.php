<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ParentController extends Controller
{
    public function index(Request $request, RuangSekolahStore $store)
    {
        $store->runEscalation(false);
        $data = $store->read();
        $sessionUser = $request->session()->get('rs_user');
        $parent = $store->findUserById($sessionUser['id']) ?? $sessionUser;

        $activeTab = $request->query('tab', 'summary');
        $tabAliases = ['home' => 'summary', 'academic' => 'records'];
        $activeTab = $tabAliases[$activeTab] ?? $activeTab;
        if (!in_array($activeTab, ['summary', 'reports', 'records'], true)) {
            $activeTab = 'summary';
        }
        $highlightReportId = $request->query('report_id');

        $linkedIds = $parent['linked_student_ids'] ?? [];
        $children = array_values(array_filter(
            $data['users'],
            fn ($u) => $u['role'] === 'student' && in_array($u['id'], $linkedIds, true)
        ));

        $selectedChildId = $request->query('child_id');
        $activeChild = null;
        foreach ($children as $ch) {
            if ($ch['id'] === $selectedChildId) {
                $activeChild = $ch;
                break;
            }
        }
        if (!$activeChild && !empty($children)) {
            $activeChild = $children[0];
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

        $classesById = [];
        foreach ($data['classes'] as $c) {
            $tName = $usersById[$c['teacher_id']]['name'] ?? 'Guru';
            $classesById[$c['id']] = array_merge($c, [
                'teacher_name' => $tName,
                'teacher_short' => $shortTeacher($tName),
            ]);
        }

        $school = $data['school'] ?? ['name' => 'SMK 1', 'kkm_default' => 75];
        $kkm = (int) ($school['kkm_default'] ?? 75);

        $childClasses = [];
        $subjectCards = [];
        $childGrades = [];
        $childAssignments = [];
        $childAttendance = [];
        $childReports = [];
        $unreadPriorityReport = null;
        $dynamicNudges = [];
        $risk = null;
        $gradeChart = ['labels' => [], 'scores' => [], 'kkm' => $kkm];
        $attChart = ['labels' => [], 'values' => []];

        if ($activeChild) {
            $cid = $activeChild['id'];
            $childClasses = array_map(
                fn ($c) => $classesById[$c['id']] ?? $c,
                $store->getStudentClasses($data, $cid)
            );
            $classIds = array_column($childClasses, 'id');
            $childGrades = $this->sortDesc(array_map(function ($g) use ($classesById, $kkm) {
                $cls = $classesById[$g['class_id'] ?? ''] ?? null;
                return array_merge($g, [
                    'class_name' => $cls['name'] ?? ($g['class_name'] ?? '-'),
                    'subject' => $cls['subject'] ?? ($g['subject'] ?? 'Umum'),
                    'teacher_name' => $cls['teacher_name'] ?? 'Guru',
                    'kkm' => (int) ($g['kkm'] ?? $kkm),
                ]);
            }, $store->getStudentGrades($data, $cid)), fn ($g) => $g['graded_at'] ?? '');
            $risk = $store->evaluateStudentRisk($data, $cid);

            $subsByAsg = [];
            foreach ($data['submissions'] ?? [] as $s) {
                if ($s['student_id'] === $cid) {
                    $subsByAsg[$s['assignment_id']] = $s['status'] ?? 'Selesai';
                }
            }
            $gradesByAsg = [];
            foreach ($childGrades as $g) {
                $gradesByAsg[$g['assignment_id']] = $g['score'];
            }

            $childAssignments = $this->sortAsc(array_map(function ($a) use ($classesById, $subsByAsg, $gradesByAsg) {
                return array_merge($a, [
                    'subject' => $classesById[$a['class_id']]['subject'] ?? '-',
                    'progress_status' => $subsByAsg[$a['id']] ?? 'Belum Mulai',
                    'score' => $gradesByAsg[$a['id']] ?? null,
                ]);
            }, array_filter($data['assignments'], fn ($a) => in_array($a['class_id'], $classIds, true))), fn ($a) => $a['due_date'] ?? '');

            $childAttendance = $this->sortDesc(array_map(function ($att) use ($classesById) {
                $cls = $classesById[$att['class_id'] ?? ''] ?? null;
                return array_merge($att, [
                    'class_name' => $cls['name'] ?? '-',
                    'subject' => $cls['subject'] ?? 'Umum',
                ]);
            }, array_filter($data['attendance'], fn ($a) => $a['student_id'] === $cid)), fn ($a) => ($a['date'] ?? '').' '.($a['time'] ?? '00:00'));

            $visibleStatuses = ['approved', 'adjusted', 'escalated'];
            $childReports = $this->sortDesc(array_map(function ($r) use ($classesById) {
                $cls = $classesById[$r['class_id'] ?? ''] ?? null;
                $ts = $r['verified_at'] ?? $r['escalated_at'] ?? $r['created_at'];
                return array_merge($r, [
                    'class_name' => $cls['name'] ?? '-',
                    'subject' => $cls['subject'] ?? 'Umum',
                    'teacher_name' => $cls['teacher_name'] ?? 'Guru',
                    'effective_at' => $ts,
                    'time_human' => Carbon::parse($ts)->locale('id')->diffForHumans(),
                ]);
            }, array_filter(
                $data['reports'],
                fn ($r) => $r['student_id'] === $cid && in_array($r['status'], $visibleStatuses, true)
            )), fn ($r) => $r['verified_at'] ?? $r['escalated_at'] ?? $r['created_at'] ?? '');

            // Ringkasan 5 Mata Pelajaran Anak
            foreach ($childClasses as $cls) {
                $subj = $cls['subject'] ?? 'Umum';
                $clsGrades = array_values(array_filter($childGrades, fn ($g) => ($g['class_id'] ?? '') === $cls['id']));
                $avg = count($clsGrades) > 0 ? round(array_sum(array_column($clsGrades, 'score')) / count($clsGrades), 1) : null;
                $pendingTasks = count(array_filter($childAssignments, fn ($a) => $a['class_id'] === $cls['id'] && $a['progress_status'] !== 'Selesai'));
                $status = 'netral';
                if ($avg !== null) {
                    $status = $avg >= $kkm ? 'aman' : ($avg >= ($kkm - 5) ? 'pantau' : 'risiko');
                }
                $subjectCards[] = [
                    'class_id' => $cls['id'],
                    'class_name' => $cls['name'],
                    'subject' => $subj,
                    'teacher_name' => $cls['teacher_name'] ?? 'Guru',
                    'teacher_short' => $cls['teacher_short'] ?? 'Guru',
                    'avg_score' => $avg,
                    'pending_tasks' => $pendingTasks,
                    'status' => $status,
                ];
            }

            // Priority unread message for top of Home
            foreach ($childReports as $rep) {
                if (!$rep['parent_acknowledged'] && (($rep['risk_level'] ?? '') === 'Tinggi' || ($rep['risk_level'] ?? '') === 'Sedang')) {
                    $unreadPriorityReport = $rep;
                    break;
                }
            }
            if (!$unreadPriorityReport) {
                foreach ($childReports as $rep) {
                    if (!$rep['parent_acknowledged']) {
                        $unreadPriorityReport = $rep;
                        break;
                    }
                }
            }

            // Statistik non-risiko; risk_level HANYA boleh dibaca dari laporan visible (approved/adjusted/escalated)
            $avgScoreNonRisk = count($childGrades) > 0
                ? round(array_sum(array_column($childGrades, 'score')) / count($childGrades), 1)
                : 0;
            $attHadirAll = count(array_filter($childAttendance, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
            $attRateNonRisk = count($childAttendance) > 0 ? round(($attHadirAll / count($childAttendance)) * 100, 1) : 0;
            $latestVisibleReport = $childReports[0] ?? null;
            $risk = [
                'avg_score' => $avgScoreNonRisk,
                'attendance_rate' => $attRateNonRisk,
                'risk_level' => $latestVisibleReport['risk_level'] ?? null,
                'source_report_status' => $latestVisibleReport['status'] ?? null,
            ];

            $dynamicNudges = $store->buildDynamicParentNudges($data, $cid, $childReports);

            $chartGrades = $this->sortAsc($childGrades, fn ($g) => $g['graded_at'] ?? '');
            $gradeChart = [
                'labels' => array_map(fn ($g) => Str::limit($g['assignment_title'], 18), $chartGrades),
                'scores' => array_map(fn ($g) => (int) $g['score'], $chartGrades),
                'kkm' => (int) ($data['school']['kkm_default'] ?? 75),
            ];
            $attChart = $store->buildAttendanceSeries($data, $cid);
        }

        $now = Carbon::now();
        $monthPrefix = $now->format('Y-m');
        $monthAtt = array_values(array_filter($childAttendance, fn ($a) => str_starts_with($a['date'] ?? '', $monthPrefix)));
        $attScope = count($monthAtt) > 0 ? $monthAtt : $childAttendance;
        $attScopeLabel = count($monthAtt) > 0 ? 'Hadir bulan ini' : 'Hadir tercatat';
        $hadirCount = count(array_filter($attScope, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
        $izinCount = count(array_filter($attScope, fn ($a) => ($a['status'] ?? '') === 'Izin'));
        $alphaCount = count(array_filter($attScope, fn ($a) => ($a['status'] ?? '') === 'Alpha'));
        $attTotalCount = count($attScope);
        $attendanceSummary = [
            'hadir' => $hadirCount,
            'izin' => $izinCount,
            'alpha' => $alphaCount,
            'total' => $attTotalCount,
            'percent' => $attTotalCount > 0 ? (int) round(($hadirCount / $attTotalCount) * 100) : 0,
            'label' => $attScopeLabel,
        ];

        $selectedChildClassName = !empty($childClasses[0]['name']) ? $childClasses[0]['name'] : 'Belum ada kelas';
        $todayLabel = $now->copy()->locale('id')->translatedFormat('d F Y');

        return view('parent.dashboard', [
            'school' => $school,
            'todayLabel' => $todayLabel,
            'parent' => $parent,
            'activeTab' => $activeTab,
            'highlightReportId' => $highlightReportId,
            'children' => $children,
            'activeChild' => $activeChild,
            'selectedChild' => $activeChild,
            'selectedChildClassName' => $selectedChildClassName,
            'classes' => $childClasses,
            'subjectCards' => $subjectCards,
            'grades' => $childGrades,
            'assignments' => $childAssignments,
            'attendance' => $childAttendance,
            'attendanceSummary' => $attendanceSummary,
            'reports' => $childReports,
            'unreadPriorityReport' => $unreadPriorityReport,
            'nudges' => $dynamicNudges,
            'risk' => $risk,
            'gradeChart' => $gradeChart,
            'attChart' => $attChart,
        ]);
    }

    public function linkChild(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'parent_code' => ['required', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim($validated['parent_code']));
        $data = $store->read();
        $parentId = $request->session()->get('rs_user')['id'];

        $studentFound = null;
        foreach ($data['users'] as $u) {
            if ($u['role'] === 'student' && strtoupper($u['parent_link_code'] ?? '') === $code) {
                $studentFound = $u;
                break;
            }
        }

        if (!$studentFound) {
            return back()->with('error', "Kode Tautan Anak {$code} tidak ditemukan.");
        }

        foreach ($data['users'] as &$u) {
            if ($u['id'] === $parentId) {
                $u['linked_student_ids'] = $u['linked_student_ids'] ?? [];
                if (in_array($studentFound['id'], $u['linked_student_ids'], true)) {
                    return back()->with('error', "Akun {$studentFound['name']} sudah tertaut.");
                }
                $u['linked_student_ids'][] = $studentFound['id'];
                break;
            }
        }
        unset($u);

        $store->write($data);

        return redirect()->route('parent.dashboard', ['child_id' => $studentFound['id']])
            ->with('success', "Berhasil menautkan {$studentFound['name']}. Seluruh data kelas otomatis tersinkron.");
    }

    public function acknowledgeReport(Request $request, string $reportId, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'parent_reply' => ['nullable', 'string', 'max:300'],
        ]);

        $data = $store->read();
        foreach ($data['reports'] as &$r) {
            if ($r['id'] === $reportId) {
                $r['parent_acknowledged'] = true;
                $r['parent_reply'] = trim($validated['parent_reply'] ?? 'Laporan telah dibaca oleh orang tua.');
                $r['parent_replied_at'] = Carbon::now()->toIso8601String();
                break;
            }
        }
        unset($r);

        $store->write($data);

        return back()->with('success', 'Tanggapan Anda telah diterima dan tersimpan.');
    }

    public function toggleNudge(Request $request, string $nudgeKey, RuangSekolahStore $store)
    {
        $studentId = $request->input('student_id');
        if (!$studentId) {
            return back();
        }

        $data = $store->read();
        $data['parent_nudge_done'] = $data['parent_nudge_done'] ?? [];
        $list = $data['parent_nudge_done'][$studentId] ?? [];

        if (in_array($nudgeKey, $list, true)) {
            $list = array_values(array_filter($list, fn ($k) => $k !== $nudgeKey));
        } else {
            $list[] = $nudgeKey;
        }

        $data['parent_nudge_done'][$studentId] = $list;
        $store->write($data);

        return back()->with('success', 'Status panduan pendampingan diperbarui.');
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
