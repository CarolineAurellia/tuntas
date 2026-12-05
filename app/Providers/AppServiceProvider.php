<?php

namespace App\Providers;

use App\Models\Report;
use App\Models\VolunteerApplication;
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
        // Angka badge "Cek laporan" di sidebar petugas
        View::composer('partials.sidebar-petugas', function ($view): void {
            $view->with('waitingCount', Report::query()
                ->where('district', config('demo.unit.district'))
                ->where('status', 'menunggu')
                ->count());
            $view->with('pendingVolunteerCount', VolunteerApplication::query()->where('status', 'menunggu')->count());
        });

        // Angka badge "Nilai laporan" di sidebar relawan
        View::composer('partials.sidebar-warga', function ($view): void {
            $user = auth()->user();
            $view->with('volunteerQueueCount', $user?->isVolunteer() ? Report::volunteerQueueFor($user)->count() : 0);
        });
    }
}
