<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = LetterCategory::withCount('letters')->orderBy('id')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:15', 'unique:kategorisurat,kode'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        LetterCategory::create([
            'kode' => strtoupper($validated['code']),
            'nama' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . strtolower($validated['code']),
            'deskripsi' => $validated['description'] ?? null,
            'butuhRuangan' => $request->boolean('requires_room'),
            'butuhFasilitas' => $request->boolean('requires_facility'),
            'butuhDana' => $request->boolean('requires_budget'),
            'butuhProposal' => $request->boolean('requires_proposal'),
            'butuhKaprodi' => $request->boolean('requires_kaprodi'),
            'butuhPembina' => $request->boolean('requires_pembina'),
            'butuhDirektur' => $request->boolean('requires_direktur'),
            'aktif' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori surat berhasil ditambahkan.');
    }

    public function update(Request $request, LetterCategory $category)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:15', 'unique:kategorisurat,kode,' . $category->id],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $category->update([
            'kode' => strtoupper($validated['code']),
            'nama' => $validated['name'],
            'deskripsi' => $validated['description'] ?? null,
            'butuhRuangan' => $request->boolean('requires_room'),
            'butuhFasilitas' => $request->boolean('requires_facility'),
            'butuhDana' => $request->boolean('requires_budget'),
            'butuhProposal' => $request->boolean('requires_proposal'),
            'butuhKaprodi' => $request->boolean('requires_kaprodi'),
            'butuhPembina' => $request->boolean('requires_pembina'),
            'butuhDirektur' => $request->boolean('requires_direktur'),
            'aktif' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori surat & alur persetujuan berhasil diperbarui.');
    }

    public function destroy(LetterCategory $category)
    {
        if ($category->letters()->exists()) {
            $category->update(['aktif' => false]);
            return redirect()->route('admin.categories.index')
                ->with('success', 'Kategori sudah digunakan pada surat sehingga dinonaktifkan.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Kategori surat berhasil dihapus.');
    }
}
