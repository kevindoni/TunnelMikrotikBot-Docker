<x-app-layout title="Kebijakan Privasi" icon="lock">
    <x-slot name="header">
        <x-page-header title="Kebijakan Privasi" icon="lock"
            subtitle="Bagaimana {{ config('app.name') }} mengelola dan melindungi data Anda."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Kebijakan Privasi', 'url' => null]]" />
    </x-slot>
    <div class="row">
        <div class="col-lg-10 col-xl-9">
            <div class="card mb-4 shadow-sm">
                <div class="card-body p-4">
                    <div class="app-legal">
                        @include('pages.partials.privacy')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
