@extends('layouts.app')
@section('title', $pages[$page])
@section('content')
<div class="grid gap-6">
@if ($page === 'admin')
    <div class="grid gap-4 md:grid-cols-3">
        <x-ui.stat-card label="Akun pengguna" :value="$users->count()" />
        <x-ui.stat-card label="Puskesmas terdaftar" :value="count($facilities)" />
        <x-ui.stat-card label="Petugas Puskesmas" :value="$users->where('role', 'petugas')->count()" />
    </div>
    <x-ui.card title="Pengelolaan sistem"><div class="flex flex-wrap gap-3">
    @foreach (array_slice($pages, 1, null, true) as $key => $label)
        <x-ui.button variant="secondary" :href="url('/').'?page='.$key">{{ $label }}</x-ui.button>
    @endforeach
    </div></x-ui.card>
@elseif ($page === 'pengguna')
    <x-ui.card title="Daftar pengguna"><x-ui.table :columns="['Nama', 'Email', 'Peran', 'Puskesmas']">
        @foreach ($users as $account)
            <tr><th scope="row">{{ $account->name }}</th><td>{{ $account->email }}</td><td>{{ ucfirst($account->role) }}</td><td>{{ $facilities[$account->facility] ?? '—' }}</td></tr>
        @endforeach
    </x-ui.table></x-ui.card>
@elseif ($page === 'fasilitas')
    @include('dashboard.admin-facilities')
@elseif ($page === 'notifikasi')
    <x-ui.card title="Notifikasi">
        @forelse(auth()->user()->notifications()->latest()->limit(30)->get() as $notice)
            <p>{{ $notice->data['message'] ?? $notice->data['title'] ?? 'Pemberitahuan' }}</p>
        @empty <p>Belum ada notifikasi untuk akun ini.</p> @endforelse
    </x-ui.card>
@elseif ($page === 'tenggat')
    <x-ui.card title="Kebijakan pelaporan bulanan">
        <p>Batas pelaporan tanggal {{ config('healink.reporting.deadline_day') }} bulan berikutnya.</p>
        <p>Tanggal pengingat yang dikonfigurasi: {{ implode(', ', config('healink.reporting.reminder_days')) }}.</p>
        <x-ui.badge>{{ config('healink.reporting.deadline_policy_status') }}</x-ui.badge>
    </x-ui.card>
@elseif ($page === 'aktivitas')
    <x-ui.card title="Aktivitas unggah terbaru"><x-ui.table :columns="['Waktu unggah', 'Puskesmas', 'Periode']">
        @forelse (DB::table('report_versions as v')->join('reports as r','r.id','=','v.report_id')->orderByDesc('v.id')->limit(20)->get(['v.created_at','r.facility','r.period']) as $event)
            <tr><td>{{ $event->created_at }}</td><td>{{ $facilities[$event->facility] ?? $event->facility }}</td><td>{{ $event->period }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada aktivitas unggah.</td></tr>
        @endforelse
    </x-ui.table></x-ui.card>
@else
    <x-ui.card title="Informasi akun"><p>{{ auth()->user()->name }}</p><p>{{ auth()->user()->email }}</p><form method="post" action="{{ url('/logout') }}" class="mt-4">
            @csrf
            <x-ui.button type="submit" variant="outline">Keluar</x-ui.button>
        </form>
    </x-ui.card>
@endif
</div>
@endsection
