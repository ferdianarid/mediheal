# Menghentikan hanya database dan web server milik proyek ini.
$root = Split-Path $PSScriptRoot -Parent
& 'C:\xampp\mysql\bin\mysqladmin.exe' --host=127.0.0.1 --port=3311 -u root shutdown
$pidFile = "$root\.local\apache\httpd.pid"
if (Test-Path $pidFile) {
  $id = [int](Get-Content $pidFile)
  $p = Get-Process -Id $id -ErrorAction SilentlyContinue
  if ($p -and $p.Name -eq 'httpd') { taskkill /PID $id /T /F | Out-Null }
}
