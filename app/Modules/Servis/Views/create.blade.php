<x-app-layout>
    <x-slot name="header">Tambah Servis</x-slot>
    <x-slot name="backTo">{{ route('servis.index') }}</x-slot>

    <div class="panel max-w-4xl mx-auto">
        <form method="POST" action="{{ route('servis.store') }}" id="formServis">
            @csrf
            @include('servis::partials.form', ['servis' => null])

            <div class="form-actions">
                <a href="{{ route('servis.index') }}" class="btn btn--ghost">Batal</a>
                <button type="submit" class="btn btn--solid">Simpan servis</button>
            </div>
        </form>
    </div>

    @include('servis::partials.form-script')
</x-app-layout>
