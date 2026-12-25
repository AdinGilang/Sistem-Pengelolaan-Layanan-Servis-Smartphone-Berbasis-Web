<x-app-layout>
    <x-slot name="header">Profil</x-slot>

    <div class="susun max-w-2xl mx-auto">
        <section class="panel">
            @include('profil::partials.update-profile-information-form')
        </section>

        <section class="panel">
            @include('profil::partials.update-password-form')
        </section>

        <section class="panel">
            @include('profil::partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
