<?php

namespace App\Helpers;

use App\Models\MetadataField;
use App\Models\DocumentMetadataValue;
use Illuminate\Support\Facades\Schema;

/**
 * CMS Metadata Dinamis.
 *
 * - Field didefinisikan admin di menu "Pengaturan Metadata" (tabel metadata_fields).
 * - Field TANPA source_column disimpan di document_metadata_values (input di form dokumen).
 * - Field DENGAN source_column hanya dipetakan ke kolom/atribut lama (input sudah ada di form
 *   bawaan), sehingga tidak ada input ganda dan data lama tetap dipakai.
 */
class DynamicMetadata
{
    public static function ready(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                $ready = Schema::hasTable('metadata_fields') && Schema::hasTable('document_metadata_values');
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    /** Field aktif untuk satu jenis dokumen, terurut. */
    public static function fields(int $masterId)
    {
        if (!self::ready()) {
            return collect();
        }
        self::ensureMonografiTemplate2026();
        self::ensureRancanganPemrakarsa2026();
        self::ensurePuuMetadataStandard2026();
        self::ensureBphnMonografiClean2026();
        self::ensureArtikelJenisBentuk2026();
        self::ensureArtikelTglPenetapan2026();
        self::ensureClearFormationEdisi2026();
        self::ensurePutusanAmarOptions2026();
        return MetadataField::where('master_document_id', $masterId)
            ->where('is_active', 1)
            ->orderBy('sort_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * Pastikan field template Monografi lengkap tersedia di metadata_fields
     * untuk Monografi dan seluruh dokumen pembentukan PUU (jalan 1x otomatis).
     */
    public static function ensureMonografiTemplate2026(): void
    {
        if (\Illuminate\Support\Facades\Cache::has('jdih_monografi_template_2026_v1')) {
            return;
        }
        try {
            $formationExtra = [
                ['penerbit', 'Penerbit', 'Publisher', 'text', null, 55],
                ['no_panggil', 'Nomor Panggil', 'Call Number', 'text', null, 85],
                ['isbn', 'ISBN/ISSN', 'ISBN/ISSN', 'text', null, 86],
                ['nomor_induk_buku', 'Nomor Induk Buku', 'Book Registration No.', 'text', null, 87],
            ];
            foreach (\App\Models\Document::formationMasterIds() as $mId) {
                foreach ($formationExtra as [$key, $label, $labelEn, $type, $col, $sortId]) {
                    MetadataField::firstOrCreate(
                        ['master_document_id' => $mId, 'key' => $key],
                        [
                            'label' => $label,
                            'label_en' => $labelEn,
                            'type' => $type,
                            'options' => null,
                            'source_column' => $col,
                            'is_required' => false,
                            'show_in_public' => true,
                            'sort_id' => $sortId,
                            'is_active' => true,
                        ]
                    );
                }
            }

            $monografiExtra = [
                ['jenis_bentuk', 'Jenis Dokumen Hukum', 'Document Type', 'text', 'jenis_bentuk_peraturan', 15],
                ['deskripsi_fisik', 'Deskripsi Fisik', 'Physical Description', 'text', 'deskripsi_fisik', 65],
            ];
            foreach ($monografiExtra as [$key, $label, $labelEn, $type, $col, $sortId]) {
                MetadataField::firstOrCreate(
                    ['master_document_id' => \App\Models\Document::MONOGRAFI, 'key' => $key],
                    [
                        'label' => $label,
                        'label_en' => $labelEn,
                        'type' => $type,
                        'options' => null,
                        'source_column' => $col,
                        'is_required' => false,
                        'show_in_public' => true,
                        'sort_id' => $sortId,
                        'is_active' => true,
                    ]
                );
            }

            \Illuminate\Support\Facades\Cache::forever('jdih_monografi_template_2026_v1', true);
        } catch (\Throwable $e) {
            \Log::warning('ensureMonografiTemplate2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Pisahkan field Pemrakarsa (unit_pemrakarsa) dan T.E.U. Badan/Pengarang (teu)
     * pada Rancangan PUU, serta pindahkan data Unit Pemrakarsa lama dari teu.
     */
    public static function ensureRancanganPemrakarsa2026(): void
    {
        if (\Illuminate\Support\Facades\Cache::has('jdih_rancangan_na_pemrakarsa_2026_v4')) {
            return;
        }
        try {
            $targetMasterIds = [
                \App\Models\Document::RANCANGAN_PUU,
                \App\Models\Document::NASKAH_AKADEMIK,
            ];

            foreach ($targetMasterIds as $mId) {
                MetadataField::firstOrCreate(
                    ['master_document_id' => $mId, 'key' => 'pemrakarsa'],
                    [
                        'label' => 'Pemrakarsa',
                        'label_en' => 'Initiator',
                        'type' => 'text',
                        'options' => null,
                        'source_column' => 'unit_pemrakarsa',
                        'is_required' => false,
                        'show_in_public' => true,
                        'sort_id' => 25,
                        'is_active' => true,
                    ]
                );
            }

            $docIds = \DB::table('documents')
                ->whereIn('master_document_id', $targetMasterIds)
                ->pluck('id')
                ->all();

            if (!empty($docIds)) {
                $defaultTeu = 'Indonesia. Kementerian Koordinator Bidang Pangan';
                $rows = \DB::table('documents_lang')
                    ->whereIn('base_id', $docIds)
                    ->get(['base_id', 'lang', 'teu', 'unit_pemrakarsa']);

                foreach ($rows as $row) {
                    $curTeu = trim((string) ($row->teu ?? ''));
                    $curPemrakarsa = trim((string) ($row->unit_pemrakarsa ?? ''));
                    $updates = [];

                    $isInstansiDefault = stripos($curTeu, 'Indonesia.') === 0 || stripos($curTeu, 'Indonesia,') === 0;
                    if ($curTeu !== '' && !$isInstansiDefault) {
                        if ($curPemrakarsa === '') {
                            $updates['unit_pemrakarsa'] = $curTeu;
                        }
                        $updates['teu'] = $defaultTeu;
                    } elseif ($curTeu === '') {
                        $updates['teu'] = $defaultTeu;
                    }

                    if (!empty($updates)) {
                        \DB::table('documents_lang')
                            ->where('base_id', $row->base_id)
                            ->where('lang', $row->lang)
                            ->update($updates);
                    }
                }
            }

            \Illuminate\Support\Facades\Cache::forever('jdih_rancangan_na_pemrakarsa_2026_v4', true);
        } catch (\Throwable $e) {
            \Log::warning('ensureRancanganPemrakarsa2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Standarisasi metadata seluruh dokumen pembentukan PUU (jalan 1x otomatis):
     * - field Pemrakarsa/Unit Pelaksana publik, mapping source_column field yang kini punya input native di CMS
     * - backfill T.E.U. Badan, Unit Pemrakarsa, Lokasi, Penerbit, Tempat/Tahun Terbit, Bahasa, Bidang Hukum.
     */
    public static function ensurePuuMetadataStandard2026(): void
    {
        $cacheKey = 'jdih_puu_metadata_standard_2026_v5';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $D = \App\Models\Document::class;
            $instansi = 'Kementerian Koordinator Bidang Pangan';
            $defaultTeu = 'Indonesia. Kementerian Koordinator Bidang Pangan';
            $schema = \Illuminate\Support\Facades\Schema::class;
            $tableOf = static function (string $col) use ($schema) {
                if ($schema::hasColumn('documents', $col)) return 'documents';
                if ($schema::hasColumn('documents_lang', $col)) return 'documents_lang';
                return null;
            };

            // 1. Field Pemrakarsa / Unit Pelaksana (publik) dari kolom unit_pemrakarsa
            $pemrakarsaLabels = [
                $D::RANCANGAN_PUU => ['Pemrakarsa', 'Initiator'],
                $D::NASKAH_AKADEMIK => ['Pemrakarsa', 'Initiator'],
                $D::RISALAH_PEMBAHASAN => ['Pemrakarsa', 'Initiator'],
                $D::PROGRAM_PENYUSUNAN => ['Pemrakarsa', 'Initiator'],
                $D::ANALISIS_EVALUASI => ['Unit Pelaksana', 'Implementing Unit'],
                $D::KAJIAN_HUKUM => ['Unit Penyusun', 'Compiling Unit'],
            ];
            foreach ($pemrakarsaLabels as $mId => [$lbl, $lblEn]) {
                $field = MetadataField::firstOrCreate(
                    ['master_document_id' => $mId, 'key' => 'pemrakarsa'],
                    [
                        'label' => $lbl, 'label_en' => $lblEn, 'type' => 'text', 'options' => null,
                        'source_column' => 'unit_pemrakarsa', 'is_required' => false,
                        'show_in_public' => true, 'sort_id' => 25, 'is_active' => true,
                    ]
                );
                $field->update(['label' => $lbl, 'label_en' => $lblEn, 'source_column' => 'unit_pemrakarsa', 'is_active' => true, 'show_in_public' => true]);
            }

            // 2. Mapping source_column (pindahkan nilai lama dari document_metadata_values bila kolom kosong)
            $formation = [$D::PROGRAM_PENYUSUNAN, $D::NASKAH_AKADEMIK, $D::ANALISIS_EVALUASI, $D::RISALAH_PEMBAHASAN, $D::KAJIAN_HUKUM, $D::RANCANGAN_PUU];
            $mapping = [];
            foreach ($formation as $mId) {
                $mapping[$mId] = ['lokasi' => 'lokasi'];
            }
            $mapping[$D::RISALAH_PEMBAHASAN] += ['subjek' => 'subjek', 'bidang_hukum' => 'bidang_hukum'];
            $mapping[$D::KAJIAN_HUKUM] += [
                'cetakan_edisi' => 'edisi', 'tempat_terbit' => 'tempat_terbit', 'penerbit' => 'penerbit',
                'tahun_terbit' => 'tahun_terbit', 'deskripsi_fisik' => 'deskripsi_fisik', 'no_panggil' => 'no_panggil',
                'isbn' => 'isbn', 'nomor_induk_buku' => 'nomor_induk_buku', 'subjek' => 'subjek',
                'bahasa' => 'bahasa', 'bidang_hukum' => 'bidang_hukum',
            ];

            foreach ($mapping as $mId => $pairs) {
                foreach ($pairs as $key => $col) {
                    $table = $tableOf($col);
                    if (!$table) continue;
                    $field = MetadataField::where('master_document_id', $mId)->where('key', $key)->first();
                    if (!$field || $field->source_column === $col) continue;

                    $vals = DocumentMetadataValue::where('field_id', $field->id)->get(['document_id', 'value']);
                    foreach ($vals as $v) {
                        $val = trim((string) $v->value);
                        if ($val === '') continue;
                        if ($table === 'documents') {
                            \DB::table('documents')->where('id', $v->document_id)
                                ->where(function ($q) use ($col) { $q->whereNull($col)->orWhere($col, ''); })
                                ->update([$col => $val]);
                        } else {
                            \DB::table('documents_lang')->where('base_id', $v->document_id)
                                ->where(function ($q) use ($col) { $q->whereNull($col)->orWhere($col, ''); })
                                ->update([$col => $val]);
                        }
                    }
                    $field->update(['source_column' => $col]);
                }
            }

            // 3. Backfill data dokumen pembentukan PUU
            // Kajian Hukum dikecualikan: bisa berupa buku terbitan pihak luar (TEU/Penerbit bukan Kemenko).
            $backfillIds = array_values(array_diff($formation, [$D::KAJIAN_HUKUM]));
            $docs = \DB::table('documents')->whereIn('master_document_id', $backfillIds)->get();
            $hasCol = [];
            foreach (['lokasi', 'penerbit', 'tempat_terbit', 'tempat_penetapan', 'tahun_terbit', 'year'] as $c) {
                $hasCol[$c] = $schema::hasColumn('documents', $c);
            }
            $langCols = [];
            foreach (['teu', 'unit_pemrakarsa', 'bahasa', 'bidang_hukum'] as $c) {
                $langCols[$c] = $schema::hasColumn('documents_lang', $c);
            }
            $customFieldIds = static function (int $mId, string $key) {
                return MetadataField::where('master_document_id', $mId)->where('key', $key)->whereNull('source_column')->pluck('id')->all();
            };

            foreach ($docs as $doc) {
                $docUpdates = [];
                $movedUnit = '';

                if ($hasCol['lokasi']) {
                    $lok = trim((string) ($doc->lokasi ?? ''));
                    if ($lok === '' || stripos($lok, $instansi) === false) {
                        $movedUnit = $lok;
                        $docUpdates['lokasi'] = $instansi;
                    }
                }
                if ($hasCol['penerbit'] && trim((string) ($doc->penerbit ?? '')) === '') {
                    $ids = $customFieldIds((int) $doc->master_document_id, 'penerbit');
                    $hasCustom = $ids && DocumentMetadataValue::where('document_id', $doc->id)->whereIn('field_id', $ids)->where('value', '!=', '')->exists();
                    if (!$hasCustom) $docUpdates['penerbit'] = $instansi;
                }
                if ($hasCol['tempat_terbit'] && trim((string) ($doc->tempat_terbit ?? '')) === '') {
                    $ids = $customFieldIds((int) $doc->master_document_id, 'tempat_terbit');
                    $hasCustom = $ids && DocumentMetadataValue::where('document_id', $doc->id)->whereIn('field_id', $ids)->where('value', '!=', '')->exists();
                    if (!$hasCustom) {
                        $tp = $hasCol['tempat_penetapan'] ? trim((string) ($doc->tempat_penetapan ?? '')) : '';
                        $docUpdates['tempat_terbit'] = $tp !== '' ? $tp : 'Jakarta';
                    }
                }
                if ($hasCol['tahun_terbit'] && $hasCol['year'] && trim((string) ($doc->tahun_terbit ?? '')) === '' && !empty($doc->year)) {
                    $docUpdates['tahun_terbit'] = $doc->year;
                }
                if ($docUpdates) {
                    \DB::table('documents')->where('id', $doc->id)->update($docUpdates);
                }

                $langRows = \DB::table('documents_lang')->where('base_id', $doc->id)->get();
                foreach ($langRows as $row) {
                    $u = [];
                    $curTeu = $langCols['teu'] ? trim((string) ($row->teu ?? '')) : '';
                    $curUnit = $langCols['unit_pemrakarsa'] ? trim((string) ($row->unit_pemrakarsa ?? '')) : '';
                    if ($langCols['teu']) {
                        $isDefault = stripos($curTeu, 'Indonesia.') === 0 || stripos($curTeu, 'Indonesia,') === 0;
                        if (!$isDefault) {
                            if ($curTeu !== '' && $curUnit === '' && $langCols['unit_pemrakarsa']) {
                                $u['unit_pemrakarsa'] = $curTeu;
                                $curUnit = $curTeu;
                            }
                            $u['teu'] = $defaultTeu;
                        }
                    }
                    if ($langCols['unit_pemrakarsa'] && $curUnit === '' && $movedUnit !== '') {
                        $u['unit_pemrakarsa'] = $movedUnit;
                    }
                    if ($langCols['bahasa'] && trim((string) ($row->bahasa ?? '')) === '') {
                        $u['bahasa'] = $row->lang === 'en' ? 'Indonesian' : 'Indonesia';
                    }
                    if ($langCols['bidang_hukum']) {
                        $bh = trim((string) ($row->bidang_hukum ?? ''));
                        if ($bh === '' || strcasecmp($bh, 'Hukum Administrasi') === 0) {
                            $u['bidang_hukum'] = 'Hukum Administrasi Negara';
                        }
                    }
                    if ($u) {
                        \DB::table('documents_lang')->where('base_id', $row->base_id)->where('lang', $row->lang)->update($u);
                    }
                }
            }

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensurePuuMetadataStandard2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Standar murni Monografi Hukum BPHN (Permenkumham No. 8 Tahun 2019):
     * - Nonaktifkan field `unit_penanggungjawab` dan `pemrakarsa` dari publik & CMS
     *   pada Monografi Hukum dan seluruh dokumen pembentukan PUU.
     * - Rapikan Lokasi & Penerbit 2 Naskah Urgensi lama (Pergaraman & Neraca Komoditas)
     *   yang tercatat di master_document_id = MONOGRAFI.
     */
    public static function ensureBphnMonografiClean2026(): void
    {
        $cacheKey = 'jdih_bphn_monografi_clean_2026_v1';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $D = \App\Models\Document::class;
            $instansi = 'Kementerian Koordinator Bidang Pangan';
            $monoGroup = $D::monografiGroupMasterIds();

            // 1. Sembunyikan / nonaktifkan Unit Penanggungjawab & Pemrakarsa dari semua Monografi Hukum
            MetadataField::whereIn('master_document_id', $monoGroup)
                ->whereIn('key', ['unit_penanggungjawab', 'pemrakarsa'])
                ->update([
                    'is_active' => false,
                    'show_in_public' => false,
                ]);

            // 2. Rapikan 2 Naskah Urgensi lama (Pergaraman & Neraca Komoditas) di master MONOGRAFI
            $oldNuIds = \DB::table('documents_lang')
                ->where('title', 'like', '%Naskah Urgensi%')
                ->pluck('base_id')
                ->unique()
                ->all();

            if (!empty($oldNuIds)) {
                \DB::table('documents')
                    ->whereIn('id', $oldNuIds)
                    ->where('master_document_id', $D::MONOGRAFI)
                    ->where(function ($q) {
                        $q->where('lokasi', 'like', '%BHKS%')
                          ->orWhere('penerbit', 'like', '%Biro Hukum%')
                          ->orWhereNull('lokasi')
                          ->orWhere('lokasi', '');
                    })
                    ->update([
                        'lokasi' => $instansi,
                        'penerbit' => $instansi,
                    ]);
            }

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensureBphnMonografiClean2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Tambahkan metadata Jenis/Bentuk pada Artikel/Jurnal, Majalah, dan Kliping (jalan 1x otomatis).
     */
    public static function ensureArtikelJenisBentuk2026(): void
    {
        $cacheKey = 'jdih_artikel_jenis_bentuk_2026_v1';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $D = \App\Models\Document::class;
            $targets = [
                $D::JURNAL => 'Artikel Hukum',
                $D::MAJALAH => 'Majalah Hukum',
                $D::KLIPING => 'Kliping Hukum',
            ];

            foreach ($targets as $mId => $defaultLabel) {
                $field = MetadataField::firstOrCreate(
                    ['master_document_id' => $mId, 'key' => 'jenis_bentuk'],
                    [
                        'label' => 'Jenis/Bentuk',
                        'label_en' => 'Type / Form',
                        'type' => 'text',
                        'options' => null,
                        'source_column' => 'jenis_bentuk_peraturan',
                        'is_required' => false,
                        'show_in_public' => true,
                        'sort_id' => 25,
                        'is_active' => true,
                    ]
                );
                $field->update([
                    'label' => 'Jenis/Bentuk',
                    'label_en' => 'Type / Form',
                    'source_column' => 'jenis_bentuk_peraturan',
                    'show_in_public' => true,
                    'sort_id' => 25,
                    'is_active' => true,
                ]);

                // Backfill dokumen lama jika jenis_bentuk_peraturan masih kosong
                if (Schema::hasColumn('documents', 'jenis_bentuk_peraturan')) {
                    \DB::table('documents')
                        ->where('master_document_id', $mId)
                        ->where(function ($q) {
                            $q->whereNull('jenis_bentuk_peraturan')
                              ->orWhere('jenis_bentuk_peraturan', '');
                        })
                        ->update(['jenis_bentuk_peraturan' => $defaultLabel]);
                }
            }

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensureArtikelJenisBentuk2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Tambahkan metadata Tanggal Penetapan/Pengundangan/Dibacakan pada Artikel/Jurnal, Majalah, dan Kliping (jalan 1x otomatis).
     * Dikosongkan dulu agar tampil "-".
     */
    public static function ensureArtikelTglPenetapan2026(): void
    {
        $cacheKey = 'jdih_artikel_tgl_penetapan_2026_v1';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $D = \App\Models\Document::class;
            $targets = [$D::JURNAL, $D::MAJALAH, $D::KLIPING];

            foreach ($targets as $mId) {
                $field = MetadataField::firstOrCreate(
                    ['master_document_id' => $mId, 'key' => 'tanggal_penetapan'],
                    [
                        'label' => 'Tanggal Penetapan/Pengundangan/Dibacakan',
                        'label_en' => 'Date of Enactment/Promulgation/Pronouncement',
                        'type' => 'text',
                        'options' => null,
                        'source_column' => null,
                        'is_required' => false,
                        'show_in_public' => true,
                        'sort_id' => 65,
                        'is_active' => true,
                    ]
                );
                $field->update([
                    'label' => 'Tanggal Penetapan/Pengundangan/Dibacakan',
                    'label_en' => 'Date of Enactment/Promulgation/Pronouncement',
                    'source_column' => null,
                    'show_in_public' => true,
                    'sort_id' => 65,
                    'is_active' => true,
                ]);
            }

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensureArtikelTglPenetapan2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Kosongkan seluruh isi metadata Cetakan/Edisi pada Dokumen Pembentukan PUU
     * agar di halaman publik tampil "-" (jalan 1x otomatis).
     */
    public static function ensureClearFormationEdisi2026(): void
    {
        $cacheKey = 'jdih_clear_formation_edisi_2026_v1';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $formationIds = \App\Models\Document::formationMasterIds();
            $docIds = \DB::table('documents')
                ->whereIn('master_document_id', $formationIds)
                ->pluck('id')
                ->all();

            if (!empty($docIds)) {
                if (Schema::hasColumn('documents', 'edisi')) {
                    \DB::table('documents')
                        ->whereIn('id', $docIds)
                        ->update(['edisi' => null]);
                }
                if (Schema::hasColumn('documents_lang', 'edisi')) {
                    \DB::table('documents_lang')
                        ->whereIn('base_id', $docIds)
                        ->update(['edisi' => null]);
                }
                $fieldIds = MetadataField::whereIn('master_document_id', $formationIds)
                    ->whereIn('key', ['edisi', 'cetakan_edisi'])
                    ->pluck('id')
                    ->all();
                if (!empty($fieldIds)) {
                    DocumentMetadataValue::whereIn('document_id', $docIds)
                        ->whereIn('field_id', $fieldIds)
                        ->delete();
                }
            }

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensureClearFormationEdisi2026 failed: ' . $e->getMessage());
        }
    }

    /**
     * Tambahkan dropdown Hasil Akhir Amar Putusan pada Putusan Pengadilan (standar integrasi JDIHN).
     */
    public static function ensurePutusanAmarOptions2026(): void
    {
        $cacheKey = 'jdih_putusan_amar_options_2026_v1';
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        try {
            $amarOptions = implode("\n", [
                'Dikabulkan Seluruhnya',
                'Dikabulkan Sebagian',
                'Ditolak',
                'Tidak Dapat Diterima',
                'Ditarik Kembali',
                'Gugur',
            ]);

            $field = MetadataField::firstOrCreate(
                ['master_document_id' => \App\Models\Document::PUTUSAN, 'key' => 'hasil_amar_putusan'],
                [
                    'label' => 'Hasil Akhir Amar Putusan',
                    'label_en' => 'Verdict Outcome',
                    'type' => 'select',
                    'options' => $amarOptions,
                    'source_column' => null,
                    'is_required' => false,
                    'show_in_public' => true,
                    'sort_id' => 15,
                    'is_active' => true,
                ]
            );
            $field->update([
                'label' => 'Hasil Akhir Amar Putusan',
                'label_en' => 'Verdict Outcome',
                'type' => 'select',
                'options' => $amarOptions,
                'source_column' => null,
                'show_in_public' => true,
                'is_active' => true,
            ]);

            \Illuminate\Support\Facades\Cache::forever($cacheKey, true);
        } catch (\Throwable $e) {
            \Log::warning('ensurePutusanAmarOptions2026 failed: ' . $e->getMessage());
        }
    }

    /** Field yang diinput lewat widget form (tidak punya source_column). */
    public static function editableFields(int $masterId)
    {
        return self::fields($masterId)->filter(fn ($f) => empty($f->source_column))->values();
    }

    /** Sisipkan widget ke form admin (sebelum blok 'meta'). */
    public static function inject(array $form, int $masterId): array
    {
        if (!self::ready()) {
            return $form;
        }

        $hasEditable = self::editableFields($masterId)->isNotEmpty();
        $needsRelations = !isset($form['relations']);

        $metaWidget = $hasEditable ? [
            'type' => 'free',
            'html' => function ($res) use ($masterId) {
                return view('admin.document.dynamic-metadata-widget', [
                    'fields' => self::editableFields($masterId),
                    'values' => self::values($res),
                ])->render();
            },
        ] : null;

        $relWidget = $needsRelations ? [
            'type' => 'free',
            'html' => function ($res) {
                return view('admin.document.relations-widget', ['res' => $res])->render();
            },
        ] : null;

        $out = [];
        $placed = false;
        foreach ($form as $k => $v) {
            if (!$placed && $k === 'meta') {
                if ($metaWidget) {
                    $out['dynamic_metadata'] = $metaWidget;
                }
                if ($relWidget) {
                    $out['relations'] = $relWidget;
                }
                $placed = true;
            }
            $out[$k] = $v;
        }
        if (!$placed) {
            if ($metaWidget) {
                $out['dynamic_metadata'] = $metaWidget;
            }
            if ($relWidget) {
                $out['relations'] = $relWidget;
            }
        }
        return $out;
    }

    /** Nilai tersimpan: [field_id => value]. */
    public static function values($document): array
    {
        if (!self::ready() || !$document || empty($document->id)) {
            return [];
        }
        return DocumentMetadataValue::where('document_id', $document->id)->pluck('value', 'field_id')->all();
    }

    /** Simpan input form (dm[field_id]) untuk dokumen. */
    public static function save($document, $input = null): void
    {
        if (!self::ready() || !$document || empty($document->id)) {
            return;
        }
        $input = $input ?? request()->input('dm');
        if (!is_array($input)) {
            return;
        }

        $allowed = MetadataField::where('master_document_id', $document->master_document_id)
            ->whereNull('source_column')
            ->pluck('id')
            ->all();

        foreach ($input as $fieldId => $value) {
            $fieldId = (int) $fieldId;
            if (!in_array($fieldId, $allowed, true)) {
                continue;
            }
            $value = is_string($value) ? trim($value) : $value;
            if ($value === '' || $value === null) {
                DocumentMetadataValue::where('document_id', $document->id)->where('field_id', $fieldId)->delete();
                continue;
            }
            DocumentMetadataValue::updateOrCreate(
                ['document_id' => $document->id, 'field_id' => $fieldId],
                ['value' => is_array($value) ? json_encode($value) : (string) $value]
            );
        }
    }

    /**
     * Baris metadata untuk halaman publik.
     * @return array<int, array{key:string,label:string,value:string,type:string,html:bool}>
     */
    public static function publicRows($document, ?string $lang = null, bool $dynamicOnly = false): array
    {
        if (!self::ready() || !$document) {
            return [];
        }
        $masterId = (int) $document->master_document_id;
        $values = self::values($document);
        $rows = [];

        foreach (self::fields($masterId) as $f) {
            if (!$f->show_in_public) {
                continue;
            }
            if ($dynamicOnly && $f->source_column) {
                continue;
            }
            $safeTranslated = static function ($doc, $field) {
                try {
                    if (method_exists($doc, 'translated')) {
                        $t = $doc->translated($field);
                        return is_scalar($t) ? trim((string) $t) : '';
                    }
                } catch (\Throwable $e) {
                }
                return '';
            };

            $raw = $f->source_column
                ? ($document->{$f->source_column} ?? null)
                : ($values[$f->id] ?? null);

            $raw = is_scalar($raw) ? trim((string) $raw) : '';
            if ($raw === '' && $f->source_column) {
                $raw = $safeTranslated($document, $f->source_column);
                if ($raw === '' && isset($values[$f->id]) && is_scalar($values[$f->id])) {
                    $raw = trim((string) $values[$f->id]);
                }
            }
            if ($raw === '' && $f->key === 'tempat_terbit') {
                $raw = trim((string) (($document->tempat_terbit ?? '') ?: ($document->tempat_penetapan ?? '')));
            }
            if ($raw === '' && !$f->source_column) {
                $colVal = $document->{$f->key} ?? null;
                $raw = is_scalar($colVal) ? trim((string) $colVal) : '';
                if ($raw === '') {
                    $raw = $safeTranslated($document, $f->key);
                }
                if ($raw === '' && $f->key === 'cetakan_edisi') {
                    $colVal = $document->edisi ?? null;
                    $raw = is_scalar($colVal) ? trim((string) $colVal) : '';
                    if ($raw === '') {
                        $raw = $safeTranslated($document, 'edisi');
                    }
                }
                if ($raw === '' && $f->key === 'isbn_issn') {
                    $colVal = $document->isbn ?? null;
                    $raw = is_scalar($colVal) ? trim((string) $colVal) : '';
                }
            }
            if ($raw === '' && in_array($f->key, ['tahun_terbit', 'year'], true)) {
                $raw = trim((string) ($document->tahun_terbit ?: ($document->year ?: ($document->date ? date('Y', strtotime($document->date)) : ''))));
            }
            if ($raw === '' && $f->key === 'jenis_bentuk') {
                if (in_array($masterId, \App\Models\Document::formationMasterIds(), true)) {
                    $raw = trim((string) (optional($document->master_document)->label ?? ''));
                } elseif ($masterId === \App\Models\Document::MONOGRAFI) {
                    $raw = trim((string) (optional($document->document_type)->label ?? 'Monografi Hukum'));
                } elseif (in_array($masterId, [\App\Models\Document::JURNAL, \App\Models\Document::MAJALAH, \App\Models\Document::KLIPING], true)) {
                    $raw = trim((string) (optional($document->document_type)->label ?? optional($document->master_document)->label ?? 'Artikel Hukum'));
                }
            }
            $rows[] = [
                'key' => $f->key,
                'label' => $f->labelFor($lang),
                'value' => $raw === '' ? '-' : self::format($f->type, $raw),
                'type' => $f->type,
                'html' => $raw !== '' && $f->type === 'url',
            ];
        }
        return $rows;
    }

    /**
     * Jenis dokumen yang tabel metadata publiknya dirender PENUH dari CMS.
     * (Peraturan, Putusan, Naskah Kerja Sama tetap memakai baris statis + tambahan field dinamis.)
     */
    public const CMS_DRIVEN = [2, 3, 4, 6, 9, 10, 11, 12, 13, 15];

    /** True bila baris statis di view harus diganti baris dari CMS. */
    public static function replacesStatic($document): bool
    {
        if (!self::ready() || !$document) {
            return false;
        }
        $masterId = (int) $document->master_document_id;
        return in_array($masterId, self::CMS_DRIVEN, true)
            && self::fields($masterId)->contains(fn ($f) => $f->show_in_public);
    }

    protected static function format(string $type, string $raw): string
    {
        switch ($type) {
            case 'date':
                $ts = strtotime($raw);
                return $ts ? date('d-m-Y', $ts) : e($raw);
            case 'url':
                $u = e($raw);
                return '<a href="' . $u . '" target="_blank" rel="noopener noreferrer">' . $u . '</a>';
            default:
                return e($raw);
        }
    }

    /** Nama kunci dari label (slug snake_case). */
    public static function makeKey(string $label): string
    {
        $k = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $label));
        return trim($k, '_') ?: 'field';
    }
}
