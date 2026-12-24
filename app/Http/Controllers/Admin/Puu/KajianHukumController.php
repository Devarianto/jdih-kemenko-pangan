<?php

namespace App\Http\Controllers\Admin\Puu;

use App\Http\Controllers\Controller;

use Cactuar\Admin\Traits\Controllers\BaseTrait;
use Cactuar\Admin\Traits\Controllers\ListingTrait;
use Cactuar\Admin\Traits\Controllers\CreateTrait;
use Cactuar\Admin\Traits\Controllers\EditTrait;
use Cactuar\Admin\Traits\Controllers\DeleteTrait;
use Cactuar\Admin\Traits\Controllers\PublishTrait;
use Cactuar\Admin\Traits\Controllers\DownloadTrait;

use App\Models\Document;
use App\Models\RuleTheme;
use App\Helpers\Document as Helper;

class KajianHukumController extends Controller
{
    use BaseTrait, ListingTrait, CreateTrait, EditTrait, DeleteTrait, PublishTrait, DownloadTrait;

    protected $masterId = Document::KAJIAN_HUKUM;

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
            'title' => 'Judul Kajian / Monografi',
            'teu' => 'T.E.U. Badan / Pengarang',
            'penerbit' => 'Penerbit',
            'tempat_terbit' => 'Tempat Terbit',
            'tahun_terbit' => 'Tahun Terbit',
            'no_panggil' => 'No. Panggil',
            'status_tersedia' => 'Status Tersedia',
            'download_pdf_count' => 'Unduhan',
        ];
    }

    public function listingCallback($key, $value, $item, $type)
    {
        if ($key === 'tahun_terbit') {
            return e($value ?: ($item->year ?: ($item->date ? date('Y', strtotime($item->date)) : '-')));
        } elseif ($key === 'status_tersedia') {
            return $item->front_status_tersedia;
        } elseif (in_array($key, ['teu', 'penerbit', 'tempat_terbit', 'no_panggil'], true)) {
            return e($value ?: '-');
        }

        return e($value);
    }

    public function listingSearchs()
    {
        return ['title', 'teu', 'unit_pemrakarsa', 'penerbit', 'tempat_terbit', 'no_panggil', 'isbn', 'subjek', 'bidang_hukum'];
    }

    public function listingOrderDefault($res)
    {
        return $res->orderBy('updated_at', 'desc')->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    public function listingFilters()
    {
        $years = Document::where('master_document_id', $this->masterId)
            ->whereRaw("COALESCE(NULLIF(tahun_terbit, ''), NULLIF(year, '')) IS NOT NULL")
            ->selectRaw("COALESCE(NULLIF(tahun_terbit, ''), NULLIF(year, '')) as yr")
            ->distinct()
            ->orderBy('yr', 'desc')
            ->pluck('yr', 'yr')
            ->all();

        return [
            'tahun_terbit' => [
                'label' => 'Tahun Terbit',
                'options' => $years,
            ],
            'rule_theme_id' => [
                'label' => 'Tematik',
                'options' => RuleTheme::pluck('label', 'id')->all(),
            ],
            'status_tersedia' => [
                'label' => 'Status Tersedia',
                'options' => [
                    1 => 'Ya (Tersedia)',
                    0 => 'Tidak',
                ],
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
            if (!isset($post['main']['status_tersedia']) || $post['main']['status_tersedia'] === '') {
                $post['main']['status_tersedia'] = 1;
            }
        }

        if (!empty($post['main']['tahun_terbit'])) {
            $post['main']['year'] = $post['main']['tahun_terbit'];
        } elseif (!empty($post['main']['year'])) {
            $post['main']['tahun_terbit'] = $post['main']['year'];
        }

        return Helper::formCallbackBefore($post, $item, $type, 'kajian_hukum', $this->formFields($type));
    }

    public function formCallbackAfter($item, $type)
    {
        return Helper::formCallbackAfter($item, $type);
    }

    public function formFields($type)
    {
        $form = [
            'title' => [
                'subtitle' => 'Identitas Kajian / Monografi Hukum',
                'label' => 'Judul Kajian / Penelitian Hukum',
                'type' => 'text',
                'multilang' => true,
                'attributes' => [
                    'class' => 'required title',
                ],
            ],
            'permalink' => [
                'type' => 'permalink',
            ],
            'jenis_bentuk_peraturan' => [
                'label' => 'Jenis Dokumen Hukum',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Kajian Hukum / Hasil Penelitian Hukum',
            ],
            'rule_theme_id' => [
                'label' => 'Tematik Kebijakan',
                'type' => 'select',
                'options' => RuleTheme::pluck('label', 'id')->toArray(),
                'attributes' => [
                    'class' => 'select2',
                ],
            ],

            'teu' => [
                'subtitle' => 'Kepengarangan & Penerbitan (Standar Monografi BPHN)',
                'label' => 'T.E.U. Badan / Pengarang',
                'type' => 'text',
                'multilang' => true,
                'attributes' => [
                    'class' => 'required',
                ],
                'info' => 'Contoh: Indonesia. Kementerian Koordinator Bidang Pangan',
            ],
            'unit_pemrakarsa' => [
                'label' => 'Unit Pemrakarsa / Tim Peneliti (Opsional)',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Biro Hukum dan Kerja Sama / Deputi terkait',
            ],
            'tempat_terbit' => [
                'label' => 'Tempat Terbit',
                'type' => 'text',
                'info' => 'Contoh: Jakarta',
            ],
            'penerbit' => [
                'label' => 'Penerbit',
                'type' => 'text',
                'info' => 'Contoh: Kementerian Koordinator Bidang Pangan',
            ],
            'tahun_terbit' => [
                'label' => 'Tahun Terbit',
                'type' => 'number',
                'attributes' => [
                    'class' => 'required',
                    'minlength' => 4,
                ],
            ],
            'edisi' => [
                'label' => 'Cetakan / Edisi',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Cetakan Pertama',
            ],

            'deskripsi_fisik' => [
                'subtitle' => 'Deskripsi Fisik & Bibliografi Monografi',
                'label' => 'Deskripsi Fisik',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: x, 142 hlm.; A4',
            ],
            'no_panggil' => [
                'label' => 'Nomor Panggil',
                'type' => 'text',
            ],
            'isbn' => [
                'label' => 'ISBN / ISSN',
                'type' => 'text',
            ],
            'nomor_induk_buku' => [
                'label' => 'Nomor Induk Buku',
                'type' => 'text',
            ],
            'subjek' => [
                'label' => 'Subjek / Kata Kunci',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Pisahkan beberapa kata kunci dengan tanda " - "',
            ],
            'bidang_hukum' => [
                'label' => 'Bidang Hukum',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Hukum Administrasi Negara',
            ],
            'bahasa' => [
                'label' => 'Bahasa',
                'type' => 'text',
                'multilang' => true,
                'info' => 'Contoh: Indonesia',
            ],
            'lokasi' => [
                'label' => 'Lokasi',
                'type' => 'text',
                'info' => 'Contoh: Kementerian Koordinator Bidang Pangan',
            ],
            'status_tersedia' => [
                'label' => 'Status Tersedia',
                'type' => 'select',
                'options' => [
                    1 => 'Ya (Tersedia)',
                    0 => 'Tidak',
                ],
            ],

            'intro' => [
                'subtitle' => 'Ringkasan & Substansi Kajian',
                'label' => 'Ringkasan Eksekutif / Abstrak Kajian',
                'type' => 'textarea',
                'multilang' => true,
                'attributes' => [
                    'class' => 'ckeditor',
                ],
            ],
            'kesimpulan' => [
                'label' => 'Kesimpulan Hasil Kajian (Opsional)',
                'type' => 'textarea',
                'multilang' => true,
                'attributes' => [
                    'class' => 'ckeditor',
                ],
            ],
            'rekomendasi' => [
                'label' => 'Rekomendasi Kebijakan (Opsional)',
                'type' => 'textarea',
                'multilang' => true,
                'attributes' => [
                    'class' => 'ckeditor',
                ],
            ],

            'pdf_name' => [
                'subtitle' => 'Berkas Dokumen & Cover',
                'label' => 'Nama Berkas PDF',
                'type' => 'text',
                'multilang' => true,
            ],
            'pdf' => [
                'label' => 'Naskah Fullteks Kajian Hukum (PDF)',
                'type' => 'file',
                'attributes' => [
                    'class' => 'required',
                    'accept' => 'pdf',
                ],
            ],
            'abstract' => [
                'label' => 'Berkas Abstrak PDF (Opsional)',
                'type' => 'file',
                'is_delete' => true,
                'attributes' => [
                    'accept' => 'pdf',
                ],
            ],
            'attachment' => [
                'label' => 'Lampiran Pendukung (Opsional)',
                'type' => 'file',
                'is_delete' => true,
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
                ],
            ],
        ];

        if ($type == 'edit') {
            unset($form['pdf']['attributes']['class']);
        }

        $form += [
            'meta' => [
                'type' => 'meta',
            ],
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
