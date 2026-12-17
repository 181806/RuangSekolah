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

        $activeTab = $request->query('tab', 'home');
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

        $classesById = [];
        foreach ($data['classes'] as $c) {
            $classesById[$c['id']] = $c;
        }

        $childClasses = [];
        $childGrades = [];
        $childAssignments = [];
        $childAttendance = [];
        $childReports = [];
        $unreadPriorityReport = null;
        $dynamicNudges = [];
        $risk = null;
        $gradeChart = ['labels' => [], 'scores' => [], 'kkm' => 75];
        $attChart = ['labels' => [], 'values' => []];

        if ($activeChild) {
            $cid = $activeChild['id'];
            $childClasses = $store->getStudentClasses($data, $cid);
            $classIds = array_column($childClasses, 'id');
            $childGrades = $store->getStudentGrades($data, $cid);
            usort($childGrades, fn ($a, $b) => strcmp($b['graded_at'] ?? '', $a['graded_at'] ?? ''));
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

            $childAssignments = array_values(array_map(function ($a) use ($classesById, $subsByAsg, $gradesByAsg) {
                return array_merge($a, [
                    'subject' => $classesById[$a['class_id']]['subject'] ?? '-',
                    'progress_status' => $subsByAsg[$a['id']] ?? 'Belum Mulai',
                    'score' => $gradesByAsg[$a['id']] ?? null,
                ]);
            }, array_filter($data['assignments'], fn ($a) => in_array($a['class_id'], $classIds, true))));
            usort($childAssignments, fn ($a, $b) => strcmp($a['due_date'] ?? '', $b['due_date'] ?? ''));

            $childAttendance = array_values(array_map(function ($att) use ($classesById) {
                return array_merge($att, [
                    'class_name' => $classesById[$att['class_id']]['name'] ?? '-',
                ]);
            }, array_filter($data['attendance'], fn ($a) => $a['student_id'] === $cid)));
            usort($childAttendance, fn ($a, $b) => strcmp(($b['date'] ?? '').' '.($b['time'] ?? '00:00'), ($a['date'] ?? '').' '.($a['time'] ?? '00:00')));

            $visibleStatuses = ['approved', 'escalated'];
            $childReports = array_values(array_map(function ($r) use ($classesById) {
                return array_merge($r, [
                    'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                    'time_human' => Carbon::parse($r['verified_at'] ?? $r['escalated_at'] ?? $r['created_at'])->diffForHumans(),
                ]);
            }, array_filter(
                $data['reports'],
                fn ($r) => $r['student_id'] === $cid && in_array($r['status'], $visibleStatuses, true)
            )));
            usort($childReports, fn ($a, $b) => strcmp(
                $b['verified_at'] ?? $b['escalated_at'] ?? $b['created_at'] ?? '',
                $a['verified_at'] ?? $a['escalated_at'] ?? $a['created_at'] ?? ''
            ));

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

            $dynamicNudges = $store->buildDynamicParentNudges($data, $cid, $childReports);

            $chartGrades = array_reverse($childGrades); // chronological for chart
            $gradeChart = [
                'labels' => array_map(fn ($g) => Str::limit($g['assignment_title'], 18), $chartGrades),
                'scores' => array_map(fn ($g) => (int) $g['score'], $chartGrades),
                'kkm' => 75,
            ];
            $attChart = $store->buildAttendanceSeries($data, $cid);
        }

        return view('parent.dashboard', [
            'parent' => $parent,
            'activeTab' => $activeTab,
            'highlightReportId' => $highlightReportId,
            'children' => $children,
            'activeChild' => $activeChild,
            'classes' => $childClasses,
            'grades' => $childGrades,
            'assignments' => $childAssignments,
            'attendance' => $childAttendance,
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
}
