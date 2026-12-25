<x-guest-layout judul="Buat kata sandi baru">
    <form method="POST" action="{{ route('password.store') }}" class="masuk__form">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus
                          autocomplete="username" aria-describedby="email-error" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div class="field">
            <x-input-label for="password" :value="__('New Password')" />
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

        <x-primary-button>Simpan kata sandi baru</x-primary-button>
    </form>
</x-guest-layout>
