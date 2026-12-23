{{--
    NutriCare-branded API reference (Scramble + Scalar).
    Selected in config/scramble.php → renderers.scalar.view. Theme: resources/css/api-docs.css
--}}
@php
    $user = auth()->user();
    $home = match (true) {
        $user?->isAdmin() => ['url' => route('admin.dashboard'), 'label' => 'Back to Dashboard'],
        $user !== null => ['url' => route('dashboard'), 'label' => 'Back to Dashboard'],
        default => ['url' => route('login'), 'label' => 'Sign In'],
    };
    $env = app()->environment();
    $envLabel = ['production' => 'Production', 'local' => 'Local server', 'staging' => 'Staging'][$env] ?? ucfirst($env);
    $version = $config->get('info.version', '1.0.0');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $config->get('ui.title') ?? config('app.name').' API' }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite('resources/css/api-docs.css')
    @include('scramble::dev-tools', ['renderer' => 'scalar'])
</head>
<body>
<header class="nc-header">
    <a class="nc-brand" href="{{ $home['url'] }}">
        <span class="nc-logo" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10zM2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
        </span>
        <span>
            <span class="nc-name" style="display:block">NutriCare</span>
            <span class="nc-sub">Developer Portal</span>
        </span>
    </a>
    <span class="nc-divider nc-hide-sm"></span>
    <span class="nc-tag nc-hide-sm">Patient API · v{{ $version }}</span>
    <span class="nc-tag nc-hide-sm">OpenAPI 3.1</span>
    <span class="nc-spacer"></span>
    <span class="nc-tag nc-hide-sm" title="Requests from this page go to {{ url('api/v1') }}"><span class="nc-dot"></span>{{ $envLabel }}</span>
    <a class="nc-btn nc-hide-sm" href="{{ route('scramble.docs.document') }}" download="nutricare-openapi.json">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0-4-4m4 4 4-4M5 21h14"/></svg>
        Download OpenAPI
    </a>
    <a class="nc-btn nc-btn-solid" href="{{ $home['url'] }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m0 0 6 6m-6-6 6-6"/></svg>
        {{ $home['label'] }}
    </a>
</header>

<div id="app"></div>
<script src="{{ $config->renderer()->get('cdn') }}"></script>
<script>
    const getCookieValue = (key) => document.cookie.split(';').find((c) => c.trim().startsWith(key + '='))?.split('=')[1];

    Scalar.createApiReference('#app', {
        content: @json($spec),
        theme: 'none',
        layout: 'modern',
        forceDarkModeState: 'light',
        hideDarkModeToggle: true,
        withDefaultFonts: false,
        hideClientButton: true,
        showDeveloperTools: 'never',
        agent: { disabled: true },
        telemetry: false,
        documentDownloadType: 'none',
        operationTitleSource: 'summary',
        orderRequiredPropertiesFirst: true,
        persistAuth: true,
        defaultHttpClient: { targetKey: 'dart', clientKey: 'http' },
        hiddenClients: {
            c: true, clojure: true, csharp: true, fsharp: true, go: true, http: true, java: true, kotlin: false,
            node: true, objc: true, ocaml: true, php: true, powershell: true, python: true, r: true, ruby: true,
            rust: true, swift: false, js: ['jquery', 'xhr', 'axios', 'ofetch'], shell: ['httpie', 'wget'],
        },
        authentication: { preferredSecurityScheme: 'patientToken' },
        metaData: { title: @json($config->get('ui.title')) },
        onBeforeRequest: ({ requestBuilder }) => {
            const token = getCookieValue('XSRF-TOKEN');
            if (token) requestBuilder.headers.set('X-XSRF-TOKEN', decodeURIComponent(token));
        },
        customFetch: (input, init) => window.fetch(input, { ...init, credentials: @json($config->renderer()->get('credentials', 'include')) }),
    });
</script>
</body>
</html>
