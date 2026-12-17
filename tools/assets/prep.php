<?php
// Menyiapkan potongan foto: hapus teks/kartu desain dengan inpainting halus.
$im = imagecreatefromwebp(__DIR__ . '/src/design.webp'); imagepalettetotruecolor($im);
function inpaint($src, $x0, $y0, $w, $h, array $masks, $corner = 0) {
	$px = []; $m = [];
	for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) { $c = imagecolorat($src,$x0+$x,$y0+$y); $px[$y][$x] = [($c>>16)&255,($c>>8)&255,$c&255]; }
	foreach ($masks as [$a,$b,$c,$d]) for ($y=max(0,$b-$y0);$y<min($h,$d-$y0);$y++) for ($x=max(0,$a-$x0);$x<min($w,$c-$x0);$x++) $m["$y,$x"] = [$y,$x];
	if ($corner) for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) {
		$dx = max($corner-$x, $x-($w-1-$corner), 0); $dy = max($corner-$y, $y-($h-1-$corner), 0);
		if (($dx>0 && $dy>0 && hypot($dx,$dy) > $corner-1.5) || $x<1 || $y<1 || $x>$w-2 || $y>$h-2) $m["$y,$x"] = [$y,$x];
	}
	// tebakan awal: rata-rata tetangga yang diketahui dari 4 arah
	foreach ($m as [$y,$x]) { $s=[0,0,0]; $t=0;
		foreach ([[0,1],[0,-1],[1,0],[-1,0]] as [$dy,$dx]) { $k=1; while (isset($px[$y+$dy*$k][$x+$dx*$k]) && isset($m[($y+$dy*$k).','.($x+$dx*$k)])) $k++; if (!isset($px[$y+$dy*$k][$x+$dx*$k])) continue; $q=$px[$y+$dy*$k][$x+$dx*$k]; $wt=1/$k; $t+=$wt; for($i=0;$i<3;$i++) $s[$i]+=$q[$i]*$wt; }
		$init["$y,$x"] = $t ? [$s[0]/$t,$s[1]/$t,$s[2]/$t] : [200,200,200]; }
	foreach ($m as $key=>[$y,$x]) $px[$y][$x] = $init[$key];
	for ($it=0;$it<400;$it++) foreach ($m as [$y,$x]) { $s=[0,0,0]; $n=0;
		foreach ([[0,1],[0,-1],[1,0],[-1,0]] as [$dy,$dx]) if (isset($px[$y+$dy][$x+$dx])) { $q=$px[$y+$dy][$x+$dx]; $n++; $s[0]+=$q[0];$s[1]+=$q[1];$s[2]+=$q[2]; }
		$px[$y][$x] = [$s[0]/$n,$s[1]/$n,$s[2]/$n]; }
	$o = imagecreatetruecolor($w,$h);
	for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) { [$r,$g,$b]=$px[$y][$x]; imagesetpixel($o,$x,$y,((int)round($r)<<16)|((int)round($g)<<8)|(int)round($b)); }
	return $o;
}
imagepng(inpaint($im, 975,279,216,152, [[985,292,1095,324],[985,328,1045,349],[985,391,1020,420]], 8), __DIR__.'/src/p-maternal.png');
imagepng(inpaint($im, 1197,279,216,152, [[1207,292,1304,324],[1207,328,1266,349],[1207,391,1241,420]], 8), __DIR__.'/src/p-migraine.png');
imagepng(inpaint($im, 410,141,512,512, [[687,533,880,638],[410,255,442,305]]), __DIR__.'/src/p-doctor.png');
$o=imagecreatetruecolor(104,73); imagecopy($o,$im,0,0,1302,986,104,73); imagepng($o,__DIR__.'/src/p-pharmacist.png');
foreach ([['av1',118.5,540,22],['av2',144.5,540,22],['av3',172,540,26]] as [$n,$cx,$cy,$s]) { $o=imagecreatetruecolor($s,$s); imagecopy($o,$im,0,0,(int)($cx-$s/2),(int)($cy-$s/2),$s,$s); imagepng($o,__DIR__."/src/p-$n.png"); }
