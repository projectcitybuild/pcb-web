<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @php
        $apiUrl = (string) config('app.api_url');
        $apiUrlParts = parse_url($apiUrl);
        $apiHost = $apiUrlParts['host'] ?? parse_url('//'.$apiUrl, PHP_URL_HOST) ?? $apiUrl;
        $apiScheme = in_array($apiUrlParts['scheme'] ?? null, ['http', 'https'], true)
            ? $apiUrlParts['scheme']
            : request()->getScheme();
        $apiPort = $apiUrlParts['port'] ?? parse_url('//'.$apiUrl, PHP_URL_PORT);
        $apiOrigin = $apiScheme.'://'.$apiHost.($apiPort ? ':'.$apiPort : '');
    @endphp
    <meta name="api-base-url" content="{{ $apiOrigin }}" />
    <meta name="sentry-dsn" content="{{ config('sentry.dsn') }}" />
    <script>
        (() => {
            const preference = window.localStorage.getItem('admin-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

            document.documentElement.classList.toggle(
                'dark',
                preference === 'dark' || (preference !== 'light' && prefersDark),
            );
        })();
    </script>
    @php
        // Each area's page loader map is a separate chunk that admin.ts imports at runtime.
        // Preloading it here removes a round trip before the first page of that area renders.
        $areaPagesEntry = match (true) {
            request()->is('manage*') => 'resources/js/admin/Areas/Manage/pages.ts',
            request()->is('review*') => 'resources/js/admin/Areas/Review/pages.ts',
            request()->is('audit*') => 'resources/js/admin/Areas/Audit/pages.ts',
            default => null,
        };
    @endphp
    @vite([
        'resources/js/admin/admin.ts',
        'resources/css/admin/admin.css',
    ])
    @if ($areaPagesEntry !== null)
        <link rel="modulepreload" href="{{ Vite::asset($areaPagesEntry) }}" />
    @endif
    @inertiaHead
</head>
<body>
@inertia
</body>
</html>
