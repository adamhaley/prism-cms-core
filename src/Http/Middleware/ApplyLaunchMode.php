<?php

declare(strict_types=1);

namespace PrismCms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PrismCms\Enums\LaunchMode;
use PrismCms\Launch\PreviewAccess;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the launch mode to every web request: in `gate`, a coming-soon page for visitors;
 * in `gate` and `noindex`, a header that keeps every response out of search engines. The
 * admin panel, Livewire, the preview link and robots.txt always pass the gate, as do signed-in
 * users and browsers holding the preview cookie.
 */
class ApplyLaunchMode
{
    private const array AlwaysOpenRoutes = ['prism.preview', 'prism.robots'];

    public function handle(Request $request, Closure $next): Response
    {
        $mode = LaunchMode::current();

        $response = $mode === LaunchMode::Gate && ! $this->passesGate($request)
            ? response()->view('prism::coming-soon', [], 503)->header('Retry-After', '86400')
            : $next($request);

        if ($mode !== LaunchMode::Live) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function passesGate(Request $request): bool
    {
        $routeName = (string) $request->route()?->getName();

        return str_starts_with($routeName, 'filament.')
            || str_contains($routeName, 'livewire.')
            || in_array($routeName, self::AlwaysOpenRoutes, true)
            || $request->user() !== null
            || PreviewAccess::granted($request);
    }
}
