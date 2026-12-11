<x-ui.filter-bar class="dashboard-filter border border-line shadow-healink-card" :page="$page">
    <x-ui.select name="facility" label="Puskesmas" id="filter-facility"
        :placeholder="auth()->user()->role === 'petugas' ? null : 'Semua Puskesmas'"
        :options="collect($facilities)->mapWithKeys(fn ($f) => [$f => config('healink.facilities')[$f] ?? $f])"
        :value="request('facility')" />
    <x-ui.period-picker :years="$years" />
    @if ($page === 'wilayah')
        <label class="text-small">Kecamatan
            <select disabled class="healink-field" title="Data wilayah tersedia per kalurahan."><option>Semua kecamatan</option></select>
        </label>
    @endif
</x-ui.filter-bar>
