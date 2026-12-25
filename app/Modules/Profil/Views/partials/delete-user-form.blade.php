<div class="panel__head">
    <div>
        <h2 class="panel__title">Hapus akun</h2>
        <p class="panel__desc">Akun Anda dihapus permanen. Data servis yang sudah dicatat tetap tersimpan.</p>
    </div>
</div>

<button type="button" class="btn btn--danger" x-data x-on:click="$dispatch('open-modal', 'confirm-user-deletion')">Hapus akun</button>

<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
    <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
        @csrf
        @method('delete')

        <h2 class="panel__title">Hapus akun ini?</h2>
        <p class="panel__desc">Masukkan kata sandi untuk memastikan. Tindakan ini tidak bisa dibatalkan.</p>

        <div class="field mt-5">
            <label class="field__label" for="password">Kata sandi</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password"
                   @error('password', 'userDeletion') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password', 'userDeletion') <p class="field__error" id="password-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-actions">
            <button type="button" class="btn btn--ghost" x-on:click="$dispatch('close')">Batal</button>
            <button type="submit" class="btn btn--danger">Hapus akun</button>
        </div>
    </form>
</x-modal>
