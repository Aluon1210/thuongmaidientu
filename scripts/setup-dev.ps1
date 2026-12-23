<#
    Cai dat moi truong dev cho du an khoinghiep. Chay lai bao nhieu lan cung duoc:
    buoc nao da xong se duoc bo qua.

    Cach chay (mo PowerShell tai thu muc du an):
        powershell -ExecutionPolicy Bypass -File .\scripts\setup-dev.ps1

    Tuy chon:
        -SiteName ten       Ten mien .test (mac dinh: khoinghiep -> http://khoinghiep.test)
        -SkipFilament       Khong cai Filament
        -SkipGit            Khong tao repo Git / commit
#>
[CmdletBinding()]
param(
    [string]$SiteName = 'khoinghiep',
    [switch]$SkipFilament,
    [switch]$SkipGit
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

function Write-Step([string]$Message) { Write-Host "`n==> $Message" -ForegroundColor Cyan }
function Write-Ok([string]$Message)   { Write-Host "    OK  $Message" -ForegroundColor Green }
function Write-Note([string]$Message) { Write-Host "    !!  $Message" -ForegroundColor Yellow }

# Chay mot lenh ngoai (php, composer, npm...) va dung lai neu lenh bao loi.
function Invoke-Native([string]$Description, [scriptblock]$Command) {
    & $Command
    if ($LASTEXITCODE -ne 0) { throw "That bai: $Description (ma loi $LASTEXITCODE)" }
}

# Ghi de (hoac them) cac bien trong file .env, giu nguyen cac dong khac.
# Ghi UTF-8 khong BOM, vi BOM lam Laravel doc sai dong dau tien.
function Set-DotEnvValues([string]$Path, $Values) {
    if (-not (Test-Path $Path)) { return }
    $lines = [System.Collections.Generic.List[string]]([IO.File]::ReadAllLines($Path))
    foreach ($key in $Values.Keys) {
        $newLine = "$key=$($Values[$key])"
        $pattern = '^\s*#?\s*' + [regex]::Escape($key) + '='
        $index = -1
        for ($i = 0; $i -lt $lines.Count; $i++) {
            if ($lines[$i] -match $pattern) { $index = $i; break }
        }
        if ($index -ge 0) { $lines[$index] = $newLine } else { $lines.Add($newLine) }
    }
    [IO.File]::WriteAllLines($Path, $lines, (New-Object System.Text.UTF8Encoding $false))
}

# ---------------------------------------------------------------------------
Write-Step 'Kiem tra cong cu: Herd, PHP, Composer, Node, Docker, Git'

$originalPhp = (Get-Command php -ErrorAction SilentlyContinue).Source
$herdBin = Join-Path $env:USERPROFILE '.config\herd\bin'
if (-not (Test-Path (Join-Path $herdBin 'php.bat'))) {
    throw 'Chua cai Laravel Herd. Tai tai https://herd.laravel.com/windows, cai xong roi chay lai script.'
}
# Uu tien PHP cua Herd hon PHP 8.2 cua XAMPP (chi trong cua so nay).
$env:Path = "$herdBin;$env:Path"

$phpVersion = (& php -r 'echo PHP_VERSION;')
# Muc toi thieu lay theo vendor/composer/platform_check.php (thu vien trong composer.lock can 8.4.1).
if ([version]$phpVersion -lt [version]'8.4.1') { throw "PHP $phpVersion qua cu, thu vien cua du an can PHP 8.4.1 tro len." }
Write-Ok "PHP $phpVersion (Herd)"

$phpModules = & php -m
foreach ($ext in 'intl', 'redis', 'pdo_mysql') {
    if ($phpModules -notcontains $ext) { throw "PHP thieu extension '$ext'." }
}
Write-Ok 'Extension intl, redis, pdo_mysql'

foreach ($tool in 'composer', 'npm', 'docker', 'herd', 'git') {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { throw "Khong tim thay lenh '$tool'." }
}
Write-Ok 'composer, npm, docker, herd, git'

$dockerRunning = $true
try {
    & docker info --format '{{.ServerVersion}}' *> $null
    if ($LASTEXITCODE -ne 0) { $dockerRunning = $false }
} catch { $dockerRunning = $false }
if (-not $dockerRunning) { throw 'Docker Desktop chua chay. Mo Docker Desktop, doi den khi hien Running roi chay lai.' }
Write-Ok 'Docker dang chay'

# ---------------------------------------------------------------------------
Write-Step 'Cai thu vien PHP va tao file .env'

if (-not (Test-Path 'vendor')) {
    Invoke-Native 'composer install' { composer install --no-interaction }
} else { Write-Ok 'Thu muc vendor da co' }

if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    Write-Ok 'Da tao .env tu .env.example'
}
if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=.+' -Quiet)) {
    Invoke-Native 'key:generate' { php artisan key:generate --no-interaction }
} else { Write-Ok 'APP_KEY da co' }

# ---------------------------------------------------------------------------
Write-Step 'Khoi dong MariaDB, Redis, Meilisearch, Mailpit (Docker)'
Write-Note 'Lan dau se tai image vai tram MB, mat vai phut.'
Invoke-Native 'docker compose up' { docker compose up -d --wait }
Write-Ok 'Cac dich vu Docker da san sang'

# ---------------------------------------------------------------------------
Write-Step 'Cau hinh .env: MariaDB, Redis, Mailpit, Meilisearch'

