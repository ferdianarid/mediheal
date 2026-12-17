# Membuat tautan uji coba ke toko di komputer ini (Cloudflare Quick Tunnel). Hidup selama komputer menyala.
# Alamatnya berubah setiap kali dinyalakan. Matikan dengan scripts\online-stop.ps1.
$root = Split-Path $PSScriptRoot -Parent
$dir = "$root\.local\online"
function Test-Port($p) { [bool](Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue) }
function Wait-Port($p) { for ($i = 0; $i -lt 60 -and -not (Test-Port $p); $i++) { Start-Sleep -Milliseconds 500 } }

if (-not (Test-Path "$dir\cloudflared.exe")) {
  Write-Host "cloudflared.exe belum ada. Unduh cloudflared-windows-amd64.exe dari https://github.com/cloudflare/cloudflared/releases lalu simpan sebagai $dir\cloudflared.exe"
  exit 1
}
& "$PSScriptRoot\online-stop.ps1" -Quiet
Copy-Item "$PSScriptRoot\online\pintu.php", "$PSScriptRoot\online\httpd.conf" $dir -Force
if (-not (Test-Port 3311)) {
  Start-Process 'C:\xampp\mysql\bin\mysqld.exe' -ArgumentList "--defaults-file=`"$root\.local\mysql\my.ini`"" -WindowStyle Hidden
  Wait-Port 3311
}
Start-Process 'C:\xampp\apache\bin\httpd.exe' -ArgumentList "-f `"$dir\httpd.conf`"" -WindowStyle Hidden
Wait-Port 8091
if (-not (Test-Port 8091)) { Write-Host 'Server tidak mau menyala. Lihat .local\logs\online.log'; exit 1 }

$log = "$dir\tunnel.log"
if (Test-Path $log) { Remove-Item $log -Force }
$t = Start-Process "$dir\cloudflared.exe" -ArgumentList "tunnel --no-autoupdate --url http://127.0.0.1:8091 --logfile `"$log`"" -WindowStyle Hidden -PassThru
Set-Content "$dir\tunnel.pid" $t.Id
$url = ''
for ($i = 0; $i -lt 60 -and -not $url; $i++) {
  Start-Sleep -Seconds 1
  if (Test-Path $log) { $m = Select-String -Path $log -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' | Where-Object { $_.Line -notmatch '//api\.' } | Select-Object -First 1; if ($m) { $url = ([regex]'https://[a-z0-9-]+\.trycloudflare\.com').Match($m.Line).Value } }
}
if (-not $url) { Write-Host 'Tautan belum didapat. Periksa internet, lalu lihat .local\online\tunnel.log'; exit 1 }
Set-Content "$dir\alamat.txt" $url
# Tunggu sampai alamatnya dikenali DNS umum. Kalau dibuka terlalu cepat, router bisa mengingat jawaban "belum ada".
Write-Host 'Menunggu alamatnya aktif...'
for ($i = 0; $i -lt 24 -and -not (Resolve-DnsName $url.Substring(8) -Type A -Server 1.1.1.1 -DnsOnly -ErrorAction SilentlyContinue); $i++) { Start-Sleep -Seconds 5 }
Write-Host "Toko online di: $url"
Write-Host 'Biarkan komputer menyala. Matikan dengan scripts\online-stop.ps1'
