$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $MyInvocation.MyCommand.Path
$php = Join-Path $project '.runtime\php\php.exe'
$portable = Test-Path -LiteralPath $php
if (-not (Test-Path -LiteralPath $php)) {
    $found = Get-Command php -ErrorAction SilentlyContinue
    if (-not $found) { throw 'Chưa có PHP 8.2+ trên máy. Xem README.md để cài PHP.' }
    $php = $found.Source
}
$ini = Join-Path $project '.runtime\php.ini'
if ($portable -and -not (Test-Path -LiteralPath $ini)) {
    $extensions = Join-Path $project '.runtime\php\ext'
    @("extension_dir=$extensions", 'extension=pdo_mysql', 'extension=mbstring', 'extension=fileinfo', 'upload_max_filesize=3M', 'post_max_size=5M') |
        Set-Content -LiteralPath $ini -Encoding ascii
}
if (-not $env:QLNV_DB_PASSWORD -and -not (Test-Path -LiteralPath (Join-Path $project 'config\local.php'))) {
    $secret = Read-Host 'Nhập mật khẩu MySQL root (không lưu vào dự án)' -AsSecureString
    $env:QLNV_DB_PASSWORD = [System.Net.NetworkCredential]::new('', $secret).Password
}
Write-Host 'QLNV: http://127.0.0.1:8080' -ForegroundColor Cyan
Write-Host 'Nhấn Ctrl+C để dừng server.'
if ($portable) { & $php -c $ini -S 127.0.0.1:8080 -t (Join-Path $project 'public') }
else { & $php -S 127.0.0.1:8080 -t (Join-Path $project 'public') }
