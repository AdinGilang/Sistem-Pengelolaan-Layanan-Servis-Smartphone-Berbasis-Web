<x-guest-layout judul="Verifikasi alamat surel">
    <p class="panel__desc">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-4"
            :status="__('A new verification link has been sent to the email address you provided during registration.')" />
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="masuk__form">
        @csrf
        <x-primary-button>{{ __('Resend Verification Email') }}</x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-2">
        @csrf
        <button type="submit" class="tautan">{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>
