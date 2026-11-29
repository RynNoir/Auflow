<?php

use App\Models\Pengeluaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pengeluaran Depot')]
class extends Component {
    use WithPagination;

    /**
     * Bulan yang ditampilkan, format `Y-m`.
     */
    #[Url]
    public string $bulan = '';

    public bool $modalForm = false;

    /**
     * ID pengeluaran yang sedang diubah; null berarti menambah catatan baru.
     */
    public ?int $pengeluaranId = null;

    public string $kategori = '';

    public string $jumlah = '';

    public string $tanggal = '';

    public string $keterangan = '';

    public function mount(): void
    {
        $this->adminCabang();
        $this->normalkanBulan();
    }

    public function hydrate(): void
    {
        $this->adminCabang();
    }

    public function updatedBulan(): void
    {
        $this->normalkanBulan();
        $this->resetPage();
    }

    public function bulanSebelumnya(): void
    {
        $this->bulan = $this->bulanTerpilih()->subMonthNoOverflow()->format('Y-m');
        $this->resetPage();
    }

    public function bulanBerikutnya(): void
    {
        if (! $this->bisaKeBulanBerikutnya) {
            return;
        }

        $this->bulan = $this->bulanTerpilih()->addMonthNoOverflow()->format('Y-m');
        $this->resetPage();
    }

    #[Computed]
    public function bisaKeBulanBerikutnya(): bool
    {
        return $this->bulanTerpilih()->lessThan(CarbonImmutable::today()->startOfMonth());
    }

    #[Computed]
    public function labelBulan(): string
    {
        return $this->bulanTerpilih()->translatedFormat('F Y');
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function daftarKategori(): array
    {
        return Pengeluaran::daftarKategori();
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        return (bool) $this->adminCabang()->cabang?->is_active;
    }

    /**
     * @return LengthAwarePaginator<int, Pengeluaran>
     */
    #[Computed]
    public function pengeluaranList(): LengthAwarePaginator
    {
        return $this->queryCabang()
            ->dalamBulan($this->bulanTerpilih())
            ->with('penginput:id,name')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);
    }

    #[Computed]
    public function totalBulan(): int
    {
        return (int) $this->queryCabang()->dalamBulan($this->bulanTerpilih())->sum('jumlah');
    }

    public function tambah(): void
    {
        abort_unless($this->cabangAktif, 403);

        $this->resetForm();
        $this->tanggal = CarbonImmutable::today()->toDateString();
        $this->modalForm = true;
    }

    public function ubah(int $pengeluaranId): void
    {
        $pengeluaran = $this->pengeluaranCabang($pengeluaranId);

        $this->resetValidation();
        $this->pengeluaranId = $pengeluaran->id;
        $this->kategori = $pengeluaran->kategori;
        $this->jumlah = (string) $pengeluaran->jumlah;
        $this->tanggal = $pengeluaran->tanggal->toDateString();
        $this->keterangan = (string) $pengeluaran->keterangan;
        $this->modalForm = true;
    }

    public function simpan(): void
    {
        $admin = $this->adminCabang();
        abort_unless($this->cabangAktif, 403);

        $this->keterangan = trim($this->keterangan);
        $validated = $this->validate();

        $pengeluaran = $this->pengeluaranId !== null
            ? $this->pengeluaranCabang($this->pengeluaranId)
            : new Pengeluaran;

        if (! $pengeluaran->exists) {
            $pengeluaran->cabang_id = (int) $admin->cabang_id;
            $pengeluaran->user_id = $admin->id;
        }

        $pengeluaran->kategori = $validated['kategori'];
        $pengeluaran->jumlah = (int) $validated['jumlah'];
        $pengeluaran->tanggal = CarbonImmutable::parse($validated['tanggal']);
        $pengeluaran->keterangan = $validated['keterangan'] !== '' ? $validated['keterangan'] : null;
        $diubah = $pengeluaran->exists;
        $pengeluaran->save();

        // Tampilkan bulan catatan yang baru disimpan agar langsung terlihat.
        $this->bulan = $pengeluaran->tanggal->format('Y-m');
        $this->resetPage();
        $this->resetForm();
        $this->modalForm = false;

        Flux::toast(variant: 'success', text: $diubah ? __('Pengeluaran berhasil diperbarui.') : __('Pengeluaran berhasil dicatat.'));
    }

