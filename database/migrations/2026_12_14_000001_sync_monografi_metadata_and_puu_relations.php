<?php

use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\MetadataField;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi field template metadata monografi pada dokumen pembentukan PUU
 * (Rancangan, Naskah Urgensi/Akademik, Analisis & Evaluasi, Risalah, Kajian Hukum)
 * serta memastikan relasi peraturan perubahan (mengubah) terhubung dengan aman.
 */
return new class extends Migration
{
    private array $extraKeys = [
        ['penerbit', 'Penerbit', 'Publisher', 'text', null, 55],
        ['no_panggil', 'Nomor Panggil', 'Call Number', 'text', null, 85],
        ['isbn', 'ISBN/ISSN', 'ISBN/ISSN', 'text', null, 86],
        ['nomor_induk_buku', 'Nomor Induk Buku', 'Book Registration No.', 'text', null, 87],
    ];

    public function up(): void
    {
        if (Schema::hasTable('metadata_fields')) {
            $targets = [
                Document::PROGRAM_PENYUSUNAN,
                Document::NASKAH_AKADEMIK,
                Document::ANALISIS_EVALUASI,
                Document::RISALAH_PEMBAHASAN,
                Document::KAJIAN_HUKUM,
                Document::RANCANGAN_PUU,
            ];

            foreach ($targets as $masterId) {
                foreach ($this->extraKeys as [$key, $label, $labelEn, $type, $sourceCol, $sortId]) {
                    MetadataField::firstOrCreate(
                        ['master_document_id' => $masterId, 'key' => $key],
                        [
                            'label' => $label,
                            'label_en' => $labelEn,
                            'type' => $type,
                            'options' => null,
                            'source_column' => $sourceCol,
                            'is_required' => false,
                            'show_in_public' => true,
                            'sort_id' => $sortId,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // Hubungkan relasi "mengubah" untuk Permenko Perubahan Tahun 2026 secara aman (tanpa mengubah data lama)
        if (Schema::hasTable('documents') && Schema::hasTable('document_relations')) {
            $permenko1_2024 = Document::where('master_document_id', Document::PERATURAN)
                ->where('year', 2024)
                ->where('no_peraturan', '1')
                ->first();

            $permenko1_2026 = Document::where('master_document_id', Document::PERATURAN)
                ->where('year', 2026)
                ->where('no_peraturan', '1')
                ->first();

            $permenko8_2026 = Document::where('master_document_id', Document::PERATURAN)
                ->where('year', 2026)
                ->where('no_peraturan', '8')
                ->first();

            if ($permenko1_2024 && $permenko1_2026) {
                DocumentRelation::firstOrCreate([
                    'source_document_id' => $permenko1_2026->id,
                    'related_document_id' => $permenko1_2024->id,
                    'relationship_type' => DocumentRelation::TYPE_MENGUBAH,
                    'category' => 'peraturan_terkait',
                ], [
                    'is_external' => false,
                ]);
            }

            if ($permenko1_2024 && $permenko8_2026) {
                DocumentRelation::firstOrCreate([
                    'source_document_id' => $permenko8_2026->id,
                    'related_document_id' => $permenko1_2024->id,
                    'relationship_type' => DocumentRelation::TYPE_MENGUBAH,
                    'category' => 'peraturan_terkait',
                ], [
                    'is_external' => false,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('metadata_fields')) {
            $keys = array_column($this->extraKeys, 0);
            $targets = [
                Document::PROGRAM_PENYUSUNAN,
                Document::NASKAH_AKADEMIK,
                Document::ANALISIS_EVALUASI,
                Document::RISALAH_PEMBAHASAN,
                Document::KAJIAN_HUKUM,
                Document::RANCANGAN_PUU,
            ];
            MetadataField::whereIn('master_document_id', $targets)
                ->whereIn('key', $keys)
                ->delete();
        }
    }
};
