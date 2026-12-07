<#
  بررسی آمادگی ایده‌بان الماس روی XAMPP 8.2 ویندوز — فقط خواندنی (هیچ فایلی را تغییر نمی‌دهد، هیچ داده‌ای نمی‌سازد)
  Read-only readiness check for Idehban Almas on Windows XAMPP 8.2.

  اجرا (PowerShell، در پوشه پروژه):
    powershell -ExecutionPolicy Bypass -File scripts\xampp-verification\check-xampp-windows.ps1
  پارامترها:
    -Xampp   C:\xampp8.2                              (ریشه XAMPP)
    -App     C:\xampp8.2\htdocs\idehban-almas         (ریشه پروژه)
    -BaseUrl http://localhost/idehban-almas/public    (باید با APP_URL یکی باشد)
#>
param(
    [string]$Xampp = 'C:\xampp8.2',
    [string]$App = 'C:\xampp8.2\htdocs\idehban-almas',
    [string]$BaseUrl = 'http://localhost/idehban-almas/public'
)

$ErrorActionPreference = 'Continue'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$script:fail = 0; $script:warn = 0
function Ok($m)   { Write-Host "  [OK]   $m" -ForegroundColor Green }
function Bad($m)  { Write-Host "  [FAIL] $m" -ForegroundColor Red; $script:fail++ }
function Warn($m) { Write-Host "  [WARN] $m" -ForegroundColor Yellow; $script:warn++ }
function Section($m) { Write-Host "`n== $m ==" -ForegroundColor Cyan }

$php = Join-Path $Xampp 'php\php.exe'
$dump = Join-Path $Xampp 'mysql\bin\mysqldump.exe'
$mysql = Join-Path $Xampp 'mysql\bin\mysql.exe'

Section '1) PHP'
if (-not (Test-Path $php)) { Bad "php.exe not found: $php"; exit 1 }
$ver = & $php -r 'echo PHP_VERSION;'
if ([version]$ver -ge [version]'8.2.0') { Ok "PHP $ver" } else { Bad "PHP $ver (need >= 8.2)" }
$mods = (& $php -m) -join ' '
foreach ($e in 'openssl','pdo_mysql','mbstring','fileinfo','curl','zip','gd','intl','bcmath','tokenizer','xml','ctype','dom') {
    if ($mods -match "(?i)\b$e\b") { Ok "ext $e" } else { Bad "ext $e missing — enable extension=$e in $Xampp\php\php.ini" }
}
$ini = & $php -r 'echo ini_get("upload_max_filesize")."|".ini_get("post_max_size")."|".ini_get("memory_limit")."|".ini_get("max_execution_time")."|".ini_get("curl.cainfo")."|".ini_get("openssl.cafile");'
$p = $ini -split '\|'
Ok "upload_max_filesize=$($p[0]) post_max_size=$($p[1]) memory_limit=$($p[2]) max_execution_time=$($p[3])"
if ($p[4] -or $p[5]) { Ok "CA bundle: curl.cainfo='$($p[4])' openssl.cafile='$($p[5])'" } else { Warn 'curl.cainfo/openssl.cafile not set — HTTPS calls to OpenAI may fail with "SSL certificate problem". Set curl.cainfo to a cacert.pem (e.g. C:\xampp8.2\apache\bin\curl-ca-bundle.crt)' }
$tls = & $php -r '$c=curl_init("https://api.openai.com/v1/models");curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_NOBODY=>1,CURLOPT_TIMEOUT=>10]);curl_exec($c);echo curl_getinfo($c,CURLINFO_HTTP_CODE)."|".curl_error($c);'
$t = $tls -split '\|', 2
if ($t[0] -eq '401') { Ok 'TLS to api.openai.com works (401 without key = expected)' }
elseif ($t[0] -eq '0') { Warn "Cannot reach api.openai.com: $($t[1]) (network/filter/CA)" }
else { Warn "api.openai.com answered HTTP $($t[0])" }

Section '2) MariaDB / MySQL'
if (Test-Path $mysql) { Ok ((& $mysql --version) -join ' ') } else { Warn "mysql.exe not found: $mysql" }
if (Test-Path $dump) { Ok "mysqldump: $dump  ->  set DB_MYSQLDUMP_PATH=$dump in .env" } else { Bad "mysqldump.exe not found: $dump (backup:run will fail)" }
$listen = Get-NetTCPConnection -State Listen -LocalPort 3306 -ErrorAction SilentlyContinue
if ($listen) { Ok 'port 3306 listening' } else { Bad 'nothing listening on 3306 — start MySQL in XAMPP Control Panel' }