    public function hapus(int $pengeluaranId): void
    {
        $this->pengeluaranCabang($pengeluaranId)->delete();

        Flux::toast(variant: 'success', text: __('Pengeluaran berhasil dihapus.'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'kategori' => ['required', 'string', Rule::in(array_keys(Pengeluaran::daftarKategori()))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.(int) config('auflow.pengeluaran.jumlah_maksimal')],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:500', Rule::requiredIf($this->kategori === Pengeluaran::KATEGORI_LAIN_LAIN)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'kategori.required' => __('Pilih kategori pengeluaran.'),
            'kategori.in' => __('Kategori pengeluaran tidak dikenal.'),
            'jumlah.required' => __('Jumlah pengeluaran wajib diisi.'),
            'jumlah.integer' => __('Jumlah harus berupa angka bulat Rupiah.'),
            'jumlah.min' => __('Jumlah minimal Rp1.'),
            'jumlah.max' => __('Jumlah maksimal Rp100.000.000 per catatan.'),
            'tanggal.required' => __('Tanggal wajib diisi.'),
            'tanggal.date_format' => __('Format tanggal tidak sah.'),
            'tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'keterangan.required' => __('Keterangan wajib diisi untuk kategori Lain-lain.'),
            'keterangan.max' => __('Keterangan maksimal 500 karakter.'),
        ];
    }

    /**
     * Hanya Admin Cabang yang terikat cabang (PRD §6); diperiksa ulang di setiap request Livewire.
     */
    private function adminCabang(): User
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($user instanceof User && $user->isAdminCabang() && $user->cabang_id !== null, 403);

        return $user;
    }

    /**
     * @return Builder<Pengeluaran>
     */
    private function queryCabang(): Builder
    {
        return Pengeluaran::query()->where('cabang_id', $this->adminCabang()->cabang_id);
    }

    /**
     * ID dari browser selalu dicari di dalam cabang pengguna.
     */
    private function pengeluaranCabang(int $pengeluaranId): Pengeluaran
    {
        abort_unless($this->cabangAktif, 403);

        return $this->queryCabang()->findOrFail($pengeluaranId);
    }

