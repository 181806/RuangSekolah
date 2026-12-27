<?php

namespace App\Http\Controllers;

use App\Services\RuangSekolahStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    public function index(Request $request, RuangSekolahStore $store)
    {
        $store->runEscalation(false);
        $data = $store->read();
        $sessionUser = $request->session()->get('rs_user');
        $teacher = $store->findUserById($sessionUser['id']) ?? $sessionUser;

        $activeTab = $request->query('tab', 'overview');
        $tabAliases = ['grades' => 'classes', 'analytics' => 'verification', 'monitoring' => 'attendance'];
        $activeTab = $tabAliases[$activeTab] ?? $activeTab;
        if (!in_array($activeTab, ['overview', 'verification', 'classes', 'attendance'], true)) {
            $activeTab = 'overview';
        }
        $classes = array_values(array_filter(
            $data['classes'],
            fn ($c) => $c['teacher_id'] === $teacher['id']
        ));
        $myClassIds = array_column($classes, 'id');
        $myAssignmentsRaw = array_values(array_filter(
            $data['assignments'],
            fn ($a) => in_array($a['class_id'], $myClassIds, true)
        ));
        $myAsgIds = array_column($myAssignmentsRaw, 'id');

        $usersById = [];
        foreach ($data['users'] as $u) {
            $usersById[$u['id']] = $u;
        }
        $classesById = [];
        foreach ($classes as $c) {
            $classesById[$c['id']] = $c;
        }
        $assignmentsById = [];
        foreach ($myAssignmentsRaw as $a) {
            $assignmentsById[$a['id']] = $a;
        }

        $studentIds = [];
        foreach ($classes as $c) {
            foreach ($c['student_ids'] as $sid) {
                $studentIds[$sid] = true;
            }
        }
        $students = array_values(array_filter(
            $data['users'],
            fn ($u) => $u['role'] === 'student' && isset($studentIds[$u['id']])
        ));

        $filterClass = $request->query('filter_class', 'all');
        if ($filterClass !== 'all' && !isset($classesById[$filterClass])) {
            $filterClass = 'all';
        }

        // Analytics drill-down selection
        $selectedClassId = $request->query('class_id', $classes[0]['id'] ?? '');
        $selectedClass = $classesById[$selectedClassId] ?? ($classes[0] ?? null);
        $classStudents = [];
        if ($selectedClass) {
            foreach ($selectedClass['student_ids'] as $sid) {
                if (isset($usersById[$sid])) {
                    $risk = $store->evaluateStudentRisk($data, $sid, $selectedClass['id']);
                    $classStudents[] = array_merge($usersById[$sid], ['risk' => $risk]);
                }
            }
        }

        $selectedStudentId = $request->query('student_id', $classStudents[0]['id'] ?? ($students[0]['id'] ?? ''));
        $selectedStudent = $usersById[$selectedStudentId] ?? null;
        $selectedStudentRisk = $selectedStudent
            ? $store->evaluateStudentRisk($data, $selectedStudent['id'], $selectedClass['id'] ?? null)
            : null;

        // Drill-down charts for selected student
        $drillGradeChart = ['labels' => [], 'scores' => [], 'kkm' => 75];
        $drillAttChart = ['labels' => [], 'values' => []];
        if ($selectedStudent) {
            $sGrades = $store->getStudentGrades($data, $selectedStudent['id']);
            if ($selectedClass) {
                $filteredG = array_values(array_filter($sGrades, fn ($g) => $g['class_id'] === $selectedClass['id']));
                if (!empty($filteredG)) {
                    $sGrades = $filteredG;
                }
            }
            $drillGradeChart = [
                'labels' => array_map(fn ($g) => Str::limit($g['assignment_title'], 18), $sGrades),
                'scores' => array_map(fn ($g) => (int) $g['score'], $sGrades),
                'kkm' => 75,
            ];
            $drillAttChart = $store->buildAttendanceSeries($data, $selectedStudent['id'], null);
        }

        // Overview chart (Class averages) & Class Summaries
        $overviewChartLabels = [];
        $overviewChartAverages = [];
        $classSummaries = [];
        $allScores = [];
        foreach ($classes as $cls) {
            $clsAsgIds = array_column(array_filter($data['assignments'], fn ($a) => $a['class_id'] === $cls['id']), 'id');
            $clsScores = array_column(array_filter($data['grades'], fn ($g) => in_array($g['assignment_id'], $clsAsgIds, true)), 'score');
            $avg = count($clsScores) > 0 ? round(array_sum($clsScores) / count($clsScores), 1) : 0;
            $overviewChartLabels[] = $cls['name'];
            $overviewChartAverages[] = $avg;
            $allScores = array_merge($allScores, $clsScores);

            $clsHighRisk = 0;
            foreach ($cls['student_ids'] as $sid) {
                $r = $store->evaluateStudentRisk($data, $sid, $cls['id']);
                if ($r['risk_level'] === 'Tinggi') {
                    $clsHighRisk++;
                }
            }

            $classSummaries[] = [
                'id' => $cls['id'],
                'name' => $cls['name'],
                'subject' => $cls['subject'],
                'code' => $cls['code'],
                'schedule' => $cls['schedule'],
                'room' => $cls['room'],
                'student_count' => count($cls['student_ids']),
                'avg_score' => $avg,
                'high_risk_count' => $clsHighRisk,
            ];
        }
        $overallAvg = count($allScores) > 0 ? round(array_sum($allScores) / count($allScores), 1) : 0;

        // Reports enrichment
        $now = Carbon::now();
        $reports = array_map(function ($r) use ($usersById, $classesById, $now) {
            $created = Carbon::parse($r['created_at']);
            $hoursPassed = (int) floor($created->diffInHours($now));
            $hoursRemaining = max(0, 48 - $hoursPassed);
            return array_merge($r, [
                'student_name' => $usersById[$r['student_id']]['name'] ?? 'Siswa',
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                'hours_remaining' => $hoursRemaining,
                'created_human' => $created->locale('id')->diffForHumans(),
            ]);
        }, array_values(array_filter($data['reports'], fn ($r) => in_array($r['class_id'] ?? '', $myClassIds, true))));

        usort($reports, function ($a, $b) {
            $order = ['pending' => 0, 'escalated' => 1, 'approved' => 2, 'adjusted' => 2, 'cancelled' => 3];
            $cmp = ($order[$a['status']] ?? 4) <=> ($order[$b['status']] ?? 4);
            if ($cmp !== 0) {
                return $cmp;
            }
            if ($a['status'] === 'pending') {
                // Pending paling mendesak (sisa waktu terkecil) di atas
                $hCmp = ($a['hours_remaining'] ?? 999) <=> ($b['hours_remaining'] ?? 999);
                if ($hCmp !== 0) {
                    return $hCmp;
                }
            }
            return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        });

        $reportCounts = [
            'pending' => count(array_filter($reports, fn ($r) => $r['status'] === 'pending')),
            'approved' => count(array_filter($reports, fn ($r) => in_array($r['status'], ['approved', 'adjusted'], true))),
            'cancelled' => count(array_filter($reports, fn ($r) => $r['status'] === 'cancelled')),
            'escalated' => count(array_filter($reports, fn ($r) => $r['status'] === 'escalated')),
        ];
        $pendingReportsCount = $reportCounts['pending'];

        $studentReports = $selectedStudent
            ? array_values(array_filter($reports, fn ($r) => $r['student_id'] === $selectedStudent['id']))
            : $reports;

        $highRiskCount = 0;
        foreach ($students as $st) {
            $r = $store->evaluateStudentRisk($data, $st['id']);
            if ($r['risk_level'] === 'Tinggi') {
                $highRiskCount++;
            }
        }

        // Grades & submissions
        $grades = $this->sortDesc(array_map(function ($g) use ($usersById, $assignmentsById, $classesById) {
            $asg = $assignmentsById[$g['assignment_id']] ?? null;
            $cls = $asg ? ($classesById[$asg['class_id']] ?? null) : null;
            return array_merge($g, [
                'student_name' => $usersById[$g['student_id']]['name'] ?? 'Siswa',
                'assignment_title' => $asg['title'] ?? '-',
                'kkm' => (int) ($asg['kkm'] ?? 75),
                'class_id' => $cls['id'] ?? ($asg['class_id'] ?? ''),
                'class_name' => $cls['name'] ?? '-',
            ]);
        }, array_values(array_filter($data['grades'], fn ($g) => in_array($g['assignment_id'] ?? '', $myAsgIds, true)))), fn ($g) => $g['graded_at'] ?? '');

        $attendance = $this->sortDesc(array_map(function ($a) use ($usersById, $classesById) {
            return array_merge($a, [
                'student_name' => $usersById[$a['student_id']]['name'] ?? 'Siswa',
                'class_name' => $classesById[$a['class_id']]['name'] ?? '-',
            ]);
        }, array_values(array_filter($data['attendance'], fn ($a) => in_array($a['class_id'] ?? '', $myClassIds, true)))), fn ($a) => ($a['date'] ?? '').' '.($a['time'] ?? '00:00'));

        $participation = $this->sortDesc(array_map(function ($p) use ($usersById, $classesById) {
            return array_merge($p, [
                'student_name' => $usersById[$p['student_id']]['name'] ?? 'Siswa',
                'class_name' => $classesById[$p['class_id']]['name'] ?? '-',
            ]);
        }, array_values(array_filter($data['participation'] ?? [], fn ($p) => in_array($p['class_id'] ?? '', $myClassIds, true)))), fn ($p) => $p['recorded_at'] ?? '');

        $reflections = $this->sortDesc(array_map(function ($r) use ($usersById, $classesById) {
            return array_merge($r, [
                'student_name' => $usersById[$r['student_id']]['name'] ?? 'Siswa',
                'class_name' => $classesById[$r['class_id']]['name'] ?? '-',
                'time_human' => Carbon::parse($r['created_at'])->locale('id')->diffForHumans(),
            ]);
        }, array_values(array_filter($data['reflections'], fn ($r) => in_array($r['class_id'] ?? '', $myClassIds, true)))), fn ($r) => $r['created_at'] ?? '');

        $submissions = $this->sortDesc(array_map(function ($s) use ($usersById, $assignmentsById) {
            return array_merge($s, [
                'student_name' => $usersById[$s['student_id']]['name'] ?? 'Siswa',
                'assignment_title' => $assignmentsById[$s['assignment_id']]['title'] ?? '-',
            ]);
        }, array_values(array_filter($data['submissions'] ?? [], fn ($s) => in_array($s['assignment_id'] ?? '', $myAsgIds, true)))), fn ($s) => $s['updated_at'] ?? $s['created_at'] ?? '');

        // Submission index & per-assignment completion stats
        $submittedMap = [];
        foreach ($data['submissions'] ?? [] as $s) {
            $submittedMap[$s['assignment_id'].'|'.$s['student_id']] = $s['status'] ?? 'Belum Mulai';
        }
        $gradedMap = [];
        foreach ($data['grades'] as $g) {
            $gradedMap[$g['assignment_id'].'|'.$g['student_id']] = true;
        }

        $totalExpectedSubs = 0;
        $totalCompletedSubs = 0;
        $missingSubmissions = [];
        $assignments = $this->sortAsc(array_map(function ($a) use ($classesById, $usersById, $submittedMap, $gradedMap, &$totalExpectedSubs, &$totalCompletedSubs, &$missingSubmissions) {
            $cls = $classesById[$a['class_id']] ?? null;
            $clsStudentIds = $cls['student_ids'] ?? [];
            $doneCount = 0;
            foreach ($clsStudentIds as $sid) {
                $key = $a['id'].'|'.$sid;
                $st = $submittedMap[$key] ?? 'Belum Mulai';
                if ($st === 'Selesai' || isset($gradedMap[$key])) {
                    $doneCount++;
                } else {
                    $missingSubmissions[] = [
                        'student_id' => $sid,
                        'student_name' => $usersById[$sid]['name'] ?? 'Siswa',
                        'class_id' => $a['class_id'],
                        'class_name' => $cls['name'] ?? '-',
                        'assignment_id' => $a['id'],
                        'assignment_title' => $a['title'],
                        'due_date' => $a['due_date'] ?? '',
                        'status' => $st,
                    ];
                }
            }
            $totalSt = count($clsStudentIds);
            $totalExpectedSubs += $totalSt;
            $totalCompletedSubs += $doneCount;
            return array_merge($a, [
                'class_name' => $cls['name'] ?? '-',
                'submitted_count' => $doneCount,
                'total_students' => $totalSt,
                'submit_percent' => $totalSt > 0 ? (int) round(($doneCount / $totalSt) * 100) : 0,
            ]);
        }, $myAssignmentsRaw), fn ($a) => $a['due_date'] ?? '');

        $missingSubmissions = $this->sortAsc($missingSubmissions, fn ($m) => $m['due_date'] ?? '');

        // Scope KPI Beranda sesuai filter kelas cepat (all / cls_id)
        $scopedClasses = $filterClass === 'all'
            ? $classes
            : array_values(array_filter($classes, fn ($c) => $c['id'] === $filterClass));
        $scopedAssignments = $filterClass === 'all'
            ? $assignments
            : array_values(array_filter($assignments, fn ($a) => $a['class_id'] === $filterClass));
        $scopedGrades = $filterClass === 'all'
            ? $grades
            : array_values(array_filter($grades, fn ($g) => ($g['class_id'] ?? '') === $filterClass));
        $scopedAttendance = $filterClass === 'all'
            ? $attendance
            : array_values(array_filter($attendance, fn ($a) => ($a['class_id'] ?? '') === $filterClass));
        $scopedMissing = $filterClass === 'all'
            ? $missingSubmissions
            : array_values(array_filter($missingSubmissions, fn ($m) => $m['class_id'] === $filterClass));

        $scopedExpectedSubs = array_sum(array_column($scopedAssignments, 'total_students'));
        $scopedCompletedSubs = array_sum(array_column($scopedAssignments, 'submitted_count'));
        $submissionStats = [
            'completed' => $scopedCompletedSubs,
            'missing' => max(0, $scopedExpectedSubs - $scopedCompletedSubs),
            'total' => $scopedExpectedSubs,
            'percent' => $scopedExpectedSubs > 0 ? (int) round(($scopedCompletedSubs / $scopedExpectedSubs) * 100) : 0,
            'missing_list' => $missingSubmissions,
            'scoped_missing_count' => count($scopedMissing),
        ];

        // Scoped overall average & attendance rate
        $scopedScores = array_column($scopedGrades, 'score');
        $scopedAvg = count($scopedScores) > 0 ? round(array_sum($scopedScores) / count($scopedScores), 1) : 0;
        $attTotal = count($scopedAttendance);
        $attHadir = count(array_filter($scopedAttendance, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
        $overallAttendanceRate = $attTotal > 0 ? (int) round(($attHadir / $attTotal) * 100) : 0;

        // Perkembangan Nilai Kelas (chronological, Ganjil vs Genap)
        $ganjilBuckets = [];
        $genapBuckets = [];
        $chronoGrades = $this->sortAsc($scopedGrades, fn ($g) => $g['graded_at'] ?? '');
        foreach ($chronoGrades as $g) {
            $month = !empty($g['graded_at']) ? (int) Carbon::parse($g['graded_at'])->format('n') : 7;
            $asgLabel = Str::limit($g['assignment_title'], 16);
            if ($month >= 7) {
                $ganjilBuckets[$asgLabel][] = (float) $g['score'];
            } else {
                $genapBuckets[$asgLabel][] = (float) $g['score'];
            }
        }
        $slotCount = max(count($ganjilBuckets), count($genapBuckets));
        $ganjilVals = array_values(array_map(fn ($arr) => round(array_sum($arr) / count($arr), 1), $ganjilBuckets));
        $genapVals = array_values(array_map(fn ($arr) => round(array_sum($arr) / count($arr), 1), $genapBuckets));
        $ganjilKeys = array_keys($ganjilBuckets);
        $genapKeys = array_keys($genapBuckets);
        $semLabels = [];
        $semGanjil = [];
        $semGenap = [];
        for ($i = 0; $i < $slotCount; $i++) {
            $semLabels[] = $ganjilKeys[$i] ?? $genapKeys[$i] ?? ('Penilaian '.($i + 1));
            $semGanjil[] = $ganjilVals[$i] ?? null;
            $semGenap[] = $genapVals[$i] ?? null;
        }
        $trendText = 'Belum ada data nilai untuk dibandingkan.';
        if (count($ganjilVals) >= 2 && count($genapVals) === 0) {
            $diff = round(end($ganjilVals) - $ganjilVals[0], 1);
            $dir = $diff >= 0 ? "naik +{$diff}" : "turun {$diff}";
            $trendText = "Semester 1 (Ganjil) {$dir} poin dari penilaian awal; data Semester 2 belum tersedia.";
        } elseif (count($ganjilVals) > 0 && count($genapVals) > 0) {
            $avg1 = round(array_sum($ganjilVals) / count($ganjilVals), 1);
            $avg2 = round(array_sum($genapVals) / count($genapVals), 1);
            $diff = round($avg2 - $avg1, 1);
            $dir = $diff >= 0 ? "+{$diff}" : "{$diff}";
            $trendText = "Rata-rata Semester 2 ({$avg2}) vs Semester 1 ({$avg1}): selisih {$dir} poin.";
        } elseif (count($ganjilVals) === 1 || count($genapVals) === 1) {
            $trendText = "Tercatat {$slotCount} penilaian; tambahkan nilai berikutnya untuk melihat tren.";
        }
        $semesterChart = [
            'labels' => $semLabels,
            'ganjil' => $semGanjil,
            'genap' => $semGenap,
            'kkm' => (int) ($data['school']['kkm_default'] ?? 75),
            'trend_text' => $trendText,
        ];

        // Dynamic Risk Heatmap across teacher's classes
        $urgentReportByStudent = [];
        foreach ($reports as $rep) {
            if (in_array($rep['status'], ['pending', 'escalated'], true) && !isset($urgentReportByStudent[$rep['student_id']])) {
                $urgentReportByStudent[$rep['student_id']] = $rep;
            }
        }
        $riskHeatmap = [];
        foreach ($scopedClasses as $cls) {
            foreach ($cls['student_ids'] as $sid) {
                if (!isset($usersById[$sid])) continue;
                $r = $store->evaluateStudentRisk($data, $sid, $cls['id']);
                $rep = $urgentReportByStudent[$sid] ?? null;
                $riskHeatmap[] = [
                    'student_id' => $sid,
                    'student_name' => $usersById[$sid]['name'],
                    'class_id' => $cls['id'],
                    'class_name' => $cls['name'],
                    'risk_level' => $r['risk_level'],
                    'insufficient_data' => (bool) ($r['insufficient_data'] ?? false),
                    'risk_score' => $r['score'] ?? null,
                    'risk_method' => $r['method'] ?? 'Fuzzy Mamdani',
                    'recommendation' => $r['recommendation'] ?? '',
                    'avg_score' => $r['avg_score'],
                    'attendance_rate' => $r['attendance_rate'],
                    'hours_remaining' => $rep['hours_remaining'] ?? null,
                    'report_status' => $rep['status'] ?? null,
                ];
            }
        }
        $riskOrder = ['Tinggi' => 0, 'Sedang' => 1, 'Rendah' => 2, 'Data belum cukup' => 3];
        $priorityStudents = array_values(array_filter($riskHeatmap, fn ($h) => in_array($h['risk_level'], ['Tinggi', 'Sedang'], true)));
        usort($priorityStudents, function ($a, $b) use ($riskOrder) {
            $cmp = ($riskOrder[$a['risk_level']] ?? 3) <=> ($riskOrder[$b['risk_level']] ?? 3);
            return $cmp !== 0 ? $cmp : (($a['avg_score'] ?? 999) <=> ($b['avg_score'] ?? 999));
        });
        $priorityStudents = array_slice($priorityStudents, 0, 3);

        $school = $data['school'] ?? ['name' => 'SMK 1', 'kkm_default' => 75];
        $todayLabel = $now->copy()->locale('id')->translatedFormat('d F Y');
        $riskModelBadge = $store->getRiskModelBadgeData($data);

        return view('teacher.dashboard', [
            'school' => $school,
            'todayLabel' => $todayLabel,
            'riskModelBadge' => $riskModelBadge,
            'teacher' => $teacher,
            'activeTab' => $activeTab,
            'filterClass' => $filterClass,
            'classes' => $classes,
            'classSummaries' => $classSummaries,
            'students' => $students,
            'usersById' => $usersById,
            'selectedClass' => $selectedClass,
            'classStudents' => $classStudents,
            'selectedStudent' => $selectedStudent,
            'selectedStudentRisk' => $selectedStudentRisk,
            'drillGradeChart' => $drillGradeChart,
            'drillAttChart' => $drillAttChart,
            'studentReports' => $studentReports,
            'allReports' => $reports,
            'reportCounts' => $reportCounts,
            'assignments' => $assignments,
            'grades' => $grades,
            'attendance' => $attendance,
            'participation' => $participation,
            'reflections' => $reflections,
            'submissions' => $submissions,
            'submissionStats' => $submissionStats,
            'semesterChart' => $semesterChart,
            'riskHeatmap' => $riskHeatmap,
            'priorityStudents' => $priorityStudents,
            'metrics' => [
                'total_classes' => count($classes),
                'total_students' => count($students),
                'overall_avg' => $scopedAvg,
                'attendance_rate' => $overallAttendanceRate,
                'pending_reports' => $pendingReportsCount,
                'high_risk_count' => $highRiskCount,
            ],
            'overviewChart' => [
                'labels' => $overviewChartLabels,
                'averages' => $overviewChartAverages,
                'kkm' => (int) ($school['kkm_default'] ?? 75),
            ],
        ]);
    }

    public function createClass(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'subject' => ['required', 'string', 'max:60'],
            'grade_level' => ['required', 'string', 'max:30'],
            'schedule' => ['required', 'string', 'max:80'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $data = $store->read();
        $teacher = $request->session()->get('rs_user');
        $code = $store->generateUniqueClassCode($data);

        $data['classes'][] = [
            'id' => 'cls_' . strtolower(Str::random(6)),
            'name' => trim($validated['name']),
            'subject' => trim($validated['subject']),
            'grade_level' => trim($validated['grade_level']),
            'schedule' => trim($validated['schedule']),
            'room' => trim($validated['room'] ?? 'Lab Multimedia'),
            'code' => $code,
            'is_locked' => false,
            'teacher_id' => $teacher['id'],
            'student_ids' => [],
            'created_at' => Carbon::now()->toIso8601String(),
        ];

        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])
            ->with('success', "Kelas baru berhasil dibuat dengan kode {$code}.");
    }

    public function toggleClassLock(string $classId, RuangSekolahStore $store)
    {
        $data = $store->read();
        $msg = 'Status kelas diperbarui.';
        foreach ($data['classes'] as &$cls) {
            if ($cls['id'] === $classId) {
                $cls['is_locked'] = !$cls['is_locked'];
                $msg = $cls['is_locked'] ? "Kode kelas {$cls['code']} dikunci." : "Kode kelas {$cls['code']} dibuka.";
                break;
            }
        }
        unset($cls);
        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])->with('success', $msg);
    }

    public function resetClassCode(string $classId, RuangSekolahStore $store)
    {
        $data = $store->read();
        $newCode = $store->generateUniqueClassCode($data);
        foreach ($data['classes'] as &$cls) {
            if ($cls['id'] === $classId) {
                $cls['code'] = $newCode;
                break;
            }
        }
        unset($cls);
        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])
            ->with('success', "Kode kelas direset menjadi {$newCode}.");
    }

    public function createAssignment(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'string'],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'type' => ['required', 'in:Tugas,Kuis,Praktikum,Ujian'],
            'due_date' => ['required', 'date'],
            'kkm' => ['required', 'integer', 'min:50', 'max:100'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:5'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $data = $store->read();
        $data['assignments'][] = [
            'id' => 'asg_' . strtolower(Str::random(6)),
            'class_id' => $validated['class_id'],
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'due_date' => $validated['due_date'],
            'kkm' => (int) $validated['kkm'],
            'weight' => (int) ($validated['weight'] ?? 3),
            'description' => trim($validated['description'] ?? 'Kerjakan sesuai panduan kelas.'),
            'created_at' => Carbon::now()->toIso8601String(),
        ];

        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])
            ->with('success', 'Tugas dan tenggat diteruskan ke Student Hub.');
    }

    public function saveGrade(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'string'],
            'student_id' => ['required', 'string'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:300'],
        ]);

        $data = $store->read();
        $assignment = null;
        foreach ($data['assignments'] as $a) {
            if ($a['id'] === $validated['assignment_id']) {
                $assignment = $a;
                break;
            }
        }
        if (!$assignment) {
            return back()->with('error', 'Penilaian tidak ditemukan.');
        }

        $updated = false;
        foreach ($data['grades'] as &$g) {
            if ($g['assignment_id'] === $validated['assignment_id'] && $g['student_id'] === $validated['student_id']) {
                $g['score'] = (int) $validated['score'];
                $g['feedback'] = trim($validated['feedback'] ?? '');
                $g['graded_at'] = Carbon::now()->toIso8601String();
                $updated = true;
                break;
            }
        }
        unset($g);

        if (!$updated) {
            $data['grades'][] = [
                'id' => 'grd_' . strtolower(Str::random(6)),
                'assignment_id' => $validated['assignment_id'],
                'student_id' => $validated['student_id'],
                'score' => (int) $validated['score'],
                'feedback' => trim($validated['feedback'] ?? ''),
                'graded_at' => Carbon::now()->toIso8601String(),
            ];
        }

        $kkm = (int) ($assignment['kkm'] ?? 75);
        $extraMsg = '';
        if ((int) $validated['score'] < $kkm) {
            $student = $store->findUserById($validated['student_id']);
            $sName = $student['name'] ?? 'Siswa';
            $risk = $store->evaluateStudentRisk($data, $validated['student_id'], $assignment['class_id']);
            $riskLabel = in_array($risk['risk_level'] ?? '', ['Rendah', 'Sedang', 'Tinggi'], true) ? $risk['risk_level'] : 'Sedang';
            $attTxt = $risk['attendance_rate'] !== null ? "{$risk['attendance_rate']}%" : 'belum tercatat';
            $partTxt = $risk['participation_score'] !== null ? (string) $risk['participation_score'] : 'belum tercatat';
            $store->createAnalysisReport(
                $data,
                $validated['student_id'],
                $assignment['class_id'],
                "Perhatian Khusus: {$assignment['title']} ({$validated['score']}/{$kkm})",
                "{$sName} memperoleh nilai {$validated['score']} pada {$assignment['title']} (di bawah KKM {$kkm}). Tingkat risiko sistem ({$risk['method']}): {$risk['risk_level']}.",
                $risk['recommendation'] ?: "Lakukan sesi latihan terfokus 30 menit pada materi {$assignment['title']} dan pantau pengerjaan tugas berikutnya.",
                "Meningkatkan penguasaan materi {$assignment['title']} hingga melampaui KKM {$kkm}.",
                "Kehadiran tercatat {$attTxt} dengan partisipasi {$partTxt}.",
                $riskLabel,
                $risk
            );
            $extraMsg = ' Draf analisis risiko masuk ke antrean Verifikasi Risiko.';
        }

        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])
            ->with('success', 'Nilai siswa disimpan.' . $extraMsg);
    }

    public function saveNonAcademic(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'string'],
            'class_id' => ['required', 'string'],
            'attendance_status' => ['required', 'in:Hadir,Izin,Alpha'],
            'participation_score' => ['required', 'integer', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:250'],
        ]);

        $data = $store->read();
        $now = Carbon::now();

        $data['attendance'][] = [
            'id' => 'att_' . strtolower(Str::random(6)),
            'student_id' => $validated['student_id'],
            'class_id' => $validated['class_id'],
            'date' => $now->format('Y-m-d'),
            'time' => $now->format('H:i'),
            'status' => $validated['attendance_status'],
            'note' => trim($validated['note'] ?? 'Dicatat oleh guru pengampu.'),
        ];

        $data['participation'][] = [
            'id' => 'prt_' . strtolower(Str::random(6)),
            'student_id' => $validated['student_id'],
            'class_id' => $validated['class_id'],
            'score' => (int) $validated['participation_score'],
            'note' => trim($validated['note'] ?? 'Observasi keaktifan kelas.'),
            'recorded_at' => $now->toIso8601String(),
        ];

        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'attendance'])
            ->with('success', 'Data kehadiran dan partisipasi siswa berhasil diperbarui.');
    }

    public function importCsv(Request $request, RuangSekolahStore $store)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'import_type' => ['required', 'in:grades,non_academic'],
        ]);

        $data = $store->read();
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (!$handle) {
            return back()->with('error', 'File CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle);
        $imported = 0;
        $now = Carbon::now();

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $studentEmail = strtolower(trim($row[0]));
            $student = null;
            foreach ($data['users'] as $u) {
                if (strtolower($u['email']) === $studentEmail && $u['role'] === 'student') {
                    $student = $u;
                    break;
                }
            }
            if (!$student) {
                continue;
            }

            if ($request->input('import_type') === 'grades') {
                $asgId = trim($row[1]);
                $score = max(0, min(100, (int) $row[2]));
                $feedback = trim($row[3] ?? 'Diimpor via CSV.');
                $data['grades'][] = [
                    'id' => 'grd_' . strtolower(Str::random(6)),
                    'assignment_id' => $asgId ?: ($data['assignments'][0]['id'] ?? 'asg_01'),
                    'student_id' => $student['id'],
                    'score' => $score,
                    'feedback' => $feedback,
                    'graded_at' => $now->toIso8601String(),
                ];
                $imported++;
            } else {
                $classId = trim($row[1]) ?: ($data['classes'][0]['id'] ?? 'cls_rpl1');
                $status = in_array(trim($row[2]), ['Hadir', 'Izin', 'Alpha'], true) ? trim($row[2]) : 'Hadir';
                $partScore = max(0, min(100, (int) ($row[3] ?? 80)));
                $data['attendance'][] = [
                    'id' => 'att_' . strtolower(Str::random(6)),
                    'student_id' => $student['id'],
                    'class_id' => $classId,
                    'date' => $now->format('Y-m-d'),
                    'time' => $now->format('H:i'),
                    'status' => $status,
                    'note' => 'Diimpor via CSV.',
                ];
                $data['participation'][] = [
                    'id' => 'prt_' . strtolower(Str::random(6)),
                    'student_id' => $student['id'],
                    'class_id' => $classId,
                    'score' => $partScore,
                    'note' => 'Diimpor via CSV.',
                    'recorded_at' => $now->toIso8601String(),
                ];
                $imported++;
            }
        }
        fclose($handle);

        $store->write($data);

        return redirect()->route('teacher.dashboard', ['tab' => 'classes'])
            ->with('success', "Berhasil mengimpor {$imported} baris data dari CSV.");
    }

    public function downloadCsvTemplate()
    {
        $csv = "student_email,assignment_or_class_id,score_or_status,feedback_or_participation\n"
             . "dimas.pratama@gmail.com,asg_03,82,Pengerjaan rapi dan tepat waktu\n"
             . "nadia.kusuma@gmail.com,asg_03,94,Sangat baik\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_impor_ruangsekolah.csv"',
        ]);
    }

    public function createReport(Request $request, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'string'],
            'class_id' => ['required', 'string'],
            'title' => ['required', 'string', 'min:4', 'max:120'],
            'message' => ['required', 'string', 'min:6', 'max:400'],
            'action_steps' => ['required', 'string', 'min:6', 'max:400'],
            'goal' => ['required', 'string', 'min:6', 'max:300'],
            'achievement' => ['required', 'string', 'min:6', 'max:300'],
            'risk_level' => ['required', 'in:Rendah,Sedang,Tinggi'],
        ]);

        $data = $store->read();
        $store->createAnalysisReport(
            $data,
            $validated['student_id'],
            $validated['class_id'],
            trim($validated['title']),
            trim($validated['message']),
            trim($validated['action_steps']),
            trim($validated['goal']),
            trim($validated['achievement']),
            $validated['risk_level']
        );
        $store->write($data);

        return redirect()->route('teacher.dashboard', [
            'tab' => 'verification',
            'class_id' => $validated['class_id'],
            'student_id' => $validated['student_id'],
        ])->with('success', 'Draf laporan analisis ditambahkan ke antrean tinjauan.');
    }

    public function handleReportAction(Request $request, string $reportId, RuangSekolahStore $store)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,adjust,cancel'],
            'final_risk_level' => ['required_if:action,adjust', 'nullable', 'in:Rendah,Sedang,Tinggi'],
            'override_risk_level' => ['nullable', 'in:Rendah,Sedang,Tinggi'],
            'teacher_note' => ['required_if:action,adjust', 'nullable', 'string', 'max:400'],
            'action_steps' => ['nullable', 'string', 'max:400'],
        ]);

        $data = $store->read();
        $now = Carbon::now()->toIso8601String();
        $msg = 'Keputusan verifikasi diproses.';

        foreach ($data['reports'] as &$r) {
            if ($r['id'] !== $reportId) {
                continue;
            }

            // Ambil fitur nyata (dari snapshot laporan atau evaluasi live; tidak pernah mengarang angka)
            $snap = $r['input_snapshot'] ?? null;
            if (!is_array($snap) || !isset($snap['avg_score'], $snap['attendance_rate'], $snap['participation_score'])) {
                $live = $store->evaluateStudentRisk($data, $r['student_id'], $r['class_id'] ?? null);
                $snap = [
                    'avg_score' => $live['avg_score'],
                    'attendance_rate' => $live['attendance_rate'],
                    'participation_score' => $live['participation_score'],
                ];
            }
            $hasCompleteFeatures = $snap['avg_score'] !== null
                && $snap['attendance_rate'] !== null
                && $snap['participation_score'] !== null;

            if ($validated['action'] === 'approve') {
                $systemRisk = $r['system_risk_level'] ?? $r['risk_level'] ?? 'Sedang';
                $r['status'] = 'approved';
                $r['status_label'] = 'Terverifikasi Guru';
                $r['verified_at'] = $now;
                if (!empty($validated['teacher_note'])) {
                    $r['teacher_note'] = trim($validated['teacher_note']);
                }
                if ($hasCompleteFeatures) {
                    $store->upsertLabeledTrainingSample(
                        $data,
                        $r['id'],
                        (float) $snap['avg_score'],
                        (float) $snap['attendance_rate'],
                        (float) $snap['participation_score'],
                        $systemRisk,
                        'approve'
                    );
                }
                $msg = 'Laporan disetujui dengan label Terverifikasi Guru dan diteruskan ke Orang Tua serta Siswa.';
            } elseif ($validated['action'] === 'adjust') {
                $finalRisk = $validated['final_risk_level'];
                $r['status'] = 'adjusted';
                $r['status_label'] = 'Terverifikasi Guru (Disesuaikan)';
                $r['risk_level'] = $finalRisk;
                $r['verified_at'] = $now;
                if (!empty($validated['action_steps'])) {
                    $r['action_steps'] = trim($validated['action_steps']);
                }
                $r['teacher_note'] = trim((string) $validated['teacher_note']);
                if ($hasCompleteFeatures) {
                    $store->upsertLabeledTrainingSample(
                        $data,
                        $r['id'],
                        (float) $snap['avg_score'],
                        (float) $snap['attendance_rate'],
                        (float) $snap['participation_score'],
                        $finalRisk,
                        'adjust'
                    );
                }
                $msg = "Penyesuaian guru (Risiko {$finalRisk}) disimpan dengan label Terverifikasi Guru dan diteruskan ke Orang Tua serta Siswa.";
            } elseif ($validated['action'] === 'cancel') {
                $r['status'] = 'cancelled';
                $r['status_label'] = 'Dibatalkan (Evaluasi Ulang)';
                $r['reanalyze_requested'] = true;
                $r['teacher_note'] = trim($validated['teacher_note'] ?? 'Dibatalkan guru dan dikembalikan untuk evaluasi ulang.');
                if (!empty($validated['override_risk_level']) && $hasCompleteFeatures) {
                    $store->upsertLabeledTrainingSample(
                        $data,
                        $r['id'],
                        (float) $snap['avg_score'],
                        (float) $snap['attendance_rate'],
                        (float) $snap['participation_score'],
                        $validated['override_risk_level'],
                        'cancel_override'
                    );
                    $msg = "Laporan dibatalkan (tidak diteruskan) dan label pengganti ({$validated['override_risk_level']}) disimpan ke data latih.";
                } else {
                    $msg = 'Laporan dibatalkan, tidak diteruskan ke Orang Tua maupun Siswa, dan ditandai untuk evaluasi ulang.';
                }
            }
            break;
        }
        unset($r);

        $store->write($data);

        return back()->with('success', $msg);
    }

    public function checkEscalation(RuangSekolahStore $store)
    {
        $count = $store->runEscalation(false);
        $msg = $count > 0
            ? "{$count} laporan melewati batas 48 jam telah diteruskan otomatis dengan label Belum Diverifikasi Guru."
            : 'Seluruh laporan pending masih dalam batas waktu tinjauan 48 jam.';

        return back()->with('success', $msg);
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