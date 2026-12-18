<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $forwardedHost = request()->header('X-Forwarded-Host') ?: request()->getHost();

        if (str_contains($forwardedHost, 'devtunnels.ms')) {
            URL::forceRootUrl('https://' . $forwardedHost);
            URL::forceScheme('https');
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Terlalu banyak permintaan. Silakan coba lagi dalam 1 menit.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Terlalu banyak percobaan login. Tunggu 1 menit sebelum mencoba kembali.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(3)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    $message = 'Terlalu banyak pesan terkirim. Silakan tunggu 1 menit sebelum mengirim lagi.';

                    if ($request->expectsJson() || $request->is('api/*')) {
                        return response()->json([
                            'status'  => 'error',
                            'message' => $message,
                        ], 429, $headers);
                    }

                    return back()
                        ->withInput()
                        ->withErrors(['rate_limit' => $message]);
                });
        });

        if (class_exists(Scramble::class)) {
            Scramble::configure()
                ->withDocumentTransformers(function (OpenApi $openApi) {
                    $openApi->secure(
                        SecurityScheme::http('bearer', 'JWT')
                    );
                });
        }
    }
}
