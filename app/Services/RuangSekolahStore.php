<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

class RuangSekolahStore
{
    private string $filePath;

    public function __construct()
    {
        $this->filePath = storage_path('app/ruangsekolah_smk1_data.json');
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
     * AI Analytics Engine: Evaluates academic risk from Grades (50%), Attendance (25%), and Participation (25%).
     */
    public function evaluateStudentRisk(array $data, string $studentId, ?string $classId = null): array
    {
        $grades = $this->getStudentGrades($data, $studentId);
        if ($classId) {
            $grades = array_values(array_filter($grades, fn ($g) => $g['class_id'] === $classId));
        }
        $avgScore = count($grades) > 0
            ? round(array_sum(array_column($grades, 'score')) / count($grades), 1)
            : 80.0;

        $attendanceRows = array_values(array_filter($data['attendance'], function ($a) use ($studentId, $classId) {
            return $a['student_id'] === $studentId && (!$classId || $a['class_id'] === $classId);
        }));
        $totalAtt = count($attendanceRows);
        $presentAtt = count(array_filter($attendanceRows, fn ($a) => $a['status'] === 'Hadir'));
        $attendanceRate = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100, 1) : 100.0;

        $participationRows = array_values(array_filter($data['participation'] ?? [], function ($p) use ($studentId, $classId) {
            return $p['student_id'] === $studentId && (!$classId || $p['class_id'] === $classId);
        }));
        $avgParticipation = count($participationRows) > 0
            ? round(array_sum(array_column($participationRows, 'score')) / count($participationRows), 1)
            : 82.0;

        $compositeIndex = round(($avgScore * 0.50) + ($attendanceRate * 0.25) + ($avgParticipation * 0.25), 1);

        if ($compositeIndex < 72 || $avgScore < 70 || $attendanceRate < 75) {
            $level = 'Tinggi';
            $badge = 'rose';
        } elseif ($compositeIndex < 82 || $avgScore < 75 || $avgParticipation < 75) {
            $level = 'Sedang';
            $badge = 'amber';
        } else {
            $level = 'Rendah';
            $badge = 'emerald';
        }

        return [
            'avg_score' => $avgScore,
            'attendance_rate' => $attendanceRate,
            'participation_score' => $avgParticipation,
            'composite_index' => $compositeIndex,
            'risk_level' => $level,
            'risk_badge' => $badge,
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
        string $riskLevel = 'Tinggi'
    ): void {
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

    public function buildSmartSchedule(array $data, string $studentId): array
    {
        $grades = $this->getStudentGrades($data, $studentId);
        $studentClasses = $this->getStudentClasses($data, $studentId);
        $classIds = array_column($studentClasses, 'id');

        $activities = array_values(array_filter(
            $data['schedules'] ?? [],
            fn ($s) => $s['student_id'] === $studentId
        ));

        $progressByAsg = [];
        foreach ($data['submissions'] ?? [] as $sub) {
            if ($sub['student_id'] === $studentId) {
                $progressByAsg[$sub['assignment_id']] = $sub['status'] ?? 'Selesai';
            }
        }

        $priorityTasks = [];
        foreach ($grades as $g) {
            if ((int) $g['score'] < (int) $g['kkm']) {
                $gap = (int) $g['kkm'] - (int) $g['score'];
                $priorityTasks[] = [
                    'title' => "Remedial {$g['subject']}: {$g['assignment_title']}",
                    'reason' => "Nilai {$g['score']} ({$gap} poin di bawah KKM {$g['kkm']}).",
                    'slot' => 'Prioritas Utama • 35 menit hari ini',
                    'priority' => 'Tinggi',
                ];
            }
        }

        $now = Carbon::now();
        foreach ($data['assignments'] as $a) {
            if (!in_array($a['class_id'], $classIds, true)) {
                continue;
            }
            $st = $progressByAsg[$a['id']] ?? 'Belum Mulai';
            if ($st !== 'Selesai') {
                $daysLeft = (int) floor($now->diffInDays(Carbon::parse($a['due_date']), false));
                $prio = $daysLeft <= 2 ? 'Tinggi' : 'Sedang';
                $slotLabel = $daysLeft <= 2 ? 'Kerjakan Hari Ini • 45 menit' : "Jadwal Pekan Ini • Tenggat {$a['due_date']}";
                $priorityTasks[] = [
                    'title' => $a['title'],
                    'reason' => "Status: {$st} • {$a['type']}",
                    'slot' => $slotLabel,
                    'priority' => $prio,
                ];
            }
        }

        return [
            'priority' => array_slice($priorityTasks, 0, 5),
            'activities' => $activities,
        ];
    }

    public function buildDynamicParentNudges(array $data, string $studentId, array $visibleReports): array
    {
        $risk = $this->evaluateStudentRisk($data, $studentId);
        $grades = $this->getStudentGrades($data, $studentId);
        $doneKeys = $data['parent_nudge_done'][$studentId] ?? [];

        $nudges = [];

        foreach ($visibleReports as $rep) {
            if (($rep['risk_level'] ?? '') === 'Tinggi' || !$rep['parent_acknowledged']) {
                $key = 'rep_' . $rep['id'];
                $nudges[] = [
                    'key' => $key,
                    'tag' => 'Tindak Lanjut Laporan',
                    'title' => $rep['title'],
                    'detail' => $rep['action_steps'],
                    'done' => in_array($key, $doneKeys, true),
                ];
            }
        }

        foreach ($grades as $g) {
            if ((int) $g['score'] < (int) $g['kkm']) {
                $key = 'kkm_' . $g['assignment_id'];
                $nudges[] = [
                    'key' => $key,
                    'tag' => 'Dukungan Nilai KKM',
                    'title' => "Dampingi latihan {$g['subject']} (Nilai {$g['score']}/{$g['kkm']})",
                    'detail' => "Ajak anak berdiskusi ringan selama 25-30 menit mengenai materi {$g['assignment_title']} tanpa menekan angka nilai.",
                    'done' => in_array($key, $doneKeys, true),
                ];
            }
        }

        if ($risk['attendance_rate'] < 90) {
            $key = 'att_check_' . $studentId;
            $nudges[] = [
                'key' => $key,
                'tag' => 'Pemantauan Kehadiran',
                'title' => "Evaluasi rutinitas kehadiran ({$risk['attendance_rate']}%)",
                'detail' => 'Pastikan jadwal istirahat malam anak teratur agar tetap bugar dan hadir tepat waktu di SMK 1.',
                'done' => in_array($key, $doneKeys, true),
            ];
        } else {
            $key = 'att_praise_' . $studentId;
            $nudges[] = [
                'key' => $key,
                'tag' => 'Apresiasi Disiplin',
                'title' => "Berikan apresiasi kehadiran disiplin ({$risk['attendance_rate']}%)",
                'detail' => 'Sampaikan rasa bangga atas kedisiplinan anak mengikuti pelajaran minggu ini untuk menjaga semangat belajarnya.',
                'done' => in_array($key, $doneKeys, true),
            ];
        }

        return array_slice($nudges, 0, 4);
    }

    private function defaultData(): array
    {
        $now = Carbon::now();

        return [
            'school' => [
                'name' => 'SMK 1',
                'tagline' => 'Guru, siswa, dan orang tua terhubung dalam satu ekosistem.',
                'kkm_default' => 75,
            ],
            'users' => [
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
            ],
            'classes' => [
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
                    'student_ids' => ['s_dimas01', 's_nadia02'],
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
                    'student_ids' => ['s_dimas01', 's_nadia02'],
                    'created_at' => $now->copy()->subDays(24)->toIso8601String(),
                ],
            ],
            'assignments' => [
                [
                    'id' => 'asg_01',
                    'class_id' => 'cls_rpl1',
                    'title' => 'Kuis Unsur Tata Letak & Prinsip Desain',
                    'type' => 'Kuis',
                    'due_date' => $now->copy()->subDays(5)->format('Y-m-d'),
                    'kkm' => 75,
                    'description' => 'Selesaikan 10 soal penerapan garis, bidang, ruang, dan keseimbangan.',
                    'created_at' => $now->copy()->subDays(12)->toIso8601String(),
                ],
                [
                    'id' => 'asg_02',
                    'class_id' => 'cls_rpl1',
                    'title' => 'UTS Praktik Tipografi & Warna (CMYK/RGB)',
                    'type' => 'Ujian',
                    'due_date' => $now->copy()->subDays(2)->format('Y-m-d'),
                    'kkm' => 75,
                    'description' => 'Rancang poster informasi sekolah dengan hierarki tipografi yang tepat.',
                    'created_at' => $now->copy()->subDays(8)->toIso8601String(),
                ],
                [
                    'id' => 'asg_03',
                    'class_id' => 'cls_rpl1',
                    'title' => 'Proyek Desain Poster Digital',
                    'type' => 'Tugas',
                    'due_date' => $now->copy()->addDays(2)->format('Y-m-d'),
                    'kkm' => 75,
                    'description' => 'Buat poster kampanye literasi digital menggunakan layout grid.',
                    'created_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
                [
                    'id' => 'asg_04',
                    'class_id' => 'cls_tkj1',
                    'title' => 'Praktikum Ilustrasi Vektor Dasar',
                    'type' => 'Praktikum',
                    'due_date' => $now->copy()->subDays(3)->format('Y-m-d'),
                    'kkm' => 75,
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
                    'description' => 'Seleksi objek, masking, dan penyesuaian kontras warna.',
                    'created_at' => $now->copy()->subDays(1)->toIso8601String(),
                ],
            ],
            'submissions' => [
                [
                    'id' => 'sub_01',
                    'assignment_id' => 'asg_01',
                    'student_id' => 's_dimas01',
                    'status' => 'Selesai',
                    'note' => 'Sudah dikumpulkan melalui portal kelas.',
                    'updated_at' => $now->copy()->subDays(5)->toIso8601String(),
                ],
                [
                    'id' => 'sub_02',
                    'assignment_id' => 'asg_02',
                    'student_id' => 's_dimas01',
                    'status' => 'Selesai',
                    'note' => 'Mengumpulkan berkas desain UTS.',
                    'updated_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
                [
                    'id' => 'sub_03',
                    'assignment_id' => 'asg_03',
                    'student_id' => 's_dimas01',
                    'status' => 'Dikerjakan',
                    'note' => 'Sedang menyusun sketsa grid dan palet warna poster.',
                    'updated_at' => $now->copy()->subHours(6)->toIso8601String(),
                ],
                [
                    'id' => 'sub_04',
                    'assignment_id' => 'asg_04',
                    'student_id' => 's_dimas01',
                    'status' => 'Selesai',
                    'note' => 'Hasil tracing vektor dan gradasi selesai.',
                    'updated_at' => $now->copy()->subDays(3)->toIso8601String(),
                ],
            ],
            'grades' => [
                [
                    'id' => 'grd_01',
                    'assignment_id' => 'asg_01',
                    'student_id' => 's_dimas01',
                    'score' => 72,
                    'feedback' => 'Pemahaman prinsip tata letak cukup baik, perhatikan ruang kosong (whitespace).',
                    'graded_at' => $now->copy()->subDays(5)->toIso8601String(),
                ],
                [
                    'id' => 'grd_02',
                    'assignment_id' => 'asg_02',
                    'student_id' => 's_dimas01',
                    'score' => 66,
                    'feedback' => 'Kontras warna dan hierarki ukuran huruf masih perlu diperbaiki.',
                    'graded_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
                [
                    'id' => 'grd_03',
                    'assignment_id' => 'asg_04',
                    'student_id' => 's_dimas01',
                    'score' => 86,
                    'feedback' => 'Tracing Pen Tool sangat rapi dan komposisi gradasi seimbang.',
                    'graded_at' => $now->copy()->subDays(3)->toIso8601String(),
                ],
                [
                    'id' => 'grd_04',
                    'assignment_id' => 'asg_01',
                    'student_id' => 's_nadia02',
                    'score' => 92,
                    'feedback' => 'Analisis prinsip desain sangat tepat dan terstruktur.',
                    'graded_at' => $now->copy()->subDays(5)->toIso8601String(),
                ],
                [
                    'id' => 'grd_05',
                    'assignment_id' => 'asg_02',
                    'student_id' => 's_nadia02',
                    'score' => 90,
                    'feedback' => 'Tipografi rapi, kontras warna jelas, dan mudah dibaca.',
                    'graded_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
                [
                    'id' => 'grd_06',
                    'assignment_id' => 'asg_04',
                    'student_id' => 's_nadia02',
                    'score' => 88,
                    'feedback' => 'Detail kurva vektor sangat presisi.',
                    'graded_at' => $now->copy()->subDays(3)->toIso8601String(),
                ],
            ],
            'attendance' => [
                [
                    'id' => 'att_01',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'date' => $now->copy()->subDays(8)->format('Y-m-d'),
                    'time' => '07:22',
                    'status' => 'Hadir',
                    'note' => 'Hadir tepat waktu di Lab Multimedia 1.',
                ],
                [
                    'id' => 'att_02',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_tkj1',
                    'date' => $now->copy()->subDays(6)->format('Y-m-d'),
                    'time' => '09:55',
                    'status' => 'Hadir',
                    'note' => 'Mengikuti praktikum ilustrasi vektor.',
                ],
                [
                    'id' => 'att_03',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'date' => $now->copy()->subDays(4)->format('Y-m-d'),
                    'time' => '07:35',
                    'status' => 'Izin',
                    'note' => 'Izin keperluan keluarga.',
                ],
                [
                    'id' => 'att_04',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'date' => $now->copy()->subDays(1)->format('Y-m-d'),
                    'time' => '07:20',
                    'status' => 'Hadir',
                    'note' => 'Hadir tepat waktu.',
                ],
                [
                    'id' => 'att_05',
                    'student_id' => 's_nadia02',
                    'class_id' => 'cls_rpl1',
                    'date' => $now->copy()->subDays(4)->format('Y-m-d'),
                    'time' => '07:18',
                    'status' => 'Hadir',
                    'note' => 'Hadir tepat waktu.',
                ],
                [
                    'id' => 'att_06',
                    'student_id' => 's_nadia02',
                    'class_id' => 'cls_tkj1',
                    'date' => $now->copy()->subDays(1)->format('Y-m-d'),
                    'time' => '09:50',
                    'status' => 'Hadir',
                    'note' => 'Aktif membantu kelompok praktikum.',
                ],
            ],
            'participation' => [
                [
                    'id' => 'prt_01',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'score' => 68,
                    'note' => 'Cenderung pasif saat sesi kritik desain dan tipografi.',
                    'recorded_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
                [
                    'id' => 'prt_02',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_tkj1',
                    'score' => 85,
                    'note' => 'Aktif mencoba teknik Pen Tool di lab.',
                    'recorded_at' => $now->copy()->subDays(3)->toIso8601String(),
                ],
                [
                    'id' => 'prt_03',
                    'student_id' => 's_nadia02',
                    'class_id' => 'cls_rpl1',
                    'score' => 94,
                    'note' => 'Sangat aktif mempresentasikan konsep desain di depan kelas.',
                    'recorded_at' => $now->copy()->subDays(2)->toIso8601String(),
                ],
            ],
            'reflections' => [
                [
                    'id' => 'ref_01',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'mood' => 'Butuh Bantuan',
                    'understanding' => 2,
                    'note' => 'Masih bingung menentukan kombinasi warna dan ukuran huruf agar poster enak dibaca.',
                    'created_at' => $now->copy()->subHours(16)->toIso8601String(),
                ],
                [
                    'id' => 'ref_02',
                    'student_id' => 's_nadia02',
                    'class_id' => 'cls_tkj1',
                    'mood' => 'Semangat',
                    'understanding' => 5,
                    'note' => 'Praktikum ilustrasi vektor mudah diikuti dan hasilnya memuaskan.',
                    'created_at' => $now->copy()->subHours(9)->toIso8601String(),
                ],
            ],
            'schedules' => [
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
                    'title' => 'Review Teknik Pen Tool Vektor',
                    'time_slot' => 'Kemarin • 19:30 - 20:00',
                    'category' => 'Review Materi',
                    'completed' => true,
                ],
            ],
            'reports' => [
                [
                    'id' => 'rep_01',
                    'student_id' => 's_dimas01',
                    'class_id' => 'cls_rpl1',
                    'title' => 'Perhatian Khusus: Penurunan Nilai UTS Tipografi & Warna (66/75)',
                    'message' => 'Nilai UTS Dasar Desain Grafis Dimas berada di angka 66 (di bawah KKM 75) dengan keaktifan diskusi 68 dan catatan refleksi membutuhkan bimbingan pada materi tipografi dan kontras warna.',
                    'action_steps' => 'Jadwalkan latihan mandiri 30 menit setiap sore selama 3 hari untuk berlatih kombinasi warna dan ukuran huruf, serta cek progres Proyek Desain Poster Digital.',
                    'goal' => 'Memahami hierarki tipografi dan mengembalikan nilai Dasar Desain Grafis di atas KKM 75.',
                    'achievement' => 'Dimas unggul pada praktikum ilustrasi vektor dengan nilai 86.',
                    'risk_level' => 'Tinggi',
                    'teacher_note' => 'Mohon dukungan di rumah agar Dimas lebih percaya diri bertanya saat sesi praktikum di Lab Multimedia.',
                    'status' => 'approved',
                    'status_label' => 'Terverifikasi Guru',
                    'reanalyze_requested' => false,
                    'created_at' => $now->copy()->subHours(20)->toIso8601String(),
                    'verified_at' => $now->copy()->subHours(10)->toIso8601String(),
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
                    'created_at' => $now->copy()->subHours(12)->toIso8601String(),
                    'verified_at' => null,
                    'escalated_at' => null,
                    'parent_acknowledged' => false,
                    'parent_reply' => '',
                    'parent_replied_at' => null,
                ],
                [
                    'id' => 'rep_03',
                    'student_id' => 's_nadia02',
                    'class_id' => 'cls_rpl1',
                    'title' => 'Apresiasi Konsistensi Akademik Dasar Desain Grafis (91/75)',
                    'message' => 'Nadia mempertahankan rata-rata nilai 91 dengan kehadiran 100% dan skor partisipasi 94.',
                    'action_steps' => 'Arahkan Nadia mengikuti persiapan LKS SMK bidang Graphic Design Technology untuk pengayaan kompetensi.',
                    'goal' => 'Menjaga motivasi belajar dan mengembangkan portofolio desain tingkat lanjut.',
                    'achievement' => 'Peringkat teratas pada Kuis Prinsip Desain (92) dan UTS Tipografi (90).',
                    'risk_level' => 'Rendah',
                    'teacher_note' => '',
                    'status' => 'pending',
                    'status_label' => 'Menunggu Tinjauan Guru',
                    'reanalyze_requested' => false,
                    'created_at' => $now->copy()->subHours(5)->toIso8601String(),
                    'verified_at' => null,
                    'escalated_at' => null,
                    'parent_acknowledged' => false,
                    'parent_reply' => '',
                    'parent_replied_at' => null,
                ],
            ],
            'parent_nudge_done' => [
                's_dimas01' => [],
            ],
        ];
    }
}