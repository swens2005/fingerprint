<#
.SYNOPSIS
    Runs Fingerprint on this PC at http://127.0.0.1:8003, with no env file.

.DESCRIPTION
    From the repo root:

        powershell -ExecutionPolicy Bypass -File scripts\run-local.ps1

    Everything that belongs to you is kept in one data folder outside the
    repo (docs/decisions/0001-real-data-stays-local.md). By default that is
    %LOCALAPPDATA%\Fingerprint\app:
    - fingerprint.sqlite: the database.
    - storage\: uploaded files, logs, cache.
    - app.key: the app key, generated once.
    - owner.key: your local login, asked once. Only the bcrypt hash is
      kept. Delete the file to choose a new login.

    The script refuses a data folder inside the repo or inside a OneDrive
    folder: synced folders can corrupt a database that is in use, and the
    data should not leave this PC.

    It migrates, creates or updates your account, builds the front end if
    needed and starts the server. Stop it with Ctrl+C.

    -DataDir <folder> uses another data folder, for example a throwaway
    copy while developing. -Port picks another port. -NoBrowser does not
    open the browser.
#>

param(
    [string] $DataDir = (Join-Path $env:LOCALAPPDATA 'Fingerprint\app'),
    [int] $Port = 8003,
    [switch] $NoBrowser
)

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root

$DataDir = [IO.Path]::GetFullPath($DataDir)
$rootWithSlash = $root.TrimEnd('\') + '\'
if (($DataDir + '\').StartsWith($rootWithSlash, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'The data folder may not be inside the repo.'
}
foreach ($synced in @($env:OneDrive, $env:OneDriveConsumer, $env:OneDriveCommercial)) {
    if ($synced -and ($DataDir + '\').StartsWith($synced.TrimEnd('\') + '\', [StringComparison]::OrdinalIgnoreCase)) {
        throw 'The data folder may not be inside OneDrive.'
    }
}

$database = Join-Path $DataDir 'fingerprint.sqlite'
$keyFile = Join-Path $DataDir 'app.key'
$ownerFile = Join-Path $DataDir 'owner.key'
$storage = Join-Path $DataDir 'storage'

foreach ($folder in @(
        'app\private', 'framework\cache\data', 'framework\sessions',
        'framework\testing', 'framework\views', 'logs')) {
    New-Item -ItemType Directory -Force (Join-Path $storage $folder) | Out-Null
}

if (-not (Test-Path $database)) { New-Item -ItemType File $database | Out-Null }

if (-not (Test-Path $keyFile)) {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    [IO.File]::WriteAllText($keyFile, 'base64:' + [Convert]::ToBase64String($bytes))
}

if (-not (Test-Path $ownerFile)) {
    Write-Host 'First run: choose your local Fingerprint login (only used on this PC).'
    $name = (Read-Host 'Your name').Trim()
    $email = (Read-Host 'Email').Trim()
    $secure = Read-Host 'Password (hidden)' -AsSecureString
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { $password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
    if ([string]::IsNullOrEmpty($name) -or [string]::IsNullOrEmpty($email) -or [string]::IsNullOrEmpty($password)) {
        throw 'Name, email and password are all needed.'
    }

    # The password goes to PHP on stdin, never on the command line.
    $psi = New-Object Diagnostics.ProcessStartInfo 'php', '-r "echo password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT, [''cost'' => 12]);"'
    $psi.UseShellExecute = $false
    $psi.RedirectStandardInput = $true
    $psi.RedirectStandardOutput = $true
    $process = [Diagnostics.Process]::Start($psi)
    $stdin = New-Object IO.StreamWriter($process.StandardInput.BaseStream, (New-Object Text.UTF8Encoding $false))
    $stdin.Write($password)
    $stdin.Close()
    $hash = $process.StandardOutput.ReadToEnd().Trim()
    $process.WaitForExit()
    if ($hash -notmatch '^\$2y\$12\$') { throw 'Hashing the password failed.' }

    [IO.File]::WriteAllLines($ownerFile, @($name, $email, $hash))
}

$owner = [IO.File]::ReadAllLines($ownerFile)
if ($owner.Count -lt 3) { throw "owner.key is not complete. Delete $ownerFile and run this again." }

$env:APP_NAME = 'Fingerprint'
$env:APP_ENV = 'local'
$env:APP_DEBUG = 'true'
$env:APP_URL = "http://127.0.0.1:$Port"
$env:APP_KEY = [IO.File]::ReadAllText($keyFile).Trim()
$env:LARAVEL_STORAGE_PATH = $storage
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $database
$env:SESSION_DRIVER = 'database'
$env:CACHE_STORE = 'database'
$env:LOG_CHANNEL = 'single'
$env:OWNER_NAME = $owner[0]
$env:OWNER_EMAIL = $owner[1]
$env:OWNER_PASSWORD_HASH = $owner[2]

php artisan migrate --force --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Migrations failed.' }
php artisan fingerprint:owner
if ($LASTEXITCODE -ne 0) { throw 'Setting up your account failed.' }
# General categories and rules, only when there are none yet.
php artisan fingerprint:rules starter
if ($LASTEXITCODE -ne 0) { throw 'Installing the starter categories failed.' }

if (-not (Test-Path (Join-Path $root 'public\build\manifest.json'))) {
    npm run build
    if ($LASTEXITCODE -ne 0) { throw 'The build failed.' }
}

# PHP's built-in server breaks when the sockets extension is loaded (the
# test tools need it, the server does not). Serve with a copy of php.ini
# that leaves it out.
$phpArgs = @()
$loadedIni = (php -r 'echo php_ini_loaded_file();')
if ($loadedIni -and (Select-String -Path $loadedIni -Pattern '^\s*extension\s*=\s*(php_)?sockets' -Quiet)) {
    $serverIni = Join-Path $DataDir 'php-server.ini'
    (Get-Content $loadedIni) |
        Where-Object { $_ -notmatch '^\s*extension\s*=\s*(php_)?sockets' } |
        Set-Content -Encoding ascii $serverIni
    $phpArgs = @('-c', $serverIni)
}

Write-Host "`nFingerprint is running at $($env:APP_URL) (Ctrl+C to stop)." -ForegroundColor Cyan
if (-not $NoBrowser) { Start-Process $env:APP_URL }

$router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
Set-Location (Join-Path $root 'public')
php @phpArgs -S "127.0.0.1:$Port" $router
