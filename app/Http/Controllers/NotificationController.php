<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()
            ->appNotifications()
            ->with('letter')
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(AppNotification $notification)
    {
        if ($notification->idPengguna !== Auth::id()) {
            abort(403);
        }

        $notification->update(['dibacaPada' => now()]);

        if ($notification->idSurat) {
            return redirect()->route('letters.show', $notification->idSurat);
        }

        return back();
    }

    public function markAllRead()
    {
        Auth::user()->appNotifications()->whereNull('dibacaPada')->update(['dibacaPada' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
