@props([
    'label',
    'value',
    'icon' => 'activity',
    'color' => 'primary',
    'hint' => null,
    'href' => null,
    'linkText' => 'Lihat detail',
    'solid' => false,
])

@php
    $isSolid = filter_var($solid, FILTER_VALIDATE_BOOLEAN);
@endphp

<div {{ $attributes->class(['col-sm-6 col-xl-3 mb-4']) }}>
    <div class="card h-100 {{ $isSolid ? 'bg-' . $color . ' text-white app-stat-card border-0 shadow-sm' : 'border-start-lg border-start-' . $color . ' shadow-sm lift-sm' }}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div class="min-w-0">
                    <div class="{{ $isSolid ? 'text-white-75' : 'text-' . $color }} small fw-600 text-uppercase letter-spacing mb-1">{{ $label }}</div>
                    <div class="{{ $isSolid ? 'app-stat-value fw-bold' : 'h4 mb-0' }}">{{ $value }}</div>
                    @if ($hint)
                        <div class="{{ $isSolid ? 'text-white-75' : 'text-gray-500' }} small mt-1">{{ $hint }}</div>
                    @endif
                </div>
                <div class="icon-stack {{ $isSolid ? 'app-icon-glass' : 'bg-' . $color . '-soft text-' . $color }}">
                    <i data-feather="{{ $icon }}"></i>
                </div>
            </div>
        </div>
        @if ($href)
            <div class="card-footer d-flex align-items-center justify-content-between small {{ $isSolid ? 'text-white' : '' }}">
                <a class="{{ $isSolid ? 'text-white' : 'text-' . $color }} fw-600 stretched-link" href="{{ $href }}">{{ $linkText }}</a>
                <i data-feather="arrow-right" class="{{ $isSolid ? 'text-white' : 'text-' . $color }}"></i>
            </div>
        @endif
    </div>
</div>
