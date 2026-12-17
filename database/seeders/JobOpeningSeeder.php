<?php

namespace Database\Seeders;

use App\Http\Controllers\KarirController;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobOpeningSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = DB::table('users')->where('email', 'admin1@ewf.test')->value('id');
        $now = now();

        // Lowongan CONTOH untuk pengembangan. Ganti lewat panel admin.
        $jobs = self::defaultJobDefinitions();

        if (DB::table('job_openings')->count() === 0) {
            foreach ($jobs as $job) {
                DB::table('job_openings')->insert([
                    'created_by' => $adminId,
                    'title' => $job['title'],
                    'type' => $job['type'],
                    'description' => $job['description'],
                    'requirements' => $job['requirements'],
                    'deadline' => now()->addDays($job['deadline_days'])->toDateString(),
                    'is_active' => $job['is_active'],
                    'created_at' => $now->copy()->subDays(mt_rand(5, 40)),
                    'updated_at' => $now,
                ]);
            }

            KarirController::clearCache();

            return;
        }

        // Lengkapi persyaratan & deskripsi placeholder pada lowongan yang sudah ada tanpa menimpa data kustom.
        $existingJobs = DB::table('job_openings')
            ->select(['id', 'title', 'type', 'description', 'requirements'])
            ->get();

        foreach ($existingJobs as $existingJob) {
            $updates = [];

            if (self::needsPlaceholderReplacement($existingJob->requirements, '[Persyaratan')) {
                $updates['requirements'] = self::resolveRequirementsForTitle(
                    (string) $existingJob->title,
                    (string) $existingJob->type,
                );
            }

            if (self::needsPlaceholderReplacement($existingJob->description, '[Deskripsi pekerjaan')) {
                $updates['description'] = self::resolveDescriptionForTitle(
                    (string) $existingJob->title,
                    (string) $existingJob->type,
                );
            }

            if ($updates !== []) {
                $updates['updated_at'] = $now;
                DB::table('job_openings')
                    ->where('id', $existingJob->id)
                    ->update($updates);
            }
        }

        KarirController::clearCache();
    }

    /**
     * @return list<array{
     *     title: string,
     *     type: string,
     *     deadline_days: int,
     *     is_active: bool,
     *     description: string,
     *     requirements: string
     * }>
     */
    public static function defaultJobDefinitions(): array
    {
        return [
            [
                'title' => 'Magang Staff Administrasi',
                'type' => 'magang',
                'deadline_days' => 45,
                'is_active' => true,
                'description' => 'Mendukung operasional administrasi harian kantor cabang, termasuk pengarsipan dokumen, pencatatan surat masuk dan keluar, serta penyusunan rekap data kegiatan operasional.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Mahasiswa aktif atau lulusan baru D3/S1 Administrasi Bisnis, Manajemen, Akuntansi, atau jurusan terkait
- Menguasai Microsoft Office (Word, Excel, PowerPoint) serta Google Workspace untuk pengolahan data dan dokumen
- Memahami dasar pengarsipan dokumen fisik maupun digital secara rapi dan sistematis
- Mampu menyusun laporan administrasi harian dan rekap data sederhana dengan akurat

Soft Skill:
- Teliti, rapi, dan terorganisir dalam mengelola berkas serta jadwal kerja
- Bertanggung jawab, disiplin, dan mampu menjaga kerahasiaan dokumen perusahaan
- Komunikatif serta mudah berkoordinasi dengan tim lintas divisi
- Inisiatif, cepat belajar, dan mampu mengelola waktu dengan baik
TEXT,
            ],
            [
                'title' => 'Magang Digital Marketing',
                'type' => 'magang',
                'deadline_days' => 30,
                'is_active' => true,
                'description' => 'Membantu perencanaan dan produksi konten media sosial, penulisan copywriting edukatif seputar industri pialang berjangka, serta pemantauan performa kampanye digital perusahaan.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Mahasiswa aktif atau lulusan baru Ilmu Komunikasi, Pemasaran Digital, Desain Komunikasi Visual, atau bidang terkait
- Menguasai tools desain dan editing dasar (Canva, CapCut, Figma, atau Adobe Creative Suite)
- Memahami pengelolaan media sosial (Instagram, TikTok, LinkedIn) serta teknik copywriting yang menarik
- Mengenal dasar analitik media sosial (reach, engagement, insight konten)

Soft Skill:
- Kreatif, peka terhadap tren digital, dan mampu menghasilkan ide konten yang segar
- Komunikatif dan mampu menyampaikan pesan edukatif dengan bahasa yang mudah dipahami
- Bertanggung jawab terhadap tenggat waktu publikasi konten
- Terbuka terhadap masukan serta nyaman berkolaborasi dalam tim kreatif
TEXT,
            ],
            [
                'title' => 'Magang Customer Service',
                'type' => 'magang',
                'deadline_days' => 60,
                'is_active' => true,
                'description' => 'Membantu tim layanan nasabah dalam menjawab pertanyaan umum, mendata kebutuhan calon nasabah, serta mendukung pencatatan tindak lanjut layanan harian secara profesional.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Mahasiswa aktif atau lulusan baru D3/S1 Ilmu Komunikasi, Manajemen, Hubungan Masyarakat, atau semua jurusan
- Mampu mengoperasikan komputer, Microsoft Office, dan aplikasi komunikasi pelanggan (WhatsApp Business/email)
- Mampu mencatat log pertanyaan dan tindak lanjut nasabah secara tertib dan jelas
- Memahami etika komunikasi pelayanan pelanggan secara lisan maupun tulisan

Soft Skill:
- Komunikatif, ramah, sabar, dan berpenampilan rapi serta profesional
- Bertanggung jawab, jujur, dan mampu menjaga kerahasiaan informasi nasabah
- Empatik dan mampu mendengarkan kebutuhan lawan bicara dengan baik
- Cepat beradaptasi serta siap bekerja sama dalam tim layanan
TEXT,
            ],
            [
                'title' => 'Magang Data Entry (sudah ditutup)',
                'type' => 'magang',
                'deadline_days' => -10,
                'is_active' => false,
                'description' => 'Membantu input, verifikasi, dan pembaruan basis data operasional serta pengecekan kelengkapan dokumen pendukung secara berkala.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Mahasiswa aktif atau lulusan baru Sistem Informasi, Statistika, Administrasi, atau bidang terkait
- Mahir menggunakan Microsoft Excel / Google Sheets (filter, sorting, validasi data, dan rumus dasar)
- Mampu mengetik dengan cepat dan tingkat akurasi tinggi
- Terbiasa melakukan pengecekan ulang kesesuaian data antara dokumen sumber dan sistem

Soft Skill:
- Sangat teliti dan fokus terhadap detail angka maupun teks
- Bertanggung jawab, jujur, dan menjaga kerahasiaan data internal perusahaan
- Disiplin dalam menyelesaikan target input data tepat waktu
- Mampu bekerja secara konsisten dan komunikatif saat menemukan ketidaksesuaian data
TEXT,
            ],
            [
                'title' => 'Staff Customer Service',
                'type' => 'kerja',
                'deadline_days' => 40,
                'is_active' => true,
                'description' => 'Menjadi garda terdepan pelayanan nasabah PT Equityworld Futures dalam memberikan informasi produk, menangani pertanyaan dan keluhan secara solutif, serta memastikan kepuasan layanan.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Pendidikan minimal D3/S1 semua jurusan (diutamakan Ilmu Komunikasi, Manajemen, atau bidang terkait)
- Menguasai komputer, Microsoft Office (Word, Excel), serta terbiasa menggunakan sistem CRM atau pencatatan tiket layanan
- Mampu menyusun laporan harian layanan dan eskalasi keluhan nasabah secara terstruktur
- Memahami standar pelayanan prima (service excellence) melalui telepon, chat, email, dan tatap muka

Soft Skill:
- Komunikatif, ramah, sabar, dan mampu menjelaskan informasi dengan bahasa yang jelas serta santun
- Bertanggung jawab, jujur, dan berintegritas tinggi dalam menjaga kerahasiaan data nasabah
- Mampu mengelola emosi, tetap tenang di bawah tekanan, dan sigap memberikan solusi
- Proaktif, berorientasi pada kepuasan pelanggan, serta solid dalam kerja tim
TEXT,
            ],
            [
                'title' => 'Staff Back Office',
                'type' => 'kerja',
                'deadline_days' => 25,
                'is_active' => true,
                'description' => 'Mengelola verifikasi dokumen operasional, pemrosesan administrasi transaksi, rekonsiliasi data harian, serta pelaporan kepatuhan internal sesuai prosedur perusahaan.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Pendidikan minimal D3/S1 Akuntansi, Manajemen Keuangan, Ekonomi, atau Administrasi Bisnis
- Menguasai Microsoft Excel tingkat menengah (VLOOKUP/XLOOKUP, Pivot Table, rekap data)
- Memahami alur verifikasi dokumen, pencatatan administrasi, dan rekonsiliasi laporan harian
- Mampu menyusun laporan operasional secara akurat dan sesuai SOP perusahaan

Soft Skill:
- Teliti, cermat, dan memiliki kemampuan analisis administratif yang kuat
- Bertanggung jawab, disiplin, dan menjunjung tinggi integritas serta kepatuhan prosedur
- Mampu mengatur prioritas pekerjaan agar laporan selesai sesuai tenggat waktu
- Komunikatif dan mampu berkoordinasi dengan divisi operasional maupun kepatuhan
TEXT,
            ],
            [
                'title' => 'Marketing Executive',
                'type' => 'kerja',
                'deadline_days' => 50,
                'is_active' => true,
                'description' => 'Mengembangkan jaringan calon nasabah, melakukan edukasi dan presentasi produk perdagangan berjangka komoditi secara profesional, serta membangun hubungan jangka panjang dengan klien.',
                'requirements' => <<<'TEXT'
Hard Skill:
- Pendidikan minimal D3/S1 semua jurusan (diutamakan Manajemen, Pemasaran, Ekonomi, atau Komunikasi)
- Mampu menyusun materi presentasi bisnis dan mengoperasikan Microsoft Office / Google Workspace
- Memahami teknik prospecting, presentasi produk, dan negosiasi bisnis secara profesional
- Memiliki ketertarikan pada industri keuangan, investasi, atau perdagangan berjangka komoditi

Soft Skill:
- Komunikatif, percaya diri, persuasif, dan memiliki kemampuan membangun relasi (networking) yang baik
- Bertanggung jawab, berorientasi pada target, dan memiliki motivasi kerja yang tinggi
- Pantang menyerah, adaptif, serta mampu menangani penolakan dengan sikap positif
- Jujur, beretika profesional, dan mampu bekerja mandiri maupun dalam tim
TEXT,
            ],
        ];
    }

    public static function resolveRequirementsForTitle(string $title, string $type = 'kerja'): string
    {
        foreach (self::defaultJobDefinitions() as $definition) {
            if (mb_strtolower($definition['title']) === mb_strtolower(trim($title))) {
                return $definition['requirements'];
            }
        }

        $normalized = mb_strtolower($title);
        $isMagang = $type === 'magang' || str_contains($normalized, 'magang') || str_contains($normalized, 'intern');

        if (str_contains($normalized, 'customer') || str_contains($normalized, 'cs') || str_contains($normalized, 'pelayanan')) {
            return self::findDefinitionRequirements($isMagang ? 'Magang Customer Service' : 'Staff Customer Service');
        }

        if (str_contains($normalized, 'digital marketing') || str_contains($normalized, 'sosial media') || str_contains($normalized, 'social media') || str_contains($normalized, 'konten')) {
            return self::findDefinitionRequirements('Magang Digital Marketing');
        }

        if (str_contains($normalized, 'marketing') || str_contains($normalized, 'sales') || str_contains($normalized, 'business') || str_contains($normalized, 'konsultan')) {
            return self::findDefinitionRequirements('Marketing Executive');
        }

        if (str_contains($normalized, 'back office') || str_contains($normalized, 'keuangan') || str_contains($normalized, 'finance') || str_contains($normalized, 'akuntansi')) {
            return self::findDefinitionRequirements('Staff Back Office');
        }

        if (str_contains($normalized, 'data entry') || str_contains($normalized, 'data')) {
            return self::findDefinitionRequirements('Magang Data Entry (sudah ditutup)');
        }

        if (str_contains($normalized, 'admin')) {
            return self::findDefinitionRequirements('Magang Staff Administrasi');
        }

        $educationLine = $isMagang
            ? '- Mahasiswa aktif atau lulusan baru D3/S1 jurusan yang relevan dengan posisi ini'
            : '- Pendidikan minimal D3/S1 jurusan yang relevan dengan posisi ini';

        return <<<TEXT
Hard Skill:
{$educationLine}
- Menguasai pengoperasian komputer serta aplikasi perkantoran (Microsoft Office / Google Workspace)
- Mampu menyusun laporan kerja dan dokumentasi tugas secara rapi dan terstruktur
- Memahami dasar tugas operasional sesuai bidang {$title}

Soft Skill:
- Komunikatif, ramah, dan mampu berkoordinasi dengan baik di dalam tim
- Bertanggung jawab, jujur, disiplin, dan berintegritas tinggi
- Teliti, cepat belajar, dan adaptif terhadap perkembangan lingkungan kerja
- Mampu mengelola waktu dengan baik serta menyelesaikan pekerjaan sesuai tenggat waktu
TEXT;
    }

    public static function resolveDescriptionForTitle(string $title, string $type = 'kerja'): string
    {
        foreach (self::defaultJobDefinitions() as $definition) {
            if (mb_strtolower($definition['title']) === mb_strtolower(trim($title))) {
                return $definition['description'];
            }
        }

        $isMagang = $type === 'magang' || str_contains(mb_strtolower($title), 'magang');

        return $isMagang
            ? 'Mendukung kegiatan operasional harian dan pembelajaran praktik profesional pada posisi '.$title.' di lingkungan PT Equityworld Futures bersama mentor divisi terkait.'
            : 'Menjalankan tugas dan tanggung jawab profesional pada posisi '.$title.' untuk mendukung operasional dan pertumbuhan layanan PT Equityworld Futures.';
    }

    private static function findDefinitionRequirements(string $exactTitle): string
    {
        foreach (self::defaultJobDefinitions() as $definition) {
            if ($definition['title'] === $exactTitle) {
                return $definition['requirements'];
            }
        }

        return '';
    }

    private static function needsPlaceholderReplacement(?string $value, string $placeholderPrefix): bool
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' || str_starts_with($trimmed, $placeholderPrefix);
    }
}
