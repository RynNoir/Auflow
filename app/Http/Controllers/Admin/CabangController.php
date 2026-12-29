<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CabangController extends Controller
{
    private function authorizeSuperAdmin(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user && $user->isSuperAdmin(), 403);
    }

    public function index(): View
    {
        $this->authorizeSuperAdmin();

        $cabangs = Cabang::query()
            ->orderBy('nama')
            ->paginate(10);

        return view('pages.admin.cabang.index', [
            'cabangs' => $cabangs,
        ]);
    }

    public function create(): View
    {
        $this->authorizeSuperAdmin();

        return view('pages.admin.cabang.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'jam_buka' => ['nullable', 'required_with:jam_tutup', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'required_with:jam_buka', 'date_format:H:i', 'after:jam_buka'],
        ], [
            'jam_buka.required_with' => __('Jam buka wajib diisi jika jam tutup diisi.'),
            'jam_tutup.required_with' => __('Jam tutup wajib diisi jika jam buka diisi.'),
            'jam_buka.date_format' => __('Format jam buka harus JJ:MM.'),
            'jam_tutup.date_format' => __('Format jam tutup harus JJ:MM.'),
            'jam_tutup.after' => __('Jam tutup harus setelah jam buka.'),
        ]);

        $jamOperasional = filled($validated['jam_buka'] ?? null) && filled($validated['jam_tutup'] ?? null)
            ? "{$validated['jam_buka']} - {$validated['jam_tutup']}"
            : null;

        Cabang::create([
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'jam_operasional' => $jamOperasional,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.cabang.index')
            ->with('status', __('Data cabang berhasil ditambahkan.'));
    }

    public function edit(Cabang $cabang): View
    {
        $this->authorizeSuperAdmin();

        return view('pages.admin.cabang.edit', [
            'cabang' => $cabang,
        ]);
    }

    public function update(Request $request, Cabang $cabang): RedirectResponse
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'jam_buka' => ['nullable', 'required_with:jam_tutup', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'required_with:jam_buka', 'date_format:H:i', 'after:jam_buka'],
        ], [
            'jam_buka.required_with' => __('Jam buka wajib diisi jika jam tutup diisi.'),
            'jam_tutup.required_with' => __('Jam tutup wajib diisi jika jam buka diisi.'),
            'jam_buka.date_format' => __('Format jam buka harus JJ:MM.'),
            'jam_tutup.date_format' => __('Format jam tutup harus JJ:MM.'),
            'jam_tutup.after' => __('Jam tutup harus setelah jam buka.'),
        ]);

        $jamOperasional = filled($validated['jam_buka'] ?? null) && filled($validated['jam_tutup'] ?? null)
            ? "{$validated['jam_buka']} - {$validated['jam_tutup']}"
            : null;

        $cabang->update([
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'jam_operasional' => $jamOperasional,
        ]);

        return redirect()
            ->route('admin.cabang.index')
            ->with('status', __('Data cabang berhasil diperbarui.'));
    }
}
