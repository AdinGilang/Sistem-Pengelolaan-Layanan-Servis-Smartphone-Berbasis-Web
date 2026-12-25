<div class="panel__head">
    <div>
        <h2 class="panel__title">Informasi profil</h2>
        <p class="panel__desc">Nama yang tampil di panel dan email untuk masuk.</p>
    </div>
</div>

<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="form-grid">
        <div class="field">
            <label class="field__label" for="name">Nama</label>
            <input class="input" id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p class="field__error" id="name-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label class="field__label" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="field__error" id="email-error">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
        <p class="field__hint">
            Email Anda belum diverifikasi.
            <button form="send-verification" class="text-blue-600 underline">Kirim ulang email verifikasi</button>
        </p>

        @if (session('status') === 'verification-link-sent')
            <p class="field__hint" role="status">Tautan verifikasi baru sudah dikirim ke email Anda.</p>
        @endif
    @endif

    <div class="form-actions items-center">
        @if (session('status') === 'profile-updated')
            <p class="teks-redup" role="status">Profil tersimpan.</p>
        @endif
        <button type="submit" class="btn btn--solid">Simpan profil</button>
    </div>
</form>
