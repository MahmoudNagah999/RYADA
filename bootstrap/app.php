<?php

use App\Http\Errors\ApiExceptionRenderer;
use App\Http\Middleware\EnsureClubSubscriptionActive;
use App\Http\Middleware\ResolveCurrentClub;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, so the locale is set before routing and authentication. Otherwise 401, 404
        // and 405 responses (thrown before route middleware runs) would not be translated.
        $middleware->append(SetLocale::class);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'tenant' => ResolveCurrentClub::class,
            'subscription' => EnsureClubSubscriptionActive::class,
        ]);

        // Trust X-Forwarded-For/Host/Port/Proto only when the request really comes from a
        // proxy we control. TRUSTED_PROXIES is empty by default, so NO proxy is trusted:
        // a client that sends a forged X-Forwarded-For header cannot change the IP that
        // the application and the rate limiter see. In Docker the value comes from
        // .env.docker, which Compose passes to PHP as a real environment variable.
        //
        // Comma separated IPs/CIDRs, e.g. "10.0.0.1, 10.0.0.0/24"; spaces and empty
        // items are ignored. The single value "*" trusts EVERY proxy and is only safe
        // when the application can be reached exclusively through your own proxy,
        // because then any client can choose the IP it wants to be seen as.
        $trustedProxies = env('TRUSTED_PROXIES');
        $trustedProxies = is_string($trustedProxies) ? $trustedProxies : '';

        $proxies = array_values(array_filter(
            array_map(static fn (string $proxy): string => trim($proxy), explode(',', $trustedProxies)),
            static fn (string $proxy): bool => $proxy !== '',
        ));

        if ($proxies !== []) {
            $middleware->trustProxies(
                // Laravel treats the string "*" as "any proxy". Inside the list it would
                // be parsed as an IP address and ignored, so pass it through as a string.
                at: in_array('*', $proxies, true) ? '*' : $proxies,
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(
            fn (Throwable $e, Request $request) => ApiExceptionRenderer::render($e, $request)
        );
    })->create();
