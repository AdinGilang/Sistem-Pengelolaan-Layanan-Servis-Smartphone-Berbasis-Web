<x-guest-layout judul="Lupa kata sandi">
    <p class="panel__desc">Tulis alamat surel akun Anda. Kami kirimkan tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="masuk__form">
        @csrf

        <div class="field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus
                          autocomplete="username" aria-describedby="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <x-primary-button>{{ __('Email Password Reset Link') }}</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="tautan mt-2">Kembali ke halaman masuk</a>
</x-guest-layout>
