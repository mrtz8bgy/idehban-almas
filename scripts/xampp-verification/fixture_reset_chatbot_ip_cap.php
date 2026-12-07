<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

// پاک‌کردن شمارنده سقف روزانه IP چت‌بات (فقط برای اجرای مکرر آزمون E2E در یک روز)
// usage: php fixture_reset_chatbot_ip_cap.php /path/to/app [ip ...]
$root = $argv[1] ?? getcwd();
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$ips = array_slice($argv, 2) ?: ['127.0.0.1', '::1'];
foreach ($ips as $ip) {
    $k = 'ai-chatbot-ip:'.hash('sha256', $ip).':'.now()->toDateString();
    echo $ip, ' count=', json_encode(Cache::get($k)), ' → cleared', PHP_EOL;
    Cache::forget($k);
}