$envValues = [ordered]@{
    APP_URL          = "http://$SiteName.test"
    DB_CONNECTION    = 'mariadb'
    DB_HOST          = '127.0.0.1'
    DB_PORT          = '3306'
    DB_DATABASE      = 'khoinghiep'
    DB_USERNAME      = 'khoinghiep'
    DB_PASSWORD      = 'secret'
    CACHE_STORE      = 'redis'
    SESSION_DRIVER   = 'redis'
    QUEUE_CONNECTION = 'redis'
    REDIS_CLIENT     = 'phpredis'
    REDIS_HOST       = '127.0.0.1'
    REDIS_PORT       = '6379'
    MAIL_MAILER      = 'smtp'
    MAIL_HOST        = '127.0.0.1'
    MAIL_PORT        = '1025'
    MEILISEARCH_HOST = 'http://127.0.0.1:7700'
    MEILISEARCH_KEY  = 'khoinghiep-dev-master-key'
}
Set-DotEnvValues '.env' $envValues
Set-DotEnvValues '.env.example' $envValues
Write-Ok '.env va .env.example da cap nhat'

# File SQLite do bo cai tao ra, khong dung nua vi da chuyen sang MariaDB.
if (Test-Path 'database\database.sqlite') {
    Remove-Item 'database\database.sqlite'
    Write-Ok 'Da xoa database\database.sqlite (khong dung nua)'
}

Invoke-Native 'config:clear' { php artisan config:clear --no-interaction }
Invoke-Native 'migrate' { php artisan migrate --force --no-interaction }
Write-Ok 'Da tao bang trong MariaDB'

# Anh san pham nam o storage\app\public, trang web doc qua lien ket nay.
if (-not (Test-Path 'public\storage')) {
    Invoke-Native 'storage:link' { php artisan storage:link --no-interaction }
} else { Write-Ok 'Lien ket public\storage da co' }

# ---------------------------------------------------------------------------
if (-not $SkipFilament) {
    Write-Step 'Cai Filament 5 (trang quan tri /admin)'
    if (-not (Test-Path 'app\Providers\Filament\AdminPanelProvider.php')) {
        # PowerShell bo qua ky tu ^ nen dung ~5.0 (theo tai lieu Filament).
        Invoke-Native 'composer require filament' { composer require 'filament/filament:~5.0' -W --no-interaction }
        Invoke-Native 'filament:install' { php artisan filament:install --panels --no-interaction }
        Write-Ok 'Da cai Filament'
    } else { Write-Ok 'Filament da cai tu truoc' }
}

# ---------------------------------------------------------------------------
Write-Step 'Cai va build giao dien (npm)'
if (-not (Test-Path 'node_modules')) {
    Invoke-Native 'npm install' { npm install }
} else { Write-Ok 'node_modules da co' }
Invoke-Native 'npm run build' { npm run build }
Write-Ok 'Da build CSS/JS'

# ---------------------------------------------------------------------------
Write-Step "Gan ten mien http://$SiteName.test (Herd)"
Invoke-Native 'herd link' { herd link $SiteName }
Write-Ok "Da link $SiteName.test"

# ---------------------------------------------------------------------------
if (-not $SkipGit) {
    Write-Step 'Luu ban dau tien vao Git'
    if (-not (Test-Path '.git')) {
        Invoke-Native 'git init' { git init -b main }
    }
    $gitName = git config user.name
    $gitEmail = git config user.email
    if (-not $gitName -or -not $gitEmail) {
        Write-Note 'Git chua co ten/email nen bo qua commit. Cai dat bang 2 lenh sau roi chay lai script:'
        Write-Note '  git config --global user.name "Ten cua ban"'
        Write-Note '  git config --global user.email "email@cua-ban"'
    } else {
        Invoke-Native 'git add' { git add -A }
        if (git status --porcelain) {
            Invoke-Native 'git commit' { git commit -m 'Khoi tao du an: Laravel 13 + Livewire 4 + Filament 5 + dich vu Docker' }
            Write-Ok 'Da commit'
        } else { Write-Ok 'Khong co thay doi moi de commit' }
    }
}

# ---------------------------------------------------------------------------
if (-not $SkipFilament) {
    $answer = Read-Host "`nTao tai khoan quan tri Filament ngay bay gio? (y/N)"
    if ($answer -match '^(y|yes|c|co)$') {
        Invoke-Native 'make:filament-user' { php artisan make:filament-user }
    } else {
        Write-Note 'Bo qua. Sau nay tao bang lenh: php artisan make:filament-user'
    }
}

Write-Host ''
Write-Host 'XONG! Mo cac dia chi sau tren trinh duyet:' -ForegroundColor Green
Write-Host "  Website        : http://$SiteName.test"
Write-Host "  Trang quan tri : http://$SiteName.test/admin"
Write-Host '  Email thu      : http://localhost:8025'
Write-Host ''
Write-Host 'Khi sua giao dien, mo them mot cua so va chay: npm run dev'

if ($originalPhp -and $originalPhp -match 'xampp') {
    Write-Host ''
    Write-Note "Lenh 'php' trong may ban van tro vao XAMPP ($originalPhp)."
    Write-Note 'Hay xoa C:\xampp\php va C:\xampp\php\ext khoi muc Path trong "System variables",'
    Write-Note 'neu khong thi cac lenh php artisan go tay se chay bang PHP 8.2 va bao loi.'
}
