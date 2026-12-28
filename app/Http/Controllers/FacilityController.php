<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\LetterFacilityBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type');
        $selectedDate = $request->get('date', now()->toDateString());
        $startTime = $request->get('start_time', '08:00');
        $endTime = $request->get('end_time', '17:00');

        $checkStart = Carbon::parse("{$selectedDate} {$startTime}");
        $checkEnd = Carbon::parse("{$selectedDate} {$endTime}");
        if ($checkEnd->lessThanOrEqualTo($checkStart)) {
            $checkEnd = (clone $checkStart)->addHours(2);
        }

        $query = Facility::query()->orderBy('jenis')->orderBy('nama');
        if (in_array($type, ['ruangan', 'fasilitas'], true)) {
            $query->where('jenis', $type);
        }

        $facilities = $query->get();

        $overlappingBookings = LetterFacilityBooking::with(['letter.organization', 'facility'])
            ->whereIn('statusPeminjaman', ['pending', 'dipesan'])
            ->where('waktuMulai', '<', $checkEnd)
            ->where('waktuSelesai', '>', $checkStart)
            ->get()
            ->groupBy('idFasilitas');

        $facilities->each(function (Facility $facility) use ($overlappingBookings) {
            $bookings = $overlappingBookings->get($facility->id, collect());
            $facility->setAttribute('window_bookings', $bookings);

            if ($facility->kondisi !== 'tersedia') {
                $facility->setAttribute('window_available', false);
                $facility->setAttribute('remaining_qty', 0);
            } elseif ($facility->jenis === 'ruangan') {
                $facility->setAttribute('window_available', $bookings->isEmpty());
                $facility->setAttribute('remaining_qty', $bookings->isEmpty() ? 1 : 0);
            } else {
                $used = (int) $bookings->sum('jumlah');
                $rem = max(0, $facility->kapasitasJumlah - $used);
                $facility->setAttribute('window_available', $rem > 0);
                $facility->setAttribute('remaining_qty', $rem);
            }
        });

        $upcomingSchedule = LetterFacilityBooking::with(['facility', 'letter.organization', 'letter.category'])
            ->whereIn('statusPeminjaman', ['pending', 'dipesan'])
            ->where('waktuSelesai', '>=', now()->startOfDay())
            ->orderBy('waktuMulai')
            ->take(20)
            ->get();

        return view('facilities.index', compact(
            'facilities',
            'type',
            'selectedDate',
            'startTime',
            'endTime',
            'upcomingSchedule'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:fasilitas,kode'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:ruangan,fasilitas'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity_or_qty' => ['required', 'integer', 'min:1'],
            'condition' => ['required', 'in:tersedia,perbaikan,tidakaktif'],
            'description' => ['nullable', 'string'],
        ]);

        Facility::create([
            'kode' => $validated['code'],
            'nama' => $validated['name'],
            'jenis' => $validated['type'],
            'lokasi' => $validated['location'] ?? null,
            'kapasitasJumlah' => $validated['capacity_or_qty'],
            'kondisi' => $validated['condition'],
            'deskripsi' => $validated['description'] ?? null,
        ]);

        return redirect()->route('facilities.index')->with('success', 'Data ruangan/fasilitas berhasil ditambahkan.');
    }

    public function update(Request $request, Facility $facility)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:fasilitas,kode,' . $facility->id],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:ruangan,fasilitas'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity_or_qty' => ['required', 'integer', 'min:1'],
            'condition' => ['required', 'in:tersedia,perbaikan,tidakaktif'],
            'description' => ['nullable', 'string'],
        ]);

        $facility->update([
            'kode' => $validated['code'],
            'nama' => $validated['name'],
            'jenis' => $validated['type'],
            'lokasi' => $validated['location'] ?? null,
            'kapasitasJumlah' => $validated['capacity_or_qty'],
            'kondisi' => $validated['condition'],
            'deskripsi' => $validated['description'] ?? null,
        ]);

        return redirect()->route('facilities.index')->with('success', 'Data ruangan/fasilitas berhasil diperbarui.');
    }

    public function destroy(Facility $facility)
    {
        if ($facility->bookings()->exists()) {
            $facility->update(['kondisi' => 'tidakaktif']);
            return redirect()->route('facilities.index')
                ->with('success', 'Ruangan/fasilitas memiliki riwayat peminjaman sehingga statusnya diubah menjadi Tidak Aktif.');
        }

        $facility->delete();

        return redirect()->route('facilities.index')->with('success', 'Data ruangan/fasilitas berhasil dihapus.');
    }
}
