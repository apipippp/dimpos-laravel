# Build script untuk Setup-DimPOS.exe (Inno Setup 6 Standalone Installer)
# Membundel DimPOS Laravel 13 + DimPOS.exe + PHP 8.4 Portable (trimmed) menjadi 1 file Setup-DimPOS.exe
param(
    [string]$PhpSourceDir = "C:\laragon\bin\php\php-8.4.22-Win32-vs17-x64",
    [string]$IsccPath = "",
    [string]$OutputDir = ""
)

$ErrorActionPreference = "Stop"

$installerDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$rootDir      = Split-Path -Parent $installerDir
$appDir       = Join-Path $rootDir "dimpos-laravel"
$stageDir     = Join-Path $env:TEMP "dimpos_installer_stage"
if (-not $OutputDir) {
    $OutputDir = Split-Path -Parent $rootDir
}

# 1. Cari ISCC.exe (Inno Setup 6 Compiler)
if (-not $IsccPath) {
    $candidates = @(
        "${env:ProgramFiles(x86)}\Inno Setup 6\ISCC.exe",
        "${env:ProgramFiles}\Inno Setup 6\ISCC.exe",
        "${env:LOCALAPPDATA}\Programs\Inno Setup 6\ISCC.exe"
    )
    foreach ($c in $candidates) {
        if (Test-Path $c) { $IsccPath = $c; break }
    }
    if (-not $IsccPath) {
        $cmd = Get-Command iscc -ErrorAction SilentlyContinue
        if ($cmd) { $IsccPath = $cmd.Source }
    }
}
if (-not $IsccPath -or -not (Test-Path $IsccPath)) {
    throw "Inno Setup 6 (ISCC.exe) tidak ditemukan. Pasang Inno Setup 6 terlebih dahulu (winget install JRSoftware.InnoSetup) atau kirim parameter -IsccPath."
}
if (-not (Test-Path (Join-Path $PhpSourceDir "php.exe"))) {
    throw "Folder PHP sumber tidak valid: $PhpSourceDir"
}

Write-Host "[1/5] Menyiapkan direktori staging bersih: $stageDir"
if (Test-Path $stageDir) { Remove-Item $stageDir -Recurse -Force }
New-Item -ItemType Directory -Path $stageDir | Out-Null

# 2. Pastikan DimPOS.exe ada
$launcherExe = Join-Path $appDir "DimPOS.exe"
if (-not (Test-Path $launcherExe)) {
    & (Join-Path $rootDir "launcher\build.ps1")
}

Write-Host "[2/5] Menyalin berkas aplikasi DimPOS (tanpa .git, tests, docs, node_modules)..."
$copyDirs = @("app", "bootstrap", "config", "database", "public", "resources", "routes", "storage", "vendor")
foreach ($d in $copyDirs) {
    $src = Join-Path $appDir $d
    $dst = Join-Path $stageDir $d
    robocopy $src $dst /E /NFL /NDL /NJH /NJS /NC /NS /XD ".git" "node_modules" "storage\framework\views" "storage\logs" /XF "*.log" > $null
}

# Pastikan folder runtime Laravel yang diperlukan ada dan bersih
foreach ($sub in @(
    "bootstrap\cache",
    "storage\app\public\menus",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\views",
    "storage\logs"
)) {
    New-Item -ItemType Directory -Path (Join-Path $stageDir $sub) -Force | Out-Null
}
# Hapus symlink public\storage dari stage (akan dibuat fresh oleh installer di PC target)
$stageStorageLink = Join-Path $stageDir "public\storage"
if (Test-Path $stageStorageLink) {
    cmd /c rmdir "$stageStorageLink" 2>$null
    if (Test-Path $stageStorageLink) { Remove-Item $stageStorageLink -Recurse -Force }
}

foreach ($f in @("artisan", "composer.json", "DimPOS.exe", ".env.example")) {
    Copy-Item (Join-Path $appDir $f) (Join-Path $stageDir $f) -Force
}

