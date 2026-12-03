<?php
// CLI only: credentials arrive on stdin, never in command-line arguments or logs.
if (PHP_SAPI !== 'cli') { exit(1); }
$install = __DIR__;
$root = $install.'/app';
try {
    $input = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', stream_get_contents(STDIN)), true, 512, JSON_THROW_ON_ERROR);
    foreach (['shop', 'branch', 'name', 'email', 'password'] as $field) {
        if (empty($input[$field]) || !is_string($input[$field])) { throw new RuntimeException('Complete all required setup fields.'); }
    }
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['password']) < 12) {
        throw new RuntimeException('Enter a valid email and a password of at least 12 characters.');
    }
    if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $input['branch'])) { throw new RuntimeException('Branch code must use letters, numbers, hyphens or underscores.'); }
    $url = rtrim($input['remote'] ?? '', '/');
    if ($url && (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https')) { throw new RuntimeException('The hosted address must start with https://.'); }
    if (is_file($install.'/data/configured')) { throw new RuntimeException('Setup is already complete. Sign in to manage users and shop settings.'); }
    $secret = trim(file_get_contents($install.'/data/db-secret'));
    $db = new PDO('mysql:host=127.0.0.1;port=33067;charset=utf8mb4', 'root', $secret, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE DATABASE IF NOT EXISTS onjecasa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    if (!is_file($root.'/.env')) {
        $password = bin2hex(random_bytes(32));
        $db->exec("CREATE USER IF NOT EXISTS 'onjecasa'@'127.0.0.1' IDENTIFIED BY ".$db->quote($password));
        $db->exec("ALTER USER 'onjecasa'@'127.0.0.1' IDENTIFIED BY ".$db->quote($password));
        $db->exec("GRANT ALL PRIVILEGES ON onjecasa.* TO 'onjecasa'@'127.0.0.1'");
        $settings = [
            'APP_NAME' => $input['shop'], 'APP_ENV' => 'production', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8000', 'APP_TIMEZONE' => 'Africa/Accra',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '33067', 'DB_DATABASE' => 'onjecasa',
            'DB_USERNAME' => 'onjecasa', 'DB_PASSWORD' => $password, 'SESSION_DRIVER' => 'file', 'SESSION_SECURE_COOKIE' => 'false',
            'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'log', 'LOG_CHANNEL' => 'single',
            'LOG_LEVEL' => 'warning', 'FILESYSTEM_DISK' => 'public', 'OFFLINE_POS_MODE' => 'local',
            'OFFLINE_POS_REMOTE_URL' => $url, 'OFFLINE_POS_SYNC_TOKEN' => $input['token'] ?? '',
            'OFFLINE_POS_SOURCE_ID' => 'ONJECASA-'.bin2hex(random_bytes(12)),
            'PAYSTACK_PUBLIC_KEY' => '', 'PAYSTACK_SECRET_KEY' => '',
        ];
        $env = '';
        foreach ($settings as $key => $value) {
            if (preg_match('/[\r\n\x00]/', $value)) { throw new RuntimeException('Setup values cannot contain line breaks.'); }
            $env .= $key.'="'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"'.PHP_EOL;
        }
        file_put_contents($root.'/.env', $env, LOCK_EX);
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]) !== 0) { throw new RuntimeException('Database setup failed. Contact your installer.'); }
    if (Illuminate\Support\Facades\DB::table('users')->exists()) { throw new RuntimeException('This database already has users. Setup will not replace them. Contact your installer.'); }
    Illuminate\Support\Facades\DB::transaction(function () use ($input) {
        $branch = App\Models\Branch::where('code', 'MAIN')->firstOrFail();
        $branch->update(['name' => $input['shop'], 'code' => strtoupper($input['branch']), 'address' => null]);
        $user = new App\Models\User;
        $user->forceFill(['name' => $input['name'], 'email' => strtolower($input['email']), 'password' => Illuminate\Support\Facades\Hash::make($input['password']), 'role' => 'superadmin', 'is_admin' => 2, 'is_active' => true, 'email_verified_at' => now()])->save();
        $user->branches()->sync([$branch->id]);
        foreach (['system_name' => $input['shop'], 'receipt_header' => $input['shop'], 'receipt_footer' => 'Thank you for shopping with us.'] as $key => $value) {
            Illuminate\Support\Facades\DB::table('pos_settings')->updateOrInsert(['key' => $key], ['value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    });
    file_put_contents($install.'/data/configured', date(DATE_ATOM));
    echo 'Setup complete. Open ONJECASA and sign in with your new administrator account.';
} catch (Throwable $e) {
    // Do not leak credentials or SQL in end-user diagnostics.
    echo $e instanceof RuntimeException && !$e instanceof PDOException && !$e instanceof Illuminate\Database\QueryException
        ? $e->getMessage() : 'Setup could not finish. Check the local database and contact your installer.';
    exit(1);
}
