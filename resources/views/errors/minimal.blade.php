<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $rawCode = trim((string) View::yieldContent('code', isset($exception) && method_exists($exception, 'getStatusCode') ? (string) $exception->getStatusCode() : '500'));
    $numericCode = ctype_digit($rawCode) ? (int) $rawCode : 500;

    $statusCatalog = [
        400 => [
            'eyebrow' => 'BAD REQUEST',
            'heading' => 'We Could Not Understand That Request. Let’s Reset Your Path.',
            'message' => 'The request URL or parameters appear malformed. Please return home or check the page link you followed.',
            'secondary' => ['label' => 'Browse Properties', 'url' => url('/search'), 'action' => 'link'],
        ],
        401 => [
            'eyebrow' => 'AUTHENTICATION REQUIRED',
            'heading' => 'Sign In Required to Access Your Protected Workspace.',
            'message' => 'You need an active verified EthioProperty session before viewing this private page or account tool.',
            'secondary' => ['label' => 'Sign In', 'url' => Route::has('login') ? route('login') : url('/login'), 'action' => 'link'],
        ],
        402 => [
            'eyebrow' => 'PAYMENT REQUIRED',
            'heading' => 'Complete Settlement in ETB to Unlock This Resource.',
            'message' => 'An active subscription plan or completed checkout verification is required to proceed further.',
            'secondary' => ['label' => 'View Plans', 'url' => url('/subscriptions'), 'action' => 'link'],
        ],
        403 => [
            'eyebrow' => 'ACCESS FORBIDDEN',
            'heading' => 'This Area Is Protected. You Don’t Have Clearance Here.',
            'message' => 'Your current account role does not permit viewing or modifying this protected property resource.',
            'secondary' => ['label' => 'Go Back', 'url' => null, 'action' => 'back'],
        ],
        404 => [
            'eyebrow' => 'PAGE NOT FOUND',
            'heading' => 'Looks Like You’ve Strayed from the Path. Let’s Get You Back On Track.',
            'message' => 'Sorry, the page you are looking for cannot be found. It seems that the URL you were trying to access is either incorrect or the page has been removed.',
            'secondary' => ['label' => 'Browse Properties', 'url' => url('/search'), 'action' => 'link'],
        ],
        405 => [
            'eyebrow' => 'METHOD NOT ALLOWED',
            'heading' => 'That Request Action Isn’t Supported at This Address.',
            'message' => 'The HTTP method used to reach this endpoint is not allowed. Try navigating from the marketplace menu instead.',
            'secondary' => ['label' => 'Go Back', 'url' => null, 'action' => 'back'],
        ],
        408 => [
            'eyebrow' => 'REQUEST TIMEOUT',
            'heading' => 'The Connection Took Too Long to Respond.',
            'message' => 'Your browser did not finish sending the request within the server window. Check your connection and retry.',
            'secondary' => ['label' => 'Reload Page', 'url' => null, 'action' => 'reload'],
        ],
        410 => [
            'eyebrow' => 'RESOURCE REMOVED',
            'heading' => 'This Property Record Has Been Permanently Archived.',
            'message' => 'The requested listing or document link is no longer active in our national real estate index.',
            'secondary' => ['label' => 'Explore Marketplace', 'url' => url('/search'), 'action' => 'link'],
        ],
        413 => [
            'eyebrow' => 'PAYLOAD TOO LARGE',
            'heading' => 'The File You Uploaded Exceeds the Allowed Limit.',
            'message' => 'Please reduce the size of your listing photos or verification PDFs before submitting again.',
            'secondary' => ['label' => 'Go Back', 'url' => null, 'action' => 'back'],
        ],
        419 => [
            'eyebrow' => 'PAGE EXPIRED',
            'heading' => 'Your Security Session Timed Out. Let’s Refresh Safely.',
            'message' => 'For your protection, your form CSRF token expired while the page sat idle. Refresh or head back home to continue.',
            'secondary' => ['label' => 'Refresh Page', 'url' => null, 'action' => 'reload'],
        ],
        422 => [
            'eyebrow' => 'UNPROCESSABLE REQUEST',
            'heading' => 'Some Submitted Information Needs a Quick Correction.',
            'message' => 'The system could not process one or more fields in this request. Return to the previous step and review your entries.',
            'secondary' => ['label' => 'Go Back', 'url' => null, 'action' => 'back'],
        ],
        429 => [
            'eyebrow' => 'TOO MANY REQUESTS',
            'heading' => 'Slow Down for a Moment. Rate Guard Active.',
            'message' => 'You have made several requests in rapid succession. Pause briefly and reload to resume browsing smoothly.',
            'secondary' => ['label' => 'Retry Now', 'url' => null, 'action' => 'reload'],
        ],
        500 => [
            'eyebrow' => 'INTERNAL SERVER ERROR',
            'heading' => 'Something Unexpected Happened on Our End.',
            'message' => 'Our platform services encountered an unexpected error while processing your request. Please try again in a moment.',
            'secondary' => ['label' => 'Try Again', 'url' => null, 'action' => 'reload'],
        ],
        502 => [
            'eyebrow' => 'BAD GATEWAY',
            'heading' => 'An Upstream Service Briefly Interrupted the Connection.',
            'message' => 'A backend gateway returned an invalid response. Please refresh the page shortly.',
            'secondary' => ['label' => 'Try Again', 'url' => null, 'action' => 'reload'],
        ],
        503 => [
            'eyebrow' => 'SERVICE UNAVAILABLE',
            'heading' => 'We’re Performing Brief Scheduled Maintenance.',
            'message' => 'EthioProperty services are temporarily paused for updates or high traffic. We will be back online shortly.',
            'secondary' => ['label' => 'Check Again', 'url' => null, 'action' => 'reload'],
        ],
        504 => [
            'eyebrow' => 'GATEWAY TIMEOUT',
            'heading' => 'The Upstream Service Timed Out While Responding.',
            'message' => 'The server waited too long for a connected service to respond. Please refresh and try once more.',
            'secondary' => ['label' => 'Try Again', 'url' => null, 'action' => 'reload'],
        ],
    ];

    $isServerError = $numericCode >= 500;
    $fallbackMeta = [
        'eyebrow' => $isServerError ? "STATUS {$rawCode} · SERVER ERROR" : "STATUS {$rawCode} · REQUEST NOTICE",
        'heading' => $isServerError
            ? 'We Ran Into an Unexpected Service Disruption.'
            : 'We Couldn’t Complete That Request Right Now.',
        'message' => $isServerError
            ? 'Our system could not complete this request due to a temporary server issue. Return home or try refreshing shortly.'
            : 'The requested action returned status code ' . $rawCode . '. Return home or explore active listings on EthioProperty.',
        'secondary' => $isServerError
            ? ['label' => 'Try Again', 'url' => null, 'action' => 'reload']
            : ['label' => 'Browse Properties', 'url' => url('/search'), 'action' => 'link'],
    ];

    $meta = $statusCatalog[$numericCode] ?? $fallbackMeta;

    $sectionTitle = trim((string) View::yieldContent('title'));
    $sectionEyebrow = trim((string) View::yieldContent('eyebrow'));
    $sectionHeading = trim((string) View::yieldContent('heading'));
    $sectionMessage = trim((string) View::yieldContent('message'));

    $genericPhrases = [
        'ok', 'bad request', 'unauthorized', 'payment required', 'forbidden', 'not found',
        'method not allowed', 'request timeout', 'gone', 'payload too large', 'page expired',
        'unprocessable entity', 'unprocessable content', 'too many requests', 'server error',
        'internal server error', 'bad gateway', 'service unavailable', 'gateway timeout',
    ];

    $exceptionMessage = '';
    if (! $isServerError && isset($exception) && method_exists($exception, 'getMessage')) {
        $candidate = trim((string) $exception->getMessage());
        if ($candidate !== '' && ! in_array(strtolower($candidate), $genericPhrases, true)) {
            $exceptionMessage = $candidate;
        }
    }

    $displayEyebrow = $sectionEyebrow !== '' ? $sectionEyebrow : $meta['eyebrow'];
    $displayHeading = $sectionHeading !== '' ? $sectionHeading : $meta['heading'];
    $displayMessage = $exceptionMessage !== ''
        ? $exceptionMessage
        : (($sectionMessage !== '' && ! in_array(strtolower($sectionMessage), $genericPhrases, true)) ? $sectionMessage : $meta['message']);
    $pageTitle = $sectionTitle !== '' ? $sectionTitle : ($rawCode . ' — ' . ucwords(strtolower(str_replace('·', '-', $displayEyebrow))));
    $secondaryAction = $meta['secondary'];
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle }} | EthioProperty</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background-color: #ebf0f6;
            color: #090d14;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .status-stage {
            position: relative;
            min-height: 100vh;
            width: 100%;
            overflow: hidden;
            background-color: #ebf0f6;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .status-art-desktop {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 1;
            overflow: hidden;
        }
        .status-art-desktop img {
            position: absolute;
            right: 0;
            bottom: 0;
            width: min(78vw, 1280px);
            height: 100%;
            object-fit: cover;
            object-position: right center;
            animation: statusSceneSettle 0.75s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .status-art-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                90deg,
                #ebf0f6 0%,
                #ebf0f6 38%,
                rgba(235, 240, 246, 0.88) 47%,
                rgba(235, 240, 246, 0) 61%
            );
        }
        .status-topbar {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1360px;
            margin: 0 auto;
            padding: 24px clamp(20px, 5vw, 64px) 0;
        }
        .status-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #0e2238;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 0.95rem;
            letter-spacing: -0.02em;
            opacity: 0.88;
            transition: opacity 0.2s ease;
        }
        .status-brand:hover { opacity: 1; }
        .status-brand-badge {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: #eb5e24;
            color: #ffffff;
            display: inline-grid;
            place-items: center;
            box-shadow: 0 8px 18px -6px rgba(235, 94, 36, 0.55);
        }
        .status-main {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1360px;
            margin: auto;
            padding: clamp(24px, 5vw, 56px) clamp(20px, 5vw, 64px);
            display: flex;
            align-items: center;
        }
        .status-copy {
            max-width: 500px;
            animation: statusCopyRise 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .status-code {
            margin: 0 0 18px 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(5rem, 11.5vw, 8.35rem);
            font-weight: 900;
            line-height: 0.9;
            letter-spacing: -0.045em;
            color: #05080f;
            user-select: none;
        }
        .status-eyebrow {
            margin: 0 0 8px 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #eb5e24;
        }
        .status-heading {
            margin: 0 0 12px 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(1.55rem, 2.55vw, 2.08rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -0.025em;
            color: #090d14;
        }
        .status-message {
            margin: 0 0 28px 0;
            font-size: 0.875rem;
            line-height: 1.65;
            color: #637386;
            max-width: 48ch;
        }
        .status-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }
        .status-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.82rem 1.95rem;
            border-radius: 9999px;
            background-color: #eb5e24;
            color: #ffffff;
            text-decoration: none;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.84rem;
            font-weight: 700;
            border: 0;
            cursor: pointer;
            box-shadow: 0 12px 26px -10px rgba(235, 94, 36, 0.65);
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        .status-btn-primary:hover {
            background-color: #d64e16;
            transform: translateY(-1px);
            box-shadow: 0 16px 30px -10px rgba(235, 94, 36, 0.78);
        }
        .status-btn-primary:active { transform: scale(0.98); }
        .status-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0.8rem 1.35rem;
            border-radius: 9999px;
            background-color: rgba(255, 255, 255, 0.72);
            border: 1px solid rgba(14, 34, 56, 0.12);
            color: #0e2238;
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
        }
        .status-btn-secondary:hover {
            background-color: #ffffff;
            border-color: rgba(235, 94, 36, 0.45);
            transform: translateY(-1px);
        }
        .status-art-mobile {
            display: none;
            position: relative;
            width: 100%;
            overflow: hidden;
            margin-top: 12px;
        }
        .status-art-mobile img {
            display: block;
            width: 100%;
            height: 290px;
            object-fit: cover;
            object-position: 80% center;
        }
        .status-art-mobile::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 52px;
            background: linear-gradient(180deg, #ebf0f6 0%, rgba(235, 240, 246, 0) 100%);
            pointer-events: none;
        }
        @keyframes statusCopyRise {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: none; }
        }
        @keyframes statusSceneSettle {
            from { opacity: 0; transform: scale(1.02); }
            to { opacity: 1; transform: scale(1); }
        }
        @media (max-width: 980px) {
            .status-art-desktop { display: none; }
            .status-art-mobile { display: block; }
            .status-main {
                margin: 0 auto;
                padding-top: 32px;
                padding-bottom: 12px;
            }
            .status-copy { max-width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            .status-copy, .status-art-desktop img { animation: none !important; }
        }
    </style>
</head>
<body>
    <div class="status-stage" data-status-code="{{ $rawCode }}">
        <!-- Desktop Full-Bleed Misty Alpine Cabin Artwork -->
        <div class="status-art-desktop" aria-hidden="true">
            <img
                src="{{ asset('images/errors/status-cabin-clean.jpg') }}"
                alt=""
                loading="eager"
                decoding="async"
            >
            <div class="status-art-scrim"></div>
        </div>

        <!-- Subtle Brand Anchor -->
        <header class="status-topbar">
            <a href="{{ url('/') }}" class="status-brand" aria-label="EthioProperty Home">
                <span class="status-brand-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 10v10h14V10"/></svg>
                </span>
                <span>EthioProperty</span>
            </a>
        </header>

        <!-- Left Editorial Status Column -->
        <main class="status-main">
            <section class="status-copy" aria-labelledby="error-status-heading">
                <div class="status-code">{{ $rawCode }}</div>
                <p class="status-eyebrow">{{ $displayEyebrow }}</p>
                <h1 id="error-status-heading" class="status-heading">{{ $displayHeading }}</h1>
                <p class="status-message">{{ $displayMessage }}</p>

                <div class="status-actions">
                    <a href="{{ url('/') }}" class="status-btn-primary">
                        <span>{{ __('Back To Home') }}</span>
                    </a>

                    @if($secondaryAction['action'] === 'reload')
                        <button type="button" onclick="window.location.reload()" class="status-btn-secondary">
                            <span>{{ __($secondaryAction['label']) }}</span>
                        </button>
                    @elseif($secondaryAction['action'] === 'back')
                        <button type="button" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ url('/') }}'; }" class="status-btn-secondary">
                            <span>{{ __($secondaryAction['label']) }}</span>
                        </button>
                    @elseif(! empty($secondaryAction['url']))
                        <a href="{{ $secondaryAction['url'] }}" class="status-btn-secondary">
                            <span>{{ __($secondaryAction['label']) }}</span>
                        </a>
                    @endif
                </div>
            </section>
        </main>

        <!-- Responsive Mobile Scenic Illustration -->
        <div class="status-art-mobile" aria-hidden="true">
            <img
                src="{{ asset('images/errors/status-cabin-clean.jpg') }}"
                alt=""
                loading="eager"
                decoding="async"
            >
        </div>
    </div>
</body>
</html>
