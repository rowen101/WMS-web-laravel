<?php

namespace App\Http\Middleware;

use App\Models\Core\Menu;
use App\Models\Wms\WmWarehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

       $tenureWarning = null;
        $tenureWarningAcknowledged = false;

        // Check if warning has been acknowledged in this session
        if ($request->session()->has('tenure_warning_acknowledged')) {
            $tenureWarningAcknowledged = true;
        }
        // Calculate tenure warning directly from user data
        if ($user && $user->user_date && $user->tenure && $user->tenure > 0 && !$tenureWarningAcknowledged) {
            $expiryDate = Carbon::parse($user->user_date)->addDays($user->tenure);
            $daysRemaining = Carbon::today()->diffInDays($expiryDate, false);

            if ($daysRemaining <= 7 && $daysRemaining >= 0) {
                $tenureWarning = [
                    'days' => $daysRemaining,
                    'expiry_date' => $expiryDate->format('Y-m-d'),
                    'user_date' => $user->user_date,
                    'tenure' => $user->tenure
                ];
            }
        }

        $warehouse = null;
        if ($user && isset($user->warehouse_id) && $user->warehouse_id) {
            $warehouse = WmWarehouse::select('id', 'code', 'description', 'warehouse_type')
                ->where('id', $user->warehouse_id)
                ->first();
        }

        $menus = collect();
        if ($user) {
            $userId = $user->id;

            $applyPermissions = function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->whereExists(function ($sub) use ($userId) {
                        $sub->select(DB::raw(1))
                            ->from('core_usermenus')
                            ->whereColumn('core_usermenus.menu_id', 'core_menu.id')
                            ->where('core_usermenus.user_id', $userId)
                            ->where('core_usermenus.is_active', 1);
                    });
                });
            };

            $menuQuery = Menu::select('core_menu.*')
                ->where('core_menu.is_active', 1)
                ->where('core_menu.parent_id', 0);

            $applyPermissions($menuQuery);

            $menus = $menuQuery->orderBy('core_menu.sort_order', 'ASC')->get();

            $menus->each(function ($menuItem) use ($userId, $applyPermissions) {
                $subMenuQuery = Menu::select('core_menu.*')
                    ->where('core_menu.is_active', 1)
                    ->where('core_menu.parent_id', $menuItem->id);

                $applyPermissions($subMenuQuery);

                $menuItem->setAttribute('submenus', $subMenuQuery->orderBy('core_menu.sort_order', 'ASC')->get());
            });
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'warehouse' => $warehouse,
                'menus' => $menus,
            ],
            'session' => [
                'lifetime' => config('session.lifetime'),
            ],
            'navigation' => [
                'breadcrumbs' => $this->getBreadcrumbs($request),
            ],

            'flash' => [

                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'message' => fn () => $request->session()->get('message'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'data' => fn () => $request->session()->get('data'),
            ],
            'tenure_warning' => $tenureWarning,
            'tenure_warning_acknowledged' => $tenureWarningAcknowledged,
        ];
    }

    /**
     * Generate breadcrumbs similar to laravel-admin-core.
     */
    protected function getBreadcrumbs(Request $request): array
    {
        // ... keep your existing breadcrumb code ...
        if (!$request->isMethod('get')) {
            return [];
        }

        if (class_exists(\Diglactic\Breadcrumbs\Breadcrumbs::class)) {
            try {
                $crumbs = \Diglactic\Breadcrumbs\Breadcrumbs::generate();
                return array_map(function ($item) {
                    return [
                        'title' => $item->title,
                        'url' => property_exists($item, 'url') ? $item->url : null,
                    ];
                }, $crumbs);
            } catch (\Throwable $e) {
                // Fall through
            }
        }

        $path = trim($request->path(), '/');
        if ($path === '') {
            return [];
        }

        $segments = explode('/', $path);
        $accumulated = '';
        $items = [];
        $count = count($segments);
        foreach ($segments as $index => $segment) {
            $accumulated .= '/' . $segment;
            $title = ucwords(str_replace(['-', '_'], ' ', $segment));
            $items[] = [
                'title' => $title,
                'url' => $index < $count - 1 ? url($accumulated) : null,
            ];
        }
        return $items;
    }
}
