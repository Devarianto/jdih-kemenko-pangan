<?php

namespace App\Http\Controllers\Admin\Puu;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Cactuar\Admin\Traits\Controllers\BaseTrait;
use Cactuar\Admin\Traits\Controllers\ListingTrait;
use Cactuar\Admin\Traits\Controllers\CreateTrait;
use Cactuar\Admin\Traits\Controllers\EditTrait;
use Cactuar\Admin\Traits\Controllers\DeleteTrait;
use Cactuar\Admin\Traits\Controllers\PublishTrait;
use Cactuar\Admin\Traits\Controllers\DownloadTrait;

use App\Models\Document;
use App\Helpers\Document as Helper;

class RisalahPembahasanController extends Controller
{
    use BaseTrait, ListingTrait, CreateTrait, EditTrait, DeleteTrait, PublishTrait, DownloadTrait;

    protected $masterId = Document::RISALAH_PEMBAHASAN;

    public function listingRes()
    {
        Document::deactivateOrphanRegulasiDocuments();

        return Document::translate()
            ->where('master_document_id', $this->masterId)
            ->withoutOrphanRegulasi();
    }

    public function listingFields()
    {
        return [
            'title' => 'Judul Risalah / Rapat',
            'related_document_id' => 'Rancangan PUU Terkait',
            'unit_pemrakarsa' => 'Unit Pemrakarsa',
            'teu' => 'T.E.U. Badan/Pengarang',
            'date' => 'Tanggal Pembahasan',
            'tempat_penetapan' => 'Tempat Pelaksanaan',
            'download_pdf_count' => 'Unduhan',
        ];
    }

    public function listingCallback($key, $value, $item, $type)
    {
        if ($key == 'related_document_id') {
            return $item->related_document ? e($item->related_document->title) : '<span class="text-muted">-</span>';
        } elseif ($key == 'date') {
            return $value ? date2string($value) : '-';
        } elseif ($key == 'tempat_penetapan') {
            return $value ?: ($item->tempat_terbit ?: '-');
        } elseif ($key == 'unit_pemrakarsa') {
            return e($value ?: ($item->unit_pemrakarsa ?: '-'));
        } elseif ($key == 'teu') {
            return e($value ?: '-');
        } elseif ($key == 'pihak_internal') {
            return $value ?: ($item->teu ?: '-');
        }

        return e($value);
    }

    public function listingSearchs()
    {
        return ['title', 'tempat_penetapan', 'pihak_internal', 'teu', 'unit_pemrakarsa', 'lokasi', 'subjek'];
    }

    public function listingOrderDefault($res)
    {
        return $res->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    public function listingFilters()
    {
        $years = Document::where('master_document_id', $this->masterId)
            ->whereNotNull('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year', 'year')
            ->all();

        return [
            'year' => [
                'label' => 'Tahun',
                'options' => $years,
            ],
        ];
    }

    public function formRes()
    {
        return new Document;
    }

    public function formCallbackBefore($post, $item, $type)
    {
        if ($type == 'create') {
            $post['main']['master_document_id'] = $this->masterId;
        }
        if (!empty($post['main']['tempat_penetapan']) && empty($post['main']['tempat_terbit'])) {
            $post['main']['tempat_terbit'] = $post['main']['tempat_penetapan'];
        }
        if (!empty($post['main']['year']) && empty($post['main']['tahun_terbit'])) {
            $post['main']['tahun_terbit'] = $post['main']['year'];
        }

        return Helper::formCallbackBefore($post, $item, $type, 'risalah_pembahasan', $this->formFields($type));
    }

    public function formCallbackAfter($item, $type)
    {
        return Helper::formCallbackAfter($item, $type);
    }

    public function formFields($type)
    {
        // Opsi Rancangan PUU terkait (unik per judul, tersinkron dari e-Regulasi)
        $rancanganList = Document::rancanganDropdownOptions();

        $form = [
            'title' => [
                'label' => 'Judul Risalah / Rapat Pembahasan',
                'type' => 'text',
                'multilang' => true,
                'attributes' => [
                    'class' => 'required title',
                ]
            ],
            'permalink' => [
                'type' => 'permalink'
            ],
            'related_document_id' => [
                'label' => 'Rancangan PUU yang Dibahas',
                'type' => 'select',
                'options' => ['' => '-- Pilih Rancangan PUU Terkait --'] + $rancanganList,
                'attributes' => [
                    'class' => 'select2'
                ]
            ],
            'date' => [
                'label' => 'Tanggal Rapat / Pembahasan',
                'type' => 'text',
                'attributes' => [
                    'class' => 'datepicker required'
                ]
            ],
            'year' => [
                'label' => 'Tahun Terbit / Pembahasan',
                'type' => 'number',
            ],
            'tempat_penetapan' => [
                'label' => 'Tempat Pelaksanaan / Terbit',
                'type' => 'text',
                'info' => 'Contoh: Jakarta',
            ],
            'teu' => [
                'subtitle' => 'Pemrakarsa & Substansi Pembahasan',
                'label' => 'T.E.U. Badan/Pengarang',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Indonesia. Kementerian Koordinator Bidang Pangan',
            ],
            'unit_pemrakarsa' => [
                'label' => 'Unit Pemrakarsa / Penyelenggara',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Biro Hukum dan Kerja Sama / Unit Pemrakarsa terkait',
            ],
            'lokasi' => [
                'label' => 'Lokasi',
                'type' => 'text',
                'info' => 'Contoh: Kementerian Koordinator Bidang Pangan',
            ],
            'pihak_internal' => [
                'label' => 'Peserta / Pihak Terlibat',
                'type' => 'text',
            ],
            'bidang_hukum' => [
                'label' => 'Bidang Hukum',
                'type' => 'text',
                'multilang' => true,
            ],
            'subjek' => [
                'label' => 'Subjek',
                'type' => 'text',
                'multilang' => true,
            ],
            'intro' => [
                'label' => 'Agenda & Pokok Bahasan',
                'type' => 'textarea',
                'multilang' => true,
                'attributes' => [
                    'class' => 'ckeditor'
                ]
            ],
            'rekomendasi' => [
                'label' => 'Kesimpulan / Hasil Keputusan Rapat',
                'type' => 'textarea',
                'multilang' => true,
                'attributes' => [
                    'class' => 'ckeditor'
                ]
            ],
            'pdf_name' => [
                'subtitle' => 'Berkas Dokumen Notula',
                'label' => 'Nama Berkas PDF',
                'type' => 'text',
                'multilang' => true,
            ],
            'pdf' => [
                'label' => 'Naskah Risalah Pembahasan (PDF)',
                'type' => 'file',
                'attributes' => [
                    'class' => 'required'
                ]
            ],
            'attachment' => [
                'label' => 'Lampiran (Daftar Hadir / Bahan Tayang / Matriks)',
                'type' => 'file',
                'is_delete' => true
            ],
            'thumbnail' => [
                'label' => 'Thumbnail Cover',
                'type' => 'text',
                'attributes' => [
                    'class' => 'cfind',
                    'cfind-type' => 'image',
                    'cfind-thumb' => '240x220',
                    'cfind-convert' => 'webp',
                    'cfind-alt' => 1,
                ]
            ],
        ];

        if ($type == 'edit') {
            unset($form['pdf']['attributes']);
        }

        $form += [
            'meta' => [
                'type' => 'meta'
            ]
        ];

        return $form;
    }

    public function createFile()
    {
        return true;
    }

    public function editFile($item = null)
    {
        return true;
    }
}
