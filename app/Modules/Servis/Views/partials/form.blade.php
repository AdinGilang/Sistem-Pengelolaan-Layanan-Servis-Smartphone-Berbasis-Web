{{--
    Isi formulir tambah dan ubah servis. $servis bernilai null saat menambah.
    Perilakunya (pola kunci, estimasi, PIN) ada di partials.form-script.
--}}
@php
    $nilai = static fn (string $kolom, mixed $bawaan = null) => old($kolom, $servis?->{$kolom} ?? $bawaan);
    $tanggal = static fn (string $kolom, ?string $bawaan = null) => old($kolom, $servis?->{$kolom}?->format('Y-m-d') ?? $bawaan);
    $galat = static fn (string $kolom): string => $errors->has($kolom)
        ? "aria-invalid=\"true\" aria-describedby=\"{$kolom}-error\""
        : '';

    // Kotak centang yang semuanya kosong tidak terkirim, jadi isian lama
    // yang ada tanpa kelengkapan berarti pengguna memang mengosongkannya.
    $kelengkapan = old('kelengkapan', session()->hasOldInput() ? [] : ($servis?->kelengkapan ?? []));
    if (is_string($kelengkapan)) {
        $kelengkapan = json_decode($kelengkapan, true) ?? [];
    }
@endphp

@push('styles')
<style>
    .isian-gabung { display: flex; align-items: center; gap: 8px; font-size: 14px; }
    .isian-gabung .input { min-width: 0; }

    .isian-awalan { display: flex; }
    .isian-awalan > span {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 44px;
        border: 1px solid var(--line-input);
        border-right: 0;
        border-radius: var(--r-sm) 0 0 var(--r-sm);
        background: var(--bg);
        color: var(--muted);
        font-size: 14px;
    }
    .isian-awalan .input { border-radius: 0 var(--r-sm) var(--r-sm) 0; }

    .isian-pin { position: relative; }
    .isian-pin .input { padding-right: 48px; }
    .isian-pin .btn-ikon { position: absolute; top: 0; right: 0; width: 44px; height: 44px; }

    .pilihan { display: flex; flex-wrap: wrap; gap: 0 20px; border: 0; margin: 0; padding: 0; }
    .pilihan label { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; font-size: 14px; }
    .pilihan input { width: 18px; height: 18px; border: 1px solid var(--line-input); border-radius: 4px; color: var(--blue); }

    .pola { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 20px; }
    .pola__kanvas {
        display: block;
        width: 240px;
        height: 240px;
        border: 1px solid var(--line-input);
        border-radius: var(--r-md);
        background: var(--surface);
        cursor: crosshair;
    }
    .pola__isian { flex: 1 1 240px; min-width: 0; }

    .catatan { margin: 16px 0 0; padding: 10px 14px; border-radius: var(--r-sm); background: var(--bg); color: var(--text); font-size: 14px; }
    .catatan--telat { background: var(--red-wash); color: var(--red); }
    .galat-umum { margin: 0 0 20px; }
    .form-section__hint { margin: -8px 0 14px; }
</style>
@endpush

@if ($errors->any())
    {{-- Pola kunci dan PIN sengaja tidak ikut disimpan ke sesi saat validasi
         gagal (lihat dontFlash di bootstrap/app.php). --}}
    <p class="field__error galat-umum" role="alert">
        Data belum tersimpan. Periksa kolom yang ditandai, lalu isi ulang pola kunci dan PIN bila tadi Anda mengisinya.
    </p>
@endif

<section class="form-section">
    <h2 class="form-section__title">Pelanggan</h2>
    <div class="form-grid">
        <x-stok::field name="pelanggan" label="Nama pelanggan" wajib>
            <input class="input" type="text" name="pelanggan" id="pelanggan" required value="{{ $nilai('pelanggan') }}" {!! $galat('pelanggan') !!}>
        </x-stok::field>

        <x-stok::field name="no_wa" label="Nomor WhatsApp">
            <div class="isian-awalan">
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                </span>
                <input class="input" type="text" name="no_wa" id="no_wa" inputmode="tel" autocomplete="off"
                       value="{{ $nilai('no_wa') }}" placeholder="08123456789" {!! $galat('no_wa') !!}>
            </div>
        </x-stok::field>

        <x-stok::field name="alamat" label="Alamat">
            <input class="input" type="text" name="alamat" id="alamat" value="{{ $nilai('alamat') }}" {!! $galat('alamat') !!}>
        </x-stok::field>
    </div>
