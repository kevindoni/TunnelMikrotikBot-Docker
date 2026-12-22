@props([
    'title',
    'icon' => 'layout',
    'subtitle' => null,
    'meta' => null,
    'metaIcon' => 'calendar',
    'breadcrumbs' => [],
])

<header {{ $attributes->class(['page-header page-header-dark bg-gradient-primary-to-secondary pb-10']) }}>
    <div class="container-xl px-4">
        <div class="page-header-content pt-4">
            <div class="row align-items-center justify-content-between">
                <div class="col-auto mt-4">
                    <h1 class="page-header-title">
                        <div class="page-header-icon"><i data-feather="{{ $icon }}"></i></div>
                        {{ $title }}
                    </h1>
                    @if ($subtitle)
                        <div class="page-header-subtitle">{{ $subtitle }}</div>
                    @endif
                    @if ($meta)
                        <div class="app-header-meta">
                            <i data-feather="{{ $metaIcon }}"></i>
                            <span>{{ $meta }}</span>
                        </div>
                    @endif
                </div>
                @if (isset($actions) && trim((string) $actions) !== '')
                    <div class="col-12 col-xl-auto mt-4">
                        <div class="d-flex flex-wrap gap-2">
                            {{ $actions }}
                        </div>
                    </div>
                @endif
            </div>
            @if (! empty($breadcrumbs))
                <nav class="mt-4 rounded" aria-label="breadcrumb">
                    <ol class="breadcrumb px-3 py-2 rounded mb-0">
                        @foreach ($breadcrumbs as $crumb)
                            @if (! $loop->last && ! empty($crumb['url']))
                                <li class="breadcrumb-item"><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                            @else
                                <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                            @endif
                        @endforeach
                    </ol>
                </nav>
            @endif
        </div>
    </div>
</header>
