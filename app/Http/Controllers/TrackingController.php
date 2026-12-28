<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $code = trim((string) $request->get('code'));
        $letter = null;
        $notFound = false;
        $accessDenied = false;

        if ($code !== '') {
            $query = Letter::with([
                'category',
                'organization.prodi',
                'targetOrganization',
                'targetUser',
                'user',
                'bookings.facility',
                'approvals.approver',
                'approvals.prodi',
                'approvals.organization',
                'logs.user',
            ])->where(function ($q) use ($code) {
                $q->where('kodeTracking', $code)
                    ->orWhere('nomorSurat', $code);
            });

            $found = $query->first();

            if (! $found) {
                $notFound = true;
            } else {
                $user = Auth::user();
                if ($user && ! $this->canTrackLetter($user, $found)) {
                    $accessDenied = true;
                } else {
                    $letter = $found;
                }
            }
        }

        return view('tracking.index', compact('code', 'letter', 'notFound', 'accessDenied'));
    }

    private function canTrackLetter($user, Letter $letter): bool
    {
        if ($letter->idPenggunaTujuan && $letter->idPenggunaTujuan === $user->id) {
            return true;
        }

        if ($user->peran === 'ormawa') {
            return $letter->idOrmawa === $user->idOrmawa
                || $letter->idOrmawaTujuan === $user->idOrmawa;
        }

        if ($user->isPembinaHmj()) {
            return $letter->idOrmawa === $user->idOrmawa;
        }

        if ($user->peran === 'kaprodi') {
            return $letter->organization?->idProdi === $user->idProdi;
        }

        // admin, pembina kemahasiswaan, direktur
        return true;
    }
}
