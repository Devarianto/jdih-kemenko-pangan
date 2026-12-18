<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRelation extends Model
{
    protected $table = 'document_relations';

    protected $fillable = [
        'source_document_id',
        'related_document_id',
        'relationship_type',
        'category',
        'is_external',
        'external_title',
        'external_url',
        'external_number',
        'external_year',
        'external_category',
        'note'
    ];

    protected $casts = [
        'is_external' => 'boolean',
    ];

    /**
     * Relationship Type Constants
     */
    const TYPE_MENGUBAH = 'mengubah';
    const TYPE_DIUBAH_OLEH = 'diubah_oleh';
    const TYPE_MENCABUT = 'mencabut';
    const TYPE_DICABUT_OLEH = 'dicabut_oleh';
    const TYPE_MELAKSANAKAN = 'melaksanakan';
    const TYPE_DILAKSANAKAN_OLEH = 'dilaksanakan_oleh';
    const TYPE_MENETAPKAN = 'menetapkan';
    const TYPE_DITETAPKAN_OLEH = 'ditetapkan_oleh';
    const TYPE_DASAR_HUKUM = 'dasar_hukum';
    const TYPE_MENJADI_DASAR_HUKUM = 'menjadi_dasar_hukum';
    const TYPE_TERKAIT = 'terkait';

    /**
     * Reciprocal relationship mapping
     */
    const RECIPROCAL_MAP = [
        self::TYPE_MENGUBAH => self::TYPE_DIUBAH_OLEH,
        self::TYPE_DIUBAH_OLEH => self::TYPE_MENGUBAH,
        self::TYPE_MENCABUT => self::TYPE_DICABUT_OLEH,
        self::TYPE_DICABUT_OLEH => self::TYPE_MENCABUT,
        self::TYPE_MELAKSANAKAN => self::TYPE_DILAKSANAKAN_OLEH,
        self::TYPE_DILAKSANAKAN_OLEH => self::TYPE_MELAKSANAKAN,
        self::TYPE_MENETAPKAN => self::TYPE_DITETAPKAN_OLEH,
        self::TYPE_DITETAPKAN_OLEH => self::TYPE_MENETAPKAN,
        self::TYPE_DASAR_HUKUM => self::TYPE_MENJADI_DASAR_HUKUM,
        self::TYPE_MENJADI_DASAR_HUKUM => self::TYPE_DASAR_HUKUM,
        self::TYPE_TERKAIT => self::TYPE_TERKAIT,
    ];

    /**
     * Human-readable Indonesian labels
     */
    const TYPE_LABELS = [
        self::TYPE_MENGUBAH => 'Mengubah',
        self::TYPE_DIUBAH_OLEH => 'Diubah Oleh',
        self::TYPE_MENCABUT => 'Mencabut',
        self::TYPE_DICABUT_OLEH => 'Dicabut Oleh',
        self::TYPE_MELAKSANAKAN => 'Melaksanakan',
        self::TYPE_DILAKSANAKAN_OLEH => 'Dilaksanakan Oleh',
        self::TYPE_MENETAPKAN => 'Menetapkan',
        self::TYPE_DITETAPKAN_OLEH => 'Ditetapkan Oleh',
        self::TYPE_DASAR_HUKUM => 'Dasar Hukum',
        self::TYPE_MENJADI_DASAR_HUKUM => 'Menjadi Dasar Hukum',
        self::TYPE_TERKAIT => 'Terkait Lainnya',
    ];

    /**
     * Badge visual color palette for UI display
     */
    const TYPE_COLORS = [
        self::TYPE_MENGUBAH => ['bg' => '#eff6ff', 'text' => '#1d4ed8', 'border' => '#bfdbfe'],
        self::TYPE_DIUBAH_OLEH => ['bg' => '#ecfeff', 'text' => '#0e7490', 'border' => '#a5f3fc'],
        self::TYPE_MENCABUT => ['bg' => '#fef2f2', 'text' => '#b91c1c', 'border' => '#fecaca'],
        self::TYPE_DICABUT_OLEH => ['bg' => '#fff7ed', 'text' => '#c2410c', 'border' => '#fed7aa'],
        self::TYPE_MELAKSANAKAN => ['bg' => '#f0fdf4', 'text' => '#15803d', 'border' => '#bbf7d0'],
        self::TYPE_DILAKSANAKAN_OLEH => ['bg' => '#f0fdfa', 'text' => '#0f766e', 'border' => '#99f6e4'],
        self::TYPE_MENETAPKAN => ['bg' => '#faf5ff', 'text' => '#7e22ce', 'border' => '#e9d5ff'],
        self::TYPE_DITETAPKAN_OLEH => ['bg' => '#eef2ff', 'text' => '#4338ca', 'border' => '#c7d2fe'],
        self::TYPE_DASAR_HUKUM => ['bg' => '#fffbeb', 'text' => '#b45309', 'border' => '#fde68a'],
        self::TYPE_MENJADI_DASAR_HUKUM => ['bg' => '#fefce8', 'text' => '#a16207', 'border' => '#fef08a'],
        self::TYPE_TERKAIT => ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'],
    ];

    /**
     * Source Document
     */
    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'source_document_id');
    }

    /**
     * Related Document
     */
    public function relatedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'related_document_id');
    }

    /**
     * Get label for the relation type
     */
    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->relationship_type] ?? ucfirst(str_replace('_', ' ', $this->relationship_type));
    }

    /**
     * Get styling colors for badge
     */
    public function getTypeColorsAttribute(): array
    {
        return self::TYPE_COLORS[$this->relationship_type] ?? ['bg' => '#f8fafc', 'text' => '#475569', 'border' => '#e2e8f0'];
    }

    /**
     * Get reciprocal relationship type
     */
    public static function getReciprocal(string $type): string
    {
        return self::RECIPROCAL_MAP[$type] ?? self::TYPE_TERKAIT;
    }

    /**
     * Synchronize relations for a source document
     *
     * @param int $sourceDocId
     * @param array $regulations Array of internal or external regulation relations
     * @param array $crossDocs Array of internal or external cross-document relations
     */
    public static function syncRelations(int $sourceDocId, array $regulations = [], array $crossDocs = []): void
    {
        if (empty($sourceDocId)) {
            return;
        }

        // Delete existing outgoing relations for this document
        self::where('source_document_id', $sourceDocId)->delete();

        // 1. Insert regulations relations
        $insertedPairs = [];
        foreach ($regulations as $reg) {
            $type = (string) ($reg['relationship_type'] ?? self::TYPE_TERKAIT);
            $note = isset($reg['note']) ? (string)$reg['note'] : null;
            $isExternal = !empty($reg['is_external']) || !empty($reg['external_url']);

            if ($isExternal) {
                $extUrl = trim((string)($reg['external_url'] ?? ''));
                $extTitle = trim((string)($reg['title'] ?? $reg['external_title'] ?? ''));
                if (!empty($extTitle)) {
                    self::create([
                        'source_document_id' => $sourceDocId,
                        'related_document_id' => null,
                        'relationship_type' => $type,
                        'category' => 'peraturan_terkait',
                        'is_external' => true,
                        'external_title' => $extTitle,
                        'external_url' => $extUrl,
                        'external_number' => $reg['no_peraturan'] ?? $reg['external_number'] ?? null,
                        'external_year' => $reg['year'] ?? $reg['external_year'] ?? null,
                        'external_category' => $reg['type_label'] ?? $reg['external_category'] ?? 'Peraturan',
                        'note' => $note
                    ]);
                }
            } else {
                $relatedId = (int) ($reg['related_document_id'] ?? 0);
                if ($relatedId > 0 && $relatedId !== $sourceDocId) {
                    $pairKey = $relatedId . ':' . $type;
                    if (!isset($insertedPairs[$pairKey])) {
                        self::create([
                            'source_document_id' => $sourceDocId,
                            'related_document_id' => $relatedId,
                            'relationship_type' => $type,
                            'category' => 'peraturan_terkait',
                            'is_external' => false,
                            'note' => $note
                        ]);
                        $insertedPairs[$pairKey] = true;
                    }
                }
            }
        }

        // 2. Insert cross-category documents relations
        foreach ($crossDocs as $cd) {
            $type = (string) ($cd['relationship_type'] ?? self::TYPE_TERKAIT);
            $note = isset($cd['note']) ? (string)$cd['note'] : null;
            $isExternal = !empty($cd['is_external']) || !empty($cd['external_url']);

            if ($isExternal) {
                $extUrl = trim((string)($cd['external_url'] ?? ''));
                $extTitle = trim((string)($cd['title'] ?? $cd['external_title'] ?? ''));
                if (!empty($extTitle)) {
                    self::create([
                        'source_document_id' => $sourceDocId,
                        'related_document_id' => null,
                        'relationship_type' => $type,
                        'category' => 'dokumen_terkait',
                        'is_external' => true,
                        'external_title' => $extTitle,
                        'external_url' => $extUrl,
                        'external_number' => $cd['no_peraturan'] ?? $cd['external_number'] ?? null,
                        'external_year' => $cd['year'] ?? $cd['external_year'] ?? null,
                        'external_category' => $cd['category_label'] ?? $cd['external_category'] ?? 'Dokumen',
                        'note' => $note
                    ]);
                }
            } else {
                $relatedId = (int) ($cd['related_document_id'] ?? 0);
                if ($relatedId > 0 && $relatedId !== $sourceDocId) {
                    $pairKey = $relatedId . ':' . $type;
                    if (!isset($insertedPairs[$pairKey])) {
                        self::create([
                            'source_document_id' => $sourceDocId,
                            'related_document_id' => $relatedId,
                            'relationship_type' => $type,
                            'category' => 'dokumen_terkait',
                            'is_external' => false,
                            'note' => $note
                        ]);
                        $insertedPairs[$pairKey] = true;
                    }
                }
            }
        }
    }

    /**
     * Sinkronisasi aman (idempotent) seluruh relasi Peraturan Terkait, Peraturan Pelaksanaan,
     * dan Dokumen Terkait (Rancangan, NA, Risalah, AE) untuk koleksi JDIH Kemenko Pangan.
     */
    public static function syncAllPuuRelations2026(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('documents') || !\Illuminate\Support\Facades\Schema::hasTable('document_relations')) {
            return;
        }

        $link = function (?int $sourceId, ?int $targetId, string $type, string $category = 'peraturan_terkait') {
            if (!$sourceId || !$targetId || $sourceId === $targetId) {
                return;
            }
            $exists = self::where('source_document_id', $sourceId)
                ->where('related_document_id', $targetId)
                ->where('relationship_type', $type)
                ->where('category', $category)
                ->exists();
            if (!$exists) {
                self::create([
                    'source_document_id' => $sourceId,
                    'related_document_id' => $targetId,
                    'relationship_type' => $type,
                    'category' => $category,
                    'is_external' => false,
                ]);
            }
        };

        $findDoc = function (int $masterId, array $keywords, ?int $year = null, ?string $noPeraturan = null): ?int {
            $q = Document::translate()->where('documents.master_document_id', $masterId)->where('documents.is_active', 1);
            if ($year !== null) {
                $q->where('documents.year', $year);
            }
            if ($noPeraturan !== null) {
                $q->where('documents.no_peraturan', $noPeraturan);
            }
            foreach ($keywords as $kw) {
                $q->where('documents_lang.title', 'like', '%' . $kw . '%');
            }
            return $q->orderBy('documents.id', 'asc')->value('documents.id');
        };

        // 1. Peraturan Terkait: Mengubah (reciprocal otomatis -> Diubah Oleh)
        $permenko1_2024 = $findDoc(Document::PERATURAN, ['Organisasi dan Tata Kerja'], 2024, '1') ?: 22;
        $permenko4_2025 = $findDoc(Document::PERATURAN, ['Tunjangan Kinerja'], 2025, '4') ?: 27;
        $permenko1_2026 = $findDoc(Document::PERATURAN, ['Perubahan Atas Permenko'], 2026, '1') ?: 38;
        $permenko2_2026 = $findDoc(Document::PERATURAN, ['Alih Fungsi Lahan Sawah'], 2026, '2') ?: 58;
        $permenko3_2026 = $findDoc(Document::PERATURAN, ['Piagam Pengawasan Intern'], 2026, '3') ?: 59;
        $permenko4_2026 = $findDoc(Document::PERATURAN, ['Makan Bergizi Gratis'], 2026, '4') ?: 60;
        $permenko5_2026 = $findDoc(Document::PERATURAN, ['Tata Naskah Dinas'], 2026, '5') ?: 61;
        $permenko6_2026 = $findDoc(Document::PERATURAN, ['NEK'], 2026, '6') ?: 62;
        $permenko7_2026 = $findDoc(Document::PERATURAN, ['Tunkin'], 2026, '7') ?: 63;
        $permenko8_2026 = $findDoc(Document::PERATURAN, ['Perubahan Kedua'], 2026, '8') ?: 64;

        $link($permenko1_2026, $permenko1_2024, self::TYPE_MENGUBAH, 'peraturan_terkait');
        $link($permenko8_2026, $permenko1_2024, self::TYPE_MENGUBAH, 'peraturan_terkait');
        $link($permenko8_2026, $permenko1_2026, self::TYPE_MENGUBAH, 'peraturan_terkait');
        $link($permenko7_2026, $permenko4_2025, self::TYPE_MENGUBAH, 'peraturan_terkait');

        // Peraturan Perubahan lain yang induknya ada di database
        $pp86_2019 = $findDoc(Document::PERATURAN, ['Keamanan Pangan'], 2019, '86') ?: 42;
        $pp1_2026 = $findDoc(Document::PERATURAN, ['Keamanan Pangan'], 2026, '1') ?: 41;
        $link($pp1_2026, $pp86_2019, self::TYPE_MENGUBAH, 'peraturan_terkait');

        $perpres6_2025 = $findDoc(Document::PERATURAN, ['Pupuk Bersubsidi'], 2025, '6') ?: 30;
        $perpres113_2025 = $findDoc(Document::PERATURAN, ['Pupuk Bersubsidi'], 2025, '113') ?: 34;
        $link($perpres113_2025, $perpres6_2025, self::TYPE_MENGUBAH, 'peraturan_terkait');

        $perpres61_2024 = $findDoc(Document::PERATURAN, ['Neraca Komoditas'], 2024, '61') ?: 35;
        $perpres7_2025 = $findDoc(Document::PERATURAN, ['Neraca Komoditas'], 2025, '7') ?: 28;
        $link($perpres7_2025, $perpres61_2024, self::TYPE_MENGUBAH, 'peraturan_terkait');

        // 2. Peraturan Pelaksanaan: Melaksanakan (reciprocal otomatis -> Dilaksanakan Oleh)
        $perpres26_2025 = $findDoc(Document::PERATURAN, ['Tunjangan Kinerja'], 2025, '26') ?: 40;
        $link($permenko4_2025, $perpres26_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');

        $permenko2_2025 = $findDoc(Document::PERATURAN, ['Neraca Komoditas Pangan'], 2025, '2') ?: 14;
        $link($permenko2_2025, $perpres61_2024, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');
        $link($permenko2_2025, $perpres7_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');

        $permenko3_2025 = $findDoc(Document::PERATURAN, ['Pergaraman Nasional'], 2025, '3') ?: 18;
        $perpres17_2025 = $findDoc(Document::PERATURAN, ['Pergaraman Nasional'], 2025, '17') ?: 31;
        $link($permenko3_2025, $perpres17_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');

        $perpres115_2025 = $findDoc(Document::PERATURAN, ['Makan Bergizi Gratis'], 2025, '115') ?: 29;
        $keppres28_2025 = $findDoc(Document::PERATURAN, ['Makan Bergizi Gratis'], 2025, '28') ?: 55;
        $link($permenko4_2026, $perpres115_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');
        $link($permenko4_2026, $keppres28_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');

        $perpres110_2025 = $findDoc(Document::PERATURAN, ['Nilai Ekonomi Karbon'], 2025, '110') ?: 33;
        $link($permenko6_2026, $perpres110_2025, self::TYPE_MELAKSANAKAN, 'peraturan_terkait');

        // 3. Dokumen Terkait: Permenko 1-8 Tahun 2026 <-> Rancangan, NA, Risalah, AE
        $formationPairs = [
            [$permenko1_2026, ['Perubahan atas Peraturan Menteri Koordinator Bidang Pangan Nomor 1 Tahun 2024']],
            [$permenko2_2026, ['Alih Fungsi Lahan Sawah']],
            [$permenko3_2026, ['Piagam Pengawasan Intern']],
            [$permenko4_2026, ['Makan Bergizi Gratis']],
            [$permenko5_2026, ['Tata Naskah Dinas']],
            [$permenko6_2026, ['Nilai Ekonomi Karbon']],
            [$permenko7_2026, ['Nomor 4 Tahun 2025']],
            [$permenko8_2026, ['Perubahan Kedua']],
        ];

        foreach ($formationPairs as [$regId, $keywords]) {
            if (!$regId) continue;
            foreach ([Document::RANCANGAN_PUU, Document::NASKAH_AKADEMIK, Document::RISALAH_PEMBAHASAN] as $mId) {
                $docId = $findDoc($mId, $keywords);
                if ($docId) {
                    $link($regId, $docId, self::TYPE_TERKAIT, 'dokumen_terkait');
                }
            }
        }

        // AE (Analisis & Evaluasi) <-> Peraturan terkait
        $aeOtk = $findDoc(Document::ANALISIS_EVALUASI, ['Nomor 1 Tahun 2024']);
        if ($aeOtk) {
            $link($permenko1_2024, $aeOtk, self::TYPE_TERKAIT, 'dokumen_terkait');
            $link($permenko1_2026, $aeOtk, self::TYPE_TERKAIT, 'dokumen_terkait');
            $link($permenko8_2026, $aeOtk, self::TYPE_TERKAIT, 'dokumen_terkait');
        }
        $aePerpres109 = $findDoc(Document::ANALISIS_EVALUASI, ['109 Tahun 2025']);
        $perpres109 = $findDoc(Document::PERATURAN, ['109 Tahun 2025']) ?: 32;
        if ($aePerpres109 && $perpres109) {
            $link($perpres109, $aePerpres109, self::TYPE_TERKAIT, 'dokumen_terkait');
        }
        $aePerpres113 = $findDoc(Document::ANALISIS_EVALUASI, ['113 Tahun 2025']);
        if ($aePerpres113 && $perpres113_2025) {
            $link($perpres113_2025, $aePerpres113, self::TYPE_TERKAIT, 'dokumen_terkait');
        }
    }

    /**
     * Deteksi otomatis relasi Mengubah / Mencabut dari judul peraturan baru/edit di CMS.
     */
    public static function autoDetectAmendmentOrRevocation(Document $item): void
    {
        if ((int) $item->master_document_id !== Document::PERATURAN) {
            return;
        }

        $title = trim((string) ($item->translated('title') ?: $item->title));
        if ($title === '') {
            return;
        }

        $relType = null;
        $matches = [];
        if (preg_match('/\bperubahan(?:\s+(?:kedua|ketiga|keempat|kelima|keenam|ketujuh|kedelapan|kesembilan|kesepuluh))?\s+atas\s+(.+?)\s+(?:nomor|no\.?)\s+([0-9]+)\s+tahun\s+([0-9]{4})\b/iu', $title, $matches)) {
            $relType = self::TYPE_MENGUBAH;
        } elseif (preg_match('/\bpencabutan(?:\s+atas)?\s+(.+?)\s+(?:nomor|no\.?)\s+([0-9]+)\s+tahun\s+([0-9]{4})\b/iu', $title, $matches)) {
            $relType = self::TYPE_MENCABUT;
        }

        if (!$relType) {
            return;
        }

        $jenisText = mb_strtolower(trim($matches[1]), 'UTF-8');
        $targetNo = trim($matches[2]);
        $targetYear = (int) $matches[3];

        $query = Document::translate()
            ->where('documents.master_document_id', Document::PERATURAN)
            ->where('documents.no_peraturan', $targetNo)
            ->where('documents.year', $targetYear)
            ->where('documents.id', '!=', $item->id);

        if (str_contains($jenisText, 'menteri koordinator') || str_contains($jenisText, 'permenko')) {
            $query->where('documents_lang.title', 'like', '%Menteri Koordinator%');
        } elseif (str_contains($jenisText, 'peraturan pemerintah') || $jenisText === 'pp') {
            $query->where('documents_lang.title', 'like', '%Peraturan Pemerintah%');
        } elseif (str_contains($jenisText, 'peraturan presiden') || $jenisText === 'perpres') {
            $query->where('documents_lang.title', 'like', '%Peraturan Presiden%');
        } elseif (str_contains($jenisText, 'undang-undang') || $jenisText === 'uu') {
            $query->where('documents_lang.title', 'like', '%Undang-Undang%');
        } elseif (str_contains($jenisText, 'keputusan presiden') || $jenisText === 'keppres') {
            $query->where('documents_lang.title', 'like', '%Keputusan Presiden%');
        } elseif (str_contains($jenisText, 'keputusan menteri') || $jenisText === 'kepmen') {
            $query->where('documents_lang.title', 'like', '%Keputusan Menteri%');
        }

        $targetId = $query->orderBy('documents.id', 'asc')->value('documents.id');
        if (!$targetId) {
            return;
        }

        self::firstOrCreate([
            'source_document_id' => $item->id,
            'related_document_id' => $targetId,
            'relationship_type' => $relType,
            'category' => 'peraturan_terkait',
        ], [
            'is_external' => false,
        ]);
    }
}

