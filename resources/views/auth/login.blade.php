<x-guest-layout judul="Masuk ke panel staf">
    <x-auth-session-status class="mt-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="masuk__form">
        @csrf

        <div class="field">
            <x-input-label for="email" value="Alamat surel" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus
                          autocomplete="username" aria-describedby="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="field">
            <x-input-label for="password" value="Kata sandi" />
            <div class="sandi">
                <x-text-input id="password" type="password" name="password" required
                              autocomplete="current-password" aria-describedby="password-error" />
                <button type="button" class="sandi__lihat" data-aksi="toggle-password"
                        aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                        <path class="sandi__coret" d="M3 3l18 18"/>
                    </svg>
                </button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div class="baris">
            <label for="remember_me" class="ingat">
                <input id="remember_me" type="checkbox" name="remember" class="ingat__kotak">
                Ingat saya
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="tautan">Lupa kata sandi?</a>
            @endif
        </div>

        <x-primary-button>Masuk</x-primary-button>
    </form>

    <style>
        .sandi { position: relative; }
        .sandi .input { padding-right: 52px; }

        .sandi__lihat {
            position: absolute;
            inset: 0 0 0 auto;
            display: grid;
            place-items: center;
            width: 44px;
            min-height: 44px;
            padding: 0;
            border: 0;
            background: none;
            color: var(--muted);
        }

        .sandi__lihat:hover { color: var(--blue); }
        .sandi__lihat svg { width: 20px; height: 20px; }
        .sandi__coret { display: none; }
        .sandi__lihat[aria-pressed='true'] .sandi__coret { display: block; }

        .baris { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0 16px; }
        .ingat { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; font-size: 14px; }
        .ingat__kotak { width: 20px; height: 20px; border: 1px solid var(--line-input); border-radius: 4px; color: var(--blue); }
    </style>

    @push('scripts')
    <script>
        (function () {
            const tombol = document.querySelector('[data-aksi="toggle-password"]');
            const input  = document.getElementById('password');

            tombol.addEventListener('click', function () {
                const tampil = input.type === 'password';

                input.type = tampil ? 'text' : 'password';
                tombol.setAttribute('aria-pressed', String(tampil));
            });
        })();
    </script>
    @endpush
</x-guest-layout>
