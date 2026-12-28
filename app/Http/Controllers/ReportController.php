<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterCategory;
use App\Models\Organization;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        $categories = LetterCategory::orderBy('nama')->get();
        $organizations = Organization::orderBy('nama')->get();

        return view('reports.index', array_merge($data, compact('categories', 'organizations')));
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');
        $filename = 'Laporan_Persuratan_ORMAWA_PEI_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportCsv(Request $request)
    {
        $data = $this->buildReportData($request);
        $letters = $data['letters'];
        $filename = 'Laporan_Persuratan_ORMAWA_PEI_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($letters) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, [
                'Kode Tracking',
                'Nomor Surat',
                'Tanggal Pengajuan',
                'ORMAWA',
                'Kategori Surat',
                'Perihal / Judul',
                'Nama Kegiatan',
                'Tanggal Kegiatan',
                'Status',
            ]);

            foreach ($letters as $l) {
                fputcsv($handle, [
                    $l->kodeTracking,
                    $l->nomorSurat ?? '-',
                    optional($l->diajukanPada ?? $l->dibuatPada)->format('d/m/Y H:i'),
                    $l->organization->kode ?? '-',
                    $l->category->nama ?? '-',
                    $l->judul,
                    $l->namaKegiatan,
                    optional($l->tanggalMulai)->format('d/m/Y') ?? '-',
                    $l->statusLabel(),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function buildReportData(Request $request): array
    {
        $dateFrom = $request->get('date_from', now()->startOfYear()->toDateString());
        $dateTo = $request->get('date_to', now()->endOfYear()->toDateString());
        $categoryId = $request->get('category_id');
        $organizationId = $request->get('organization_id');
        $status = $request->get('status');

        $query = Letter::with(['category', 'organization', 'user'])
            ->whereDate('dibuatPada', '>=', $dateFrom)
            ->whereDate('dibuatPada', '<=', $dateTo);

        if ($categoryId) {
            $query->where('idKategoriSurat', $categoryId);
        }
        if ($organizationId) {
            $query->where('idOrmawa', $organizationId);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $letters = $query->latest('dibuatPada')->get();

        $summary = [
            'total' => $letters->count(),
            'disetujui' => $letters->where('status', 'disetujui')->count(),
            'proses' => $letters->whereIn('status', ['diajukan', 'verifikasiadmin', 'menunggukaprodi', 'menunggupembina', 'menunggudirektur'])->count(),
            'revisi' => $letters->where('status', 'revisi')->count(),
            'ditolak' => $letters->where('status', 'ditolak')->count(),
        ];

        $byCategory = $letters->groupBy(fn ($l) => $l->category->nama ?? 'Lainnya')
            ->map->count()
            ->sortDesc();

        $byOrganization = $letters->groupBy(fn ($l) => $l->organization->kode ?? '-')
            ->map->count()
            ->sortDesc();

        return compact(
            'letters',
            'summary',
            'byCategory',
            'byOrganization',
            'dateFrom',
            'dateTo',
            'categoryId',
            'organizationId',
            'status'
        );
    }
}
