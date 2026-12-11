<?php

namespace App\Providers;

use App\Models\Agency;
use App\Models\AdminNotification;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Experience;
use App\Models\Hotel;
use App\Models\HomeContent;
use App\Models\PageHero;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Story;
use App\Models\Transport;
use App\Models\User;
use App\Observers\AdminActivityObserver;
use Illuminate\Support\Facades\View;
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
        foreach ([
            Agency::class,
            Booking::class,
            Coupon::class,
            Experience::class,
            Hotel::class,
            HomeContent::class,
            Package::class,
            PageHero::class,
            Payment::class,
            Story::class,
            Transport::class,
            User::class,
        ] as $model) {
            $model::observe(AdminActivityObserver::class);
        }

        View::composer('partials.admin-header', function ($view) {
            if (!auth()->check()) {
                $view->with(['notifications' => collect(), 'unreadCount' => 0]);
                return;
            }

            $userId = auth()->id();
            $notifications = AdminNotification::query()
                ->where(function ($query) use ($userId) {
                    $query->where('user_id', $userId)->orWhereNull('user_id');
                })
                ->orderByDesc('created_at')
                ->take(6)
                ->get();

            $unreadCount = AdminNotification::query()
                ->where(function ($query) use ($userId) {
                    $query->where('user_id', $userId)->orWhereNull('user_id');
                })
                ->where('is_read', false)
                ->count();

            $view->with([
                'notifications' => $notifications,
                'unreadCount' => $unreadCount,
            ]);
        });
    }
}
