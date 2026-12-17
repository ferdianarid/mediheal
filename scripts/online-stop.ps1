# Mematikan tautan uji coba. Situs lokal dan database tidak ikut dimatikan.
param([switch]$Quiet)
$dir = "$(Split-Path $PSScriptRoot -Parent)\.local\online"
foreach ($x in @(@('tunnel.pid', 'cloudflared'), @('httpd.pid', 'httpd'))) {
  $f = "$dir\$($x[0])"
  if (Test-Path $f) {
    $p = Get-Process -Id ([int](Get-Content $f)) -ErrorAction SilentlyContinue
    if ($p -and $p.Name -eq $x[1]) { taskkill /PID $p.Id /T /F | Out-Null }
    Remove-Item $f -Force -ErrorAction SilentlyContinue
  }
}
if (Test-Path "$dir\alamat.txt") { Remove-Item "$dir\alamat.txt" -Force }
if (-not $Quiet) { Write-Host 'Tautan uji coba sudah mati.' }
