<#
    Cai them thu vien bao mat, SEO va thuong mai dien tu cho du an khoinghiep.
    Can chay scripts\setup-dev.ps1 truoc. Chay lai nhieu lan cung duoc.

    Cach chay (mo PowerShell tai thu muc du an):
        powershell -ExecutionPolicy Bypass -File .\scripts\add-packages.ps1

    Script nay chi CAI va PUBLISH cau hinh/migration. Phan gan vao code
    (trait cho model User, plugin trong trang quan tri...) lam o buoc sau.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

function Write-Step([string]$Message) { Write-Host "`n==> $Message" -ForegroundColor Cyan }
function Write-Ok([string]$Message)   { Write-Host "    OK  $Message" -ForegroundColor Green }
function Write-Note([string]$Message) { Write-Host "    !!  $Message" -ForegroundColor Yellow }

function Invoke-Native([string]$Description, [scriptblock]$Command) {
    & $Command
    if ($LASTEXITCODE -ne 0) { throw "That bai: $Description (ma loi $LASTEXITCODE)" }
}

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
Write-Step 'Kiem tra moi truong'

$herdBin = Join-Path $env:USERPROFILE '.config\herd\bin'
if (-not (Test-Path (Join-Path $herdBin 'php.bat'))) { throw 'Chua cai Laravel Herd.' }
$env:Path = "$herdBin;$env:Path"

if (-not (Test-Path 'app\Providers\Filament\AdminPanelProvider.php')) {
    throw 'Chua cai Filament. Hay chay scripts\setup-dev.ps1 truoc.'
}
Write-Ok 'Da co Laravel + Filament'

if (git status --porcelain) {
    Write-Note 'Dang co thay doi chua commit. Nen commit truoc de de quay lai neu can.'
}

Invoke-Native 'docker compose up' { docker compose up -d --wait }
Write-Ok 'MariaDB, Redis, Meilisearch, Mailpit dang chay'

# ---------------------------------------------------------------------------
Write-Step 'Cai thu vien (composer)'

# Meilisearch dung php-http/discovery (mot plugin cua Composer) de tim HTTP client.
Invoke-Native 'composer config' { composer config --no-interaction allow-plugins.php-http/discovery true }

$packages = @(
    # Bao mat
    'spatie/laravel-permission',                     # vai tro + quyen, tach theo tung cua hang
    'bezhansalleh/filament-shield',                  # giao dien phan quyen trong /admin
    'spatie/laravel-activitylog',                    # nhat ky: ai sua gia, ai chinh ton kho
    'spatie/laravel-honeypot',                       # chan bot spam form dang ky, lien he
    'spatie/laravel-backup',                         # sao luu database + file
    # SEO
    'ralphjsmit/laravel-seo',                        # the meta, OpenGraph, JSON-LD theo tung san pham
    'spatie/schema-org',                             # du lieu cau truc Product, Offer, LocalBusiness
    'spatie/laravel-sitemap',                        # sitemap.xml cho Google
    'spatie/laravel-sluggable',                      # duong dan dep: /dien-thoai/iphone-17
    # Thuong mai dien tu
    'laravel/scout',                                 # tim kiem san pham
    'meilisearch/meilisearch-php',                   # ket noi Scout voi Meilisearch
    'spatie/laravel-medialibrary',                   # anh san pham, tu tao WebP/thumbnail
    'filament/spatie-laravel-media-library-plugin',  # upload anh trong /admin
    'kalnoy/nestedset',                              # cay danh muc nhieu cap
    'spatie/laravel-settings',                       # cau hinh shop: hotline, phi ship...
    'filament/spatie-laravel-settings-plugin',       # sua cau hinh shop trong /admin
    'picqer/php-barcode-generator'                   # in ma vach cho POS
)
Invoke-Native 'composer require' { composer require --no-interaction @packages }
Write-Ok 'Da cai thu vien chinh'

Invoke-Native 'composer require --dev' { composer require --dev --no-interaction 'barryvdh/laravel-debugbar' }
Write-Ok 'Da cai Debugbar (chi dung khi dev, de bat loi truy van N+1)'

# ---------------------------------------------------------------------------
Write-Step 'Publish cau hinh va migration'

# Moi goi chi publish mot lan (dua vao file config da co hay chua),
# de chay lai script khong tao migration trung.
$publishList = [ordered]@{
    'Spatie\Permission\PermissionServiceProvider'           = 'config\permission.php'
    'Spatie\Activitylog\ActivitylogServiceProvider'         = 'config\activitylog.php'
    'Spatie\Honeypot\HoneypotServiceProvider'               = 'config\honeypot.php'
    'Spatie\Backup\BackupServiceProvider'                   = 'config\backup.php'
    'RalphJSmit\Laravel\SEO\LaravelSEOServiceProvider'      = 'config\seo.php'
    'Laravel\Scout\ScoutServiceProvider'                    = 'config\scout.php'
    'Spatie\MediaLibrary\MediaLibraryServiceProvider'       = 'config\media-library.php'
    'Spatie\LaravelSettings\LaravelSettingsServiceProvider' = 'config\settings.php'
}
foreach ($provider in $publishList.Keys) {
    $marker = $publishList[$provider]
    if (Test-Path $marker) {
        Write-Ok "Bo qua $provider (da co $marker)"
        continue
    }
    Invoke-Native "vendor:publish $provider" { php artisan vendor:publish --provider=$provider --no-interaction }
    if (Test-Path $marker) { Write-Ok "Da publish $marker" } else { Write-Note "Da publish $provider nhung khong thay $marker" }
}

# Phan quyen dung vai tro chung toan he thong (khong bat 'teams' cua spatie):
# neu bat, moi lan gan vai tro bat buoc phai gan voi mot cua hang.
# Nhan vien lam o cua hang nao se luu bang bang rieng khi lam module cua hang.

# ---------------------------------------------------------------------------
Write-Step 'Cau hinh .env cho tim kiem'
$envValues = [ordered]@{
    SCOUT_DRIVER     = 'meilisearch'
    MEILISEARCH_HOST = 'http://127.0.0.1:7700'
    MEILISEARCH_KEY  = 'khoinghiep-dev-master-key'
}
Set-DotEnvValues '.env' $envValues
Set-DotEnvValues '.env.example' $envValues
Write-Ok 'SCOUT_DRIVER=meilisearch'

# ---------------------------------------------------------------------------
Write-Step 'Tao bang moi trong MariaDB'
Invoke-Native 'config:clear' { php artisan config:clear --no-interaction }
Invoke-Native 'migrate' { php artisan migrate --force --no-interaction }
Write-Ok 'Da tao bang'

if (-not (Test-Path 'public\storage')) {
    Invoke-Native 'storage:link' { php artisan storage:link --no-interaction }
    Write-Ok 'Da tao public\storage (de hien anh san pham)'
} else { Write-Ok 'public\storage da co' }

# ---------------------------------------------------------------------------
Write-Host ''
Write-Host 'XONG! Da cai thu vien va tao bang.' -ForegroundColor Green
Write-Host 'Buoc tiep theo: gan cac thu vien vao code (trait cho User, plugin trong /admin, cau hinh tim kiem).'
Write-Host 'Kiem tra lai trang: http://khoinghiep.test va http://khoinghiep.test/admin'