Section '3) Project files'
if (-not (Test-Path (Join-Path $App 'artisan'))) { Bad "artisan not found in $App"; exit 1 }
$envFile = Join-Path $App '.env'
if (-not (Test-Path $envFile)) { Bad '.env missing (copy .env.example, then php artisan key:generate)' } else {
    $envTxt = Get-Content $envFile -Raw -Encoding UTF8
    function EnvVal($k) { if ($envTxt -match "(?m)^\s*$k\s*=\s*(.*)$") { return $Matches[1].Trim().Trim('"') } return '' }
    if ((EnvVal 'APP_KEY') -match '^base64:') { Ok 'APP_KEY set' } else { Bad 'APP_KEY empty — php artisan key:generate' }
    if ((EnvVal 'DB_CONNECTION') -in 'mysql','mariadb') { Ok "DB_CONNECTION=$(EnvVal 'DB_CONNECTION') DB_DATABASE=$(EnvVal 'DB_DATABASE')" } else { Warn "DB_CONNECTION=$(EnvVal 'DB_CONNECTION') (expected mysql)" }
    $appUrl = (EnvVal 'APP_URL').TrimEnd('/')
    if ($appUrl -eq $BaseUrl.TrimEnd('/')) { Ok "APP_URL=$appUrl" } else { Warn "APP_URL='$appUrl' differs from -BaseUrl '$BaseUrl' (links, OAuth issuer, MCP URL use APP_URL)" }
    if ((EnvVal 'APP_DEBUG') -eq 'true') { Warn 'APP_DEBUG=true (fine locally, MUST be false in production)' }
    if (-not (EnvVal 'DB_MYSQLDUMP_PATH')) { Warn 'DB_MYSQLDUMP_PATH not set — backup:run relies on mysqldump being on PATH' }
}
foreach ($d in 'vendor\autoload.php', '.htaccess', 'public\.htaccess', 'public\build\manifest.json') {
    if (Test-Path (Join-Path $App $d)) { Ok $d } else { Bad "$d missing" }
}
foreach ($d in 'storage\logs', 'storage\framework\cache', 'storage\framework\sessions', 'storage\framework\views', 'bootstrap\cache') {
    $full = Join-Path $App $d
    try { $f = Join-Path $full ('.wtest-' + [guid]::NewGuid()); Set-Content $f 'x' -ErrorAction Stop; Remove-Item $f; Ok "writable $d" } catch { Bad "not writable: $d" }
}
if (Test-Path (Join-Path $App 'public\storage')) { Ok 'public\storage link exists' } else { Warn 'public\storage missing — php artisan storage:link (as Administrator)' }

Section '4) Artisan'
Push-Location $App
$mig = & $php artisan migrate:status 2>&1 | Out-String
if ($LASTEXITCODE -eq 0) { if ($mig -match 'Pending') { Warn 'pending migrations — php artisan migrate' } else { Ok 'all migrations ran' } } else { Bad "migrate:status failed: $($mig.Substring(0,[Math]::Min(300,$mig.Length)))" }
$about = & $php artisan about --only=environment 2>&1 | Out-String
if ($LASTEXITCODE -eq 0) { Ok 'artisan about OK' } else { Bad 'artisan about failed' }
$tz = & $php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("app.timezone")."|".Illuminate\Support\Facades\DB::selectOne("select @@session.time_zone tz, now() n")->tz."|".Illuminate\Support\Facades\DB::selectOne("select now() n")->n."|".now()->format("Y-m-d H:i:s");' 2>&1
$z = $tz -split '\|'
if ($z.Count -ge 4) { Ok "app tz=$($z[0])  db session tz=$($z[1])  db now()=$($z[2])  app now()=$($z[3])  (see docs/24 §timezone)" } else { Warn "timezone probe failed: $tz" }
Pop-Location

Section '5) HTTP through Apache'
function Probe($path, $expect, $label) {
    try { $r = Invoke-WebRequest -Uri ($BaseUrl + $path) -UseBasicParsing -MaximumRedirection 0 -TimeoutSec 15 -ErrorAction Stop; $code = [int]$r.StatusCode }
    catch { $code = if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 } }
    if ($expect -contains $code) { Ok "$label -> $code" } else { Bad "$label -> $code (expected $($expect -join '/'))" }
}
Probe '/' @(200) 'home page'
Probe '/login' @(200) 'login page'
Probe '/admin' @(302) 'admin redirects guests to login'
Probe '/.well-known/oauth-authorization-server' @(200) 'OAuth metadata'
Probe '/ai/chatbot/session' @(200, 503) 'chatbot session (503 = disabled, OK)'
# project root (one level above /public) must never expose secrets
$root = $BaseUrl -replace '/public/?$', ''
foreach ($s in '/.env', '/.git/config', '/storage/logs/laravel.log', '/composer.json') {
    try { $r = Invoke-WebRequest -Uri ($root + $s) -UseBasicParsing -MaximumRedirection 0 -TimeoutSec 10 -ErrorAction Stop; $code = [int]$r.StatusCode; $body = $r.Content }
    catch { $code = if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 }; $body = '' }
    if ($code -eq 200 -and $body -match 'APP_KEY|\[core\]|local\.ERROR|"require"') { Bad "EXPOSED: $root$s (root .htaccess missing or AllowOverride None)" } else { Ok "$s not exposed ($code)" }
}

Write-Host "`nResult: $script:fail failure(s), $script:warn warning(s)" -ForegroundColor $(if ($script:fail) { 'Red' } elseif ($script:warn) { 'Yellow' } else { 'Green' })
exit [int]($script:fail -gt 0)
