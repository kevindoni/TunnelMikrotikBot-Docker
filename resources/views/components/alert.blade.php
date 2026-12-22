@props([
    'type' => 'warning',
    'icon' => 'alert-triangle',
    'title' => null,
    'dismiss' => false,
])

<div {{ $attributes->class(['alert alert-' . $type . ' alert-icon', 'alert-dismissible' => $dismiss]) }} role="alert">
    @if ($dismiss)
        <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Tutup"></button>
    @endif
    <div class="alert-icon-aside"><i data-feather="{{ $icon }}"></i></div>
    <div class="alert-icon-content">
        @if ($title)
            <h6 class="alert-heading">{{ $title }}</h6>
        @endif
        {{ $slot }}
    </div>
</div>
