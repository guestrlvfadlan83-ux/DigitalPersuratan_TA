<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterCategory;
use App\Models\LetterFacilityBooking;
use App\Models\Organization;
use App\Services\LetterWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LetterController extends Controller
{
    public function __construct(private LetterWorkflowService $workflow)
    {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Letter::with(['category', 'organization', 'targetOrganization', 'targetUser', 'user', 'approvals.organization']);

        if ($user->peran === 'ormawa') {
            $query->where(function ($q) use ($user) {
                $q->where('idOrmawa', $user->idOrmawa)
                    ->orWhere('idOrmawaTujuan', $user->idOrmawa)
                    ->orWhere('idPenggunaTujuan', $user->id);
            });
        } elseif ($user->peran === 'kaprodi') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('organization', fn ($oq) => $oq->where('idProdi', $user->idProdi))
                    ->orWhere('idPenggunaTujuan', $user->id);
            });
        } elseif ($user->isPembinaHmj()) {
            $query->where(function ($q) use ($user) {
                $q->where('idOrmawa', $user->idOrmawa)
                    ->orWhere('idPenggunaTujuan', $user->id);
            });
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('kodeTracking', 'like', "%{$s}%")
                    ->orWhere('nomorSurat', 'like', "%{$s}%")
                    ->orWhere('judul', 'like', "%{$s}%")
                    ->orWhere('namaKegiatan', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('idKategoriSurat', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('organization_id') && $user->peran !== 'ormawa') {
            $query->where('idOrmawa', $request->organization_id);
        }

        if ($request->boolean('need_action') && $user->isApprover()) {
            $statuses = match ($user->peran) {
                'admin' => ['diajukan', 'verifikasiadmin'],
                'kaprodi' => ['menunggukaprodi'],
                'pembina' => ['menunggupembina'],
                'direktur' => ['menunggudirektur'],
                default => [],
            };
            $query->whereIn('status', $statuses);

            if ($user->peran === 'pembina') {
                $query->whereHas('approvals', function ($aq) use ($user) {
                    $aq->where('peranPenyetuju', 'pembina')
                        ->where('status', 'menunggu')
                        ->whereColumn('persetujuansurat.urutanTahap', 'surat.tahapSekarang');
                    if ($user->idOrmawa) {
                        $aq->where('idOrmawaPenyetuju', $user->idOrmawa);
                    } else {
                        $aq->whereNull('idOrmawaPenyetuju');
                    }
                });
            }
        }

        $letters = $query->latest('dibuatPada')->paginate(10)->withQueryString();
        $categories = LetterCategory::where('aktif', true)->orderBy('nama')->get();
        $organizations = Organization::orderBy('nama')->get();

        return view('letters.index', compact('letters', 'categories', 'organizations'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        if ($user->peran !== 'ormawa' && $user->peran !== 'admin') {
            abort(403, 'Hanya ORMAWA atau Admin yang dapat membuat pengajuan surat.');
        }

        $categories = LetterCategory::where('aktif', true)->orderBy('id')->get();
        $rooms = Facility::where('jenis', 'ruangan')->orderBy('nama')->get();
        $facilities = Facility::where('jenis', 'fasilitas')->orderBy('nama')->get();
        $organizations = Organization::where('aktif', true)->orderBy('nama')->get();
        $recipientGroups = $this->workflow->recipientGroups($user);
        $selectedCategoryId = $request->get('category_id');
        $selectedFacilityId = $request->get('facility_id');

        return view('letters.create', compact(
            'categories',
            'rooms',
            'facilities',
            'organizations',
            'recipientGroups',
            'selectedCategoryId',
            'selectedFacilityId'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->peran !== 'ormawa' && $user->peran !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'letter_category_id' => ['required', 'exists:kategorisurat,id'],
            'organization_id' => [$user->peran === 'admin' ? 'required' : 'nullable', 'exists:ormawa,id'],
            'title' => ['required', 'string', 'max:255'],
            'recipient_key' => ['required', 'string', 'max:120'],
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_date_start' => ['required', 'date'],
            'activity_date_end' => ['nullable', 'date', 'after_or_equal:activity_date_start'],
            'activity_time_start' => ['nullable', 'date_format:H:i'],
            'activity_time_end' => ['nullable', 'date_format:H:i'],
            'activity_location' => ['nullable', 'string', 'max:255'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'content' => ['required', 'string'],
            'room_id' => ['nullable', 'exists:fasilitas,id'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['exists:fasilitas,id'],
            'facility_quantities' => ['nullable', 'array'],
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'other_attachments' => ['nullable', 'array'],
            'other_attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ], [
            'letter_category_id.required' => 'Kategori surat wajib dipilih.',
            'title.required' => 'Perihal / judul surat wajib diisi.',
            'recipient_key.required' => 'Tujuan surat wajib dipilih.',
            'activity_name.required' => 'Nama kegiatan wajib diisi.',
            'activity_date_start.required' => 'Tanggal mulai kegiatan wajib diisi.',
            'content.required' => 'Isi / uraian permohonan surat wajib diisi.',
        ]);

        $category = LetterCategory::findOrFail($validated['letter_category_id']);
        $organizationId = $user->peran === 'admin'
            ? (int) $validated['organization_id']
            : (int) $user->idOrmawa;
        $organization = Organization::findOrFail($organizationId);

        $resolvedRecipient = $this->workflow->resolveRecipient($validated['recipient_key'], $category, $organization);
        if (isset($resolvedRecipient['error'])) {
            return back()->withErrors([
                'recipient_key' => $resolvedRecipient['error'],
            ])->withInput();
        }

        $dateStart = $validated['activity_date_start'];
        $dateEnd = ($validated['activity_date_end'] ?? null) ?: $dateStart;
        $timeStart = ($validated['activity_time_start'] ?? null) ?: '08:00';
        $timeEnd = ($validated['activity_time_end'] ?? null) ?: '17:00';
        $startDt = Carbon::parse("{$dateStart} {$timeStart}");
        $endDt = Carbon::parse("{$dateEnd} {$timeEnd}");

        if ($endDt->lessThanOrEqualTo($startDt)) {
            return back()->withErrors([
                'activity_time_end' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ])->withInput();
        }

        $bookingsToCreate = [];

        if (! empty($validated['room_id'])) {
            $room = Facility::findOrFail($validated['room_id']);
            $conflict = $this->workflow->checkFacilityConflict($room, $startDt, $endDt, 1);
            if ($conflict) {
                return back()->withErrors(['room_id' => $conflict])->withInput();
            }
            $bookingsToCreate[] = [
                'facility' => $room,
                'quantity' => 1,
            ];
        }

        if (! empty($validated['facility_ids'])) {
            foreach ($validated['facility_ids'] as $fid) {
                $fac = Facility::findOrFail($fid);
                $qty = max(1, (int) ($request->input("facility_quantities.{$fid}", 1)));
                $conflict = $this->workflow->checkFacilityConflict($fac, $startDt, $endDt, $qty);
                if ($conflict) {
                    return back()->withErrors(['facility_ids' => $conflict])->withInput();
                }
                $bookingsToCreate[] = [
                    'facility' => $fac,
                    'quantity' => $qty,
                ];
            }
        }

        $letter = DB::transaction(function () use ($validated, $user, $organization, $category, $bookingsToCreate, $startDt, $endDt, $request, $resolvedRecipient) {
            $location = $validated['activity_location'] ?? null;
            if (empty($location) && ! empty($bookingsToCreate)) {
                $location = collect($bookingsToCreate)->pluck('facility.nama')->implode(', ');
            }

            $letter = Letter::create([
                'kodeTracking' => $this->workflow->generateTrackingCode($organization),
                'idPengguna' => $user->id,
                'idOrmawa' => $organization->id,
                'idKategoriSurat' => $category->id,
                'judul' => $validated['title'],
                'tujuan' => $resolvedRecipient['tujuan'],
                'jenisTujuanUndangan' => $resolvedRecipient['jenisTujuanUndangan'],
                'idOrmawaTujuan' => $resolvedRecipient['idOrmawaTujuan'],
                'idPenggunaTujuan' => $resolvedRecipient['idPenggunaTujuan'],
                'namaKegiatan' => $validated['activity_name'],
                'tanggalMulai' => $validated['activity_date_start'],
                'tanggalSelesai' => ($validated['activity_date_end'] ?? null) ?: $validated['activity_date_start'],
                'jamMulai' => $validated['activity_time_start'] ?? null,
                'jamSelesai' => $validated['activity_time_end'] ?? null,
                'lokasiKegiatan' => $location,
                'nominalDana' => $validated['budget_amount'] ?? null,
                'isiSurat' => $validated['content'],
                'status' => 'diajukan',
                'tahapSekarang' => 1,
                'diajukanPada' => now(),
            ]);

            foreach ($bookingsToCreate as $item) {
                LetterFacilityBooking::create([
                    'idSurat' => $letter->id,
                    'idFasilitas' => $item['facility']->id,
                    'jumlah' => $item['quantity'],
                    'waktuMulai' => $startDt,
                    'waktuSelesai' => $endDt,
                    'statusPeminjaman' => 'pending',
                    'catatan' => $letter->namaKegiatan,
                ]);
            }

            if ($request->hasFile('proposal_file')) {
                $file = $request->file('proposal_file');
                $path = $file->store('attachments/' . $letter->kodeTracking, 'public');
                LetterAttachment::create([
                    'idSurat' => $letter->id,
                    'namaFile' => $file->getClientOriginalName(),
                    'jalurFile' => $path,
                    'jenisFile' => 'proposal',
                    'ukuranFile' => $file->getSize(),
                    'diunggahOleh' => $user->id,
                ]);
            }

            if ($request->hasFile('other_attachments')) {
                foreach ($request->file('other_attachments') as $file) {
                    $path = $file->store('attachments/' . $letter->kodeTracking, 'public');
                    LetterAttachment::create([
                        'idSurat' => $letter->id,
                        'namaFile' => $file->getClientOriginalName(),
                        'jalurFile' => $path,
                        'jenisFile' => 'lampiranlain',
                        'ukuranFile' => $file->getSize(),
                        'diunggahOleh' => $user->id,
                    ]);
                }
            }

            $this->workflow->log(
                $letter,
                $user,
                'Surat Diajukan',
                "{$organization->kode} mengajukan {$category->nama} dengan kode tracking {$letter->kodeTracking}."
            );

            $this->workflow->initializeApprovalChain($letter, $category, $organization);

            return $letter;
        });

        $msg = match ($letter->jenisTujuanUndangan) {
            'ormawa' => "Surat undangan berhasil langsung terkirim ke {$letter->targetOrganization?->kode}! Nomor Surat: {$letter->nomorSurat}",
            'personal' => "Surat undangan personal berhasil langsung terkirim ke {$letter->tujuan}! Nomor Surat: {$letter->nomorSurat}",
            default => "Pengajuan surat berhasil dikirim! Kode Tracking Anda: {$letter->kodeTracking}",
        };

        return redirect()->route('letters.show', $letter)->with('success', $msg);
    }

    public function show(Letter $letter)
    {
        $user = Auth::user();
        $this->authorizeView($user, $letter);

        $letter->load([
            'category',
            'organization.prodi',
            'targetOrganization',
            'targetUser',
            'user',
            'attachments',
            'bookings.facility',
            'approvals.approver',
            'approvals.prodi',
            'approvals.organization',
            'logs.user',
        ]);

        $user->appNotifications()
            ->where('idSurat', $letter->id)
            ->whereNull('dibacaPada')
            ->update(['dibacaPada' => now()]);

        $canAct = $letter->canBeActedBy($user);

        return view('letters.show', compact('letter', 'canAct'));
    }

    public function edit(Letter $letter)
    {
        $user = Auth::user();
        if ($user->peran === 'ormawa' && $letter->idOrmawa !== $user->idOrmawa) {
            abort(403);
        }

        if (! in_array($letter->status, ['revisi', 'draft'], true) && $user->peran !== 'admin') {
            return redirect()->route('letters.show', $letter)
                ->with('error', 'Surat hanya dapat diubah jika berstatus Revisi.');
        }

        $letter->load(['category', 'attachments', 'bookings.facility']);
        $categories = LetterCategory::where('aktif', true)->orderBy('id')->get();
        $rooms = Facility::where('jenis', 'ruangan')->orderBy('nama')->get();
        $facilities = Facility::where('jenis', 'fasilitas')->orderBy('nama')->get();
        $recipientGroups = $this->workflow->recipientGroups($user);
        $currentRecipientKey = $this->workflow->guessRecipientKey($letter);

        return view('letters.edit', compact(
            'letter',
            'categories',
            'rooms',
            'facilities',
            'recipientGroups',
            'currentRecipientKey'
        ));
    }

    public function update(Request $request, Letter $letter)
    {
        $user = Auth::user();
        if ($user->peran === 'ormawa' && $letter->idOrmawa !== $user->idOrmawa) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'recipient_key' => ['required', 'string', 'max:120'],
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_date_start' => ['required', 'date'],
            'activity_date_end' => ['nullable', 'date', 'after_or_equal:activity_date_start'],
            'activity_time_start' => ['nullable', 'date_format:H:i'],
            'activity_time_end' => ['nullable', 'date_format:H:i'],
            'activity_location' => ['nullable', 'string', 'max:255'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'content' => ['required', 'string'],
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'other_attachments' => ['nullable', 'array'],
            'other_attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ]);

        $letter->load(['category', 'organization']);
        $resolvedRecipient = $this->workflow->resolveRecipient($validated['recipient_key'], $letter->category, $letter->organization);
        if (isset($resolvedRecipient['error'])) {
            return back()->withErrors([
                'recipient_key' => $resolvedRecipient['error'],
            ])->withInput();
        }

        DB::transaction(function () use ($validated, $letter, $request, $user, $resolvedRecipient) {
            $letter->update([
                'judul' => $validated['title'],
                'tujuan' => $resolvedRecipient['tujuan'],
                'jenisTujuanUndangan' => $resolvedRecipient['jenisTujuanUndangan'],
                'idOrmawaTujuan' => $resolvedRecipient['idOrmawaTujuan'],
                'idPenggunaTujuan' => $resolvedRecipient['idPenggunaTujuan'],
                'namaKegiatan' => $validated['activity_name'],
                'tanggalMulai' => $validated['activity_date_start'],
                'tanggalSelesai' => ($validated['activity_date_end'] ?? null) ?: $validated['activity_date_start'],
                'jamMulai' => $validated['activity_time_start'] ?? null,
                'jamSelesai' => $validated['activity_time_end'] ?? null,
                'lokasiKegiatan' => $validated['activity_location'] ?? null,
                'nominalDana' => $validated['budget_amount'] ?? null,
                'isiSurat' => $validated['content'],
            ]);

            if ($request->hasFile('proposal_file')) {
                $file = $request->file('proposal_file');
                $path = $file->store('attachments/' . $letter->kodeTracking, 'public');
                LetterAttachment::create([
                    'idSurat' => $letter->id,
                    'namaFile' => $file->getClientOriginalName(),
                    'jalurFile' => $path,
                    'jenisFile' => 'proposal',
                    'ukuranFile' => $file->getSize(),
                    'diunggahOleh' => $user->id,
                ]);
            }

            if ($request->hasFile('other_attachments')) {
                foreach ($request->file('other_attachments') as $file) {
                    $path = $file->store('attachments/' . $letter->kodeTracking, 'public');
                    LetterAttachment::create([
                        'idSurat' => $letter->id,
                        'namaFile' => $file->getClientOriginalName(),
                        'jalurFile' => $path,
                        'jenisFile' => 'lampiranlain',
                        'ukuranFile' => $file->getSize(),
                        'diunggahOleh' => $user->id,
                    ]);
                }
            }

            if ($letter->status === 'revisi') {
                $this->workflow->resubmitAfterRevision($letter, $user);
            } else {
                $this->workflow->log($letter, $user, 'Surat Diperbarui', 'Data surat diperbarui.');
            }
        });

        return redirect()->route('letters.show', $letter)
            ->with('success', 'Perbaikan surat berhasil disimpan dan diajukan kembali untuk diproses.');
    }

    public function act(Request $request, Letter $letter)
    {
        $user = Auth::user();
        if (! $letter->canBeActedBy($user)) {
            abort(403, 'Anda tidak berwenang memproses surat pada tahap ini.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,revisi,ditolak'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (in_array($validated['decision'], ['revisi', 'ditolak'], true) && empty(trim((string) $validated['notes']))) {
            return back()->withErrors([
                'notes' => 'Catatan/alasan wajib diisi saat meminta revisi atau menolak surat.',
            ]);
        }

        DB::transaction(function () use ($letter, $user, $validated) {
            $this->workflow->handleApprovalAction($letter, $user, $validated['decision'], $validated['notes'] ?? null);
        });

        $msg = match ($validated['decision']) {
            'disetujui' => 'Surat berhasil disetujui dan status telah diperbarui.',
            'revisi' => 'Permintaan revisi telah dikirim kembali ke ORMAWA.',
            'ditolak' => 'Pengajuan surat telah ditolak.',
        };

        return redirect()->route('letters.show', $letter)->with('success', $msg);
    }

    public function downloadAttachment(LetterAttachment $attachment)
    {
        $this->authorizeView(Auth::user(), $attachment->letter);

        if (! Storage::disk('public')->exists($attachment->jalurFile)) {
            abort(404, 'File lampiran tidak ditemukan.');
        }

        return Storage::disk('public')->download($attachment->jalurFile, $attachment->namaFile);
    }

    public function exportPdf(Letter $letter)
    {
        $this->authorizeView(Auth::user(), $letter);

        $letter->load([
            'category',
            'organization.prodi',
            'user',
            'bookings.facility',
            'approvals.approver',
            'approvals.prodi',
            'approvals.organization',
        ]);

        $pdf = Pdf::loadView('letters.pdf', compact('letter'))
            ->setPaper('a4', 'portrait');

        $filename = 'Surat_' . str_replace(['/', ' '], '_', $letter->kodeTracking) . '.pdf';

        return $pdf->stream($filename);
    }

    public function destroy(Letter $letter)
    {
        $user = Auth::user();
        if ($user->peran !== 'admin' && ! ($user->peran === 'ormawa' && $letter->idOrmawa === $user->idOrmawa && in_array($letter->status, ['diajukan', 'revisi', 'draft'], true))) {
            abort(403, 'Surat ini tidak dapat dihapus.');
        }

        foreach ($letter->attachments as $att) {
            Storage::disk('public')->delete($att->jalurFile);
        }

        $letter->delete();

        return redirect()->route('letters.index')->with('success', 'Data pengajuan surat berhasil dihapus.');
    }

    private function authorizeView($user, Letter $letter): void
    {
        if ($letter->idPenggunaTujuan && $letter->idPenggunaTujuan === $user->id) {
            return;
        }

        if ($user->peran === 'ormawa' && $letter->idOrmawa !== $user->idOrmawa && $letter->idOrmawaTujuan !== $user->idOrmawa) {
            abort(403, 'Anda hanya dapat melihat surat milik organisasi Anda atau undangan yang ditujukan kepada Anda.');
        }

        if ($user->peran === 'kaprodi' && $letter->organization?->idProdi !== $user->idProdi) {
            abort(403, 'Anda hanya dapat melihat surat dari HMJ pada Program Studi Anda.');
        }

        if ($user->isPembinaHmj() && $letter->idOrmawa !== $user->idOrmawa) {
            abort(403, 'Anda hanya dapat melihat surat milik HMJ binaan Anda atau undangan yang ditujukan kepada Anda.');
        }
    }
}
