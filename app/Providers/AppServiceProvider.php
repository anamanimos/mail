<?php

namespace App\Providers;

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
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $swAddresses = collect();
            if ($user) {
                $query = \App\Models\Address::query()
                    ->with('user:id,name')
                    ->withCount('messages');
                if (! $user->isAdmin()) {
                    $query->where('user_id', $user->id);
                }
                $swAddresses = $query->orderByDesc('id')->get();
            }

            $swCurrentId = (int) (request('address_id') ?: 0);
            $swCurrent = $swCurrentId > 0 ? $swAddresses->firstWhere('id', $swCurrentId) : null;
            $view->with([
                'swAddresses' => $swAddresses,
                'swCurrentId' => $swCurrentId,
                'swCurrent' => $swCurrent,
                'swDomains' => \App\Models\MailDomain::activeDomains(),
                'swDefaultDomain' => \App\Models\MailDomain::defaultDomainName(),
            ]);
        });
    }
}
