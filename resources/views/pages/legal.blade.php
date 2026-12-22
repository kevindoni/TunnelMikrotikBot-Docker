<x-app-layout :title="$title" :icon="$icon">
    <x-slot name="header">
        <x-page-header :title="$title" :icon="$icon"
            subtitle="Dokumen resmi penggunaan layanan {{ config('app.name') }}."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $title, 'url' => null]]" />
    </x-slot>
    <div class="row">
        <div class="col-lg-10 col-xl-9">
            <div class="card mb-4 shadow-sm">
                <div class="card-body p-4">
                    <div class="app-legal">
                        @include($contentView)
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
