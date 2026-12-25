<x-guest-layout judul="Daftar akun staf">
    <form method="POST" action="{{ route('register') }}" class="masuk__form">
        @csrf

        <div class="field">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus
                          autocomplete="name" aria-describedby="name-error" />
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>

        <div class="field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required
                          autocomplete="username" aria-describedby="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="field">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required
                          autocomplete="new-password" aria-describedby="password-error" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div class="field">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required
                          autocomplete="new-password" aria-describedby="password_confirmation-error" />
            <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button>{{ __('Register') }}</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="tautan mt-2">Sudah punya akun? Masuk</a>
</x-guest-layout>
