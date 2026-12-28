@extends('layouts/contentNavbarLayout')

@section('title', 'Notifikasi')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0">Notifikasi</h5>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">Tandai Semua Dibaca</button>
        </form>
    </div>

    <ul class="list-group list-group-flush">
        @forelse($notifications as $notif)
            <li class="list-group-item d-flex align-items-center justify-content-between gap-3 py-4 {{ $notif->dibacaPada ? '' : 'bg-label-primary' }}">
                <div>
                    <div class="fw-medium">{{ $notif->judul }}</div>
                    <div class="small text-body-secondary">{{ $notif->pesan }}</div>
                    <small class="text-body-secondary">{{ optional($notif->dibuatPada)->diffForHumans() }}</small>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notif) }}" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-sm {{ $notif->dibacaPada ? 'btn-outline-secondary' : 'btn-primary' }}">
                        {{ $notif->idSurat ? 'Buka' : 'Dibaca' }}
                    </button>
                </form>
            </li>
        @empty
            <li class="list-group-item text-center py-8 text-body-secondary">Tidak ada notifikasi.</li>
        @endforelse
    </ul>

    @if($notifications->hasPages())
        <div class="card-footer">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
