@if (filled(config('services.google.analytics_id')))
    <!-- Google tag (gtag.js) -->
    <script @cspNonce async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.google.analytics_id') }}"></script>
    <script @cspNonce>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js(config('services.google.analytics_id')));
    </script>
@endif
