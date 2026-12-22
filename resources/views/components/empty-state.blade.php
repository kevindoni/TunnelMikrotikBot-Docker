@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'text' => null,
    'compact' => false,
])

<div {{ $attributes->class(['app-empty', 'py-4' => $compact]) }}>
    <div class="app-empty-icon"><i data-feather="{{ $icon }}"></i></div>
    <div class="app-empty-title">{{ $title }}</div>
    @if ($text)
        <div class="app-empty-text">{{ $text }}</div>
    @endif
    {{ $slot }}
</div>
