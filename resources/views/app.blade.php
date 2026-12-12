<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="color-scheme" content="light dark" />
        <meta name="theme-color" content="#0B1713" />
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
        <link rel="manifest" href="{{ asset('site.webmanifest') }}" />
        <script>
            window.__APP_BASE_PATH__ = @json(\App\Support\EnvironmentPathResolver::resolveBasePath(request()));
            (function () {
                var stored = null;
                try {
                    stored = localStorage.getItem('color-scheme');
                } catch (e) {}
                var meta = document.querySelector('meta[name="color-scheme"]');
                if (meta) {
                    meta.content = stored === 'light' || stored === 'dark' ? stored : 'light dark';
                }
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored === 'dark' || (stored !== 'light' && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
            })();
        </script>
        <title inertia>{{ config('app.name', 'Akademik Pesantren Mafatih') }}</title>
        <style>
            #app-boot-loader {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #f8fafc;
                color: #0f172a;
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                transition: opacity 180ms ease;
            }
            html.dark #app-boot-loader {
                background: #0b0f17;
                color: #f8fafc;
            }
            #app-boot-loader.is-hidden {
                opacity: 0;
                pointer-events: none;
            }
            #app-boot-loader .boot-card {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 0.75rem;
                padding: 1.5rem 2rem;
                text-align: center;
            }
            #app-boot-loader .boot-logo-wrap {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 3.25rem;
                height: 3.25rem;
                border-radius: 0.9rem;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            }
            html.dark #app-boot-loader .boot-logo-wrap {
                background: #111827;
                border-color: #1f2937;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
            }
            #app-boot-loader .boot-logo {
                width: 2rem;
                height: 2rem;
                object-fit: contain;
            }
            #app-boot-loader .boot-title {
                font-size: 0.9375rem;
                font-weight: 700;
                letter-spacing: -0.01em;
            }
            #app-boot-loader .boot-sub {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                font-size: 0.75rem;
                font-weight: 500;
                color: #64748b;
            }
            html.dark #app-boot-loader .boot-sub {
                color: #9ca3af;
            }
            #app-boot-loader .boot-spinner {
                width: 0.875rem;
                height: 0.875rem;
                border-radius: 9999px;
                border: 2px solid #cbd5e1;
                border-top-color: #059669;
                animation: boot-spin 0.75s linear infinite;
            }
            html.dark #app-boot-loader .boot-spinner {
                border-color: #374151;
                border-top-color: #10b981;
            }
            #app-boot-loader .boot-bar {
                width: 11rem;
                height: 3px;
                overflow: hidden;
                border-radius: 9999px;
                background: #e2e8f0;
            }
            html.dark #app-boot-loader .boot-bar {
                background: #1f2937;
            }
            #app-boot-loader .boot-bar-fill {
                width: 42%;
                height: 100%;
                border-radius: 9999px;
                background: #059669;
                animation: boot-slide 1.15s ease-in-out infinite;
            }
            html.dark #app-boot-loader .boot-bar-fill {
                background: #10b981;
            }
            @keyframes boot-spin {
                to { transform: rotate(360deg); }
            }
            @keyframes boot-slide {
                0% { transform: translateX(-110%); }
                100% { transform: translateX(260%); }
            }
            @media (prefers-reduced-motion: reduce) {
                #app-boot-loader .boot-spinner,
                #app-boot-loader .boot-bar-fill {
                    animation: none;
                }
            }
        </style>
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-[#F8FAFC] text-[#334155] dark:bg-[#0B0F17] dark:text-[#D1D5DB]">
        <div id="app-boot-loader" role="status" aria-live="polite" aria-label="Memuat aplikasi">
            <div class="boot-card">
                <div class="boot-logo-wrap">
                    <img src="{{ asset('images/logo-mafatih-mark.svg') }}" alt="" class="boot-logo" width="32" height="32" onerror="this.style.display='none'" />
                </div>
                <div class="boot-title">{{ config('app.name', 'Akademik Pesantren Mafatih') }}</div>
                <div class="boot-sub">
                    <span class="boot-spinner" aria-hidden="true"></span>
                    <span>Memuat data...</span>
                </div>
                <div class="boot-bar" aria-hidden="true"><div class="boot-bar-fill"></div></div>
            </div>
        </div>
        @inertia
    </body>
</html>
