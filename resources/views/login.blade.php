
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Masuk | HEALINK</title>

    <link rel="stylesheet"
          href="{{ asset('healink/css/design-system.css') }}">
</head>
<body class="guest">
    <a class="skip-link" href="#form-masuk">Langsung ke formulir masuk</a>
    <header class="login-header"><x-brand /></header>
    <main class="login-layout">
        <section class="brand-panel">
            <p>Dashboard Kesehatan Kulon Progo</p>
            <h2>Pantau layanan di puskesmas Anda</h2>
            <p>Lihat kunjungan, program kesehatan, dan mutu layanan puskesmas.</p>
            <img src="{{ asset('healink/images/imgIlustrasiKesehatanHealink.png') }}" width="592" height="444" alt="">
        </section>
        <section class="login-panel" id="form-masuk" tabindex="-1">
            <h1>Masuk ke HEALINK</h1>
            <p>Pilih peran sesuai akun Anda.</p>
            <x-validation-errors />
            <form method="POST" action="{{ url('/login') }}">

                @csrf
                <fieldset class="form-group">
                    <legend class="hl-label">Pilih peran</legend>
                    <div class="role-selector">
                        @foreach (['dinkes' => 'Dinkes', 'petugas' => 'Puskesmas', 'admin' => 'Admin'] as $key => $label)
                            <label class="role-option">
                                <input type="radio" name="role" value="{{ $key }}" @checked(old('role', 'petugas') === $key) required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="form-group" id="facilityGroup">
                    <label for="facility" class="hl-label">Pilih puskesmas</label>
                    <select id="facility" name="facility" class="hl-input">
                        <option value="">Pilih Puskesmas</option>
                        @foreach (config('healink.facilities', []) as $key => $name)
                            <option value="{{ $key }}" @selected(old('facility') === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="email" class="hl-label">
                        Email
                    </label>

                    <input
                        id="email"
                        class="hl-input"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Masukkan email"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password" class="hl-label">
                        Kata sandi
                    </label>

                    <div class="password-wrapper">

                        <input
                            id="password"
                            class="hl-input"
                            type="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                            aria-controls="password"
                            aria-pressed="false"
                        >
                            Lihat
                        </button>

                    </div>

                </div>

                <button
                    type="submit"
                    class="hl-button login-button"
                >
                    Masuk
                </button>

            </form>
        </section>
    </main>
    <footer class="login-footer">HEALINK · Kabupaten Kulon Progo</footer>
<script type="module">
    const facility = document.getElementById('facility');
    const facilityGroup = document.getElementById('facilityGroup');
    const roles = document.querySelectorAll('input[name="role"]');

    function syncFacility() {
        const required = document.querySelector('input[name="role"]:checked')?.value === 'petugas';
        facilityGroup.hidden = !required;
        facility.disabled = !required;
        facility.required = required;
    }

    roles.forEach(role => role.addEventListener('change', syncFacility));
    syncFacility();

    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    toggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.textContent = reveal ? 'Sembunyikan' : 'Lihat';
        toggle.setAttribute('aria-pressed', String(reveal));
    });
</script>

</body>
</html>
