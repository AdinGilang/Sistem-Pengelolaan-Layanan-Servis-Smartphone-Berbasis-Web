<x-app-layout>
    <x-slot name="header">Ubah Servis {{ $servis->kode_unik }}</x-slot>
    <x-slot name="backTo">{{ route('servis.show', $servis) }}</x-slot>

    <div class="panel max-w-4xl mx-auto">
        <form method="POST" action="{{ route('servis.update', $servis) }}" id="formServis">
            @csrf
            @method('PUT')
            @include('servis::partials.form')

            <div class="form-actions">
                <a href="{{ route('servis.show', $servis) }}" class="btn btn--ghost">Batal</a>
                <button type="submit" class="btn btn--solid">Simpan perubahan</button>
            </div>
        </form>
    </div>

    @include('servis::partials.form-script')
</x-app-layout>
