
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Masuk | HEALINK</title>

    <link rel="stylesheet"
          href="{{ asset('healink/css/design-system.css') }}">

    <style>
        .login-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 64px;
            background: var(--primary-hover);
            color: white;
        }

        .brand-panel::after {
            content: '';
            position: absolute;
            width: 440px;
            height: 440px;
            border-radius: 50%;
            background: rgba(255,255,255,.08);
            bottom: -180px;
            right: -140px;
            pointer-events: none;
        }

        .brand-logo {
            font-size: 48px;
            font-weight: 800;
            letter-spacing: 2px;
            margin: 0;
        }

        .tagline {
            color: var(--accent);
            font-size: 17px;
        }

        .brand-description {
            max-width: 420px;
            margin-top: 40px;
            font-size: 17px;
            line-height: 1.8;
        }

        .login-panel {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
            background: var(--surface);
        }

        .login-content {
            width: 100%;
            max-width: 420px;
        }

        .login-content h1 {
            font-size: 32px;
            margin: 0 0 8px;
        }

        .subtitle {
            color: var(--text-secondary);
            margin-bottom: 32px;
        }

        .role-selector {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    padding: 5px;
    background: #E2EBEF;
    border-radius: 12px;
}

.role-option {
    position: relative;
    cursor: pointer;
}

.role-option input {
    position: absolute;
    opacity: 0;
}

.role-option span {
    display: block;
    padding: 12px 6px;
    text-align: center;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #3B5E68;
    transition: all .2s ease;
}

.role-option input:checked + span {
    background: #0D9499;
    color: #FFFFFF;
    box-shadow: 0 2px 6px rgba(0,0,0,.08);
}

.role-option input:focus-visible + span {
    outline: 2px solid #1E3A43;
    outline-offset: 2px;
}

.facility-select {
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #9FB7C2;
    border-radius: 8px;
    background: #FFFFFF;
    color: #1E3A43;
    font-size: 14px;
}

#facilityGroup[hidden] {
    display: none;
}
        .form-group {
            margin-bottom: 20px;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 76px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: var(--primary-hover);
            font-size: 12px;
        }

        .login-button {
            width: 100%;
            margin-top: 8px;
        }

        .login-footer {
            text-align: center;
            margin-top: 48px;
            color: var(--text-secondary);
            font-size: 12px;
        }

        .hl-error {
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .login-layout {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 32px;
            }

            .brand-logo {
                font-size: 32px;
            }

            .brand-description {
                display: none;
            }

            .login-panel {
                padding: 32px 24px;
            }
        }
    </style>
</head>

<body>

<main class="login-layout">

    <section class="brand-panel">

        <svg width="64" height="64"
             viewBox="0 0 64 64"
             fill="none" aria-hidden="true">
            <rect width="64" height="64"
                  rx="16" fill="#FFFFFF"
                  fill-opacity=".15"/>
            <path d="M10 32H22L28 18L36 46L42 32H54"
                  stroke="white"
                  stroke-width="4"
                  stroke-linecap="round"
                  stroke-linejoin="round"/>
        </svg>

        <h2 class="brand-logo">HEALINK</h2>

        <p class="tagline">
            Connecting Health, Empowering Care.
        </p>

        <p class="brand-description">
            Sistem informasi pelaporan dan analitik
            kunjungan puskesmas untuk mendukung
            pengambilan keputusan berbasis data.
        </p>

    </section>

    <section class="login-panel">

        <div class="login-content">

            <h1>Selamat datang!</h1>

            <p class="subtitle">
                Masuk ke akun HEALINK Anda.
            </p>

            @if ($errors->any())
                <div class="hl-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ url('/login') }}">

                @csrf
                <div class="form-group">

    <label class="hl-label">
        Pilih peran
    </label>

    <div class="role-selector">

        @foreach([
            'dinkes' => 'Dinkes',
            'petugas' => 'Puskesmas',
            'admin' => 'Admin'
        ] as $key => $label)

            <label class="role-option">

                <input
                    type="radio"
                    name="role"
                    value="{{ $key }}"
                    @checked(old('role', 'petugas') === $key)
                    required
                >

                <span>{{ $label }}</span>

            </label>

        @endforeach

    </div>

</div>

<div class="form-group" id="facilityGroup">

    <label for="facility" class="hl-label">
        Pilih puskesmas
    </label>

    <select
        id="facility"
        name="facility"
        class="facility-select"
    >

        <option value="">
            -- Pilih Puskesmas --
        </option>

        @foreach(config('healink.facilities', []) as $key => $name)

            <option
                value="{{ $key }}"
                @selected(old('facility') === $key)
            >
                {{ $name }}
            </option>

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

            <footer class="login-footer">
                &copy; {{ date('Y') }} HEALINK.
                Connecting Health, Empowering Care.
            </footer>

        </div>

    </section>

</main>

<script>
    const roleInputs = document.querySelectorAll(
    'input[name="role"]'
);

const facilityGroup = document.getElementById(
    'facilityGroup'
);

const facilitySelect = document.getElementById(
    'facility'
);

function updateFacilityVisibility() {

    const selectedRole = document.querySelector(
        'input[name="role"]:checked'
    )?.value;

    const isPetugas = selectedRole === 'petugas';

    facilityGroup.hidden = !isPetugas;
    facilitySelect.required = isPetugas;
    facilitySelect.disabled = !isPetugas;

}

roleInputs.forEach(input => {
    input.addEventListener(
        'change',
        updateFacilityVisibility
    );
});

updateFacilityVisibility();
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');

    toggle.addEventListener('click', () => {
        const hidden = password.type === 'password';

        password.type = hidden ? 'text' : 'password';
        toggle.textContent = hidden ? 'Sembunyikan' : 'Lihat';
        toggle.setAttribute('aria-pressed', String(hidden));
    });
</script>

</body>
</html>
