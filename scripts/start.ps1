# Menjalankan database (3311) dan web server (8090) khusus proyek ini.
$root = Split-Path $PSScriptRoot -Parent
$up = Get-NetTCPConnection -LocalPort 3311 -State Listen -ErrorAction SilentlyContinue
if (-not $up) {
  Start-Process 'C:\xampp\mysql\bin\mysqld.exe' -ArgumentList "--defaults-file=`"$root\.local\mysql\my.ini`"" -WindowStyle Hidden
  for ($i = 0; $i -lt 40 -and -not (Get-NetTCPConnection -LocalPort 3311 -State Listen -ErrorAction SilentlyContinue); $i++) { Start-Sleep -Milliseconds 500 }
}
Write-Host 'Situs  : http://localhost:8090'
Write-Host 'Admin  : http://localhost:8090/wp-admin (login ada di .local\admin-login.txt)'
Write-Host 'Tekan Ctrl+C untuk berhenti. Database dihentikan dengan scripts\stop.ps1'
& 'C:\xampp\apache\bin\httpd.exe' -f "$root\.local\apache\httpd.conf"
