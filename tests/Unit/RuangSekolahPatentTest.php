<?php

namespace Tests\Unit;

use App\Services\RiskAnalyticsService;
use App\Services\RuangSekolahStore;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class RuangSekolahPatentTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rs_patent_test_' . uniqid();
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->tmpDir);
        parent::tearDown();
    }

    private function makeAnalytics(): RiskAnalyticsService
    {
        return new RiskAnalyticsService(
            $this->tmpDir . DIRECTORY_SEPARATOR . 'risk_rf.rbx',
            $this->tmpDir . DIRECTORY_SEPARATOR . 'risk_meta.json'
        );
    }

    private function makeStore(?RiskAnalyticsService $analytics = null): RuangSekolahStore
    {
        return new RuangSekolahStore(
            $analytics ?? $this->makeAnalytics(),
            $this->tmpDir . DIRECTORY_SEPARATOR . 'data.json'
        );
    }

    public function test_fuzzy_insufficient_data_does_not_fabricate_inputs(): void
    {
        $analytics = $this->makeAnalytics();

        $res = $analytics->evaluate(null, 90.0, 85.0);
        $this->assertTrue($res['insufficient_data']);
        $this->assertSame('Data belum cukup', $res['risk_level']);
        $this->assertNull($res['score']);
        $this->assertNull($res['avg_score']);

        $res2 = $analytics->evaluate(80.0, null, 85.0);
        $this->assertSame('Data belum cukup', $res2['risk_level']);

        $res3 = $analytics->evaluate(80.0, 90.0, null);
        $this->assertSame('Data belum cukup', $res3['risk_level']);
    }

    public function test_fuzzy_mamdani_boundaries_and_recommendation_tie_break(): void
    {
        $analytics = $this->makeAnalytics();

        // Semua Tinggi -> Risiko Rendah (< 40)
        $low = $analytics->evaluateFuzzy(95, 95, 95);
        $this->assertSame('Rendah', $low['risk_level']);
        $this->assertSame('emerald', $low['risk_badge']);
        $this->assertLessThan(40.0, $low['score']);
        $this->assertStringContainsString('Pertahankan', $low['recommendation']);

        // Sedang di pusat kurva (75, 80, 65) -> poin 1+1+1 = 3 -> Sedang (40 <= score < 65)
        $med = $analytics->evaluateFuzzy(75, 80, 65);
        $this->assertSame('Sedang', $med['risk_level']);
        $this->assertSame('amber', $med['risk_badge']);
        $this->assertGreaterThanOrEqual(40.0, $med['score']);
        $this->assertLessThan(65.0, $med['score']);

        // Semua Rendah -> Risiko Tinggi (>= 65)
        $high = $analytics->evaluateFuzzy(50, 60, 40);
        $this->assertSame('Tinggi', $high['risk_level']);
        $this->assertSame('rose', $high['risk_badge']);
        $this->assertGreaterThanOrEqual(65.0, $high['score']);

        // Tie-break: ketiga mu_Rendah = 1.0 -> pilih nilai input terendah (partisipasi = 40)
        $this->assertSame('partisipasi', $high['dominant_factor']);

        // Tie-break: mu_Rendah semua 1.0 dan nilai input sama (50, 50, 50) -> urutan: nilai, kehadiran, partisipasi
        $tieAll = $analytics->evaluateFuzzy(50, 50, 50);
        $this->assertSame('nilai', $tieAll['dominant_factor']);

        // Kehadiran paling rendah mu_Rendah -> pilih kehadiran
        $attLow = $analytics->evaluateFuzzy(85, 55, 80);
        $this->assertSame('kehadiran', $attLow['dominant_factor']);
    }

    public function test_smart_scheduler_saw_roc_ordering_and_fallback_weight(): void
    {
        $store = $this->makeStore();
        $ref = Carbon::parse('2026-12-26');

        $data = [
            'classes' => [
                ['id' => 'c1', 'name' => 'X MM 1', 'subject' => 'Matematika', 'student_ids' => ['s1']],
            ],
            'assignments' => [
                // Terlambat (x1=1), weight=5, progress=0 (x3=100) -> V harus = 1.00
                ['id' => 'a1', 'class_id' => 'c1', 'title' => 'Ujian Aljabar', 'type' => 'Ujian', 'due_date' => '2026-12-24', 'kkm' => 75, 'weight' => 5],
                // 4 hari lagi (x1=4), tanpa field weight (fallback 3), progress=50 (x3=50)
                ['id' => 'a2', 'class_id' => 'c1', 'title' => 'Tugas Matriks', 'type' => 'Tugas', 'due_date' => '2026-12-30', 'kkm' => 75],
                // Sudah selesai (progress=100) -> tidak boleh masuk
                ['id' => 'a3', 'class_id' => 'c1', 'title' => 'Kuis Selesai', 'type' => 'Kuis', 'due_date' => '2026-12-26', 'kkm' => 75, 'weight' => 5],
            ],
            'submissions' => [
                ['assignment_id' => 'a2', 'student_id' => 's1', 'status' => 'Dikerjakan'],
                ['assignment_id' => 'a3', 'student_id' => 's1', 'status' => 'Selesai'],
            ],
            'schedules' => [],
        ];

        $sched = $store->buildSmartSchedule($data, 's1', $ref);
        $prio = $sched['priority'];

        $this->assertCount(2, $prio);
        $this->assertSame('a1', $prio[0]['assignment_id']);
        $this->assertSame(1.0, $prio[0]['saw_score']);
        $this->assertSame('Skor SAW: 1.00', $prio[0]['saw_label']);
        $this->assertSame('Tinggi', $prio[0]['priority']);

        // Verifikasi nilai eksak a2: r1=1/4=0.25, r2=3/5=0.60, r3=50/100=0.50 -> V = 0.61*0.25 + 0.28*0.60 + 0.11*0.50 = 0.3755
        $this->assertSame('a2', $prio[1]['assignment_id']);
        $this->assertSame(3, $prio[1]['weight']);
        $this->assertEqualsWithDelta(0.3755, $prio[1]['saw_score'], 0.0001);
        $this->assertSame('Skor SAW: 0.38', $prio[1]['saw_label']);
    }

    public function test_parent_nudge_forward_chaining_rules_and_no_pending_or_cancelled_leak(): void
    {
        $store = $this->makeStore();
        $ref = Carbon::parse('2026-12-26');

        $baseData = [
            'classes' => [
                ['id' => 'c1', 'name' => 'X MM 1', 'subject' => 'Matematika', 'student_ids' => ['s1']],
            ],
            'assignments' => [
                ['id' => 'a1', 'class_id' => 'c1', 'title' => 'Latihan Mendesak', 'type' => 'Tugas', 'due_date' => '2026-12-27', 'kkm' => 75, 'weight' => 4],
            ],
            'submissions' => [],
            'grades' => [
                ['id' => 'g1', 'assignment_id' => 'a1', 'student_id' => 's1', 'score' => 65, 'graded_at' => '2026-12-25T10:00:00Z'],
            ],
            'attendance' => [
                ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-20', 'time' => '07:20', 'status' => 'Hadir'],
                ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-21', 'time' => '07:20', 'status' => 'Alpha'],
                ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-22', 'time' => '07:20', 'status' => 'Hadir'],
                ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-23', 'time' => '07:20', 'status' => 'Alpha'],
            ], // 50% hadir (< 80%)
            'schedules' => [],
            'parent_nudge_done' => [],
        ];

        // 1) Hanya laporan pending & cancelled -> TIDAK BOLEH memicu aturan R1 (Risiko Tinggi) atau R3 (Escalated)
        $leakedReports = [
            ['id' => 'r_p', 'student_id' => 's1', 'status' => 'pending', 'risk_level' => 'Tinggi', 'title' => 'Pending Rahasia', 'created_at' => '2026-12-25T10:00:00Z'],
            ['id' => 'r_c', 'student_id' => 's1', 'status' => 'cancelled', 'risk_level' => 'Tinggi', 'title' => 'Batal Rahasia', 'created_at' => '2026-12-25T11:00:00Z'],
        ];
        $nudgesNoVisible = $store->buildDynamicParentNudges($baseData, 's1', $leakedReports, $ref);
        $rulesNoVisible = array_column($nudgesNoVisible, 'rule');
        $this->assertNotContains('R1', $rulesNoVisible);
        $this->assertNotContains('R3', $rulesNoVisible);
        // Fakta non-risiko (R2 tugas mendesak & R4 nilai < KKM) tetap aktif
        $this->assertContains('R2', $rulesNoVisible);
        $this->assertContains('R4', $rulesNoVisible);

        // 2) Laporan adjusted (Risiko Tinggi) + laporan escalated -> R1, R2, R3, R4 aktif; R3 berlabel Saran Sementara
        $visibleReports = [
            ['id' => 'r_adj', 'student_id' => 's1', 'status' => 'adjusted', 'risk_level' => 'Tinggi', 'title' => 'Adjusted Guru', 'verified_at' => '2026-12-26T08:00:00Z', 'created_at' => '2026-12-25T08:00:00Z'],
            ['id' => 'r_esc', 'student_id' => 's1', 'status' => 'escalated', 'risk_level' => 'Sedang', 'title' => 'Eskalasi 48j', 'escalated_at' => '2026-12-25T08:00:00Z', 'created_at' => '2026-12-23T08:00:00Z'],
        ];
        $nudgesVisible = $store->buildDynamicParentNudges($baseData, 's1', $visibleReports, $ref);
        $rulesVisible = array_column($nudgesVisible, 'rule');
        $this->assertContains('R1', $rulesVisible);
        $this->assertContains('R2', $rulesVisible);
        $this->assertContains('R3', $rulesVisible);
        $this->assertContains('R4', $rulesVisible);

        $r3 = current(array_filter($nudgesVisible, fn ($n) => $n['rule'] === 'R3'));
        $this->assertTrue($r3['is_temporary']);
        $this->assertStringContainsString('Saran Sementara (Belum Diverifikasi Guru)', $r3['title']);

        // 3) Kehadiran >= 90% -> R5 aktif
        $highAttData = $baseData;
        $highAttData['attendance'] = [
            ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-20', 'time' => '07:20', 'status' => 'Hadir'],
            ['student_id' => 's1', 'class_id' => 'c1', 'date' => '2026-12-21', 'time' => '07:20', 'status' => 'Hadir'],
        ];
        $nudgesPraise = $store->buildDynamicParentNudges($highAttData, 's1', [], $ref);
        $this->assertContains('R5', array_column($nudgesPraise, 'rule'));
    }

    public function test_escalation_48_hours_and_training_data_deduplication(): void
    {
        $store = $this->makeStore();
        $now = Carbon::now();
        $data = [
            'users' => [['id' => 'u1']],
            'reports' => [
                ['id' => 'rep_fresh', 'status' => 'pending', 'status_label' => 'Menunggu', 'created_at' => $now->copy()->subHours(12)->toIso8601String(), 'teacher_note' => ''],
                ['id' => 'rep_old', 'status' => 'pending', 'status_label' => 'Menunggu', 'created_at' => $now->copy()->subHours(50)->toIso8601String(), 'teacher_note' => ''],
            ],
            'labeled_training_data' => [],
        ];
        $store->write($data);

        $count = $store->runEscalation(false);
        $this->assertSame(1, $count);

        $after = $store->read();
        $this->assertSame('pending', $after['reports'][0]['status']);
        $this->assertSame('escalated', $after['reports'][1]['status']);
        $this->assertStringContainsString('Belum Diverifikasi Guru', $after['reports'][1]['status_label']);
        // Eskalasi tidak boleh masuk data latih
        $this->assertCount(0, $after['labeled_training_data']);

        // Satu laporan hanya menghasilkan satu data latih (diperbarui, tidak digandakan)
        $store->upsertLabeledTrainingSample($after, 'rep_fresh', 70, 80, 70, 'Sedang', 'approve');
        $store->upsertLabeledTrainingSample($after, 'rep_fresh', 70, 80, 70, 'Tinggi', 'adjust');
        $this->assertCount(1, $after['labeled_training_data']);
        $this->assertSame('Tinggi', $after['labeled_training_data'][0]['final_risk_level']);
    }

    public function test_random_forest_activation_rules_on_isolated_test_dataset(): void
    {
        $analytics = $this->makeAnalytics();

        // 1) Kurang dari 300 data -> tidak dilatih, tetap Fuzzy Mamdani
        $tooSmall = [];
        for ($i = 0; $i < 120; $i++) {
            $tooSmall[] = ['avg_score' => 85, 'attendance_rate' => 92, 'participation_score' => 85, 'final_risk_level' => 'Rendah'];
        }
        $resSmall = $analytics->trainAndEvaluateRandomForest($tooSmall, 42);
        $this->assertFalse($resSmall['trained']);
        $this->assertFalse($resSmall['activated']);
        $this->assertFalse($analytics->isRandomForestActive());

        // 2) >= 300 data (>= 100 per kelas) dengan pola terpisah jelas -> RF dilatih & aktif bila macro F1 >= Fuzzy
        $dataset = [];
        mt_srand(123);
        for ($i = 0; $i < 110; $i++) {
            // Rendah: nilai tinggi, hadir tinggi, partisipasi tinggi
            $dataset[] = [
                'avg_score' => 84 + ($i % 15),
                'attendance_rate' => 88 + ($i % 12),
                'participation_score' => 78 + ($i % 20),
                'final_risk_level' => 'Rendah',
            ];
            // Sedang: nilai sedang, hadir sedang, partisipasi sedang
            $dataset[] = [
                'avg_score' => 68 + ($i % 12),
                'attendance_rate' => 75 + ($i % 12),
                'participation_score' => 58 + ($i % 16),
                'final_risk_level' => 'Sedang',
            ];
            // Tinggi: nilai rendah, hadir rendah, partisipasi rendah
            $dataset[] = [
                'avg_score' => 35 + ($i % 25),
                'attendance_rate' => 45 + ($i % 25),
                'participation_score' => 30 + ($i % 22),
                'final_risk_level' => 'Tinggi',
            ];
        }

        $resTrain = $analytics->trainAndEvaluateRandomForest($dataset, 42);
        $this->assertTrue($resTrain['trained']);
        $this->assertArrayHasKey('rf_metrics', $resTrain['meta']);
        $this->assertArrayHasKey('fuzzy_metrics', $resTrain['meta']);
        $this->assertGreaterThanOrEqual($resTrain['meta']['fuzzy_metrics']['macro_f1'], $resTrain['meta']['rf_metrics']['macro_f1']);
        $this->assertTrue($resTrain['activated']);
        $this->assertTrue($analytics->isRandomForestActive());

        // Evaluasi siswa saat RF aktif menggunakan Random Forest + mengembalikan probabilitas & rekomendasi
        $pred = $analytics->evaluate(48.0, 58.0, 42.0);
        $this->assertSame('Random Forest', $pred['method']);
        $this->assertSame('Tinggi', $pred['risk_level']);
        $this->assertNotNull($pred['probability']);
        $this->assertNotEmpty($pred['recommendation']);
    }
}