# Siapkan .env produksi SQLite siap pakai & seed database bersih di stage
Copy-Item (Join-Path $appDir ".env") (Join-Path $stageDir ".env") -Force
(Get-Content (Join-Path $stageDir ".env")) `
    -replace "^APP_DEBUG=.*", "APP_DEBUG=false" `
    -replace "^APP_ENV=.*", "APP_ENV=production" |
    Set-Content (Join-Path $stageDir ".env") -Encoding UTF8

Write-Host "[3/5] Membundel PHP 8.4 portable (hanya DLL & ekstensi yang dibutuhkan DimPOS)..."
$phpStage = Join-Path $stageDir "php"
$extStage = Join-Path $phpStage "ext"
New-Item -ItemType Directory -Path $extStage -Force | Out-Null

# Salin php.exe dan seluruh DLL inti di root folder PHP
Copy-Item (Join-Path $PhpSourceDir "php.exe") $phpStage -Force
Get-ChildItem $PhpSourceDir -Filter "*.dll" -File | Copy-Item -Destination $phpStage -Force
Copy-Item (Join-Path $installerDir "php-portable.ini") (Join-Path $phpStage "php.ini") -Force

# Salin hanya ekstensi yang dipakai DimPOS agar ukuran installer ramping
$neededExts = @(
    "php_curl.dll", "php_exif.dll", "php_fileinfo.dll", "php_gd.dll",
    "php_intl.dll", "php_mbstring.dll", "php_mysqli.dll", "php_openssl.dll",
    "php_pdo_mysql.dll", "php_pdo_sqlite.dll", "php_sqlite3.dll", "php_xsl.dll", "php_zip.dll"
)
foreach ($ext in $neededExts) {
    $srcExt = Join-Path $PhpSourceDir "ext\$ext"
    if (Test-Path $srcExt) { Copy-Item $srcExt $extStage -Force }
}

Write-Host "[4/5] Menjalankan migrate:fresh --seed pada database SQLite staging..."
Push-Location $stageDir
try {
    $stagePhp = Join-Path $phpStage "php.exe"
    $stageIni = Join-Path $phpStage "php.ini"
    & $stagePhp -c $stageIni artisan migrate:fresh --seed --force --no-interaction
    if ($LASTEXITCODE -ne 0) { throw "Seeder staging gagal (exit code $LASTEXITCODE)" }
    & $stagePhp -c $stageIni artisan optimize:clear --no-interaction
} finally {
    Pop-Location
}

Write-Host "[5/5] Mengompilasi Setup-DimPOS.exe via Inno Setup 6..."
New-Item -ItemType Directory -Path $OutputDir -Force | Out-Null
$isccOut = Join-Path $env:TEMP "dimpos_iscc_out"
if (Test-Path $isccOut) { Remove-Item $isccOut -Recurse -Force }
New-Item -ItemType Directory -Path $isccOut | Out-Null

$built = $false
for ($attempt = 1; $attempt -le 3; $attempt++) {
    & $IsccPath "/DStageDir=$stageDir" "/DOutDir=$isccOut" (Join-Path $installerDir "dimpos_setup.iss")
    if ($LASTEXITCODE -eq 0) { $built = $true; break }
    Write-Host "ISCC retry ($attempt/3) setelah jeda singkat (lock antivirus sementara)..."
    Start-Sleep -Seconds 2
}
if (-not $built) { throw "ISCC gagal setelah 3 percobaan (exit code $LASTEXITCODE)" }

$outExe = Join-Path $OutputDir "Setup-DimPOS.exe"
Move-Item (Join-Path $isccOut "Setup-DimPOS.exe") $outExe -Force
Remove-Item $isccOut -Recurse -Force -ErrorAction SilentlyContinue
Remove-Item $stageDir -Recurse -Force -ErrorAction SilentlyContinue
$info = Get-Item $outExe
Write-Host "DONE: $($info.FullName) ($([math]::Round($info.Length / 1MB, 2)) MB)"
