<?php

// Desktop adapter: emit only a safe, user-facing result, never credentials.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function result(string $message, int $code = 0): never
{
    echo $message.PHP_EOL;
    exit($code);
}

try {
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (config('offline_pos.mode') !== 'local') {
        result('Setup required: ask your installer to enable local POS mode.', 1);
    }
    $url = (string) config('offline_pos.remote_url');
    if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
        || str_contains($url, 'your-') || !config('offline_pos.sync_token')) {
        result('Setup required: ask your installer to check the hosted address and sync token.', 1);
    }
    $pending = fn () => DB::table('pos_orders')->where(fn ($q) => $q
        ->whereNull('sync_status')->orWhereIn('sync_status', ['pending', 'failed']))->count();
    $remaining = $pending();
    if (in_array('--check', $argv, true)) {
        result('Setup check passed. Pending sales: '.$remaining.'. No sales were uploaded.');
    }
    $uploaded = 0;
    while ($remaining > 0) {
        $code = Artisan::call('pos:sync-offline-sales', ['--limit' => 25]);
        $after = $pending();
        $uploaded += max(0, $remaining - $after);
        if ($code !== 0 || $after >= $remaining) {
            result('Sync could not finish. '.$after.' sales still need syncing. Your local sales are saved. Check the internet connection and try again. If this keeps happening, contact your installer.', 1);
        }
        $remaining = $after;
    }
    if (DB::table('pos_orders')->where('sync_status', 'syncing')->exists()) {
        result('Some sales are still marked as syncing. If no other sync is running, ask your installer to check them. Your local sales are saved.', 1);
    }
    result($uploaded > 0 ? 'Sync complete. '.$uploaded.' sales uploaded. All sales are up to date.' : 'All sales are already up to date.');
} catch (Throwable $e) {
    result('Sync could not run. Make sure MySQL is running in XAMPP, then try again. If this keeps happening, contact your installer. Your local sales are saved.', 1);
}