</section>

<section class="form-section">
    <h2 class="form-section__title">Unit dan kerusakan</h2>
    <div class="form-grid">
        <x-stok::field name="merk_hp" label="Merk HP">
            <input class="input" type="text" name="merk_hp" id="merk_hp" value="{{ $nilai('merk_hp') }}" placeholder="Samsung" {!! $galat('merk_hp') !!}>
        </x-stok::field>

        <x-stok::field name="tipe_hp" label="Tipe HP">
            <input class="input" type="text" name="tipe_hp" id="tipe_hp" value="{{ $nilai('tipe_hp') }}" placeholder="Galaxy A54" {!! $galat('tipe_hp') !!}>
        </x-stok::field>
    </div>

    <x-stok::field name="kerusakan" label="Kerusakan" wajib class="mt-5">
        <textarea class="input" name="kerusakan" id="kerusakan" rows="4" required {!! $galat('kerusakan') !!}>{{ $nilai('kerusakan') }}</textarea>
    </x-stok::field>

    <fieldset class="mt-5">
        <legend class="field__label">Kelengkapan yang ditinggal</legend>
        <div class="pilihan">
            @foreach (['SIM Card', 'Memori Card', 'Casing', 'Baterai', 'Charger', 'Earphone', 'Kardus'] as $item)
                <label>
                    <input type="checkbox" name="kelengkapan[]" value="{{ $item }}" @checked(in_array($item, (array) $kelengkapan, true))>
                    {{ $item }}
                </label>
            @endforeach
        </div>
        @error('kelengkapan') <p class="field__error">{{ $message }}</p> @enderror
        @error('kelengkapan.*') <p class="field__error">{{ $message }}</p> @enderror
    </fieldset>
</section>

