# Build script untuk DimPOS.exe (C++20 Native Win32 Launcher)
# Prasyarat: MinGW-w64 (g++ dan windres tersedia di PATH / C:\msys64\mingw64\bin)
$ErrorActionPreference = "Stop"

if (Test-Path "C:\msys64\mingw64\bin") {
    $env:PATH = "C:\msys64\mingw64\bin;" + $env:PATH
}

$scriptDir  = Split-Path -Parent $MyInvocation.MyCommand.Path
$rootDir    = Split-Path -Parent $scriptDir
$laravelDir = Join-Path $rootDir "dimpos-laravel"
$resObj     = Join-Path $scriptDir "dimpos_res.o"
$outExe     = Join-Path $laravelDir "DimPOS.exe"

Push-Location $scriptDir
try {
    Write-Host "[1/2] Compiling Windows resource (icon Cemil.Land + version metadata)..."
    windres dimpos.rc -O coff -o $resObj
    if ($LASTEXITCODE -ne 0) { throw "windres gagal (exit code $LASTEXITCODE)" }

    Write-Host "[2/2] Compiling DimPOS.exe (C++20 x64 static native binary)..."
    g++ -std=c++20 -O2 -Wall -Wextra `
        -static -static-libgcc -static-libstdc++ `
        dimpos_launcher.cpp $resObj `
        -lws2_32 -liphlpapi -lshell32 -luser32 `
        -o $outExe
    if ($LASTEXITCODE -ne 0) { throw "g++ gagal (exit code $LASTEXITCODE)" }

    Remove-Item $resObj -Force -ErrorAction SilentlyContinue
    $info = Get-Item $outExe
    Write-Host "DONE: $($info.FullName) ($([math]::Round($info.Length / 1KB, 1)) KB)"
} finally {
    Pop-Location
}
