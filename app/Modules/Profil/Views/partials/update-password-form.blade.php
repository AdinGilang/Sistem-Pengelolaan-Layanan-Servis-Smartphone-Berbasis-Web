<div class="panel__head">
    <div>
        <h2 class="panel__title">Ubah kata sandi</h2>
        <p class="panel__desc">Gunakan kata sandi panjang yang tidak dipakai di tempat lain.</p>
    </div>
</div>

<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="form-grid">
        @foreach ([
            ['update_password_current_password', 'current_password', 'Kata sandi saat ini', 'current-password'],
            ['update_password_password', 'password', 'Kata sandi baru', 'new-password'],
            ['update_password_password_confirmation', 'password_confirmation', 'Ulangi kata sandi baru', 'new-password'],
        ] as [$id, $nama, $label, $isiOtomatis])
            @php $galat = $errors->updatePassword->first($nama); @endphp
            <div class="field">
                <label class="field__label" for="{{ $id }}">{{ $label }}</label>
                <input class="input" id="{{ $id }}" name="{{ $nama }}" type="password" required autocomplete="{{ $isiOtomatis }}"
                       @if ($galat) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                @if ($galat) <p class="field__error" id="{{ $id }}-error">{{ $galat }}</p> @endif
            </div>
        @endforeach
    </div>

    <div class="form-actions items-center">
        @if (session('status') === 'password-updated')
            <p class="teks-redup" role="status">Kata sandi diperbarui.</p>
        @endif
        <button type="submit" class="btn btn--solid">Ubah kata sandi</button>
    </div>
</form>
