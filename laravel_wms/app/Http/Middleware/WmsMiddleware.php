<?php

namespace App\Http\Middleware;

use Closure;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\WMS\WmsController;

class WmsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
         if (auth()->check()) {
            $userId = auth()->id();
            $wmsController = new WmsController();
            $userMenus = $wmsController->getUserMenusData($userId);

            Inertia::share('userMenus', $userMenus);
        }

        return $next($request);
    }
}
