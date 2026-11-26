<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ComplexityLevel;
use App\Enums\PeriodType;
use App\Enums\PriorityLevel;
use App\Enums\ReviewDecision;
use App\Enums\TargetStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Target;
use App\Models\Task;
use App\Models\TaskReview;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkCategory;
use App\Models\WorkLog;
use App\Models\WorkPeriod;
use App\Services\ProgressCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $progressService = app(ProgressCalculationService::class);

        // 1. Units (4 Units)
        $unitIt = Unit::create([
            'code' => 'IT-SIMRS',
            'name' => 'IT & SIMRS',
            'description' => 'Pengembangan aplikasi SIMRS, infrastruktur jaringan, keamanan siber, dan dukungan teknis internal.',
            'is_active' => true,
        ]);

        $unitRm = Unit::create([
            'code' => 'RMD-01',
            'name' => 'Rekam Medis Digital',
            'description' => 'Digitalisasi berkas rekam medis, integrasi SATUSEHAT, koding ICD-10, dan validasi data klinis.',
            'is_active' => true,
        ]);

        $unitOps = Unit::create([
            'code' => 'OPS-MNT',
            'name' => 'Operasional & Pemeliharaan',
            'description' => 'Pemeliharaan perangkat elektromedis, kalibrasi alat kesehatan, dan manajemen fasilitas.',
            'is_active' => true,
        ]);

        $unitMutu = Unit::create([
            'code' => 'QA-MUTU',
            'name' => 'Manajemen Mutu',
            'description' => 'Audit internal, standar akreditasi rumah sakit, SOP layanan, dan evaluasi indikator mutu.',
            'is_active' => true,
        ]);

        // 2. Users (6 core test accounts + 2 extra for realism)
        $password = Hash::make('password');

        $admin = User::create([
            'employee_id' => 'MTL-0001',
            'name' => 'Dr. Hendra Wijaya',
            'email' => 'admin@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Admin,
            'unit_id' => $unitMutu->id,
            'position' => 'Kepala Sistem Informasi & Mutu',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $spvIt = User::create([
            'employee_id' => 'MTL-0101',
            'name' => 'Budi Santoso, S.Kom',
            'email' => 'spv.it@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Supervisor,
            'unit_id' => $unitIt->id,
            'supervisor_id' => $admin->id,
            'position' => 'Supervisor IT & SIMRS',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $spvRm = User::create([
            'employee_id' => 'MTL-0201',
            'name' => 'Rina Kusuma, A.Md.RMIK',
            'email' => 'spv.rm@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Supervisor,
            'unit_id' => $unitRm->id,
            'supervisor_id' => $admin->id,
            'position' => 'Supervisor Rekam Medis Digital',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $stafIt1 = User::create([
            'employee_id' => 'MTL-0102',
            'name' => 'Andi Pratama',
            'email' => 'staf.it1@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Staff,
            'unit_id' => $unitIt->id,
            'supervisor_id' => $spvIt->id,
            'position' => 'Full-Stack Developer SIMRS',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $stafIt2 = User::create([
            'employee_id' => 'MTL-0103',
            'name' => 'Dimas Nugroho',
            'email' => 'staf.it2@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Staff,
            'unit_id' => $unitIt->id,
            'supervisor_id' => $spvIt->id,
            'position' => 'System & Network Engineer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $stafRm1 = User::create([
            'employee_id' => 'MTL-0202',
            'name' => 'Siti Rahmawati',
            'email' => 'staf.rm1@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Staff,
            'unit_id' => $unitRm->id,
            'supervisor_id' => $spvRm->id,
            'position' => 'Analis Rekam Medis Elektronik',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $stafOps1 = User::create([
            'employee_id' => 'MTL-0301',
            'name' => 'Fajar Hidayat',
            'email' => 'staf.ops1@medtechlog.local',
            'password' => $password,
            'role' => UserRole::Staff,
            'unit_id' => $unitOps->id,
            'supervisor_id' => $admin->id,
            'position' => 'Teknisi Elektromedis',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 3. Work Categories (6 Categories)
        $catDev = WorkCategory::create([
            'code' => 'DEV',
            'name' => 'Pengembangan SIMRS',
            'color' => '#0F766E',
            'description' => 'Pengembangan fitur baru, integrasi API, dan perbaikan bug aplikasi internal.',
            'is_active' => true,
        ]);

        $catInfra = WorkCategory::create([
            'code' => 'INFRA',
            'name' => 'Infrastruktur & Keamanan',
            'color' => '#0284C7',
            'description' => 'Pemeliharaan server, backup database, firewall, dan jaringan rumah sakit.',
            'is_active' => true,
        ]);

        $catEmr = WorkCategory::create([
            'code' => 'EMR',
            'name' => 'Digitalisasi Rekam Medis',
            'color' => '#0891B2',
            'description' => 'Migrasi rekam medis elektronik, validasi resume medis, dan sinkronisasi SATUSEHAT.',
            'is_active' => true,
        ]);

        $catHelpdesk = WorkCategory::create([
            'code' => 'SUP',
            'name' => 'Dukungan Teknis & Tiket',
            'color' => '#D97706',
            'description' => 'Penanganan insiden layanan harian, troubleshooting workstation, dan permintaan unit.',
            'is_active' => true,
        ]);

        $catCalib = WorkCategory::create([
            'code' => 'KAL',
            'name' => 'Kalibrasi & Pemeliharaan Alat',
            'color' => '#7C3AED',
            'description' => 'Preventive maintenance dan kalibrasi rutin perangkat medis.',
            'is_active' => true,
        ]);

        $catAudit = WorkCategory::create([
            'code' => 'QA',
            'name' => 'Audit Mutu & Kepatuhan',
            'color' => '#BE123C',
            'description' => 'Penyusunan SOP, evaluasi indikator mutu, dan dokumentasi akreditasi.',
            'is_active' => true,
        ]);

        // 4. Work Periods (3 Periods, including current active month)
        $now = now();
        $periodCurrent = WorkPeriod::create([
            'name' => $now->translatedFormat('F Y'),
            'type' => PeriodType::Monthly,
            'start_date' => $now->copy()->startOfMonth(),
            'end_date' => $now->copy()->endOfMonth(),
            'is_active' => true,
        ]);

        $periodQ4 = WorkPeriod::create([
            'name' => 'Triwulan IV ' . $now->year,
            'type' => PeriodType::Quarterly,
            'start_date' => $now->copy()->firstOfQuarter(),
            'end_date' => $now->copy()->lastOfQuarter(),
            'is_active' => true,
        ]);

        $periodPrev = WorkPeriod::create([
            'name' => $now->copy()->subMonth()->translatedFormat('F Y'),
            'type' => PeriodType::Monthly,
            'start_date' => $now->copy()->subMonth()->startOfMonth(),
            'end_date' => $now->copy()->subMonth()->endOfMonth(),
            'is_active' => false,
        ]);

        // 5. Targets (8 Targets across units)
        $targetsData = [
            [
                'title' => 'Integrasi Bridging API SATUSEHAT Rawat Jalan',
                'description' => 'Menyelesaikan bridging resource Encounter, Condition, dan Observation ke platform SATUSEHAT Kemenkes.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitIt->id,
                'work_category_id' => $catDev->id,
                'owner_id' => $stafIt1->id,
                'created_by' => $spvIt->id,
                'output_unit' => 'modul',
                'target_value' => 6,
                'weight' => 35,
                'priority' => PriorityLevel::Urgent,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Optimalisasi Uptime & Backup Otomatis Server SIMRS',
                'description' => 'Implementasi replikasi database harian, monitoring Prometheus, dan uji disaster recovery.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitIt->id,
                'work_category_id' => $catInfra->id,
                'owner_id' => $stafIt2->id,
                'created_by' => $spvIt->id,
                'output_unit' => 'server',
                'target_value' => 8,
                'weight' => 30,
                'priority' => PriorityLevel::High,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Penyelesaian Tiket Insiden Helpdesk SLA < 4 Jam',
                'description' => 'Penanganan cepat tiket gangguan sistem klinis, printer gelang pasien, dan jaringan poli.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitIt->id,
                'work_category_id' => $catHelpdesk->id,
                'owner_id' => $stafIt2->id,
                'created_by' => $spvIt->id,
                'output_unit' => 'tiket',
                'target_value' => 40,
                'weight' => 25,
                'priority' => PriorityLevel::Medium,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Digitalisasi & Validasi Resume Medis Rawat Inap',
                'description' => 'Audit kelengkapan tanda tangan elektronik dan koding ICD-10 pada berkas rawat inap.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitRm->id,
                'work_category_id' => $catEmr->id,
                'owner_id' => $stafRm1->id,
                'created_by' => $spvRm->id,
                'output_unit' => 'dokumen',
                'target_value' => 250,
                'weight' => 45,
                'priority' => PriorityLevel::High,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Sinkronisasi Master Data Pasien Duplikat (MPI)',
                'description' => 'Pembersihan dan penggabungan nomor rekam medis ganda untuk meningkatkan akurasi data.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitRm->id,
                'work_category_id' => $catEmr->id,
                'owner_id' => $stafRm1->id,
                'created_by' => $spvRm->id,
                'output_unit' => 'rekam',
                'target_value' => 120,
                'weight' => 35,
                'priority' => PriorityLevel::Medium,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Kalibrasi Berkala Perangkat ICU & Ruang Operasi',
                'description' => 'Uji fungsi dan kalibrasi pasien monitor, ventilator, dan infusion pump sesuai jadwal.',
                'work_period_id' => $periodCurrent->id,
                'unit_id' => $unitOps->id,
                'work_category_id' => $catCalib->id,
                'owner_id' => $stafOps1->id,
                'created_by' => $admin->id,
                'output_unit' => 'perangkat',
                'target_value' => 20,
                'weight' => 60,
                'priority' => PriorityLevel::High,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            [
                'title' => 'Penyusunan Dokumen SOP Keamanan Data Klinis',
                'description' => 'Pembaruan dokumen SOP perlindungan data pribadi pasien sesuai regulasi nasional.',
                'work_period_id' => $periodQ4->id,
                'unit_id' => $unitMutu->id,
                'work_category_id' => $catAudit->id,
                'owner_id' => $spvRm->id,
                'created_by' => $admin->id,
                'output_unit' => 'dokumen',
                'target_value' => 5,
                'weight' => 40,
                'priority' => PriorityLevel::Medium,
                'status' => TargetStatus::Active,
                'start_date' => $now->copy()->firstOfQuarter(),
                'end_date' => $now->copy()->lastOfQuarter(),
            ],
            [
                'title' => 'Upgrade Modul Farmasi & E-Resep Terintegrasi',
                'description' => 'Pembaruan antarmuka e-resep dokter dengan validasi interaksi obat otomatis.',
                'work_period_id' => $periodPrev->id,
                'unit_id' => $unitIt->id,
                'work_category_id' => $catDev->id,
                'owner_id' => $stafIt1->id,
                'created_by' => $spvIt->id,
                'output_unit' => 'modul',
                'target_value' => 4,
                'weight' => 40,
                'priority' => PriorityLevel::High,
                'status' => TargetStatus::Completed,
                'start_date' => $now->copy()->subMonth()->startOfMonth(),
                'end_date' => $now->copy()->subMonth()->endOfMonth(),
            ],
        ];

        $targets = [];
        foreach ($targetsData as $data) {
            $targets[] = Target::create($data);
        }

        // 6. Tasks (22 realistic tasks across all statuses, health states, and incidental tasks)
        $tasksSpec = [
            // Target 0: SATUSEHAT (stafIt1)
            [
                'target' => $targets[0], 'cat' => $catDev, 'assignee' => $stafIt1, 'creator' => $spvIt,
                'title' => 'Integrasi Endpoint Encounter Rawat Jalan',
                'est_h' => 12, 'start' => -14, 'due' => -5, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 2, 'unit' => 'modul', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::Completed,
                'completed_offset' => -6, 'logs' => [
                    [-13, 240, 0.5, 'Mapping payload FHIR Encounter dan autentikasi OAuth2'],
                    [-10, 300, 1.0, 'Implementasi queue worker pengiriman Encounter otomatis'],
                    [-6, 150, 0.5, 'Pengujian end-to-end di environment sandbox & produksi'],
                ],
            ],
            [
                'target' => $targets[0], 'cat' => $catDev, 'assignee' => $stafIt1, 'creator' => $spvIt,
                'title' => 'Integrasi Endpoint Condition (Diagnosa ICD-10)',
                'est_h' => 10, 'start' => -8, 'due' => 2, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 2, 'unit' => 'modul', 'priority' => PriorityLevel::High, 'status' => TaskStatus::PendingReview,
                'logs' => [
                    [-7, 270, 1.0, 'Sinkronisasi kode ICD-10 lokal ke standar FHIR Condition'],
                    [-3, 390, 1.0, 'Integrasi trigger simpan diagnosa poli dan logging response API'],
                ],
            ],
            [
                'target' => $targets[0], 'cat' => $catDev, 'assignee' => $stafIt1, 'creator' => $spvIt,
                'title' => 'Integrasi Endpoint Observation Tanda Vital',
                'est_h' => 14, 'start' => -6, 'due' => 1, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 2, 'unit' => 'modul', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-5, 240, 0.5, 'Pemetaan kode LOINC untuk tekanan darah, suhu, dan nadi'],
                    [-2, 300, 0.5, 'Pembuatan service serializer tanda vital ke JSON FHIR'],
                ],
            ],
            [
                'target' => $targets[0], 'cat' => $catDev, 'assignee' => $stafIt1, 'creator' => $spvIt,
                'title' => 'Dashboard Monitoring Kegagalan Antrean SATUSEHAT',
                'est_h' => 8, 'start' => -10, 'due' => -2, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 1, 'unit' => 'modul', 'priority' => PriorityLevel::High, 'status' => TaskStatus::RevisionRequired,
                'logs' => [
                    [-9, 300, 0.5, 'Membuat tampilan tabel retry job gagal dan filter tanggal'],
                    [-4, 240, 0.4, 'Menambahkan tombol retry massal dan export log error'],
                ],
            ],

            // Target 1: Server & Backup (stafIt2)
            [
                'target' => $targets[1], 'cat' => $catInfra, 'assignee' => $stafIt2, 'creator' => $spvIt,
                'title' => 'Konfigurasi Replikasi Master-Slave MySQL SIMRS',
                'est_h' => 8, 'start' => -15, 'due' => -7, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 3, 'unit' => 'server', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::Completed,
                'completed_offset' => -7, 'logs' => [
                    [-14, 240, 1.5, 'Konfigurasi binlog GTID pada server master SIMRS'],
                    [-11, 270, 1.5, 'Sinkronisasi initial dump dan verifikasi replication lag 0 detik'],
                ],
            ],
            [
                'target' => $targets[1], 'cat' => $catInfra, 'assignee' => $stafIt2, 'creator' => $spvIt,
                'title' => 'Setup Alerting Prometheus & Grafana Server Produksi',
                'est_h' => 6, 'start' => -5, 'due' => 3, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 3, 'unit' => 'server', 'priority' => PriorityLevel::High, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-4, 180, 1.5, 'Instalasi node_exporter dan mysqld_exporter pada 3 server'],
                    [-1, 150, 0.5, 'Konfigurasi alert Telegram untuk beban CPU > 85%'],
                ],
            ],
            [
                'target' => $targets[1], 'cat' => $catInfra, 'assignee' => $stafIt2, 'creator' => $spvIt,
                'title' => 'Simulasi Restore Backup Disaster Recovery',
                'est_h' => 5, 'start' => -7, 'due' => -1, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 2, 'unit' => 'server', 'priority' => PriorityLevel::High, 'status' => TaskStatus::OnHold,
                'logs' => [
                    [-6, 120, 0.5, 'Menyiapkan VM staging untuk uji restore database backup mingguan'],
                ],
                'obstacle' => 'Kapasitas storage SAN pada cluster staging penuh 98%, menunggu penambahan disk baru.',
                'solution_plan' => 'Pembersihan snapshot lama dan permintaan alokasi 500GB ke tim infrastruktur.',
            ],

            // Target 2: Helpdesk (stafIt2)
            [
                'target' => $targets[2], 'cat' => $catHelpdesk, 'assignee' => $stafIt2, 'creator' => $spvIt,
                'title' => 'Penanganan Tiket Gangguan Jaringan & Printer Poli Minggu 1-2',
                'est_h' => 12, 'start' => -18, 'due' => -8, 'complexity' => ComplexityLevel::Light,
                'est_out' => 20, 'unit' => 'tiket', 'priority' => PriorityLevel::Medium, 'status' => TaskStatus::Completed,
                'completed_offset' => -9, 'logs' => [
                    [-17, 210, 7, 'Perbaikan koneksi LAN poli anak dan konfigurasi ulang printer barcode'],
                    [-12, 240, 8, 'Troubleshooting PC kasir dan penggantian kabel patch cord UGD'],
                    [-9, 180, 5, 'Penutupan 5 tiket permintaan reset akses akun SIMRS'],
                ],
            ],
            [
                'target' => $targets[2], 'cat' => $catHelpdesk, 'assignee' => $stafIt2, 'creator' => $spvIt,
                'title' => 'Penanganan Tiket Operasional SIMRS Minggu 3-4',
                'est_h' => 12, 'start' => -7, 'due' => 5, 'complexity' => ComplexityLevel::Light,
                'est_out' => 20, 'unit' => 'tiket', 'priority' => PriorityLevel::Medium, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-5, 240, 8, 'Menangani tiket antrean farmasi dan kalibrasi scanner barcode'],
                    [-2, 210, 6, 'Pendampingan pengguna baru di ruang rawat inap lantai 3'],
                ],
            ],

            // Target 3: Rekam Medis (stafRm1)
            [
                'target' => $targets[3], 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $spvRm,
                'title' => 'Validasi Resume Medis Rawat Inap Bangsal Melati',
                'est_h' => 10, 'start' => -16, 'due' => -6, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 100, 'unit' => 'dokumen', 'priority' => PriorityLevel::High, 'status' => TaskStatus::Completed,
                'completed_offset' => -4, 'logs' => [
                    [-15, 240, 35, 'Verifikasi kelengkapan resume pulang dan kode ICD-10 batch 1'],
                    [-11, 270, 40, 'Koordinasi dengan DPJP untuk melengkapi tanda tangan elektronik'],
                    [-4, 210, 25, 'Finalisasi verifikasi dan arsip digital 100 dokumen'],
                ],
            ],
            [
                'target' => $targets[3], 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $spvRm,
                'title' => 'Validasi Resume Medis Rawat Inap Bangsal Anggrek',
                'est_h' => 12, 'start' => -6, 'due' => 3, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 100, 'unit' => 'dokumen', 'priority' => PriorityLevel::High, 'status' => TaskStatus::PendingReview,
                'logs' => [
                    [-5, 300, 55, 'Audit kelengkapan resume medis dan hasil penunjang radiologi'],
                    [-1, 330, 45, 'Penyelesaian koreksi koding prosedur ICD-9-CM'],
                ],
            ],
            [
                'target' => $targets[3], 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $spvRm,
                'title' => 'Audit Kelengkapan Informed Consent Elektronik',
                'est_h' => 6, 'start' => -3, 'due' => 6, 'complexity' => ComplexityLevel::Light,
                'est_out' => 50, 'unit' => 'dokumen', 'priority' => PriorityLevel::Medium, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-2, 150, 22, 'Sampling dan pengecekan formulir persetujuan tindakan medis'],
                ],
            ],

            // Target 4: MPI Duplikat (stafRm1)
            [
                'target' => $targets[4], 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $spvRm,
                'title' => 'Identifikasi & Merging Pasien Duplikat Rawat Jalan',
                'est_h' => 8, 'start' => -12, 'due' => -2, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 70, 'unit' => 'rekam', 'priority' => PriorityLevel::Medium, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-10, 210, 30, 'Pencocokan NIK dan tanggal lahir pada data pasien duplikat'],
                    [-5, 180, 25, 'Eksekusi merging nomor RM dengan verifikasi riwayat kunjungan'],
                ],
            ],
            [
                'target' => $targets[4], 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $spvRm,
                'title' => 'Pembuatan Laporan Rekonsiliasi Master Patient Index',
                'est_h' => 4, 'start' => 0, 'due' => 7, 'complexity' => ComplexityLevel::Light,
                'est_out' => 50, 'unit' => 'rekam', 'priority' => PriorityLevel::Low, 'status' => TaskStatus::NotStarted,
                'logs' => [],
            ],

            // Target 5: Kalibrasi Alat (stafOps1)
            [
                'target' => $targets[5], 'cat' => $catCalib, 'assignee' => $stafOps1, 'creator' => $admin,
                'title' => 'Kalibrasi Pasien Monitor Ruang ICU (10 Unit)',
                'est_h' => 10, 'start' => -14, 'due' => -5, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 10, 'unit' => 'perangkat', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::Completed,
                'completed_offset' => -5, 'logs' => [
                    [-13, 300, 5, 'Uji akurasi ECG, SpO2, dan NIBP pada 5 unit pasien monitor ICU'],
                    [-8, 330, 5, 'Kalibrasi sisa 5 unit dan penempelan stiker laik pakai'],
                ],
            ],
            [
                'target' => $targets[5], 'cat' => $catCalib, 'assignee' => $stafOps1, 'creator' => $admin,
                'title' => 'Preventive Maintenance Ventilator & Syringe Pump OK',
                'est_h' => 12, 'start' => -5, 'due' => 2, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 10, 'unit' => 'perangkat', 'priority' => PriorityLevel::High, 'status' => TaskStatus::InProgress,
                'logs' => [
                    [-4, 240, 4, 'Penggantian filter bakteri dan uji kebocoran sirkuit ventilator'],
                    [-1, 210, 2, 'Pengecekan akurasi laju infus pada syringe pump kamar operasi'],
                ],
            ],

            // Target 6: SOP Mutu (spvRm)
            [
                'target' => $targets[6], 'cat' => $catAudit, 'assignee' => $spvRm, 'creator' => $admin,
                'title' => 'Revisi SOP Hak Akses & Kerahasiaan Rekam Medis',
                'est_h' => 8, 'start' => -10, 'due' => 4, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 3, 'unit' => 'dokumen', 'priority' => PriorityLevel::Medium, 'status' => TaskStatus::PendingReview,
                'logs' => [
                    [-8, 240, 2, 'Penyusunan draf SOP sesuai UU PDP dan Permenkes RME'],
                    [-3, 180, 1, 'Review lintas unit bersama tim IT dan komite medis'],
                ],
            ],

            // Target 7: Prev Month Farmasi (stafIt1)
            [
                'target' => $targets[7], 'cat' => $catDev, 'assignee' => $stafIt1, 'creator' => $spvIt,
                'title' => 'Implementasi Validasi Interaksi Obat E-Resep',
                'est_h' => 16, 'start' => -28, 'due' => -18, 'complexity' => ComplexityLevel::Heavy,
                'est_out' => 4, 'unit' => 'modul', 'priority' => PriorityLevel::High, 'status' => TaskStatus::Completed,
                'completed_offset' => -19, 'logs' => [
                    [-26, 360, 2, 'Integrasi database interaksi obat dan peringatan dosis maksimum'],
                    [-22, 360, 1, 'UAT bersama apoteker instalasi farmasi rawat jalan'],
                    [-19, 180, 1, 'Deployment produksi dan pemantauan pasca rilis'],
                ],
            ],

            // Incidental Tasks (is_incidental = true, target = null)
            [
                'target' => null, 'cat' => $catHelpdesk, 'assignee' => $stafIt1, 'creator' => $stafIt1,
                'title' => 'Hotfix Bug Cetak Surat Kontrol BPJS VClaim',
                'est_h' => 3, 'start' => -4, 'due' => -3, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 1, 'unit' => 'perbaikan', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::Completed,
                'is_incidental' => true, 'completed_offset' => -3, 'logs' => [
                    [-4, 120, 0.5, 'Investigasi error timeout API VClaim saat generate nomor surat kontrol'],
                    [-3, 120, 0.5, 'Patch retry mechanism dan verifikasi cetak di loket pendaftaran'],
                ],
            ],
            [
                'target' => null, 'cat' => $catInfra, 'assignee' => $stafIt2, 'creator' => $stafIt2,
                'title' => 'Mitigasi Lonjakan Trafik VPN Akses Dokter Jaga',
                'est_h' => 2.5, 'start' => -2, 'due' => 0, 'complexity' => ComplexityLevel::Light,
                'est_out' => 1, 'unit' => 'insiden', 'priority' => PriorityLevel::High, 'status' => TaskStatus::Completed,
                'is_incidental' => true, 'completed_offset' => -1, 'logs' => [
                    [-2, 90, 0.5, 'Analisis log firewall dan optimasi pool IP VPN'],
                    [-1, 60, 0.5, 'Uji koneksi remote bersama 3 dokter spesialis'],
                ],
            ],
            [
                'target' => null, 'cat' => $catEmr, 'assignee' => $stafRm1, 'creator' => $stafRm1,
                'title' => 'Penyiapan Data Kunjungan Mendadak untuk Audit Dinkes',
                'est_h' => 4, 'start' => -1, 'due' => 1, 'complexity' => ComplexityLevel::Light,
                'est_out' => 1, 'unit' => 'laporan', 'priority' => PriorityLevel::Urgent, 'status' => TaskStatus::InProgress,
                'is_incidental' => true, 'logs' => [
                    [-1, 150, 0.6, 'Ekstraksi dan pembersihan data 10 besar penyakit triwulan berjalan'],
                ],
            ],
            [
                'target' => null, 'cat' => $catAudit, 'assignee' => $stafOps1, 'creator' => $stafOps1,
                'title' => 'Inspeksi Mendadak UPS Ruang Server & Laboratorium',
                'est_h' => 3, 'start' => -3, 'due' => -2, 'complexity' => ComplexityLevel::Medium,
                'est_out' => 2, 'unit' => 'perangkat', 'priority' => PriorityLevel::High, 'status' => TaskStatus::Rejected,
                'is_incidental' => true, 'logs' => [
                    [-3, 120, 1, 'Pengecekan voltase baterai UPS ruang laboratorium'],
                ],
            ],
        ];

        $createdTasks = [];

        foreach ($tasksSpec as $idx => $spec) {
            $task = Task::create([
                'target_id' => $spec['target']?->id,
                'work_category_id' => $spec['cat']->id,
                'assigned_to' => $spec['assignee']->id,
                'created_by' => $spec['creator']->id,
                'title' => $spec['title'],
                'description' => 'Pelaksanaan rincian pekerjaan: ' . $spec['title'] . ' sesuai standar operasional MedTechLog.',
                'is_incidental' => $spec['is_incidental'] ?? false,
                'estimated_hours' => $spec['est_h'],
                'estimated_start_date' => $now->copy()->addDays($spec['start']),
                'due_date' => $now->copy()->addDays($spec['due']),
                'complexity' => $spec['complexity'],
                'estimated_cost' => ($idx % 3 === 0) ? 1500000 : null,
                'estimated_output' => $spec['est_out'],
                'output_unit' => $spec['unit'],
                'priority' => $spec['priority'],
                'status' => $spec['status'],
            ]);

            foreach ($spec['logs'] as $logIdx => [$dayOffset, $minutes, $outAchieved, $desc]) {
                $isLast = $logIdx === count($spec['logs']) - 1;
                $statusAfter = $isLast ? $spec['status'] : TaskStatus::InProgress;

                WorkLog::create([
                    'task_id' => $task->id,
                    'user_id' => $spec['assignee']->id,
                    'log_date' => $now->copy()->addDays($dayOffset)->toDateString(),
                    'start_time' => '08:30:00',
                    'end_time' => $now->copy()->setTime(8, 30)->addMinutes($minutes)->format('H:i:s'),
                    'duration_minutes' => $minutes,
                    'output_achieved' => $outAchieved,
                    'activity_description' => $desc,
                    'status_after_log' => $statusAfter,
                    'obstacle' => ($isLast && isset($spec['obstacle'])) ? $spec['obstacle'] : null,
                    'solution_plan' => ($isLast && isset($spec['solution_plan'])) ? $spec['solution_plan'] : null,
                ]);
            }

            $task = $progressService->recalculateTask($task, $spec['status']);

            if (isset($spec['completed_offset'])) {
                $task->update([
                    'actual_completed_at' => $now->copy()->addDays($spec['completed_offset'])->setTime(16, 15),
                ]);
            }

            $createdTasks[] = $task;
        }

        // Add a subtask example under task 0
        $subtask = Task::create([
            'target_id' => $targets[0]->id,
            'parent_task_id' => $createdTasks[2]->id,
            'work_category_id' => $catDev->id,
            'assigned_to' => $stafIt1->id,
            'created_by' => $stafIt1->id,
            'title' => 'Unit Test Mapping LOINC Tanda Vital',
            'description' => 'Memastikan seluruh kode LOINC sesuai dokumentasi SATUSEHAT terbaru.',
            'is_incidental' => false,
            'estimated_hours' => 3,
            'estimated_start_date' => $now->copy()->subDays(2),
            'due_date' => $now->copy()->addDays(2),
            'complexity' => ComplexityLevel::Light,
            'estimated_output' => 1,
            'output_unit' => 'suite',
            'priority' => PriorityLevel::Medium,
            'status' => TaskStatus::InProgress,
        ]);
        WorkLog::create([
            'task_id' => $subtask->id,
            'user_id' => $stafIt1->id,
            'log_date' => $now->copy()->subDay()->toDateString(),
            'start_time' => '13:30:00',
            'end_time' => '15:00:00',
            'duration_minutes' => 90,
            'output_achieved' => 0.5,
            'activity_description' => 'Menulis 12 test case untuk validasi format payload Observation.',
            'status_after_log' => TaskStatus::InProgress,
        ]);
        $progressService->recalculateTask($subtask, TaskStatus::InProgress);

        // 7. Sample URL Attachments
        Attachment::create([
            'attachable_type' => Task::class,
            'attachable_id' => $createdTasks[0]->id,
            'uploaded_by' => $stafIt1->id,
            'type' => 'url',
            'title' => 'Dokumentasi Integrasi FHIR Encounter (Internal Wiki)',
            'external_url' => 'https://satusehat.kemkes.go.id/platform/docs/id/interoperability/encounter/',
        ]);

        Attachment::create([
            'attachable_type' => Task::class,
            'attachable_id' => $createdTasks[1]->id,
            'uploaded_by' => $stafIt1->id,
            'type' => 'url',
            'title' => 'Laporan Uji Sandbox Condition ICD-10',
            'external_url' => 'https://satusehat.kemkes.go.id/platform/docs/id/interoperability/condition/',
        ]);

        // 8. Sample Task Reviews
        TaskReview::create([
            'task_id' => $createdTasks[0]->id,
            'reviewer_id' => $spvIt->id,
            'decision' => ReviewDecision::Approved,
            'comments' => 'Integrasi berjalan stabil di produksi dengan tingkat keberhasilan pengiriman 99.8%. Kerja bagus!',
            'reviewed_at' => $now->copy()->subDays(5),
        ]);

        TaskReview::create([
            'task_id' => $createdTasks[3]->id,
            'reviewer_id' => $spvIt->id,
            'decision' => ReviewDecision::RevisionRequired,
            'comments' => 'Mohon tambahkan filter berdasarkan kode HTTP error (4xx/5xx) dan ekspor CSV pada dashboard antrean.',
            'reviewed_at' => $now->copy()->subDays(2),
        ]);

        TaskReview::create([
            'task_id' => $createdTasks[9]->id,
            'reviewer_id' => $spvRm->id,
            'decision' => ReviewDecision::Approved,
            'comments' => 'Seluruh 100 berkas resume medis Bangsal Melati sudah tervalidasi lengkap.',
            'reviewed_at' => $now->copy()->subDays(4),
        ]);

        TaskReview::create([
            'task_id' => $createdTasks[21]->id,
            'reviewer_id' => $admin->id,
            'decision' => ReviewDecision::Rejected,
            'comments' => 'Bukti pengukuran beban UPS ruang server belum dilampirkan. Harap ajukan ulang setelah inspeksi lengkap.',
            'reviewed_at' => $now->copy()->subDays(2),
        ]);

        // 9. Sample Audit Logs
        AuditLog::create([
            'user_id' => $spvIt->id,
            'action' => 'created',
            'auditable_type' => Target::class,
            'auditable_id' => $targets[0]->id,
            'new_values' => ['title' => $targets[0]->title, 'target_value' => 6, 'weight' => 35],
            'ip_address' => '127.0.0.1',
            'created_at' => $now->copy()->subDays(15),
        ]);

        AuditLog::create([
            'user_id' => $spvIt->id,
            'action' => 'reviewed',
            'auditable_type' => Task::class,
            'auditable_id' => $createdTasks[3]->id,
            'old_values' => ['status' => 'pending_review'],
            'new_values' => ['status' => 'revision_required', 'decision' => 'revision_required'],
            'ip_address' => '127.0.0.1',
            'created_at' => $now->copy()->subDays(2),
        ]);

        AuditLog::create([
            'user_id' => $stafRm1->id,
            'action' => 'status_changed',
            'auditable_type' => Task::class,
            'auditable_id' => $createdTasks[10]->id,
            'old_values' => ['status' => 'in_progress'],
            'new_values' => ['status' => 'pending_review'],
            'ip_address' => '127.0.0.1',
            'created_at' => $now->copy()->subDay(),
        ]);

        // 10. Sample In-App Notifications
        $notifications = [
            [
                'notifiable_id' => $spvIt->id,
                'data' => [
                    'type' => 'task_submitted',
                    'title' => 'Pengajuan Verifikasi Tugas',
                    'message' => 'Andi Pratama mengajukan verifikasi untuk "Integrasi Endpoint Condition (Diagnosa ICD-10)".',
                    'task_id' => $createdTasks[1]->id,
                    'url' => '/reviews/' . $createdTasks[1]->id,
                ],
                'read_at' => null,
            ],
            [
                'notifiable_id' => $stafIt1->id,
                'data' => [
                    'type' => 'task_reviewed',
                    'title' => 'Hasil Verifikasi: Minta Revisi',
                    'message' => 'Budi Santoso, S.Kom meminta revisi pada "Dashboard Monitoring Kegagalan Antrean SATUSEHAT".',
                    'task_id' => $createdTasks[3]->id,
                    'url' => '/tasks/' . $createdTasks[3]->id,
                ],
                'read_at' => null,
            ],
            [
                'notifiable_id' => $spvRm->id,
                'data' => [
                    'type' => 'task_submitted',
                    'title' => 'Pengajuan Verifikasi Tugas',
                    'message' => 'Siti Rahmawati mengajukan verifikasi untuk "Validasi Resume Medis Rawat Inap Bangsal Anggrek".',
                    'task_id' => $createdTasks[10]->id,
                    'url' => '/reviews/' . $createdTasks[10]->id,
                ],
                'read_at' => null,
            ],
            [
                'notifiable_id' => $admin->id,
                'data' => [
                    'type' => 'task_submitted',
                    'title' => 'Pengajuan Verifikasi Tugas',
                    'message' => 'Rina Kusuma, A.Md.RMIK mengajukan verifikasi untuk "Revisi SOP Hak Akses & Kerahasiaan Rekam Medis".',
                    'task_id' => $createdTasks[16]->id,
                    'url' => '/reviews/' . $createdTasks[16]->id,
                ],
                'read_at' => null,
            ],
        ];

        foreach ($notifications as $n) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\SystemAlert',
                'notifiable_type' => User::class,
                'notifiable_id' => $n['notifiable_id'],
                'data' => json_encode($n['data']),
                'read_at' => $n['read_at'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
