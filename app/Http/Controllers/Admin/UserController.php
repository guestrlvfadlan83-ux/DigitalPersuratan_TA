<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['organization', 'prodi'])->orderBy('peran')->orderBy('nama');

        if ($request->filled('role')) {
            $query->where('peran', $request->role);
        }

        $users = $query->paginate(15)->withQueryString();
        $organizations = Organization::with('prodi')->orderBy('jenis')->orderBy('nama')->get();
        $prodis = Prodi::orderBy('nama')->get();

        return view('admin.users.index', compact('users', 'organizations', 'prodis'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:pengguna,email'],
            'nim_nidn' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:ormawa,admin,pembina,kaprodi,direktur'],
            'organization_id' => ['nullable', 'exists:ormawa,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'nama' => $validated['name'],
            'email' => $validated['email'],
            'nimNidn' => $validated['nim_nidn'] ?? null,
            'telepon' => $validated['phone'] ?? null,
            'peran' => $validated['role'],
            'idOrmawa' => in_array($validated['role'], ['ormawa', 'pembina'], true) ? ($validated['organization_id'] ?? null) : null,
            'idProdi' => in_array($validated['role'], ['kaprodi', 'ormawa', 'pembina'], true) ? ($validated['prodi_id'] ?? null) : null,
            'aktif' => true,
            'kataSandi' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:pengguna,email,' . $user->id],
            'nim_nidn' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:ormawa,admin,pembina,kaprodi,direktur'],
            'organization_id' => ['nullable', 'exists:ormawa,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'nama' => $validated['name'],
            'email' => $validated['email'],
            'nimNidn' => $validated['nim_nidn'] ?? null,
            'telepon' => $validated['phone'] ?? null,
            'peran' => $validated['role'],
            'idOrmawa' => in_array($validated['role'], ['ormawa', 'pembina'], true) ? ($validated['organization_id'] ?? null) : null,
            'idProdi' => in_array($validated['role'], ['kaprodi', 'ormawa', 'pembina'], true) ? ($validated['prodi_id'] ?? null) : null,
            'aktif' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['kataSandi'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function storeOrganization(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:ormawa,kode'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:BEM,HMJ,UKM'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'description' => ['nullable', 'string'],
        ]);

        Organization::create([
            'kode' => strtoupper($validated['code']),
            'nama' => $validated['name'],
            'jenis' => $validated['type'],
            'idProdi' => $validated['type'] === 'HMJ' ? ($validated['prodi_id'] ?? null) : null,
            'deskripsi' => $validated['description'] ?? null,
            'aktif' => true,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Organisasi Mahasiswa (ORMAWA) baru berhasil ditambahkan.');
    }
}
