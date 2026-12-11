<x-layout title="Masuk" :guest="true">
<div class="login-grid">
<section class="intro"><p>Dashboard Kesehatan Kulon Progo</p><h1>Pantau layanan di puskesmas Anda</h1><p>Lihat kunjungan, program kesehatan, dan mutu layanan di puskesmas tempat Anda bertugas.</p><img class="art" src="/design/imgIlustrasiKesehatanHealink.png" width="592" height="444" alt=""><small>Connecting Health, Empowering Care.</small></section>
<section class="form-panel"><form method="post" action="/login">@csrf
<h2 id="login-title">Login Puskesmas</h2><p>Masuk dengan akun HEALINK Anda.</p>
<fieldset class="role-switch"><legend class="sr">Pilih jenis akses</legend>
@foreach(['dinkes'=>'Dinkes','petugas'=>'Puskesmas','admin'=>'Admin'] as $value=>$label)
<label><input type="radio" name="role" value="{{ $value }}" @checked(old('role','petugas')===$value)><span>{{ $label }}</span></label>
@endforeach</fieldset>
<div id="facility-field">
<label for="facility">Pilih Puskesmas</label>
<select id="facility" name="facility">
    <option value="">Pilih Puskesmas</option>
    @foreach(config('healink.facilities', []) as $key => $name)
        <option value="{{ $key }}" @selected(old('facility') === $key)>{{ $name }}</option>
    @endforeach
</select>
</div>
@if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
<label for="email">Nama pengguna (email)</label><input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}">
<label for="password">Kata sandi</label><div class="secret"><input id="password" name="password" type="password" required autocomplete="current-password"><button type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" id="reveal"><img src="/design/imgLihatKataSandi.svg" alt=""></button></div>
<x-action id="login-submit">Masuk sebagai Puskesmas</x-action><small>Butuh bantuan masuk? Hubungi admin Puskesmas Anda.</small>
</form></section></div>
<script>
function updateRole() {
    const selected = document.querySelector('input[name="role"]:checked');
    const role = selected.nextElementSibling.textContent;
    const isOfficer = selected.value === 'petugas';
    document.getElementById('facility-field').hidden = !isOfficer;
    const facility = document.getElementById('facility');
    facility.disabled = !isOfficer;
    facility.required = isOfficer;
    document.getElementById('login-title').textContent = 'Login ' + role;
    document.getElementById('login-submit').textContent = 'Masuk sebagai ' + role;
}
document.querySelector('.role-switch').addEventListener('change', updateRole);
updateRole();
document.getElementById('reveal').addEventListener('click', function () {
    const password = document.getElementById('password');
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    this.setAttribute('aria-pressed', String(show));
});
</script></x-layout>
