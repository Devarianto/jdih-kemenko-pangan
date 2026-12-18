<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Document;

use media;

class APIController extends Controller
{
    public function apiJDIH(){
        if (!\Illuminate\Support\Facades\Cache::has('jdih_multi_subjek_2026_v1')) {
            try {
                Document::syncMultiKeywordSubjek2026();
                \Illuminate\Support\Facades\Cache::forever('jdih_multi_subjek_2026_v1', true);
            } catch (\Throwable $e) {}
        }
        $data = [];
        $dokumen = Document::translate()
            ->with('rule_type', 'master_document')
            ->whereIsActive(1)
            ->where('master_document_id', Document::PERATURAN)
            ->orderBy('documents.id', 'asc')
            ->get();

        foreach ($dokumen as $v) {
            $tglPenetapan = $v->tanggal_penetapan ?: ($v->tanggal_pengundangan ?: $v->date);
            $tglPengundangan = $v->tanggal_pengundangan ?: $tglPenetapan;
            $tahunPengundangan = $tglPengundangan
                ? \Carbon\Carbon::parse($tglPengundangan)->format('Y')
                : ($v->year ?: null);

            $jenisRaw = trim((string) ($v->jenis_bentuk_peraturan ?: ($v->rule_type->label ?? '')));
            $jenis = $jenisRaw !== '' ? mb_strtoupper($jenisRaw, 'UTF-8') : null;

            $row_array = (object) [];
            $row_array->masterDocument       = $v->master_document->label ?? 'Peraturan Hukum';
            $row_array->idData               = $v->id;
            $row_array->tahun_pengundangan   = $tahunPengundangan;
            $row_array->tanggal_penetapan    = $tglPenetapan ?: null;
            $row_array->tanggal_pengundangan = $tglPengundangan ?: null;
            $row_array->jenis                = $jenis;
            $row_array->noPeraturan          = $v->no_peraturan ?: null;
            $row_array->judul                = (string) ($v->title ?? '');
            $row_array->noPanggil            = '-';
            $row_array->singkatanJenis       = $v->singkatan_bentuk_peraturan ?: ($v->rule_type->singkatan ?? '-');
            $row_array->tempatTerbit         = $v->tempat_penetapan ?: ($v->tempat_terbit ?: '-');
            $row_array->penerbit             = '-';
            $row_array->deskripsiFisik       = '-';
            $row_array->sumber               = $v->sumber ?: '-';
            $row_array->subjek               = $v->subjek ?: '-';
            $row_array->isbn                 = '-';
            $row_array->status               = ((int) $v->status_berlaku === 0) ? 'Tidak Berlaku' : 'Berlaku';
            $row_array->bahasa               = $v->bahasa ?: 'Indonesia';
            $row_array->bidangHukum          = $v->bidang_hukum ?: '-';
            $row_array->teuBadan             = $v->teu ?: '-';
            $row_array->nomorIndukBuku       = '-';

            if ($v->pdf) {
                $fileName = basename($v->pdf);
                $row_array->fileDownload     = $fileName;
                $row_array->pdf              = $fileName;
                $row_array->urlDownload      = route('document-api.download', ['type' => 'pdf', 'id' => $v->id]);
            } else {
                $row_array->fileDownload     = null;
                $row_array->urlDownload      = null;
            }
            $row_array->urlDetailPeraturan   = url($v->permalink_document);
            $row_array->operasi              = '4';
            $row_array->display              = '1';

            $data[] = $row_array;
        }
        return response()->json($data, 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
