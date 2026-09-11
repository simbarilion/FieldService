<?php

namespace App\Providers;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Services\Push\NullPushTransport;
use App\Services\Push\PushTransport;
use App\Services\Push\WebPushTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PushTransport::class, function () {
            if (! filled(config('webpush.vapid_public')) || ! filled(config('webpush.vapid_private'))) {
                return new NullPushTransport;
            }

            return new WebPushTransport;
        });
    }

    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction(
                'mb_lower',
                fn (?string $value): string => mb_strtolower((string) $value, 'UTF-8'),
            );
        }
    }
}
