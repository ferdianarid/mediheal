<?php
// Foto akhir: potong tepi, haluskan latar (hilangkan garis sisa upscaling), tajamkan ringan.
ini_set('memory_limit','1G'); $o=__DIR__.'/out'; $f=__DIR__.'/final';
foreach(['maternal','migraine','pharmacist','av1','av2','av3'] as $n){ $a=imagecreatefrompng("$o/up-$n.png"); $w=imagesx($a);$h=imagesy($a); $m=$n[0]==='a'?1:6; imagefilter($a,IMG_FILTER_GAUSSIAN_BLUR);
 $W=$w-2*$m;$H=$h-2*$m; $b=imagecreatetruecolor($W,$H); imagecopy($b,$a,0,0,$m,$m,$W,$H);
 if(in_array($n,['maternal','migraine'])){ $s=imagecreatetruecolor(intdiv($W,18),intdiv($H,18)); imagecopyresampled($s,$b,0,0,0,0,imagesx($s),imagesy($s),$W,$H); $l=imagescale($s,$W,$H,IMG_BICUBIC);
  for($y=0;$y<$H;$y++)for($x=0;$x<$W;$x++){ $p=imagecolorat($b,$x,$y);$q=imagecolorat($l,$x,$y); $d=0; foreach([16,8,0] as $k)$d=max($d,abs((($p>>$k)&255)-(($q>>$k)&255))); $t=min(1,max(0,($d-9)/9)); if($t<1){$c=0; foreach([16,8,0] as $k)$c|=((int)round((($q>>$k)&255)*(1-$t)+(($p>>$k)&255)*$t))<<$k; imagesetpixel($b,$x,$y,$c);} } }
 else imageconvolution($b,[[0,-.35,0],[-.35,2.4,-.35],[0,-.35,0]],1,0);
 imagewebp($b,"$f/$n.webp",90); }
foreach(array_merge(glob("$o/cat-*.webp"),glob("$o/p-*.webp"),["$o/doctor.webp"]) as $p) copy($p,"$f/".basename($p));