    private function bulanTerpilih(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->bulan) ?: CarbonImmutable::today()->startOfMonth();
    }

    private function normalkanBulan(): void
    {
        $valid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulan) === 1
            && CarbonImmutable::createFromFormat('!Y-m', $this->bulan) <= CarbonImmutable::today()->startOfMonth();

        if (! $valid) {
            $this->bulan = CarbonImmutable::today()->format('Y-m');
        }
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('pengeluaranId', 'kategori', 'jumlah', 'tanggal', 'keterangan');
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card md:flex-row md:items-end md:justify-between">
        <div class="flex flex-col gap-1">
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Keuangan cabang') }}</span>
            <flux:heading size="xl" level="1" class="text-deep!">{{ __('Pengeluaran Depot') }}</flux:heading>
            <flux:text class="text-muted!">
                {{ __('Catat pengeluaran operasional :cabang. Totalnya dipakai di laporan pendapatan dan pengeluaran.', ['cabang' => auth()->user()?->cabang?->nama ?? '-']) }}
            </flux:text>
        </div>

        @if ($this->cabangAktif)
            <div>
                <flux:button variant="primary" icon="plus" wire:click="tambah" data-test="tambah-pengeluaran">
                    {{ __('Catat Pengeluaran') }}
                </flux:button>
            </div>
        @endif
    </div>

    @if (! $this->cabangAktif)
        <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-5 text-danger" role="alert" data-test="alert-cabang-nonaktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0" />
            <div class="text-sm">
                <span class="block font-bold">{{ __('Cabang tidak aktif') }}</span>
                <span>{{ __('Pengeluaran tidak bisa dikelola sampai cabang diaktifkan kembali oleh Super Admin.') }}</span>
            </div>
        </div>
    @else
        {{-- Pilihan bulan dan total --}}
        <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <flux:button variant="ghost" icon="chevron-left" wire:click="bulanSebelumnya" :aria-label="__('Bulan sebelumnya')" data-test="bulan-sebelumnya" />
                <span class="min-w-36 text-center font-semibold text-ink" data-test="label-bulan">{{ $this->labelBulan }}</span>
                <flux:button variant="ghost" icon="chevron-right" wire:click="bulanBerikutnya" :disabled="! $this->bisaKeBulanBerikutnya" :aria-label="__('Bulan berikutnya')" data-test="bulan-berikutnya" />
            </div>
            <div class="flex flex-col sm:items-end">
                <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total pengeluaran bulan ini') }}</span>
                <span class="text-2xl font-bold text-danger" data-test="total-bulan">Rp{{ number_format($this->totalBulan, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Daftar pengeluaran: tabel di desktop, kartu di ponsel --}}
        <div class="flex flex-col gap-4 rounded-2xl bg-white p-4 shadow-card md:p-6" wire:loading.class="opacity-60">
            @if ($this->pengeluaranList->isEmpty())
                <div class="flex flex-col items-center justify-center py-12 text-center" data-test="pengeluaran-kosong">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-surface-low text-muted">
                        <flux:icon.wallet />
                    </span>
                    <flux:heading class="mt-4">{{ __('Belum ada pengeluaran pada bulan ini') }}</flux:heading>
                    <flux:text class="mt-1 text-muted!">{{ __('Catat pengeluaran depot agar laporan selisih pendapatan akurat.') }}</flux:text>
                </div>
            @else
                <table class="block w-full text-sm lg:table" data-test="tabel-pengeluaran">
                    <thead class="hidden lg:table-header-group">
                        <tr class="bg-surface-low text-left text-xs font-semibold uppercase tracking-wider text-muted">
                            <th scope="col" class="rounded-l-lg px-4 py-3">{{ __('Tanggal') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Kategori') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Keterangan') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Jumlah') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Dicatat oleh') }}</th>
                            <th scope="col" class="rounded-r-lg px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="block divide-y divide-line lg:table-row-group">
                        @foreach ($this->pengeluaranList as $item)
                            <tr class="block py-4 align-top lg:table-row lg:py-0" wire:key="pengeluaran-{{ $item->id }}" data-test="pengeluaran-{{ $item->id }}">
                                <td class="block pb-1 lg:table-cell lg:px-4 lg:py-3.5 lg:align-top">
                                    <span class="font-medium text-ink">{{ $item->tanggal->translatedFormat('d M Y') }}</span>
                                </td>
                                <td class="block pb-1 lg:table-cell lg:px-4 lg:py-3.5 lg:align-top">
                                    <span class="inline-flex rounded-full bg-surface-low px-2.5 py-0.5 text-xs font-semibold text-ink">{{ $item->labelKategori() }}</span>
                                </td>
                                <td class="block pb-1 break-words text-ink lg:table-cell lg:max-w-72 lg:px-4 lg:py-3.5 lg:align-top">
                                    {{ $item->keterangan ?? '-' }}
                                </td>
                                <td class="block pb-1 font-bold text-danger lg:table-cell lg:px-4 lg:py-3.5 lg:text-right lg:align-top">
                                    Rp{{ number_format($item->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="block pb-3 text-xs text-muted lg:table-cell lg:px-4 lg:py-3.5 lg:align-top">
                                    {{ $item->penginput?->name ?? '-' }}
                                </td>
                                <td class="block lg:table-cell lg:px-4 lg:py-3.5 lg:align-top">
                                    <div class="flex gap-2 lg:justify-end">
                                        <flux:button wire:click="ubah({{ $item->id }})" wire:loading.attr="disabled" data-test="ubah-{{ $item->id }}">
                                            {{ __('Ubah') }}
                                        </flux:button>
                                        <flux:button
                                            variant="ghost"
                                            class="text-danger!"
                                            wire:click="hapus({{ $item->id }})"
                                            wire:confirm="{{ __('Hapus pengeluaran ini? Data yang dihapus tidak bisa dikembalikan.') }}"
                                            wire:loading.attr="disabled"
                                            data-test="hapus-{{ $item->id }}"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($this->pengeluaranList->hasPages())
                    <div class="border-t border-line pt-4">
                        {{ $this->pengeluaranList->links() }}
                    </div>
                @endif
            @endif
        </div>

        {{-- Modal tambah/ubah --}}
        <flux:modal wire:model.self="modalForm" class="w-full md:w-[28rem]">
            <form wire:submit="simpan" class="flex flex-col gap-5">
                <flux:heading size="lg">{{ $pengeluaranId === null ? __('Catat Pengeluaran') : __('Ubah Pengeluaran') }}</flux:heading>

                <flux:field>
                    <flux:label>{{ __('Kategori') }}</flux:label>
                    <flux:select wire:model.live="kategori" :placeholder="__('Pilih kategori')" data-test="input-kategori">
                        @foreach ($this->daftarKategori as $kunci => $label)
                            <flux:select.option wire:key="kategori-{{ $kunci }}" :value="$kunci">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="kategori" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Jumlah (Rp)') }}</flux:label>
                    <flux:input type="number" min="1" step="1" inputmode="numeric" wire:model="jumlah" data-test="input-jumlah" />
                    <flux:error name="jumlah" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Tanggal') }}</flux:label>
                    <flux:input type="date" :max="now()->toDateString()" wire:model="tanggal" data-test="input-tanggal" />
                    <flux:error name="tanggal" />
                </flux:field>

                <flux:field>
                    <flux:label>
                        {{ __('Keterangan') }}
                        @if ($kategori !== \App\Models\Pengeluaran::KATEGORI_LAIN_LAIN)
                            <span class="text-[11px] font-normal text-muted">({{ __('Opsional') }})</span>
                        @endif
                    </flux:label>
                    <flux:textarea wire:model="keterangan" rows="3" maxlength="500" data-test="input-keterangan" />
                    <flux:error name="keterangan" />
                </flux:field>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Batal') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="simpan" data-test="simpan-pengeluaran">{{ __('Simpan') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
