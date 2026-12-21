<?php

use App\Jobs\PruneGuestCarts;
use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. On a server add ONE cron entry:
|   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
*/

Schedule::job(new PruneGuestCarts)->daily();
Schedule::command('auth:clear-resets')->daily();
