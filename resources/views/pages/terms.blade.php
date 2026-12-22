<x-app-layout title="Syarat & Ketentuan" icon="file-text">
    <x-slot name="header">
        <x-page-header title="Syarat & Ketentuan" icon="file-text"
            subtitle="Ketentuan yang berlaku saat menggunakan layanan {{ config('app.name') }}."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Syarat & Ketentuan', 'url' => null]]" />
    </x-slot>
    <div class="row">
        <div class="col-lg-10 col-xl-9">
            <div class="card mb-4 shadow-sm">
                <div class="card-body p-4">
                    <div class="app-legal">
                        @include('pages.partials.terms')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
