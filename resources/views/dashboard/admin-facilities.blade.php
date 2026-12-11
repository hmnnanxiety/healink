@if ($detail)
<x-ui.card :title="$detail['name']">
    <a class="underline" href="?page=fasilitas">Kembali ke daftar puskesmas</a>
    <p class="my-3">Petugas terdaftar: {{ $users->where('facility', $detail['slug'])->count() }}</p>
    <form method="post" action="{{ url('admin/fasilitas/'.$detail['slug']) }}" class="grid gap-3">
        @csrf
        <label>Kecamatan <select class="healink-field" name="district" required>
            <option value="">Pilih kecamatan</option>
            @foreach ($districts as $district)<option @selected($detail['district'] === $district)>{{ $district }}</option>@endforeach
        </select></label>
        <label>Status <select class="healink-field" name="active">
            <option value="1" @selected($detail['active'])>Aktif</option>
            <option value="0" @selected(!$detail['active'])>Nonaktif</option>
        </select></label>
        <div><x-ui.button type="submit">Simpan perubahan</x-ui.button></div>
    </form>
</x-ui.card>
@else
<p>Kelola daftar rujukan puskesmas Kabupaten Kulon Progo.</p>
<x-ui.card :title="count($facilities).' Puskesmas Kabupaten Kulon Progo'">
    <div class="my-4 flex flex-wrap items-start gap-3">
        <details @if(request()->filled('q') || request()->filled('district')) open @endif>
            <summary class="healink-field cursor-pointer">Cari dan Filter</summary>
            <form class="mt-3 grid gap-3" method="get">
                <input type="hidden" name="page" value="fasilitas">
                <x-ui.input name="q" label="Nama puskesmas" :value="request('q')" />
                <label>Kecamatan <select class="healink-field" name="district">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $district)<option @selected(request('district') === $district)>{{ $district }}</option>@endforeach
                </select></label>
                <x-ui.button type="submit">Terapkan filter</x-ui.button>
            </form>
        </details>
        <x-ui.button variant="outline" href="?page=fasilitas">Atur Ulang</x-ui.button>
        <details @if($errors->any()) open @endif>
            <summary class="healink-field cursor-pointer bg-brand-accent">Tambah Puskesmas</summary>
            <form class="mt-3 grid gap-3" method="post" action="{{ url('admin/fasilitas') }}">
                @csrf
                <x-ui.input name="name" label="Nama puskesmas" required maxlength="130" />
                <label>Kecamatan <select class="healink-field" name="district" required>
                    <option value="">Pilih kecamatan</option>
                    @foreach ($districts as $district)<option @selected(old('district') === $district)>{{ $district }}</option>@endforeach
                </select></label>
                <x-ui.button type="submit">Simpan puskesmas</x-ui.button>
            </form>
        </details>
    </div>
    <p class="mb-4 rounded-lg bg-info-surface p-3" role="status">{{ session('facility_status') ?? $directory->count().' puskesmas ditampilkan dari '.count($facilities).' terdaftar.' }}</p>
    <x-ui.table :columns="['No.', 'Puskesmas', 'Kecamatan', 'Status', 'Aksi']">
        @forelse ($directory as $row)
        <tr><td>{{ $loop->iteration }}</td><th scope="row">{{ $row['name'] }}</th><td>{{ $row['district'] ?? 'Belum diisi' }}</td>
        <td><x-ui.badge :variant="$row['active'] ? 'success' : 'neutral'">{{ $row['active'] ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
        <td><x-ui.button size="sm" variant="outline" :href="request()->fullUrlWithQuery(['detail'=>$row['slug']])">Lihat Detail</x-ui.button></td></tr>
        @empty <tr><td colspan="5">Tidak ada puskesmas yang sesuai dengan filter.</td></tr> @endforelse
    </x-ui.table>
</x-ui.card>
@endif
