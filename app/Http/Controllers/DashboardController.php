<?php

namespace App\Http\Controllers;

use App\Models\ProductActivityLog;
use App\Models\Store;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $storeScope = Store::query()->orderBy('name');
        $accessible = $user->accessibleStoreIds();
        if ($accessible !== null) {
            if ($accessible->isEmpty()) {
                $storeScope->whereRaw('0 = 1');
            } else {
                $storeScope->whereIn('id', $accessible);
            }
        }

        $stats = [
            'stores' => (clone $storeScope)->count(),
            'users' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
            'failed_webhooks' => $user->constrainActivityByAssignedStores(
                WebhookLog::query()
                    ->where('status', 'failed')
                    ->where('created_at', '>=', now()->subDays(7))
            )->count(),
        ];

        $recentActivity = $user->constrainActivityByAssignedStores(
            ProductActivityLog::query()->with(['store', 'product'])
        )
            ->orderByDesc('changed_at')
            ->limit(15)
            ->get();

        $since = now()->subDays(7);
        $storesWithChanges = (clone $storeScope)
            ->whereHas('activityLogs', function ($q) use ($since) {
                $q->where('changed_at', '>=', $since);
            })
            ->withCount([
                'activityLogs as recent_changes_count' => function ($q) use ($since) {
                    $q->where('changed_at', '>=', $since);
                },
            ])
            ->orderByDesc('recent_changes_count')
            ->limit(10)
            ->get();

        $webhookFailures = $user->constrainActivityByAssignedStores(
            WebhookLog::query()->with('store')->where('status', 'failed')
        )
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $changeSummary = $user->constrainActivityByAssignedStores(
            ProductActivityLog::query()
                ->where('changed_at', '>=', now()->subDays(7))
                ->select('field_path', DB::raw('count(*) as c'))
                ->groupBy('field_path')
                ->orderByDesc('c')
                ->limit(10)
        )->get();

        return view('dashboard.index', compact(
            'stats',
            'recentActivity',
            'storesWithChanges',
            'webhookFailures',
            'changeSummary'
        ));
    }
}
