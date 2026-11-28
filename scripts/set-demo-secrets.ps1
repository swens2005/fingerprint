<#
.SYNOPSIS
    Sets the GitHub Actions secrets the public demo's deploy needs
    (story 22, docs/decisions/0007-publishing-the-demo.md).

.DESCRIPTION
    First, in cPanel > MySQL Databases: create a database and a user for
    the demo, both with "demo" in the name, and give the user ALL
    PRIVILEGES on that database. Then run this yourself, in your own
    terminal, from the repo root:

        powershell -ExecutionPolicy Bypass -File scripts\set-demo-secrets.ps1

    It asks for the web host's FTP account and for the demo database's
    name, user and password. It makes a new app key and deploy token,
    fills in .env.production.example and sends everything to GitHub as
    FTP_SERVER, FTP_USERNAME, FTP_PASSWORD, ENV_FINGERPRINT_DEMO and
    DEPLOY_TOKEN. No value is printed or saved. The next push to main
    then publishes the demo.
#>

$ErrorActionPreference = 'Stop'
$repo = 'swens2005/fingerprint'
$template = Join-Path $PSScriptRoot '..\.env.production.example'

function Read-Plain([string] $prompt) {
    $value = Read-Host -Prompt $prompt
    if ([string]::IsNullOrWhiteSpace($value)) { throw "$prompt cannot be empty." }
    return $value.Trim()
}

function Read-Secret([string] $prompt) {
    $secure = Read-Host -Prompt $prompt -AsSecureString
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { $value = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
    if ([string]::IsNullOrEmpty($value)) { throw "$prompt cannot be empty." }
    return $value
}

function New-RandomBytes([int] $count) {
    $bytes = New-Object byte[] $count
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return , $bytes
}

# Sends the value on stdin, so it never appears in the process list.
function Set-RepoSecret([string] $name, [string] $value) {
    $psi = New-Object Diagnostics.ProcessStartInfo 'gh', "secret set $name --repo $repo"
    $psi.UseShellExecute = $false
    $psi.RedirectStandardInput = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $process = [Diagnostics.Process]::Start($psi)
    $stdin = New-Object IO.StreamWriter($process.StandardInput.BaseStream, (New-Object Text.UTF8Encoding $false))
    $stdin.Write($value)
    $stdin.Close()
    $errors = $process.StandardError.ReadToEnd()
    $process.WaitForExit()
    if ($process.ExitCode -ne 0) { throw "Setting $name failed: $errors" }
    Write-Host "  set $name" -ForegroundColor Green
}

gh auth status *> $null
if ($LASTEXITCODE -ne 0) { throw 'Log in to GitHub first: gh auth login' }

$existing = @(gh secret list --repo $repo --json name --jq '.[].name')
if ($existing -contains 'ENV_FINGERPRINT_DEMO') {
    Write-Warning 'The demo secrets already exist. Running this again gives the demo a new app key (visitors are signed out; nothing else is lost).'
    if ((Read-Host 'Type REPLACE to continue') -ne 'REPLACE') { Write-Host 'Nothing changed.'; exit 0 }
}

$ftp = $null
$haveFtp = ($existing -contains 'FTP_SERVER') -and ($existing -contains 'FTP_USERNAME') -and ($existing -contains 'FTP_PASSWORD')
if ($haveFtp -and (Read-Host "`nThe FTP secrets already exist. Type NEW to enter them again, or press Enter to keep them") -ne 'NEW') {
    Write-Host 'Keeping the FTP secrets.'
}
else {
    Write-Host "`nThe web host's FTP account (the one that logs in to the home folder)."
    $ftp = [ordered] @{
        FTP_SERVER   = Read-Plain 'FTP server'
        FTP_USERNAME = Read-Plain 'FTP user'
        FTP_PASSWORD = Read-Secret 'FTP password (hidden)'
    }
}

Write-Host "`nThe DEMO's database (cPanel > MySQL Databases, with its prefix)."
Write-Host 'The demo empties its database every night: never give it another one.' -ForegroundColor Yellow
$values = [ordered] @{
    DB_DATABASE = Read-Plain 'Demo database name'
    DB_USERNAME = Read-Plain 'Demo database user'
    DB_PASSWORD = Read-Secret 'Demo database password (hidden)'
}

if ($values.DB_DATABASE -notmatch 'demo') {
    throw 'The demo database name must contain "demo", so no other database can be emptied by mistake.'
}

$values.APP_KEY = 'base64:' + [Convert]::ToBase64String((New-RandomBytes 32))
$values.DEPLOY_TOKEN = -join ((New-RandomBytes 32) | ForEach-Object { $_.ToString('x2') })

foreach ($key in @($values.Keys)) {
    if ($values[$key].Contains("'")) { throw "$key contains a single quote ('), which the env file can't hold. Pick a value without one." }
}

$lines = foreach ($line in Get-Content -LiteralPath $template) {
    if ($line -match '^([A-Z_]+)=\s*$' -and $values.Contains($Matches[1])) {
        "$($Matches[1])='$($values[$Matches[1]])'"
    }
    else { $line }
}

Write-Host "`nSending the demo's secrets to $repo ..."
if ($null -ne $ftp) {
    foreach ($name in $ftp.Keys) { Set-RepoSecret $name $ftp[$name] }
}
Set-RepoSecret 'ENV_FINGERPRINT_DEMO' ($lines -join "`n")
Set-RepoSecret 'DEPLOY_TOKEN' $values.DEPLOY_TOKEN

Write-Host "`nDone. Tell Claude the demo secrets are set; nothing secret was shown or saved." -ForegroundColor Cyan
