<?php

declare(strict_types=1);

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnggahDokumenRequest;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\Pendaftaran;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function __construct(
        protected DocumentStorageService $documentService
    ) {}

    /**
     * Mengunggah berkas persyaratan pendaftaran ke disk privat.
     */
    public function unggah(UnggahDokumenRequest $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $data = $request->validated();
        $jenisDokumen = JenisDokumen::findOrFail($data['jenis_dokumen_id']);
        $kelompokAnggotaId = isset($data['kelompok_anggota_id']) ? (int) $data['kelompok_anggota_id'] : null;
        $this->documentService->simpan(
            $pendaftaran,
            $jenisDokumen,
            $data['file'],
            $kelompokAnggotaId,
            $request->user(),
        );

        return back()->with('success', "Berkas {$jenisDokumen->nama} berhasil diunggah.");
    }

    /**
     * Mengunduh berkas fisik privat dengan verifikasi otorisasi dan signed URL (AC-03-9).
     */
    public function unduh(Request $request, Dokumen $dokumen): StreamedResponse
    {
        $this->authorize('view', $dokumen);

        return $this->documentService->unduh($dokumen);
    }

    /**
     * Menyajikan pratinjau inline berkas fisik privat dengan verifikasi otorisasi dan signed URL (AC-03-9).
     */
    public function pratinjau(Request $request, Dokumen $dokumen): Response
    {
        $this->authorize('view', $dokumen);

        return $this->documentService->pratinjau($dokumen);
    }
}
