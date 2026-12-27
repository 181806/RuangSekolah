<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

class RuangSekolahStore
{
    private string $filePath;
    private RiskAnalyticsService $analytics;

    public function __construct(?RiskAnalyticsService $analytics = null, ?string $filePath = null)
    {
        $this->analytics = $analytics ?? new RiskAnalyticsService();
        $this->filePath = $filePath ?? storage_path('app/ruangsekolah_smk1_data.json');
    }

    public function getRiskAnalytics(): RiskAnalyticsService
    {
        return $this->analytics;
    }

    public function read(): array
    {
        if (!file_exists($this->filePath)) {
            $seed = $this->defaultData();
            $this->write($seed);
            return $seed;
        }

        $raw = file_get_contents($this->filePath);
        $decoded = json_decode($raw ?: '', true);

        if (!is_array($decoded) || empty($decoded['users'])) {
            $seed = $this->defaultData();
            $this->write($seed);
            return $seed;
        }

        return $decoded;
    }

    public function write(array $data): void
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($this->filePath, $json, LOCK_EX);
    }

    public function findUserByEmail(string $email): ?array
    {
        $data = $this->read();
        foreach ($data['users'] as $user) {
            if (strtolower($user['email']) === strtolower(trim($email))) {
                return $user;
            }
        }
        return null;
    }

    public function findUserById(string $id): ?array
    {
        $data = $this->read();
        foreach ($data['users'] as $user) {
            if ($user['id'] === $id) {
                return $user;
            }
        }
        return null;
    }

    public function verifyPassword(array $user, string $plainPassword): bool
    {
        $stored = $user['password'] ?? '';
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plainPassword, $stored);
        }
        return hash_equals($stored, $plainPassword);
    }

    public function registerUser(array $payload): array
    {
        $data = $this->read();
        $email = strtolower(trim($payload['email']));

        foreach ($data['users'] as $existing) {
            if (strtolower($existing['email']) === $email) {
                return ['ok' => false, 'message' => 'Email sudah terdaftar. Silakan masuk menggunakan akun tersebut.'];
            }
        }

        $role = $payload['role'];
        $userId = $role[0] . '_' . strtolower(Str::random(6));
        $newUser = [
            'id' => $userId,
            'name' => trim($payload['name']),
            'email' => $email,
            'password' => password_hash($payload['password'], PASSWORD_BCRYPT),
            'role' => $role,
            'subject' => $role === 'teacher' ? trim($payload['subject'] ?? 'Dasar Desain Grafis') : null,
            'parent_link_code' => $role === 'student' ? $this->generateUniqueParentCode($data) : null,
            'linked_student_ids' => [],
            'created_at' => Carbon::now()->toIso8601String(),
        ];

        $warnings = [];

        if ($role === 'student' && !empty($payload['class_code'])) {
            $code = strtoupper(trim($payload['class_code']));
            $joined = false;
            foreach ($data['classes'] as &$cls) {
                if (strtoupper($cls['code']) === $code) {
                    if ($cls['is_locked']) {
                        $warnings[] = "Kode kelas {$code} sedang dikunci oleh guru.";
                    } else {
                        if (!in_array($userId, $cls['student_ids'], true)) {
                            $cls['student_ids'][] = $userId;
                        }
                        $joined = true;
                    }
                    break;
                }
            }
            unset($cls);
            if (!$joined && empty($warnings)) {
                $warnings[] = "Kode kelas {$code} tidak ditemukan. Anda tetap bisa bergabung dari dashboard.";
            }
        }

        if ($role === 'parent' && !empty($payload['parent_code'])) {
            $pCode = strtoupper(trim($payload['parent_code']));
            $foundStudentId = null;
            foreach ($data['users'] as $u) {
                if ($u['role'] === 'student' && strtoupper($u['parent_link_code'] ?? '') === $pCode) {
                    $foundStudentId = $u['id'];
                    break;
                }
            }
            if ($foundStudentId) {
                $newUser['linked_student_ids'][] = $foundStudentId;
            } else {
                $warnings[] = "Kode Tautan Anak {$pCode} tidak ditemukan. Anda dapat menautkan anak di Portal Orang Tua.";
            }
        }

        $data['users'][] = $newUser;
        $this->write($data);

        return [
            'ok' => true,
            'user' => $newUser,
            'warning' => implode(' ', $warnings),
        ];
    }

    public function generateUniqueClassCode(array $data): string
    {
        $existing = array_map(fn ($c) => strtoupper($c['code']), $data['classes']);
        do {
            $code = 'RS-' . strtoupper(Str::random(4));
        } while (in_array($code, $existing, true));

        return $code;
    }

    public function generateUniqueParentCode(array $data): string
    {
        $existing = array_filter(array_map(fn ($u) => strtoupper($u['parent_link_code'] ?? ''), $data['users']));
        do {
            $code = 'WALI-' . strtoupper(Str::random(4));
        } while (in_array($code, $existing, true));

        return $code;
    }

    /**
     * AI Analytics Engine: Evaluates academic risk via RiskAnalyticsService (Fuzzy Mamdani / Random Forest).
     * Never invents default numbers when any of the 3 required inputs is missing.
     */
    public function evaluateStudentRisk(array $data, string $studentId, ?string $classId = null): array
    {
        $grades = $this->getStudentGrades($data, $studentId);
        if ($classId) {
            $grades = array_values(array_filter($grades, fn ($g) => $g['class_id'] === $classId));
        }
        $avgScore = count($grades) > 0
            ? round(array_sum(array_column($grades, 'score')) / count($grades), 1)
            : null;

        $attendanceRows = array_values(array_filter($data['attendance'] ?? [], function ($a) use ($studentId, $classId) {
            return ($a['student_id'] ?? '') === $studentId && (!$classId || ($a['class_id'] ?? '') === $classId);
        }));
        $totalAtt = count($attendanceRows);
        $presentAtt = count(array_filter($attendanceRows, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
        $attendanceRate = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100, 1) : null;

        $participationRows = array_values(array_filter($data['participation'] ?? [], function ($p) use ($studentId, $classId) {
            return ($p['student_id'] ?? '') === $studentId && (!$classId || ($p['class_id'] ?? '') === $classId);
        }));
        $avgParticipation = count($participationRows) > 0
            ? round(array_sum(array_column($participationRows, 'score')) / count($participationRows), 1)
            : null;

        return $this->analytics->evaluate($avgScore, $attendanceRate, $avgParticipation);
    }

    /**
     * Menyimpan atau memperbarui tepat satu data latih berlabel per report_id.
     */
    public function upsertLabeledTrainingSample(
        array &$data,
        string $reportId,
        float $avgScore,
        float $attendanceRate,
        float $participationScore,
        string $finalRiskLevel,
        string $sourceAction
    ): void {
        if (!in_array($finalRiskLevel, RiskAnalyticsService::CLASSES, true)) {
            return;
        }
        $data['labeled_training_data'] = $data['labeled_training_data'] ?? [];
        $entry = [
            'report_id' => $reportId,
            'avg_score' => round($avgScore, 2),
            'attendance_rate' => round($attendanceRate, 2),
            'participation_score' => round($participationScore, 2),
            'final_risk_level' => $finalRiskLevel,
            'source_action' => $sourceAction,
            'updated_at' => Carbon::now()->toIso8601String(),
        ];

        foreach ($data['labeled_training_data'] as &$row) {
            if (($row['report_id'] ?? '') === $reportId) {
                $row = $entry;
                unset($row);
                return;
            }
        }
        unset($row);

        $data['labeled_training_data'][] = $entry;
    }

    public function getRiskModelBadgeData(array $data): array
    {
        $labeled = $data['labeled_training_data'] ?? [];
        $summary = $this->analytics->summarizeTrainingData($labeled);
        $mode = $this->analytics->getActiveModeInfo();
        $badgeText = sprintf(
            'Mode Aktif: %s | Data Latih: %d/%d (Rendah %d/%d, Sedang %d/%d, Tinggi %d/%d)',
            $mode['method'],
            $summary['total'],
            $summary['min_total'],
            $summary['counts']['Rendah'],
            $summary['min_per_class'],
            $summary['counts']['Sedang'],
            $summary['min_per_class'],
            $summary['counts']['Tinggi'],
            $summary['min_per_class']
        );

        return [
            'method' => $mode['method'],
            'model_version' => $mode['model_version'],
            'active_rf' => $mode['active_rf'],
            'summary' => $summary,
            'badge_text' => $badgeText,
        ];
    }

    public function buildAttendanceSeries(array $data, string $studentId, ?string $classId = null): array
    {
        $rows = array_values(array_filter($data['attendance'], function ($a) use ($studentId, $classId) {
            return $a['student_id'] === $studentId && (!$classId || $a['class_id'] === $classId);
        }));

        usort($rows, fn ($a, $b) => strcmp($a['date'], $b['date']));

        $labels = [];
        $values = [];
        $runningPresent = 0;
        foreach ($rows as $idx => $r) {
            if ($r['status'] === 'Hadir') {
                $runningPresent++;
            }
            $labels[] = Carbon::parse($r['date'])->format('d M');
            $values[] = round(($runningPresent / ($idx + 1)) * 100);
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    public function runEscalation(bool $forceAll = false, ?string $specificReportId = null): int
    {
        $data = $this->read();
        $now = Carbon::now();
        $escalatedCount = 0;

        foreach ($data['reports'] as &$report) {
            if ($specificReportId !== null && $report['id'] !== $specificReportId) {
                continue;
            }
            if ($report['status'] !== 'pending') {
                continue;
            }

            $createdAt = Carbon::parse($report['created_at']);
            $hoursElapsed = (int) floor($createdAt->diffInHours($now));

            if ($forceAll || $hoursElapsed >= 48) {
                if ($forceAll && $hoursElapsed < 48) {
                    $report['created_at'] = $now->copy()->subHours(50)->toIso8601String();
                }
                $report['status'] = 'escalated';
                $report['status_label'] = 'Belum Diverifikasi Guru (Eskalasi Otomatis >48 Jam)';
                $report['escalated_at'] = $now->toIso8601String();
                $report['teacher_note'] = $report['teacher_note'] ?: 'Diteruskan otomatis oleh sistem setelah melampaui batas tinjauan 48 jam.';
                $escalatedCount++;
            }
        }
        unset($report);

        if ($escalatedCount > 0) {
            $this->write($data);
        }

        return $escalatedCount;
    }

    public function createAnalysisReport(
        array &$data,
        string $studentId,
        string $classId,
        string $title,
        string $message,
        string $actionSteps,
        string $goal,
        string $achievement,
        string $riskLevel = 'Tinggi',
        ?array $riskEval = null
    ): void {
        $eval = $riskEval ?? $this->evaluateStudentRisk($data, $studentId, $classId);
        $systemRisk = in_array($eval['risk_level'] ?? '', RiskAnalyticsService::CLASSES, true)
            ? $eval['risk_level']
            : $riskLevel;

        $data['reports'][] = [
            'id' => 'rep_' . strtolower(Str::random(6)),
            'student_id' => $studentId,
            'class_id' => $classId,
            'title' => $title,
            'message' => $message,
            'action_steps' => $actionSteps,
            'goal' => $goal,
            'achievement' => $achievement,
            'risk_level' => $riskLevel,
            'system_risk_level' => $systemRisk,
            'risk_score' => $eval['score'] ?? null,
            'risk_method' => $eval['method'] ?? 'Fuzzy Mamdani',
            'model_version' => $eval['model_version'] ?? RiskAnalyticsService::FUZZY_VERSION,
            'input_snapshot' => [
                'avg_score' => $eval['avg_score'] ?? null,
                'attendance_rate' => $eval['attendance_rate'] ?? null,
                'participation_score' => $eval['participation_score'] ?? null,
            ],
            'teacher_note' => '',
            'status' => 'pending',
            'status_label' => 'Menunggu Tinjauan Guru',
            'reanalyze_requested' => false,
            'created_at' => Carbon::now()->toIso8601String(),
            'verified_at' => null,
            'escalated_at' => null,
            'parent_acknowledged' => false,
            'parent_reply' => '',
            'parent_replied_at' => null,
        ];
    }

    public function getStudentClasses(array $data, string $studentId): array
    {
        return array_values(array_filter($data['classes'], fn ($c) => in_array($studentId, $c['student_ids'], true)));
    }

    public function getStudentGrades(array $data, string $studentId): array
    {
        $assignmentsById = [];
        foreach ($data['assignments'] as $a) {
            $assignmentsById[$a['id']] = $a;
        }
        $classesById = [];
        foreach ($data['classes'] as $c) {
            $classesById[$c['id']] = $c;
        }

        $result = [];
        foreach ($data['grades'] as $g) {
            if ($g['student_id'] !== $studentId) {
                continue;
            }
            $assignment = $assignmentsById[$g['assignment_id']] ?? null;
            $class = $assignment ? ($classesById[$assignment['class_id']] ?? null) : null;
            $result[] = array_merge($g, [
                'assignment_title' => $assignment['title'] ?? 'Penilaian',
                'assignment_type' => $assignment['type'] ?? 'Tugas',
                'kkm' => (int) ($assignment['kkm'] ?? 75),
                'class_id' => $class['id'] ?? '',
                'class_name' => $class['name'] ?? '-',
                'subject' => $class['subject'] ?? '-',
            ]);
        }

        usort($result, fn ($a, $b) => strcmp($a['graded_at'] ?? '', $b['graded_at'] ?? ''));
        return $result;
    }

    public function resolveTaskProgress(?array $submission): int
    {
        if (!$submission) {
            return 0;
        }
        if (isset($submission['progress']) && is_numeric($submission['progress'])) {
            return max(0, min(100, (int) $submission['progress']));
        }
        return match ($submission['status'] ?? 'Belum Mulai') {
            'Selesai' => 100,
            'Dikerjakan' => 50,
            default => 0,
        };
    }

    /**
     * Smart Scheduler berbasis SAW (Simple Additive Weighting) dengan bobot ROC:
     * w1 = 0.61 (x1 = max(1, sisa hari), cost), w2 = 0.28 (x2 = weight 1-5, benefit), w3 = 0.11 (x3 = 100 - progres, benefit).
     * Hanya tugas dengan progres < 100 yang dihitung.
     */
    public function buildSmartSchedule(array $data, string $studentId, ?Carbon $referenceDate = null): array
    {
        $studentClasses = $this->getStudentClasses($data, $studentId);
        $classIds = array_column($studentClasses, 'id');
        $classesById = [];
        foreach ($studentClasses as $c) {
            $classesById[$c['id']] = $c;
        }

        $activities = array_values(array_filter(
            $data['schedules'] ?? [],
            fn ($s) => ($s['student_id'] ?? '') === $studentId
        ));

        $subByAsg = [];
        foreach ($data['submissions'] ?? [] as $sub) {
            if (($sub['student_id'] ?? '') === $studentId) {
                $subByAsg[$sub['assignment_id']] = $sub;
            }
        }

        $today = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $candidates = [];

        foreach ($data['assignments'] ?? [] as $a) {
            if (!in_array($a['class_id'] ?? '', $classIds, true)) {
                continue;
            }
            $sub = $subByAsg[$a['id']] ?? null;
            $progress = $this->resolveTaskProgress($sub);
            if ($progress >= 100) {
                continue;
            }

            $due = Carbon::parse($a['due_date'] ?? $today->format('Y-m-d'))->startOfDay();
            $daysLeft = (int) $today->diffInDays($due, false);
            $x1 = max(1, $daysLeft); // cost; tugas terlambat = 1
            $x2 = max(1, min(5, (int) ($a['weight'] ?? 3))); // benefit; bawaan 3
            $x3 = 100 - $progress; // benefit; selalu >= 1

            $statusLabel = $sub['status'] ?? ($progress === 0 ? 'Belum Mulai' : 'Dikerjakan');
            $subject = $classesById[$a['class_id']]['subject'] ?? 'Umum';

            $candidates[] = [
                'assignment_id' => $a['id'],
                'class_id' => $a['class_id'],
                'subject' => $subject,
                'title' => $a['title'],
                'type' => $a['type'] ?? 'Tugas',
                'due_date' => $a['due_date'] ?? '',
                'weight' => $x2,
                'progress' => $progress,
                'status' => $statusLabel,
                'days_left' => $daysLeft,
                'x1' => $x1,
                'x2' => $x2,
                'x3' => $x3,
            ];
        }

        $priorityTasks = [];
        if (!empty($candidates)) {
            $minX1 = min(array_column($candidates, 'x1'));
            $maxX2 = max(array_column($candidates, 'x2'));
            $maxX3 = max(array_column($candidates, 'x3'));

            foreach ($candidates as $c) {
                $r1 = $minX1 / $c['x1'];
                $r2 = $c['x2'] / $maxX2;
                $r3 = $c['x3'] / $maxX3;
                $v = round((0.61 * $r1) + (0.28 * $r2) + (0.11 * $r3), 4);
                $prio = $v >= 0.75 ? 'Tinggi' : ($v >= 0.45 ? 'Sedang' : 'Rendah');
                $dueNote = $c['days_left'] < 0
                    ? 'Terlewat ' . abs($c['days_left']) . ' hari'
                    : ($c['days_left'] === 0 ? 'Tenggat hari ini' : 'Sisa ' . $c['days_left'] . ' hari');
                $slotLabel = $c['days_left'] <= 1
                    ? 'Kerjakan Hari Ini • 45 menit'
                    : ($c['days_left'] <= 3 ? 'Prioritas Pekan Ini • 40 menit' : "Jadwal Pekan Ini • {$dueNote}");

                $priorityTasks[] = array_merge($c, [
                    'r1' => round($r1, 4),
                    'r2' => round($r2, 4),
                    'r3' => round($r3, 4),
                    'saw_score' => $v,
                    'saw_label' => 'Skor SAW: ' . number_format($v, 2, '.', ''),
                    'priority' => $prio,
                    'reason' => "Bobot {$c['weight']}/5 • Progres {$c['progress']}% • {$dueNote}",
                    'slot' => $slotLabel,
                ]);
            }

            usort($priorityTasks, function ($a, $b) {
                $cmp = $b['saw_score'] <=> $a['saw_score'];
                if ($cmp !== 0) {
                    return $cmp;
                }
                $dCmp = $a['x1'] <=> $b['x1'];
                return $dCmp !== 0 ? $dCmp : ($b['x2'] <=> $a['x2']);
            });
        }

        return [
            'priority' => $priorityTasks,
            'activities' => $activities,
        ];
    }

    /**
     * Parent Nudge berbasis Forward Chaining (5 aturan deterministik, bukan LLM).
     * Laporan pending dan cancelled tidak pernah boleh memengaruhi nudge.
     */
    public function buildDynamicParentNudges(array $data, string $studentId, array $visibleReports, ?Carbon $referenceDate = null): array
    {
        // Pertahanan berlapis: hanya terima laporan approved, adjusted, atau escalated
        $allowedStatuses = ['approved', 'adjusted', 'escalated'];
        $safeReports = array_values(array_filter(
            $visibleReports,
            fn ($r) => ($r['student_id'] ?? $studentId) === $studentId && in_array($r['status'] ?? '', $allowedStatuses, true)
        ));
        usort($safeReports, fn ($a, $b) => strcmp(
            $b['verified_at'] ?? $b['escalated_at'] ?? $b['created_at'] ?? '',
            $a['verified_at'] ?? $a['escalated_at'] ?? $a['created_at'] ?? ''
        ));

        // Fakta 1: risk_level HANYA dari laporan visible (approved/adjusted/escalated)
        $latestReport = $safeReports[0] ?? null;
        $riskLevel = $latestReport['risk_level'] ?? null;

        // Fakta 2: attendance_rate (non-risiko, langsung dari catatan kehadiran)
        $attRows = array_values(array_filter($data['attendance'] ?? [], fn ($a) => ($a['student_id'] ?? '') === $studentId));
        $attTotal = count($attRows);
        $attPresent = count(array_filter($attRows, fn ($a) => ($a['status'] ?? '') === 'Hadir'));
        $attendanceRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : null;

        // Fakta 3: has_unverified_report (ada laporan escalated)
        $escalatedReports = array_values(array_filter($safeReports, fn ($r) => ($r['status'] ?? '') === 'escalated'));
        $hasUnverifiedReport = count($escalatedReports) > 0;

        // Fakta 4: urgent_unfinished_tasks (progres < 100 dan tenggat <= 2 hari)
        $schedule = $this->buildSmartSchedule($data, $studentId, $referenceDate);
        $urgentTasks = array_values(array_filter(
            $schedule['priority'],
            fn ($t) => ($t['days_left'] ?? 99) <= 2
        ));

        // Fakta 5: below_kkm_grades (non-risiko)
        $grades = $this->getStudentGrades($data, $studentId);
        $belowKkmGrades = array_values(array_filter($grades, fn ($g) => (int) ($g['score'] ?? 0) < (int) ($g['kkm'] ?? 75)));

        $doneKeys = $data['parent_nudge_done'][$studentId] ?? [];
        $nudges = [];

        // Aturan 1: Risiko Tinggi DAN kehadiran < 80
        if ($riskLevel === 'Tinggi' && $attendanceRate !== null && $attendanceRate < 80.0) {
            $key = 'fc_high_risk_att_' . $studentId;
            $nudges[] = [
                'key' => $key,
                'rule' => 'R1',
                'tag' => 'Prioritas Risiko & Kehadiran',
                'is_temporary' => false,
                'title' => "Tanyakan kendala kehadiran anak ({$attendanceRate}%) dan hubungi wali kelas",
                'detail' => 'Status risiko anak tergolong Tinggi dengan kehadiran di bawah 80%. Diskusikan kendala anak di rumah dan segera koordinasikan dengan wali kelas.',
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        // Aturan 2: Ada tugas belum selesai dengan tenggat <= 2 hari
        if (count($urgentTasks) > 0) {
            $key = 'fc_urgent_tasks_' . $studentId;
            $taskTitles = implode(', ', array_map(fn ($t) => $t['title'], array_slice($urgentTasks, 0, 2)));
            $nudges[] = [
                'key' => $key,
                'rule' => 'R2',
                'tag' => 'Tenggat Mendesak',
                'is_temporary' => false,
                'title' => 'Dampingi anak menyusun jadwal pengerjaan hari ini (' . count($urgentTasks) . ' tugas)',
                'detail' => "Terdapat tugas belum selesai dengan tenggat <= 2 hari: {$taskTitles}.",
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        // Aturan 3: Laporan escalated (> 48 jam)
        if ($hasUnverifiedReport) {
            $firstEsc = $escalatedReports[0];
            $key = 'fc_escalated_' . ($firstEsc['id'] ?? $studentId);
            $nudges[] = [
                'key' => $key,
                'rule' => 'R3',
                'tag' => 'Saran Sementara (Belum Diverifikasi Guru)',
                'is_temporary' => true,
                'title' => 'Saran Sementara (Belum Diverifikasi Guru): Konfirmasi ke guru pengampu',
                'detail' => "Laporan \"{$firstEsc['title']}\" diteruskan otomatis setelah 48 jam. Mohon konfirmasi langsung kepada guru untuk memastikan tindak lanjut terbaik.",
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        // Aturan 4: Ada nilai di bawah KKM
        foreach ($belowKkmGrades as $g) {
            $key = 'kkm_' . $g['assignment_id'];
            $nudges[] = [
                'key' => $key,
                'rule' => 'R4',
                'tag' => 'Dukungan Nilai KKM',
                'is_temporary' => false,
                'title' => "Dampingi latihan {$g['subject']} (Nilai {$g['score']}/{$g['kkm']})",
                'detail' => "Ajak anak berdiskusi ringan selama 25-30 menit mengenai materi {$g['assignment_title']} tanpa menekan angka nilai.",
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        // Aturan 5: Kehadiran >= 90
        if ($attendanceRate !== null && $attendanceRate >= 90.0) {
            $key = 'att_praise_' . $studentId;
            $nudges[] = [
                'key' => $key,
                'rule' => 'R5',
                'tag' => 'Apresiasi Disiplin',
                'is_temporary' => false,
                'title' => "Berikan apresiasi disiplin kehadiran ({$attendanceRate}%)",
                'detail' => 'Sampaikan rasa bangga atas kedisiplinan anak mengikuti pelajaran untuk menjaga semangat belajarnya.',
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        return $nudges;
    }

    private function defaultData(): array
    {
        $now = Carbon::now();

        $users = [
            [
                'id' => 't_budi01',
                'name' => 'Budi Santoso, S.Pd., M.Pd.',
                'email' => 'budi.santoso@gmail.com',
                'password' => 'guru12345',
                'role' => 'teacher',
                'subject' => 'Dasar Desain Grafis',
                'parent_link_code' => null,
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(30)->toIso8601String(),
            ],
            [
                'id' => 's_dimas01',
                'name' => 'Dimas Pratama',
                'email' => 'dimas.pratama@gmail.com',
                'password' => 'siswa1234',
                'role' => 'student',
                'subject' => null,
                'parent_link_code' => 'WALI-DM01',
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(28)->toIso8601String(),
            ],
            [
                'id' => 's_nadia02',
                'name' => 'Nadia Kusuma',
                'email' => 'nadia.kusuma@gmail.com',
                'password' => 'siswa1234',
                'role' => 'student',
                'subject' => null,
                'parent_link_code' => 'WALI-NK02',
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(27)->toIso8601String(),
            ],
            [
                'id' => 'p_ratna01',
                'name' => 'Ibu Ratna Dewi',
                'email' => 'ratna.dewi@gmail.com',
                'password' => 'ortu12345',
                'role' => 'parent',
                'subject' => null,
                'parent_link_code' => null,
                'linked_student_ids' => ['s_dimas01'],
                'created_at' => $now->copy()->subDays(26)->toIso8601String(),
            ],
        ];

        // 18 siswa tambahan X MM 1 (total 20 siswa termasuk s_dimas01 & s_nadia02)
        $mm1ExtraNames = [
            'Alya Rahmawati', 'Bagas Saputra', 'Citra Lestari', 'Daffa Nugroho',
            'Eka Putri Wulandari', 'Fajar Ramadhan', 'Gita Permatasari', 'Hendra Wijaya',
            'Intan Maharani', 'Joko Susilo', 'Kirana Azzahra', 'Luthfi Hakim',
            'Maya Anggraini', 'Naufal Hidayat', 'Olivia Sari', 'Putra Mahendra',
            'Qonita Salsabila', 'Rizky Febrian',
        ];

        // 23 siswa unik X MM 2
        $mm2Names = [
            'Salsa Nabila', 'Taufik Kurniawan', 'Umi Kalsum', 'Vino Bastian',
            'Winda Oktaviani', 'Xavier Pradana', 'Yasmine Azzura', 'Zaki Mubarok',
            'Adinda Puspita', 'Bima Aryasatya', 'Cahya Ningrum', 'Denis Firmansyah',
            'Elsa Safitri', 'Farhan Alfarizi', 'Galih Prakoso', 'Hana Kartika',
            'Ilham Maulana', 'Jihan Fadilah', 'Kevin Sanjaya', 'Larasati Dewi',
            'Muhammad Iqbal', 'Nayla Ramadhani', 'Raka Adriansyah',
        ];

        $mm1Ids = ['s_dimas01', 's_nadia02'];
        foreach ($mm1ExtraNames as $i => $fullName) {
            $num = str_pad((string) ($i + 3), 2, '0', STR_PAD_LEFT);
            $id = "s_mm1_{$num}";
            $slug = Str::slug($fullName, '.');
            $mm1Ids[] = $id;
            $users[] = [
                'id' => $id,
                'name' => $fullName,
                'email' => "{$slug}@gmail.com",
                'password' => 'siswa1234',
                'role' => 'student',
                'subject' => null,
                'parent_link_code' => "WALI-A{$num}",
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(25 - ($i % 5))->toIso8601String(),
            ];
        }

        $mm2Ids = [];
        foreach ($mm2Names as $i => $fullName) {
            $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $id = "s_mm2_{$num}";
            $slug = Str::slug($fullName, '.');
            $mm2Ids[] = $id;
            $users[] = [
                'id' => $id,
                'name' => $fullName,
                'email' => "{$slug}@gmail.com",
                'password' => 'siswa1234',
                'role' => 'student',
                'subject' => null,
                'parent_link_code' => "WALI-B{$num}",
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(24 - ($i % 5))->toIso8601String(),
            ];
        }

        $classes = [
            [
                'id' => 'cls_rpl1',
                'name' => 'X MM 1',
                'subject' => 'Dasar Desain Grafis',
                'grade_level' => 'Kelas X',
                'schedule' => 'Senin & Rabu, 07:30 - 09:30',
                'room' => 'Lab Multimedia 1',
                'code' => 'RS-DDG1',
                'is_locked' => false,
                'teacher_id' => 't_budi01',
                'student_ids' => $mm1Ids,
                'created_at' => $now->copy()->subDays(25)->toIso8601String(),
            ],
            [
                'id' => 'cls_tkj1',
                'name' => 'X MM 2',
                'subject' => 'Dasar Desain Grafis',
                'grade_level' => 'Kelas X',
                'schedule' => 'Selasa & Kamis, 10:00 - 12:00',
                'room' => 'Lab Multimedia 2',
                'code' => 'RS-DDG2',
                'is_locked' => false,
                'teacher_id' => 't_budi01',
                'student_ids' => $mm2Ids,
                'created_at' => $now->copy()->subDays(24)->toIso8601String(),
            ],
        ];

        $assignments = [
            [
                'id' => 'asg_01',
                'class_id' => 'cls_rpl1',
                'title' => 'Kuis Unsur Tata Letak & Prinsip Desain',
                'type' => 'Kuis',
                'due_date' => $now->copy()->subDays(8)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 2,
                'description' => 'Selesaikan 10 soal penerapan garis, bidang, ruang, dan keseimbangan.',
                'created_at' => $now->copy()->subDays(14)->toIso8601String(),
            ],
            [
                'id' => 'asg_02',
                'class_id' => 'cls_rpl1',
                'title' => 'UTS Praktik Tipografi & Warna (CMYK/RGB)',
                'type' => 'Ujian',
                'due_date' => $now->copy()->subDays(3)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 5,
                'description' => 'Rancang poster informasi sekolah dengan hierarki tipografi yang tepat.',
                'created_at' => $now->copy()->subDays(10)->toIso8601String(),
            ],
            [
                'id' => 'asg_03',
                'class_id' => 'cls_rpl1',
                'title' => 'Proyek Desain Poster Digital',
                'type' => 'Tugas',
                'due_date' => $now->copy()->addDays(2)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 4,
                'description' => 'Buat poster kampanye literasi digital menggunakan layout grid.',
                'created_at' => $now->copy()->subDays(2)->toIso8601String(),
            ],
            [
                'id' => 'asg_06',
                'class_id' => 'cls_tkj1',
                'title' => 'Kuis Teori Warna & Resolusi Gambar',
                'type' => 'Kuis',
                'due_date' => $now->copy()->subDays(7)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 2,
                'description' => 'Pahami perbedaan mode warna CMYK/RGB serta DPI untuk cetak dan web.',
                'created_at' => $now->copy()->subDays(13)->toIso8601String(),
            ],
            [
                'id' => 'asg_04',
                'class_id' => 'cls_tkj1',
                'title' => 'Praktikum Ilustrasi Vektor Dasar',
                'type' => 'Praktikum',
                'due_date' => $now->copy()->subDays(3)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 4,
                'description' => 'Tracing objek menggunakan Pen Tool dan pewarnaan gradasi.',
                'created_at' => $now->copy()->subDays(9)->toIso8601String(),
            ],
            [
                'id' => 'asg_05',
                'class_id' => 'cls_tkj1',
                'title' => 'Ujian Praktik Manipulasi Gambar Raster',
                'type' => 'Ujian',
                'due_date' => $now->copy()->addDays(4)->format('Y-m-d'),
                'kkm' => 75,
                'weight' => 5,
                'description' => 'Seleksi objek, masking, dan penyesuaian kontras warna.',
                'created_at' => $now->copy()->subDays(1)->toIso8601String(),
            ],
        ];

        // Profil deterministik untuk distribusi risiko realistis (Tinggi, Sedang, Rendah)
        $highRiskIds = ['s_dimas01', 's_mm1_08', 's_mm1_15', 's_mm2_04', 's_mm2_12', 's_mm2_19'];
        $medRiskIds = ['s_mm1_04', 's_mm1_10', 's_mm1_18', 's_mm1_20', 's_mm2_02', 's_mm2_08', 's_mm2_15', 's_mm2_21', 's_mm2_23'];

        $grades = [];
        $submissions = [];
        $attendance = [];
        $participation = [];

        $grdSeq = 1;
        $subSeq = 1;
        $attSeq = 1;
        $prtSeq = 1;

        $feedbackHigh = [
            'Perlu latihan tambahan pada komposisi dan hierarki visual.',
            'Kontras warna dan ketepatan ukuran huruf masih perlu diperbaiki.',
            'Hasil belum memenuhi kriteria KKM, silakan ikut sesi bimbingan.',
        ];
        $feedbackMed = [
            'Sudah cukup baik, rapikan margin dan konsistensi ruang kosong.',
            'Pemahaman konsep mendekati target, perkuat detail penyelesaian.',
            'Perlu sedikit penyempurnaan pada proporsi dan keterbacaan.',
        ];
        $feedbackSafe = [
            'Eksekusi rapi, komposisi seimbang, dan sesuai panduan.',
            'Sangat baik, kreativitas serta ketepatan teknis menonjol.',
            'Penguasaan materi solid dan hasil mudah dibaca.',
        ];

        $classConfigs = [
            'cls_rpl1' => [
                'ids' => $mm1Ids,
                'graded' => [['asg_01', 8], ['asg_02', 3]],
                'active' => 'asg_03',
                'att_days' => [12, 9, 6, 3, 1],
                'base_hour' => 7,
                'base_min' => 14,
            ],
            'cls_tkj1' => [
                'ids' => $mm2Ids,
                'graded' => [['asg_06', 7], ['asg_04', 3]],
                'active' => 'asg_05',
                'att_days' => [11, 8, 5, 2, 0],
                'base_hour' => 9,
                'base_min' => 48,
            ],
        ];

        foreach ($classConfigs as $classId => $cfg) {
            foreach ($cfg['ids'] as $idx => $sid) {
                $isHigh = in_array($sid, $highRiskIds, true);
                $isMed = in_array($sid, $medRiskIds, true);

                // Nilai & pengumpulan untuk tugas yang sudah dinilai
                foreach ($cfg['graded'] as $gIdx => [$asgId, $daysAgo]) {
                    if ($sid === 's_dimas01') {
                        $score = $gIdx === 0 ? 72 : 66;
                        $fb = $gIdx === 0
                            ? 'Pemahaman prinsip tata letak cukup baik, perhatikan ruang kosong (whitespace).'
                            : 'Kontras warna dan hierarki ukuran huruf masih perlu diperbaiki.';
                    } elseif ($sid === 's_nadia02') {
                        $score = $gIdx === 0 ? 92 : 90;
                        $fb = $gIdx === 0
                            ? 'Analisis prinsip desain sangat tepat dan terstruktur.'
                            : 'Tipografi rapi, kontras warna jelas, dan mudah dibaca.';
                    } elseif ($isHigh) {
                        $score = 58 + (($idx * 3 + $gIdx * 5) % 11); // 58–68
                        $fb = $feedbackHigh[($idx + $gIdx) % count($feedbackHigh)];
                    } elseif ($isMed) {
                        $score = 70 + (($idx * 2 + $gIdx * 3) % 5); // 70–74
                        $fb = $feedbackMed[($idx + $gIdx) % count($feedbackMed)];
                    } else {
                        $score = 80 + (($idx * 3 + $gIdx * 4) % 16); // 80–95
                        $fb = $feedbackSafe[($idx + $gIdx) % count($feedbackSafe)];
                    }

                    $grades[] = [
                        'id' => 'grd_' . str_pad((string) $grdSeq++, 3, '0', STR_PAD_LEFT),
                        'assignment_id' => $asgId,
                        'student_id' => $sid,
                        'score' => $score,
                        'feedback' => $fb,
                        'graded_at' => $now->copy()->subDays($daysAgo)->subMinutes($idx * 7)->toIso8601String(),
                    ];

                    $submissions[] = [
                        'id' => 'sub_' . str_pad((string) $subSeq++, 3, '0', STR_PAD_LEFT),
                        'assignment_id' => $asgId,
                        'student_id' => $sid,
                        'status' => 'Selesai',
                        'note' => 'Sudah dikumpulkan melalui portal kelas.',
                        'updated_at' => $now->copy()->subDays($daysAgo)->subHours(2)->subMinutes($idx * 5)->toIso8601String(),
                    ];
                }

                // Progres tugas aktif (~45% selesai, ~30% dikerjakan, ~25% belum mulai -> total keseluruhan ~80%)
                $activeAsg = $cfg['active'];
                if ($sid === 's_dimas01') {
                    $activeStatus = 'Dikerjakan';
                    $activeNote = 'Sedang menyusun sketsa grid dan palet warna poster.';
                } elseif ($sid === 's_nadia02') {
                    $activeStatus = 'Selesai';
                    $activeNote = 'Berkas final sudah diunggah.';
                } elseif ($isHigh) {
                    $activeStatus = ($idx % 2 === 0) ? 'Belum Mulai' : 'Dikerjakan';
                    $activeNote = $activeStatus === 'Dikerjakan' ? 'Baru memulai draf awal.' : '';
                } elseif ($isMed) {
                    $activeStatus = ($idx % 3 === 0) ? 'Selesai' : (($idx % 3 === 1) ? 'Dikerjakan' : 'Belum Mulai');
                    $activeNote = $activeStatus === 'Selesai' ? 'Sudah dikumpulkan.' : ($activeStatus === 'Dikerjakan' ? 'Sedang revisi tata letak.' : '');
                } else {
                    $mod = $idx % 5;
                    $activeStatus = $mod <= 2 ? 'Selesai' : ($mod === 3 ? 'Dikerjakan' : 'Belum Mulai');
                    $activeNote = $activeStatus === 'Selesai' ? 'Sudah dikumpulkan lebih awal.' : ($activeStatus === 'Dikerjakan' ? 'Tahap penyempurnaan warna.' : '');
                }

                if ($activeStatus !== 'Belum Mulai') {
                    $submissions[] = [
                        'id' => 'sub_' . str_pad((string) $subSeq++, 3, '0', STR_PAD_LEFT),
                        'assignment_id' => $activeAsg,
                        'student_id' => $sid,
                        'status' => $activeStatus,
                        'note' => $activeNote,
                        'updated_at' => $now->copy()->subHours(4 + ($idx * 3) % 36)->toIso8601String(),
                    ];
                }

                // Kehadiran 5 pertemuan terakhir dalam 2 minggu
                foreach ($cfg['att_days'] as $dIdx => $daysAgo) {
                    $status = 'Hadir';
                    $note = 'Hadir tepat waktu.';
                    if ($isHigh) {
                        if ($dIdx === 1) {
                            $status = 'Alpha';
                            $note = 'Tidak hadir tanpa keterangan.';
                        } elseif ($dIdx === 3 && $sid !== 's_dimas01') {
                            $status = 'Alpha';
                            $note = 'Tidak hadir tanpa konfirmasi wali murid.';
                        } elseif ($dIdx === 3 && $sid === 's_dimas01') {
                            $status = 'Izin';
                            $note = 'Izin keperluan keluarga.';
                        }
                    } elseif ($isMed && $dIdx === ($idx % 5)) {
                        $status = 'Izin';
                        $note = 'Izin sakit dengan surat orang tua.';
                    } elseif (!$isHigh && !$isMed && $idx % 9 === 0 && $dIdx === 2) {
                        $status = 'Izin';
                        $note = 'Dispensasi kegiatan sekolah.';
                    }

                    $minute = $cfg['base_min'] + (($idx * 3 + $dIdx * 2) % 24);
                    $hour = $cfg['base_hour'] + intdiv($minute, 60);
                    $minStr = str_pad((string) ($minute % 60), 2, '0', STR_PAD_LEFT);
                    $timeStr = str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':' . $minStr;

                    $attendance[] = [
                        'id' => 'att_' . str_pad((string) $attSeq++, 3, '0', STR_PAD_LEFT),
                        'student_id' => $sid,
                        'class_id' => $classId,
                        'date' => $now->copy()->subDays($daysAgo)->format('Y-m-d'),
                        'time' => $timeStr,
                        'status' => $status,
                        'note' => $note,
                    ];
                }

                // Partisipasi
                if ($sid === 's_dimas01') {
                    $pScore = 68;
                    $pNote = 'Cenderung pasif saat sesi kritik desain dan tipografi.';
                } elseif ($sid === 's_nadia02') {
                    $pScore = 94;
                    $pNote = 'Sangat aktif mempresentasikan konsep desain di depan kelas.';
                } elseif ($isHigh) {
                    $pScore = 62 + ($idx % 8);
                    $pNote = 'Perlu dorongan untuk aktif bertanya saat praktikum.';
                } elseif ($isMed) {
                    $pScore = 71 + ($idx % 7);
                    $pNote = 'Cukup mengikuti diskusi kelompok, perlu lebih inisiatif.';
                } else {
                    $pScore = 82 + ($idx % 14);
                    $pNote = 'Aktif berdiskusi dan membantu rekan saat sesi lab.';
                }

                $participation[] = [
                    'id' => 'prt_' . str_pad((string) $prtSeq++, 3, '0', STR_PAD_LEFT),
                    'student_id' => $sid,
                    'class_id' => $classId,
                    'score' => $pScore,
                    'note' => $pNote,
                    'recorded_at' => $now->copy()->subDays(1 + ($idx % 6))->subMinutes($idx * 11)->toIso8601String(),
                ];
            }
        }

        $reflections = [
            ['id' => 'ref_01', 'student_id' => 's_dimas01', 'class_id' => 'cls_rpl1', 'mood' => 'Butuh Bantuan', 'understanding' => 2, 'note' => 'Masih bingung menentukan kombinasi warna dan ukuran huruf agar poster enak dibaca.', 'created_at' => $now->copy()->subHours(6)->toIso8601String()],
            ['id' => 'ref_02', 'student_id' => 's_mm2_04', 'class_id' => 'cls_tkj1', 'mood' => 'Butuh Bantuan', 'understanding' => 2, 'note' => 'Kesulitan mengontrol handle kurva pada Pen Tool saat tracing objek melengkung.', 'created_at' => $now->copy()->subHours(9)->toIso8601String()],
            ['id' => 'ref_03', 'student_id' => 's_nadia02', 'class_id' => 'cls_rpl1', 'mood' => 'Semangat', 'understanding' => 5, 'note' => 'Materi hierarki tipografi sangat membantu untuk menyusun layout poster.', 'created_at' => $now->copy()->subHours(12)->toIso8601String()],
            ['id' => 'ref_04', 'student_id' => 's_mm1_08', 'class_id' => 'cls_rpl1', 'mood' => 'Lelah', 'understanding' => 2, 'note' => 'Tertinggal materi pertemuan sebelumnya, perlu rangkuman tambahan.', 'created_at' => $now->copy()->subHours(15)->toIso8601String()],
            ['id' => 'ref_05', 'student_id' => 's_mm2_12', 'class_id' => 'cls_tkj1', 'mood' => 'Butuh Bantuan', 'understanding' => 1, 'note' => 'Belum paham perbedaan mode CMYK dan RGB serta cara ekspor resolusi tinggi.', 'created_at' => $now->copy()->subHours(19)->toIso8601String()],
            ['id' => 'ref_06', 'student_id' => 's_mm1_03', 'class_id' => 'cls_rpl1', 'mood' => 'Fokus', 'understanding' => 4, 'note' => 'Sudah paham prinsip keseimbangan simetris dan asimetris.', 'created_at' => $now->copy()->subHours(24)->toIso8601String()],
            ['id' => 'ref_07', 'student_id' => 's_mm2_01', 'class_id' => 'cls_tkj1', 'mood' => 'Semangat', 'understanding' => 5, 'note' => 'Praktikum ilustrasi vektor sangat menyenangkan dan mudah diikuti.', 'created_at' => $now->copy()->subHours(28)->toIso8601String()],
            ['id' => 'ref_08', 'student_id' => 's_mm1_15', 'class_id' => 'cls_rpl1', 'mood' => 'Butuh Bantuan', 'understanding' => 2, 'note' => 'Masih ragu memadukan font sans-serif dan serif pada poster.', 'created_at' => $now->copy()->subHours(33)->toIso8601String()],
            ['id' => 'ref_09', 'student_id' => 's_mm2_19', 'class_id' => 'cls_tkj1', 'mood' => 'Lelah', 'understanding' => 3, 'note' => 'Butuh waktu lebih lama untuk latihan seleksi objek di software desain.', 'created_at' => $now->copy()->subHours(40)->toIso8601String()],
            ['id' => 'ref_10', 'student_id' => 's_mm1_05', 'class_id' => 'cls_rpl1', 'mood' => 'Fokus', 'understanding' => 4, 'note' => 'Grid 12 kolom membuat penataan elemen poster jauh lebih rapi.', 'created_at' => $now->copy()->subHours(46)->toIso8601String()],
        ];

        $schedules = [
            [
                'id' => 'sch_01',
                'student_id' => 's_dimas01',
                'title' => 'Latihan Hierarki Tipografi & Warna (30 Menit)',
                'time_slot' => 'Hari Ini • 16:00 - 16:30',
                'category' => 'Belajar Mandiri',
                'completed' => false,
            ],
            [
                'id' => 'sch_02',
                'student_id' => 's_dimas01',
                'title' => 'Ekskul Desain & Fotografi SMK 1',
                'time_slot' => 'Rabu • 15:30 - 17:00',
                'category' => 'Aktivitas Pribadi',
                'completed' => false,
            ],
            [
                'id' => 'sch_03',
                'student_id' => 's_dimas01',
                'title' => 'Review Prinsip Tata Letak & Grid',
                'time_slot' => 'Kemarin • 19:30 - 20:00',
                'category' => 'Review Materi',
                'completed' => true,
            ],
        ];

        // 5 pending (variasi < 24 jam dan < 48 jam), 2 approved, 1 escalated, 1 cancelled
        $reports = [
            [
                'id' => 'rep_04',
                'student_id' => 's_mm2_04',
                'class_id' => 'cls_tkj1',
                'title' => 'Risiko Tinggi: 2x Alpha & Nilai Vektor di Bawah KKM',
                'message' => 'Vino Bastian tercatat 2 kali Alpha dalam 2 minggu terakhir dengan rata-rata nilai di bawah KKM 75 dan refleksi "Butuh Bantuan" pada materi Pen Tool.',
                'action_steps' => 'Hubungi orang tua untuk konfirmasi kehadiran dan jadwalkan pendampingan praktikum vektor 20 menit sepulang sekolah.',
                'goal' => 'Memulihkan kehadiran di atas 85% dan menuntaskan praktikum ilustrasi vektor.',
                'achievement' => 'Siswa terbuka menyampaikan kendala belajar melalui Reflection Check-in.',
                'risk_level' => 'Tinggi',
                'teacher_note' => '',
                'status' => 'pending',
                'status_label' => 'Menunggu Tinjauan Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(39)->toIso8601String(), // ~9 jam tersisa (< 24 jam)
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_05',
                'student_id' => 's_mm1_08',
                'class_id' => 'cls_rpl1',
                'title' => 'Peringatan Dini: Penurunan Nilai & Kehadiran 60%',
                'message' => 'Hendra Wijaya menunjukkan rata-rata nilai di bawah 70 dan 2 ketidakhadiran tanpa keterangan. Tugas Proyek Desain Poster belum diselesaikan.',
                'action_steps' => 'Lakukan sesi konseling singkat bersama wali kelas dan berikan modul ringkasan tipografi.',
                'goal' => 'Meningkatkan penguasaan materi UTS hingga minimal 75 dan kehadiran konsisten.',
                'achievement' => 'Telah menyelesaikan kedua penilaian sebelumnya meskipun masih perlu remedial.',
                'risk_level' => 'Tinggi',
                'teacher_note' => '',
                'status' => 'pending',
                'status_label' => 'Menunggu Tinjauan Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(31)->toIso8601String(), // ~17 jam tersisa (< 24 jam)
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_02',
                'student_id' => 's_dimas01',
                'class_id' => 'cls_rpl1',
                'title' => 'Sinyal Risiko: Refleksi Pemahaman Rendah & Tenggat Poster',
                'message' => 'Dimas menandai kondisi "Butuh Bantuan" (pemahaman 2/5) menjelang tenggat Proyek Desain Poster Digital 2 hari lagi.',
                'action_steps' => 'Berikan sesi bimbingan singkat 15 menit setelah jam lab untuk mengecek komposisi grid dan palet warna poster.',
                'goal' => 'Proyek poster dapat diselesaikan tepat waktu dengan tata letak yang rapi.',
                'achievement' => 'Progres pengerjaan sudah masuk tahap Dikerjakan dengan sketsa awal selesai.',
                'risk_level' => 'Tinggi',
                'teacher_note' => '',
                'status' => 'pending',
                'status_label' => 'Menunggu Tinjauan Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(18)->toIso8601String(), // ~30 jam tersisa (< 48 jam)
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_06',
                'student_id' => 's_mm2_12',
                'class_id' => 'cls_tkj1',
                'title' => 'Perlu Pendampingan: Pemahaman Teori Warna 1/5',
                'message' => 'Denis Firmansyah mencatat tingkat pemahaman 1/5 pada materi mode warna CMYK/RGB dan ekspor resolusi tinggi.',
                'action_steps' => 'Berikan lembar latihan perbandingan profil warna cetak vs layar sebelum ujian praktik raster.',
                'goal' => 'Siswa mampu memilih mode warna dan resolusi yang tepat secara mandiri.',
                'achievement' => 'Aktif mengisi refleksi sehingga kendala terdeteksi lebih awal.',
                'risk_level' => 'Sedang',
                'teacher_note' => '',
                'status' => 'pending',
                'status_label' => 'Menunggu Tinjauan Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(10)->toIso8601String(), // ~38 jam tersisa
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_03',
                'student_id' => 's_mm1_04',
                'class_id' => 'cls_rpl1',
                'title' => 'Pemantauan: Nilai Mendekati KKM (70–74)',
                'message' => 'Daffa Nugroho memperoleh nilai tepat di bawah KKM 75 pada dua penilaian awal X MM 1 dengan partisipasi cukup.',
                'action_steps' => 'Dorong keaktifan saat sesi kritik desain dan pantau draf proyek poster sebelum tenggat.',
                'goal' => 'Menaikkan rata-rata nilai melampaui KKM 75 pada penilaian berikutnya.',
                'achievement' => 'Kehadiran stabil dan selalu mengumpulkan tugas tepat waktu.',
                'risk_level' => 'Sedang',
                'teacher_note' => '',
                'status' => 'pending',
                'status_label' => 'Menunggu Tinjauan Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(4)->toIso8601String(), // ~44 jam tersisa
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_01',
                'student_id' => 's_dimas01',
                'class_id' => 'cls_rpl1',
                'title' => 'Perhatian Khusus: Penurunan Nilai UTS Tipografi & Warna (66/75)',
                'message' => 'Nilai UTS Dasar Desain Grafis Dimas berada di angka 66 (di bawah KKM 75) dengan keaktifan diskusi 68 dan catatan refleksi membutuhkan bimbingan pada materi tipografi dan kontras warna.',
                'action_steps' => 'Jadwalkan latihan mandiri 30 menit setiap sore selama 3 hari untuk berlatih kombinasi warna dan ukuran huruf, serta cek progres Proyek Desain Poster Digital.',
                'goal' => 'Memahami hierarki tipografi dan mengembalikan nilai Dasar Desain Grafis di atas KKM 75.',
                'achievement' => 'Dimas menunjukkan kemajuan pada latihan tata letak dasar (72).',
                'risk_level' => 'Tinggi',
                'teacher_note' => 'Mohon dukungan di rumah agar Dimas lebih percaya diri bertanya saat sesi praktikum di Lab Multimedia.',
                'status' => 'approved',
                'status_label' => 'Terverifikasi Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(26)->toIso8601String(),
                'verified_at' => $now->copy()->subHours(10)->toIso8601String(),
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_07',
                'student_id' => 's_nadia02',
                'class_id' => 'cls_rpl1',
                'title' => 'Apresiasi Konsistensi Akademik Dasar Desain Grafis (91/75)',
                'message' => 'Nadia mempertahankan rata-rata nilai 91 dengan kehadiran 100% dan skor partisipasi 94.',
                'action_steps' => 'Arahkan Nadia mengikuti persiapan LKS SMK bidang Graphic Design Technology untuk pengayaan kompetensi.',
                'goal' => 'Menjaga motivasi belajar dan mengembangkan portofolio desain tingkat lanjut.',
                'achievement' => 'Peringkat teratas pada Kuis Prinsip Desain (92) dan UTS Tipografi (90).',
                'risk_level' => 'Rendah',
                'teacher_note' => 'Pertahankan semangat belajar dan terus berbagi ilmu saat diskusi kelompok.',
                'status' => 'approved',
                'status_label' => 'Terverifikasi Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(40)->toIso8601String(),
                'verified_at' => $now->copy()->subHours(22)->toIso8601String(),
                'escalated_at' => null,
                'parent_acknowledged' => true,
                'parent_reply' => 'Terima kasih atas apresiasinya, Pak Budi.',
                'parent_replied_at' => $now->copy()->subHours(15)->toIso8601String(),
            ],
            [
                'id' => 'rep_08',
                'student_id' => 's_mm2_19',
                'class_id' => 'cls_tkj1',
                'title' => 'Eskalasi Otomatis: Ketidakhadiran & Nilai di Bawah KKM',
                'message' => 'Kevin Sanjaya memiliki 2 ketidakhadiran tanpa keterangan dan nilai praktikum di bawah KKM 75.',
                'action_steps' => 'Mohon orang tua membantu memantau jadwal kehadiran dan latihan mandiri seleksi gambar.',
                'goal' => 'Siswa kembali hadir rutin dan menyelesaikan remedial praktikum.',
                'achievement' => 'Menunjukkan minat pada sesi manipulasi foto.',
                'risk_level' => 'Tinggi',
                'teacher_note' => '',
                'status' => 'escalated',
                'status_label' => 'Belum Diverifikasi Guru',
                'reanalyze_requested' => false,
                'created_at' => $now->copy()->subHours(54)->toIso8601String(),
                'verified_at' => null,
                'escalated_at' => $now->copy()->subHours(6)->toIso8601String(),
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
            [
                'id' => 'rep_09',
                'student_id' => 's_mm1_10',
                'class_id' => 'cls_rpl1',
                'title' => 'Sinyal Awal: Penurunan Partisipasi Mingguan',
                'message' => 'Terdeteksi penurunan skor partisipasi pada satu pertemuan terakhir.',
                'action_steps' => 'Pantau pada pertemuan berikutnya.',
                'goal' => 'Menjaga konsistensi keaktifan kelas.',
                'achievement' => 'Nilai tugas tetap stabil.',
                'risk_level' => 'Sedang',
                'teacher_note' => 'Dibatalkan karena siswa sedang kurang sehat pada pertemuan tersebut dan sudah aktif kembali.',
                'status' => 'cancelled',
                'status_label' => 'Dibatalkan (Evaluasi Ulang)',
                'reanalyze_requested' => true,
                'created_at' => $now->copy()->subHours(35)->toIso8601String(),
                'verified_at' => null,
                'escalated_at' => null,
                'parent_acknowledged' => false,
                'parent_reply' => '',
                'parent_replied_at' => null,
            ],
        ];

        // =========================================================================
        // 4 GURU & 4 MATA PELAJARAN TAMBAHAN (TOTAL 5 MAPEL DARI SUDUT PANDANG SISWA)
        // =========================================================================
        $extraSubjects = [
            [
                'teacher' => ['id' => 't_sari02', 'name' => 'Sari Wulandari, S.Pd.', 'email' => 'sari.wulandari@gmail.com', 'subject' => 'Matematika'],
                'code_prefix' => 'MTK',
                'sched_mm1' => 'Senin & Kamis, 10:00 - 11:30',
                'sched_mm2' => 'Selasa & Jumat, 07:30 - 09:00',
                'room' => 'Ruang Teori 102',
                'tasks' => [
                    ['title' => 'Kuis Persamaan & Pertidaksamaan Linear', 'type' => 'Kuis', 'due_offset' => -6, 'graded' => true],
                    ['title' => 'Latihan Soal Aljabar & Matriks', 'type' => 'Tugas', 'due_offset' => 0, 'graded' => false],
                ],
                'dimas_scores' => [71],
            ],
            [
                'teacher' => ['id' => 't_hendra03', 'name' => 'Hendra Wijaya, S.Pd.', 'email' => 'hendra.wijaya.guru@gmail.com', 'subject' => 'Bahasa Indonesia'],
                'code_prefix' => 'BIN',
                'sched_mm1' => 'Selasa & Kamis, 07:30 - 09:00',
                'sched_mm2' => 'Senin & Rabu, 13:00 - 14:30',
                'room' => 'Ruang Teori 104',
                'tasks' => [
                    ['title' => 'Analisis Teks Laporan Hasil Observasi', 'type' => 'Tugas', 'due_offset' => -5, 'graded' => true],
                    ['title' => 'Menulis Teks Eksposisi Bertema Digital', 'type' => 'Tugas', 'due_offset' => 5, 'graded' => false],
                ],
                'dimas_scores' => [86],
            ],
            [
                'teacher' => ['id' => 't_rina04', 'name' => 'Rina Kartika, S.Pd.', 'email' => 'rina.kartika@gmail.com', 'subject' => 'Bahasa Inggris'],
                'code_prefix' => 'BIG',
                'sched_mm1' => 'Rabu & Jumat, 10:00 - 11:30',
                'sched_mm2' => 'Kamis & Jumat, 10:00 - 11:30',
                'room' => 'Lab Bahasa',
                'tasks' => [
                    ['title' => 'Reading Comprehension: Descriptive Text', 'type' => 'Kuis', 'due_offset' => -4, 'graded' => true],
                    ['title' => 'Presentasi Singkat: My Creative Project', 'type' => 'Praktikum', 'due_offset' => 6, 'graded' => false],
                ],
                'dimas_scores' => [84],
            ],
            [
                'teacher' => ['id' => 't_arif05', 'name' => 'Arif Nugroho, S.Kom.', 'email' => 'arif.nugroho@gmail.com', 'subject' => 'Informatika'],
                'code_prefix' => 'INF',
                'sched_mm1' => 'Selasa & Jumat, 13:00 - 14:30',
                'sched_mm2' => 'Senin & Rabu, 10:00 - 11:30',
                'room' => 'Lab Komputer 3',
                'tasks' => [
                    ['title' => 'Praktikum Flowchart & Algoritma Dasar', 'type' => 'Praktikum', 'due_offset' => -3, 'graded' => true],
                    ['title' => 'Kuis Sistem Komputer & Jaringan', 'type' => 'Kuis', 'due_offset' => 7, 'graded' => false],
                ],
                'dimas_scores' => [88],
            ],
        ];

        $asgExtraSeq = 10;
        foreach ($extraSubjects as $sIdx => $es) {
            $t = $es['teacher'];
            $users[] = [
                'id' => $t['id'],
                'name' => $t['name'],
                'email' => $t['email'],
                'password' => 'guru12345',
                'role' => 'teacher',
                'subject' => $t['subject'],
                'parent_link_code' => null,
                'linked_student_ids' => [],
                'created_at' => $now->copy()->subDays(29 - $sIdx)->toIso8601String(),
            ];

            $prefix = strtolower($es['code_prefix']);
            $pairClasses = [
                ['id' => "cls_{$prefix}1", 'name' => 'X MM 1', 'code' => "RS-{$es['code_prefix']}1", 'schedule' => $es['sched_mm1'], 'ids' => $mm1Ids, 'base_h' => 7 + ($sIdx % 3) * 2],
                ['id' => "cls_{$prefix}2", 'name' => 'X MM 2', 'code' => "RS-{$es['code_prefix']}2", 'schedule' => $es['sched_mm2'], 'ids' => $mm2Ids, 'base_h' => 8 + ($sIdx % 3) * 2],
            ];

            foreach ($pairClasses as $cIdx => $pc) {
                $classes[] = [
                    'id' => $pc['id'],
                    'name' => $pc['name'],
                    'subject' => $t['subject'],
                    'grade_level' => 'Kelas X',
                    'schedule' => $pc['schedule'],
                    'room' => $es['room'],
                    'code' => $pc['code'],
                    'is_locked' => false,
                    'teacher_id' => $t['id'],
                    'student_ids' => $pc['ids'],
                    'created_at' => $now->copy()->subDays(23 - $sIdx)->toIso8601String(),
                ];

                foreach ($es['tasks'] as $tIdx => $tk) {
                    $asgId = 'asg_' . $asgExtraSeq++;
                    $dueDate = $tk['due_offset'] >= 0
                        ? $now->copy()->addDays($tk['due_offset'])->format('Y-m-d')
                        : $now->copy()->subDays(abs($tk['due_offset']))->format('Y-m-d');

                    $assignments[] = [
                        'id' => $asgId,
                        'class_id' => $pc['id'],
                        'title' => $tk['title'],
                        'type' => $tk['type'],
                        'due_date' => $dueDate,
                        'kkm' => 75,
                        'weight' => match ($tk['type']) { 'Ujian' => 5, 'Praktikum' => 4, 'Tugas' => 3, default => 2 },
                        'description' => "Kerjakan {$tk['title']} ({$t['subject']}) sesuai panduan kelas.",
                        'created_at' => $now->copy()->subDays(abs($tk['due_offset']) + 4)->toIso8601String(),
                    ];

                    foreach ($pc['ids'] as $uIdx => $sid) {
                        $isHigh = in_array($sid, $highRiskIds, true);
                        $isMed = in_array($sid, $medRiskIds, true);

                        if ($tk['graded']) {
                            if ($sid === 's_dimas01') {
                                $score = $es['dimas_scores'][0];
                            } elseif ($sid === 's_nadia02') {
                                $score = 90 + (($sIdx + $uIdx) % 6);
                            } elseif ($isHigh) {
                                $score = 62 + (($uIdx * 3 + $sIdx * 4) % 12);
                            } elseif ($isMed) {
                                $score = 72 + (($uIdx * 2 + $sIdx * 3) % 7);
                            } else {
                                $score = 80 + (($uIdx * 5 + $sIdx * 3) % 15);
                            }

                            $grades[] = [
                                'id' => 'grd_' . str_pad((string) $grdSeq++, 4, '0', STR_PAD_LEFT),
                                'assignment_id' => $asgId,
                                'student_id' => $sid,
                                'score' => $score,
                                'feedback' => $score >= 75 ? 'Pemahaman materi baik dan hasil rapi.' : 'Perlu latihan tambahan agar melampaui KKM 75.',
                                'graded_at' => $now->copy()->subDays(max(1, abs($tk['due_offset']) - 1))->subMinutes($uIdx * 4 + $sIdx * 9)->toIso8601String(),
                            ];
                            $submissions[] = [
                                'id' => 'sub_' . str_pad((string) $subSeq++, 4, '0', STR_PAD_LEFT),
                                'assignment_id' => $asgId,
                                'student_id' => $sid,
                                'status' => 'Selesai',
                                'note' => 'Sudah dikumpulkan melalui portal kelas.',
                                'updated_at' => $now->copy()->subDays(abs($tk['due_offset']))->subHours(1)->toIso8601String(),
                            ];
                        } else {
                            // Tugas aktif dengan variasi status
                            if ($sid === 's_dimas01') {
                                $st = $sIdx === 0 ? 'Dikerjakan' : ($sIdx === 1 ? 'Belum Mulai' : ($sIdx === 2 ? 'Dikerjakan' : 'Selesai'));
                            } else {
                                $mod = ($uIdx + $sIdx) % 4;
                                $st = $mod <= 1 ? 'Selesai' : ($mod === 2 ? 'Dikerjakan' : 'Belum Mulai');
                            }
                            if ($st !== 'Belum Mulai') {
                                $submissions[] = [
                                    'id' => 'sub_' . str_pad((string) $subSeq++, 4, '0', STR_PAD_LEFT),
                                    'assignment_id' => $asgId,
                                    'student_id' => $sid,
                                    'status' => $st,
                                    'note' => $st === 'Selesai' ? 'Sudah diunggah.' : 'Sedang dikerjakan.',
                                    'updated_at' => $now->copy()->subHours(3 + (($uIdx + $sIdx) * 5) % 28)->toIso8601String(),
                                ];
                            }
                        }
                    }
                }

                // Kehadiran 2 pertemuan terakhir per mapel tambahan
                foreach ([10 - $sIdx, 3 - ($sIdx % 3)] as $dIdx => $daysAgo) {
                    $dAgo = max(1, $daysAgo);
                    foreach ($pc['ids'] as $uIdx => $sid) {
                        $status = 'Hadir';
                        $note = "Hadir sesi {$t['subject']}.";
                        if ($sid === 's_dimas01') {
                            if ($sIdx === 0 && $dIdx === 0) {
                                $status = 'Izin';
                                $note = 'Izin keperluan keluarga.';
                            }
                        } elseif (in_array($sid, $highRiskIds, true) && $dIdx === 0 && ($uIdx + $sIdx) % 3 === 0) {
                            $status = 'Alpha';
                            $note = 'Tidak hadir tanpa keterangan.';
                        }
                        $min = str_pad((string) (10 + (($uIdx * 3 + $sIdx * 5) % 22)), 2, '0', STR_PAD_LEFT);
                        $attendance[] = [
                            'id' => 'att_' . str_pad((string) $attSeq++, 4, '0', STR_PAD_LEFT),
                            'student_id' => $sid,
                            'class_id' => $pc['id'],
                            'date' => $now->copy()->subDays($dAgo)->format('Y-m-d'),
                            'time' => str_pad((string) $pc['base_h'], 2, '0', STR_PAD_LEFT) . ':' . $min,
                            'status' => $status,
                            'note' => $note,
                        ];
                    }
                }
            }
        }

        // Lengkapi subject pada jadwal Dimas agar color-coded di Smart Scheduler
        $schedules = [
            [
                'id' => 'sch_01',
                'student_id' => 's_dimas01',
                'title' => 'Latihan Hierarki Tipografi & Warna',
                'time_slot' => '16.00 - 16.30',
                'category' => 'Belajar Mandiri',
                'subject' => 'Dasar Desain Grafis',
                'completed' => true,
            ],
            [
                'id' => 'sch_02',
                'student_id' => 's_dimas01',
                'title' => 'Latihan Soal Aljabar & Matriks',
                'time_slot' => '18.30 - 19.15',
                'category' => 'Belajar Mandiri',
                'subject' => 'Matematika',
                'completed' => false,
            ],
            [
                'id' => 'sch_03',
                'student_id' => 's_dimas01',
                'title' => 'Review Ringkasan Algoritma Dasar',
                'time_slot' => '19.30 - 20.00',
                'category' => 'Review Materi',
                'subject' => 'Informatika',
                'completed' => false,
            ],
        ];

        // Tambahkan 1 laporan escalated (>48 jam) & 1 refleksi lintas mapel untuk Dimas
        $reports[] = [
            'id' => 'rep_10',
            'student_id' => 's_dimas01',
            'class_id' => 'cls_mtk1',
            'title' => 'Latihan Tambahan: Kuis Persamaan Linear (71/75)',
            'message' => 'Nilai Kuis Persamaan Linear Dimas berada di 71 (4 poin di bawah KKM 75). Disarankan mengulang soal pertidaksamaan sebelum tenggat tugas matriks.',
            'action_steps' => 'Kerjakan 5 soal latihan aljabar dasar selama 30 menit setiap sore.',
            'goal' => 'Menaikkan nilai Matematika di atas KKM 75.',
            'achievement' => 'Kehadiran di kelas Matematika sangat baik.',
            'risk_level' => 'Sedang',
            'teacher_note' => '',
            'status' => 'escalated',
            'status_label' => 'Belum Diverifikasi Guru',
            'reanalyze_requested' => false,
            'created_at' => $now->copy()->subHours(52)->toIso8601String(),
            'verified_at' => null,
            'escalated_at' => $now->copy()->subHours(4)->toIso8601String(),
            'parent_acknowledged' => false,
            'parent_reply' => '',
            'parent_replied_at' => null,
        ];
        $reflections[] = [
            'id' => 'ref_11',
            'student_id' => 's_dimas01',
            'class_id' => 'cls_mtk1',
            'mood' => 'Biasa Saja',
            'understanding' => 3,
            'note' => 'Sudah mulai paham langkah substitusi, tetapi masih sering keliru tanda minus.',
            'created_at' => $now->copy()->subHours(3)->toIso8601String(),
        ];

        return [
            'school' => [
                'name' => 'SMK 1',
                'tagline' => 'Guru, siswa, dan orang tua terhubung dalam satu ekosistem.',
                'kkm_default' => 75,
            ],
            'users' => $users,
            'classes' => $classes,
            'assignments' => $assignments,
            'submissions' => $submissions,
            'grades' => $grades,
            'attendance' => $attendance,
            'participation' => $participation,
            'reflections' => $reflections,
            'schedules' => $schedules,
            'reports' => $reports,
            'labeled_training_data' => [],
            'parent_nudge_done' => [
                's_dimas01' => [],
            ],
        ];
    }
}