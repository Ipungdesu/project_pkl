<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('heading') | PT Equityworld Futures</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #1f2937;
            background: #fcf9f8;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            display: flex;
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            flex-direction: column;
        }

        a {
            color: inherit;
        }

        .site-header {
            width: min(100% - 40px, 1120px);
            margin: 24px auto 0;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #1f2937;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: -0.02em;
            text-decoration: none;
        }

        .brand-mark {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border: 1px solid #fed7c3;
            border-radius: 12px;
            background: #fff1e9;
            color: #b93808;
            font-size: 12px;
            letter-spacing: -0.04em;
        }

        .page-main {
            display: grid;
            flex: 1;
            place-items: center;
            padding: 48px 20px 72px;
            background:
                radial-gradient(ellipse at 50% 45%, rgba(255, 224, 207, 0.6), transparent 58%),
                #fcf9f8;
        }

        .error-card {
            width: min(100%, 820px);
            padding: clamp(32px, 7vw, 72px);
            border: 1px solid #f1e5df;
            border-radius: 30px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(62, 37, 24, 0.09);
            text-align: center;
        }

        .error-code {
            margin: 0;
            color: #fa520f;
            font-size: clamp(88px, 19vw, 160px);
            font-weight: 800;
            letter-spacing: -0.095em;
            line-height: 0.95;
        }

        .error-card h1 {
            margin: 24px 0 0;
            color: #1f2937;
            font-size: clamp(24px, 4vw, 36px);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1.2;
        }

        .error-description {
            max-width: 520px;
            margin: 14px auto 0;
            color: #4b5563;
            font-size: 16px;
            line-height: 1.75;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 32px;
        }

        .button {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            border: 1px solid transparent;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.35;
            text-align: center;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease;
        }

        .button:focus-visible,
        .brand:focus-visible {
            outline: 3px solid #fdba9b;
            outline-offset: 3px;
        }

        .button:hover {
            transform: translateY(-1px);
        }

        .button-primary {
            background: #c2410c;
            box-shadow: 0 5px 12px rgba(217, 67, 8, 0.18);
            color: #fff;
        }

        .button-primary:hover {
            background: #9a3412;
        }

        .button-secondary {
            border-color: #e5e7eb;
            background: #fff;
            color: #374151;
        }

        .button-secondary:hover {
            border-color: #fed7c3;
            background: #fff8f4;
            color: #b93808;
        }

        @media (max-width: 520px) {
            .site-header {
                width: calc(100% - 32px);
                margin-top: 16px;
            }

            .page-main {
                padding: 32px 16px 48px;
            }

            .error-card {
                padding: 36px 22px;
                border-radius: 24px;
            }

            .error-description {
                font-size: 15px;
            }

            .actions {
                flex-direction: column;
            }

            .button {
                width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <header class="site-header">
        <a class="brand" href="{{ url('/') }}">
            <span class="brand-mark" aria-hidden="true">EWF</span>
            <span>PT Equityworld Futures</span>
        </a>
    </header>

    <main class="page-main">
        <section class="error-card" aria-labelledby="error-heading">
            <p class="error-code" aria-hidden="true">@yield('code')</p>
            <h1 id="error-heading">@yield('heading')</h1>
            <p class="error-description">@yield('description')</p>
            <div class="actions">
                @yield('primary_action')
                <a class="button button-secondary" href="{{ url('/') }}"
                    onclick="if (history.length > 1) { history.back(); return false; }">
                    Kembali ke halaman sebelumnya
                </a>
            </div>
        </section>
    </main>
</body>

</html>
