@props([
    'onLight' => false,
])

<a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_HOME) }}" aria-label="Project City Build" {{ $attributes->class(['site-logo', 'site-logo-on-light' => $onLight]) }}>
    Project<span class="site-logo-city">City</span><span class="site-logo-build">Build</span>
</a>