<section class="form-section">
    <h2 class="form-section__title">Pengerjaan</h2>
    <div class="form-grid">
        <x-stok::field name="tanggal" label="Tanggal masuk" wajib>
            <input class="input" type="date" name="tanggal" id="tanggal" required value="{{ $tanggal('tanggal', date('Y-m-d')) }}" {!! $galat('tanggal') !!}>
        </x-stok::field>

        <x-stok::field name="teknisi" label="Teknisi">
            <select class="input" name="teknisi" id="teknisi" {!! $galat('teknisi') !!}>
                <option value="">Belum ditentukan</option>
                @foreach ($teknisiList as $nama)
                    <option value="{{ $nama }}" @selected($nilai('teknisi') === $nama)>{{ $nama }}</option>
                @endforeach
            </select>
        </x-stok::field>

        <x-stok::field name="status" label="Status" wajib>
            <select class="input" name="status" id="status" {!! $galat('status') !!}>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($nilai('status', 'Menunggu') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </x-stok::field>

        <x-stok::field name="biaya" label="Biaya">
            <div class="isian-awalan">
                <span aria-hidden="true">Rp</span>
                <input class="input" type="number" inputmode="numeric" name="biaya" id="biaya" min="0" max="999999999" step="1"
                       value="{{ $nilai('biaya') }}" {!! $galat('biaya') !!}>
            </div>
        </x-stok::field>

        <div class="field">
            <label class="field__label" for="estimasi_hari">Lama pengerjaan</label>
            <div class="isian-gabung">
                <input class="input" type="number" inputmode="numeric" name="estimasi_hari" id="estimasi_hari" min="0" max="365"
                       value="{{ $nilai('estimasi_hari') }}" {!! $galat('estimasi_hari') !!}>
                <span>hari</span>
                <input class="input" type="number" inputmode="numeric" name="estimasi_jam" id="estimasi_jam" min="0" max="23"
                       aria-label="Lama pengerjaan dalam jam" value="{{ $nilai('estimasi_jam') }}" {!! $galat('estimasi_jam') !!}>
                <span>jam</span>
            </div>
            @error('estimasi_hari') <p class="field__error" id="estimasi_hari-error">{{ $message }}</p> @enderror
            @error('estimasi_jam') <p class="field__error" id="estimasi_jam-error">{{ $message }}</p> @enderror
        </div>

        <x-stok::field name="estimasi_selesai" label="Perkiraan selesai">
            <input class="input" type="date" name="estimasi_selesai" id="estimasi_selesai" value="{{ $tanggal('estimasi_selesai') }}" {!! $galat('estimasi_selesai') !!}>
        </x-stok::field>
    </div>

    <p id="estimasi_info" class="catatan hidden" role="status">
        <span id="estimasi_text">Selesai dalam <strong id="estimasi_durasi"></strong></span>
    </p>

    @if ($servis?->estimasi_selesai && $servis->status !== 'Selesai' && $servis->estimasi_selesai->lt(today()))
        <p class="catatan catatan--telat">
            Estimasi sudah terlewat {{ (int) $servis->estimasi_selesai->diffInDays(today()) }} hari. Perbarui tanggalnya atau kabari pelanggan.
        </p>
    @endif
</section>

<section class="form-section">
    <h2 class="form-section__title">Pola kunci</h2>
    <p class="form-section__hint teks-redup">
        {{ $servis?->pola_kunci ? 'Gambar ulang untuk menggantinya, atau hapus polanya.' : 'Boleh dikosongkan. Hubungkan minimal 4 titik.' }}
    </p>

    <div class="pola">
        <canvas id="patternCanvas" width="240" height="240" class="pola__kanvas" role="img"
                aria-label="Papan pola 3 kali 3. Dengan keyboard, isi kolom Urutan titik."></canvas>

        <div class="pola__isian">
            <div class="field">
                <label class="field__label" for="pola_teks">Urutan titik</label>
                <input class="input" type="text" id="pola_teks" inputmode="numeric" autocomplete="off" maxlength="17"
                       placeholder="1-2-5-8" aria-describedby="pola_teks-hint pola_kurang_msg">
                <p class="field__hint" id="pola_teks-hint">Titik dinomori 1 sampai 9 dari kiri atas, seperti tombol telepon.</p>
            </div>

            <p class="teks-redup mt-3" aria-live="polite">
                <strong id="dotCount">0</strong> titik terhubung, urutan <strong id="patternDisplay">-</strong>
            </p>
            <p id="pola_kurang_msg" class="field__error hidden">Pola terlalu pendek. Hubungkan minimal 4 titik agar tersimpan.</p>

            <input type="hidden" name="pola_kunci" id="pola_kunci" value="{{ $nilai('pola_kunci') }}">
            @error('pola_kunci') <p class="field__error">{{ $message }}</p> @enderror

            <button type="button" id="reset_pola" class="btn btn--ghost mt-4">Hapus pola</button>
        </div>
    </div>
</section>

<section class="form-section">
    <h2 class="form-section__title">PIN perangkat</h2>
    <p class="form-section__hint teks-redup">
        @if ($servis?->hasPin())
            PIN sudah tersimpan. Isi hanya bila ingin menggantinya.
        @else
            Boleh dikosongkan. Isi 4 sampai 6 angka.
        @endif
    </p>

    <div class="form-grid">
        @foreach ([
            ['kata_sandi_input', $servis?->hasPin() ? 'PIN baru' : 'PIN', 'Tampilkan PIN'],
            ['kata_sandi_confirm', 'Ulangi PIN', 'Tampilkan ulangan PIN'],
        ] as [$id, $label, $labelTombol])
            <div class="field">
                <label class="field__label" for="{{ $id }}">{{ $label }}</label>
                <div class="isian-pin">
                    <input class="input" type="password" id="{{ $id }}" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6"
                           autocomplete="new-password"
                           @if ($loop->first) name="kata_sandi" {!! $galat('kata_sandi') !!} @else aria-describedby="pin_match_msg" @endif>
                    <button type="button" class="btn-ikon" data-toggle-pin="{{ $id }}" aria-label="{{ $labelTombol }}" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                @if ($loop->first)
                    @error('kata_sandi') <p class="field__error" id="kata_sandi-error">{{ $message }}</p> @enderror
                @else
                    <p id="pin_match_msg" class="field__error hidden" role="status"></p>
                @endif
            </div>
        @endforeach
    </div>
</section>
