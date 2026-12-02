<?php
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!function_exists('imagecreatetruecolor'))throw new RuntimeException('GD required for this check');
$files=[];$checks=0;
try {
 foreach(['alpha','white'] as $background){
  $relative='uploads/qr-padding-test-'.bin2hex(random_bytes(6)).'.png';$source=public_path($relative);$files[]=$source;
  $image=imagecreatetruecolor(300,200);imagealphablending($image,false);imagesavealpha($image,true);
  $empty=imagecolorallocatealpha($image,255,255,255,$background==='alpha'?127:0);imagefill($image,0,0,$empty);
  $ink=imagecolorallocatealpha($image,100,50,0,0);imagefilledrectangle($image,100,70,199,129,$ink);imagepng($image,$source);imagedestroy($image);
  $url=App\Support\ImageOptimizer::qrLogoUrl($relative);$output=public_path(ltrim(parse_url($url,PHP_URL_PATH),'/'));$files[]=$output;
  [$width,$height]=getimagesize($output);if($width!==104||$height!==64)throw new RuntimeException('Padding not removed for '.$background);$checks++;
  if(getimagesize($source)[0]!==300)throw new RuntimeException('Original modified');$checks++;
  if(App\Support\ImageOptimizer::qrLogoUrl($relative)!==$url)throw new RuntimeException('Cache changed');$checks++;
 }
 echo "Passed {$checks} padding, source preservation and cache checks.\n";
} finally {foreach($files as $file)if(is_file($file))unlink($file);}
