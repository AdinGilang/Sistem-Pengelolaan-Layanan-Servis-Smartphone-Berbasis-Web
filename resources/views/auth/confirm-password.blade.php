<x-guest-layout judul="Konfirmasi kata sandi">
    <p class="panel__desc">{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="masuk__form">
        @csrf

        <div class="field">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autofocus
                          autocomplete="current-password" aria-describedby="password-error" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <x-primary-button>{{ __('Confirm') }}</x-primary-button>
    </form>
</x-guest-layout>
