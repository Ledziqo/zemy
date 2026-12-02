<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$controller=new App\Http\Controllers\Restaurant\TableController;
$method=new ReflectionMethod($controller,'qrCardDesigns');$checks=0;
foreach([[],['qr_sticker'=>['designs'=>['review'=>['orientations'=>['portrait'=>['qr_logo_path'=>null],'landscape'=>['qr_logo_path'=>'uploads/custom.png']]]]]]] as $settings){
 $r=new App\Models\Restaurant(['name'=>'Venue','slug'=>'venue','logo_path'=>'uploads/venue.png','settings'=>$settings]);$designs=$method->invoke($controller,$r);
 foreach(['table','room','information','review'] as $type)foreach(['portrait','landscape'] as $orientation){
  $expected=$type==='review'&&$orientation==='landscape'&&$settings!==[]?'uploads/custom.png':'uploads/venue.png';
  if($designs[$type]['orientations'][$orientation]['logo_url']!==asset($expected))throw new RuntimeException('Wrong fallback '.$type.' '.$orientation);$checks++;
 }
}
echo "Passed {$checks} logo fallback checks.\n";
