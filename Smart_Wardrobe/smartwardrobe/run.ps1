param(
    [int]$Port = 8000,
    [string]$PhpPath = $env:PHP_PATH
)

$PhpFallback = 'C:\Users\vhars\Downloads\php-8.5.6-Win32-vs17-x64\php.exe'

if (-not $PhpPath) {
    $phpCmd = Get-Command php -ErrorAction SilentlyContinue
    if ($phpCmd) {
        $PhpPath = $phpCmd.Source
    } elseif (Test-Path $PhpFallback) {
        $PhpPath = $PhpFallback
    }
}

if (-not $PhpPath -or -not (Test-Path $PhpPath)) {
    Write-Host "PHP executable not found."
    Write-Host "Install PHP and add it to PATH, or set the environment variable PHP_PATH to the php.exe location."
    Write-Host "Example: `$env:PHP_PATH = 'C:\\Users\\vhars\\Downloads\\php-8.5.6-Win32-vs17-x64\\php.exe'"
    exit 1
}

$PhpDir = Split-Path -Parent $PhpPath
$PhpExtDir = Join-Path $PhpDir 'ext'

Write-Host "Verifying PHP driver support from $PhpPath"
$modules = & "$PhpPath" -c "$PSScriptRoot\php.ini" -m 2>&1
if ($modules -notmatch 'pdo_mysql') {
    Write-Host "ERROR: pdo_mysql was not loaded."
    Write-Host "The selected PHP installation does not have PDO MySQL support enabled."
    Write-Host "Set PHP_PATH to the correct php.exe and retry."
    exit 1
}

Write-Host "Starting PHP built-in server at http://localhost:$Port"
& "$PhpPath" -c "$PSScriptRoot\php.ini" -d extension_dir="$PhpExtDir" -S "localhost:$Port" -t "$PSScriptRoot"
