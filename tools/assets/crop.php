<?php
$im = imagecreatefromwebp(__DIR__ . '/src/design.webp');
$c = [
 'doctor'=>[410,140,512,513], 'mat'=>[1075,279,117,153], 'mig'=>[1240,279,174,153],
 'pharm'=>[1302,986,104,73], 'av1'=>[104,523,32,34], 'av2'=>[132,523,30,34], 'av3'=>[156,523,32,34], 'neha'=>[985,1092,22,22],'logo'=>[112,102,28,28],'rx'=>[860,104,26,26],'loc'=>[598,104,130,26],
];
foreach ($c as $n => [$x,$y,$w,$h]) { $o = imagecreatetruecolor($w,$h); imagecopy($o,$im,0,0,$x,$y,$w,$h); imagepng($o, __DIR__."/src/$n.png"); }
$o = imagecreatetruecolor(1500, 900); $y=0;
$k=0; foreach ([['logo',8],['rx',8],['loc',6],['av1',7],['av2',7],['av3',7],['neha',8],['pharm',5],['mat',4],['mig',4]] as [$n,$s]) { [$a,$b,$w,$h]=$c[$n]; static $px=0,$py=0; if($px+$w*$s>1500){$px=0;$py+=300;} imagecopyresampled($o,$im,$px,$py,$a,$b,$w*$s,$h*$s,$w,$h); $px+=$w*$s+6; }
imagepng($o, __DIR__.'/out/sheet.png');
foreach ([[200,200],[900,200],[500,400],[915,500],[915,400],[700,200],[530,300],[910,640],[450,200],[560,170]] as [$x,$y]) printf("%d,%d #%06x\n",$x,$y,imagecolorat($im,$x,$y)&0xffffff);
printf("letter #%06x yellow #%06x cat #%06x text #%06x btn #%06x\n", imagecolorat($im,115,620)&0xffffff, imagecolorat($im,112,440)&0xffffff, imagecolorat($im,110,760)&0xffffff, imagecolorat($im,107,715)&0xffffff, imagecolorat($im,765,124)&0xffffff);
