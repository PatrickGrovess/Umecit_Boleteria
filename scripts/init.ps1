$ErrorActionPreference = 'Stop'

function New-Secret {
    $bytes = [byte[]]::new(24)
    [System.Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
    return [Convert]::ToHexString($bytes).ToLowerInvariant()
}

$rootEnv = Join-Path (Get-Location) '.env'
$backendEnv = Join-Path (Get-Location) 'backend\.env'
if (-not (Test-Path $rootEnv)) {
    $dbPassword = New-Secret
    $rootPassword = New-Secret
    $adminPassword = New-Secret
    @"
MYSQL_DATABASE=umecit_experience
MYSQL_USER=umecit_user
MYSQL_PASSWORD=$dbPassword
MYSQL_ROOT_PASSWORD=$rootPassword

ADMIN_EMAIL=admin@umecit.test
ADMIN_PASSWORD=$adminPassword
"@ | Set-Content -LiteralPath $rootEnv -Encoding utf8
}

if (-not (Test-Path $backendEnv)) {
    Copy-Item -LiteralPath (Join-Path (Get-Location) 'backend\.env.example') -Destination $backendEnv
}
$rootValues = @{}
Get-Content -LiteralPath $rootEnv | ForEach-Object {
    if ($_ -match '^([^#=]+)=(.*)$') { $rootValues[$matches[1]] = $matches[2] }
}
$contents = Get-Content -LiteralPath $backendEnv -Raw
$settings = @{
    APP_NAME='"UMECIT Experience"'; APP_ENV='local'; APP_DEBUG='true'; APP_URL='http://localhost:8080'; FRONTEND_URL='http://localhost:5173'
    DB_CONNECTION='mysql'; DB_HOST='mysql'; DB_PORT='3306'; DB_DATABASE=$rootValues['MYSQL_DATABASE']; DB_USERNAME=$rootValues['MYSQL_USER']; DB_PASSWORD=$rootValues['MYSQL_PASSWORD']
    SESSION_DRIVER='file'; SESSION_SAME_SITE='lax'; SESSION_SECURE_COOKIE='false'; CACHE_STORE='file'; QUEUE_CONNECTION='sync'; MAIL_MAILER='log'; FILESYSTEM_DISK='public'
    SANCTUM_STATEFUL_DOMAINS='localhost:5173,127.0.0.1:5173'
}
foreach ($key in $settings.Keys) {
    $line = "$key=$($settings[$key])"
    if ($contents -match "(?m)^$key=") { $contents = [regex]::Replace($contents, "(?m)^$key=.*$", [System.Text.RegularExpressions.MatchEvaluator]{ param($m) $line }) }
    else { $contents = $contents.TrimEnd() + "`n$line`n" }
}
Set-Content -LiteralPath $backendEnv -Value $contents -Encoding utf8
Write-Host 'Variables locales generadas. Las credenciales administrativas están en .env (no lo compartas ni lo subas a Git).'
