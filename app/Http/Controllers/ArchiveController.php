<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterCategory;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $scope = $request->get('scope', 'semua'); // semua | dibuat | diterima

        $query = Letter::with(['category', 'organization', 'targetOrganization', 'targetUser', 'user', 'attachments', 'approvals.organization'])
            ->where('diarsipkan', true);

        $this->applyUserScope($query, $user, $scope);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nomorSurat', 'like', "%{$s}%")
                    ->orWhere('kodeTracking', 'like', "%{$s}%")
                    ->orWhere('judul', 'like', "%{$s}%")
                    ->orWhere('namaKegiatan', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('idKategoriSurat', $request->category_id);
        }

        if ($request->filled('organization_id') && $user->peran !== 'ormawa') {
            $query->where('idOrmawa', $request->organization_id);
        }

        if ($request->filled('year')) {
            $query->whereYear('dibuatPada', $request->year);
        }

        $archives = $query->latest('diarsipkanPada')->latest('id')->paginate(12)->withQueryString();

        // Daftar surat milik sendiri & surat diterima yang BELUM diarsipkan (untuk opsi Arsipkan)
        $unarchivedQuery = Letter::with(['category', 'organization', 'targetOrganization', 'targetUser', 'approvals.organization'])
            ->where('diarsipkan', false);
        $this->applyUserScope($unarchivedQuery, $user, 'semua');
        $unarchivedLetters = $unarchivedQuery->latest('dibuatPada')->take(50)->get();

        $categories = LetterCategory::withCount(['letters' => function ($q) use ($user, $scope) {
            $q->where('diarsipkan', true);
            $this->applyUserScope($q, $user, $scope);
        }])->orderBy('nama')->get();

        $organizations = Organization::orderBy('nama')->get();
        $years = Letter::pluck('dibuatPada')
            ->filter()
            ->map(fn ($dt) => (int) $dt->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('archives.index', compact(
            'archives',
            'unarchivedLetters',
            'categories',
            'organizations',
            'years',
            'scope'
        ));
    }

    public function toggle(Letter $letter)
    {
        $user = Auth::user();
        if (! $this->canArchive($user, $letter)) {
            abort(403, 'Anda tidak berwenang mengarsipkan surat ini.');
        }

        $newState = ! $letter->diarsipkan;
        $letter->update([
            'diarsipkan' => $newState,
            'diarsipkanPada' => $newState ? now() : null,
        ]);

        $msg = $newState
            ? "Surat {$letter->kodeTracking} berhasil ditambahkan ke Arsip Digital."
            : "Surat {$letter->kodeTracking} berhasil dikeluarkan dari Arsip Digital.";

        return back()->with('success', $msg);
    }

    private function applyUserScope($query, User $user, string $scope = 'semua'): void
    {
        if ($user->peran === 'ormawa') {
            if ($scope === 'dibuat') {
                $query->where('idOrmawa', $user->idOrmawa);
            } elseif ($scope === 'diterima') {
                $query->where(function ($q) use ($user) {
                    $q->where('idOrmawaTujuan', $user->idOrmawa)
                        ->orWhere('idPenggunaTujuan', $user->id);
                })->where('idOrmawa', '!=', $user->idOrmawa);
            } else {
                $query->where(function ($q) use ($user) {
                    $q->where('idOrmawa', $user->idOrmawa)
                        ->orWhere('idOrmawaTujuan', $user->idOrmawa)
                        ->orWhere('idPenggunaTujuan', $user->id);
                });
            }
        } elseif ($user->peran === 'kaprodi') {
            if ($scope === 'dibuat') {
                $query->whereHas('organization', fn ($oq) => $oq->where('idProdi', $user->idProdi));
            } elseif ($scope === 'diterima') {
                $query->where('idPenggunaTujuan', $user->id);
            } else {
                $query->where(function ($q) use ($user) {
                    $q->whereHas('organization', fn ($oq) => $oq->where('idProdi', $user->idProdi))
                        ->orWhere('idPenggunaTujuan', $user->id);
                });
            }
        } elseif ($user->isPembinaHmj()) {
            if ($scope === 'dibuat') {
                $query->where('idOrmawa', $user->idOrmawa);
            } elseif ($scope === 'diterima') {
                $query->where('idPenggunaTujuan', $user->id);
            } else {
                $query->where(function ($q) use ($user) {
                    $q->where('idOrmawa', $user->idOrmawa)
                        ->orWhere('idPenggunaTujuan', $user->id);
                });
            }
        } else {
            // admin, pembina kemahasiswaan, direktur
            if ($scope === 'diterima') {
                if ($user->peran === 'admin') {
                    $query->where(function ($q) {
                        $q->whereNotNull('idOrmawaTujuan')
                            ->orWhereNotNull('idPenggunaTujuan');
                    });
                } else {
                    $query->where('idPenggunaTujuan', $user->id);
                }
            }
        }
    }

    private function canArchive(User $user, Letter $letter): bool
    {
        if (in_array($user->peran, ['admin', 'direktur'], true) || ($user->peran === 'pembina' && ! $user->isPembinaHmj())) {
            return true;
        }

        if ($letter->isIncomingInvitationFor($user)) {
            return true;
        }

        if ($user->peran === 'ormawa' || $user->isPembinaHmj()) {
            return $letter->idOrmawa === $user->idOrmawa;
        }

        if ($user->peran === 'kaprodi') {
            return $letter->organization?->idProdi === $user->idProdi;
        }

        return false;
    }
}
