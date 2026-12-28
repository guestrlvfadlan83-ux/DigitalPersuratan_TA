<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Letter;
use App\Models\LetterCategory;
use App\Models\LetterFacilityBooking;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user()->load(['organization', 'prodi']);

        // Query untuk tabel Surat Terbaru (mencakup surat milik sendiri + surat/undangan yang diterima)
        $baseQuery = Letter::with(['category', 'organization', 'targetOrganization', 'targetUser', 'user', 'approvals.organization']);

        // Query khusus pengajuan milik organisasi/lingkup sendiri (terpisah dari surat/undangan diterima)
        $ownQuery = Letter::query();
        $receivedQuery = Letter::query();

        if ($user->peran === 'ormawa') {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('idOrmawa', $user->idOrmawa)
                    ->orWhere('idOrmawaTujuan', $user->idOrmawa)
                    ->orWhere('idPenggunaTujuan', $user->id);
            });

            $ownQuery->where('idOrmawa', $user->idOrmawa);
            $receivedQuery->where(function ($q) use ($user) {
                $q->where('idOrmawaTujuan', $user->idOrmawa)
                    ->orWhere('idPenggunaTujuan', $user->id);
            })->where('idOrmawa', '!=', $user->idOrmawa);
        } elseif ($user->peran === 'kaprodi') {
            $baseQuery->where(function ($q) use ($user) {
                $q->whereHas('organization', function ($oq) use ($user) {
                    $oq->where('idProdi', $user->idProdi);
                })->orWhere('idPenggunaTujuan', $user->id);
            });

            $ownQuery->whereHas('organization', fn ($oq) => $oq->where('idProdi', $user->idProdi));
            $receivedQuery->where('idPenggunaTujuan', $user->id);
        } elseif ($user->isPembinaHmj()) {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('idOrmawa', $user->idOrmawa)
                    ->orWhere('idPenggunaTujuan', $user->id);
            });

            $ownQuery->where('idOrmawa', $user->idOrmawa);
            $receivedQuery->where('idPenggunaTujuan', $user->id);
        } else {
            // admin, pembina kemahasiswaan, direktur
            if ($user->peran === 'admin') {
                $receivedQuery->where(function ($q) {
                    $q->whereNotNull('idOrmawaTujuan')
                        ->orWhereNotNull('idPenggunaTujuan');
                });
            } else {
                $receivedQuery->where('idPenggunaTujuan', $user->id);
            }
        }

        $totalLetters = (clone $ownQuery)->count();
        $inProgressCount = (clone $ownQuery)->whereIn('status', [
            'diajukan', 'verifikasiadmin', 'menunggukaprodi', 'menunggupembina', 'menunggudirektur',
        ])->count();
        $approvedCount = (clone $ownQuery)->where('status', 'disetujui')->count();
        $revisionRejectedCount = (clone $ownQuery)->whereIn('status', ['revisi', 'ditolak'])->count();
        $receivedCount = (clone $receivedQuery)->count();

        $pendingMyAction = collect();
        if ($user->isApprover()) {
            $statusForRole = match ($user->peran) {
                'admin' => ['diajukan', 'verifikasiadmin'],
                'kaprodi' => ['menunggukaprodi'],
                'pembina' => ['menunggupembina'],
                'direktur' => ['menunggudirektur'],
                default => [],
            };

            $pendingQuery = Letter::with(['category', 'organization', 'user'])
                ->whereIn('status', $statusForRole);

            if ($user->peran === 'kaprodi') {
                $pendingQuery->whereHas('approvals', function ($q) use ($user) {
                    $q->where('peranPenyetuju', 'kaprodi')
                        ->where('idProdiPenyetuju', $user->idProdi)
                        ->where('status', 'menunggu');
                });
            } elseif ($user->peran === 'pembina') {
                $pendingQuery->whereHas('approvals', function ($q) use ($user) {
                    $q->where('peranPenyetuju', 'pembina')
                        ->where('status', 'menunggu')
                        ->whereColumn('persetujuansurat.urutanTahap', 'surat.tahapSekarang');
                    if ($user->idOrmawa) {
                        $q->where('idOrmawaPenyetuju', $user->idOrmawa);
                    } else {
                        $q->whereNull('idOrmawaPenyetuju');
                    }
                });
            }

            $pendingMyAction = $pendingQuery->latest('diajukanPada')->take(8)->get();
        }

        $recentLetters = (clone $baseQuery)->latest('dibuatPada')->take(6)->get();

        $categoryStats = LetterCategory::withCount(['letters' => function ($q) use ($user) {
            if ($user->peran === 'ormawa') {
                $q->where('idOrmawa', $user->idOrmawa);
            } elseif ($user->peran === 'kaprodi') {
                $q->whereHas('organization', fn ($oq) => $oq->where('idProdi', $user->idProdi));
            } elseif ($user->isPembinaHmj()) {
                $q->where('idOrmawa', $user->idOrmawa);
            }
        }])->get();

        $upcomingBookings = LetterFacilityBooking::with(['facility', 'letter.organization'])
            ->whereIn('statusPeminjaman', ['pending', 'dipesan'])
            ->where('waktuSelesai', '>=', now())
            ->orderBy('waktuMulai')
            ->take(5)
            ->get();

        $roomsCount = Facility::where('jenis', 'ruangan')->where('kondisi', 'tersedia')->count();
        $facilitiesCount = Facility::where('jenis', 'fasilitas')->where('kondisi', 'tersedia')->count();

        return view('dashboard.index', compact(
            'user',
            'totalLetters',
            'inProgressCount',
            'approvedCount',
            'revisionRejectedCount',
            'receivedCount',
            'pendingMyAction',
            'recentLetters',
            'categoryStats',
            'upcomingBookings',
            'roomsCount',
            'facilitiesCount'
        ));
    }
}
