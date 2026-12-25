<x-app-layout>
    <x-slot name="header">Pengaturan Nota</x-slot>
    <x-slot name="backTo">{{ route('dashboard') }}</x-slot>

    @push('styles')
    <style>
        .pratinjau-nota {
            max-width: 280px;
            margin: 0;
            padding: 16px;
            border: 1px dashed var(--line-input);
            border-radius: var(--r-sm);
            font-size: 13px;
            line-height: 1.6;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .pratinjau-nota p { margin: 0 0 4px; }
        .pratinjau-nota p:last-child { margin: 0; font-weight: 700; }
    </style>
    @endpush

    @php
        $kolom = [
            ['footer_thanks', 'prev_thanks', 'Ucapan terima kasih', 'Terima kasih atas kepercayaan Anda.'],
            ['garansi_servis', 'prev_garansi', 'Garansi servis', 'Garansi servis 7 hari setelah pengambilan.'],
            ['batas_pengambilan', 'prev_batas', 'Batas pengambilan', 'Batas pengambilan maksimal 3 bulan.'],
        ];
    @endphp

    <div class="panel max-w-2xl mx-auto">
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Teks di bagian bawah nota</h2>
                <p class="panel__desc">Tampil di nota layar, struk cetak, dan PDF.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('setting.update') }}" class="susun">
            @csrf
            @method('PUT')

            @foreach ($kolom as [$nama, $idPratinjau, $label, $contoh])
                <x-stok::field :name="$nama" :label="$label">
                    <input class="input" type="text" name="{{ $nama }}" id="{{ $nama }}" data-pratinjau="{{ $idPratinjau }}"
                           value="{{ old($nama, $settings[$nama]) }}" placeholder="{{ $contoh }}"
                           @error($nama) aria-invalid="true" aria-describedby="{{ $nama }}-error" @enderror>
                </x-stok::field>
            @endforeach

            <div>
                <h3 class="field__label">Pratinjau</h3>
                <div class="pratinjau-nota">
                    @foreach ($kolom as [$nama, $idPratinjau])
                        <p id="{{ $idPratinjau }}">{{ old($nama, $settings[$nama]) }}</p>
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('dashboard') }}" class="btn btn--ghost">Batal</a>
                <button type="submit" class="btn btn--solid">Simpan pengaturan</button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.querySelectorAll('[data-pratinjau]').forEach((input) => {
            const tujuan = document.getElementById(input.dataset.pratinjau);
            input.addEventListener('input', () => { tujuan.textContent = input.value || '-'; });
        });
    </script>
    @endpush
</x-app-layout>
