<?php
require __DIR__.'/../vendor/autoload.php';
use App\Support\QrPrintLayout;
$checks=0;
function a3check($condition,$message) {global $checks;if(!$condition)throw new RuntimeException($message);$checks++;}
function verifyA3($cards) {
    $layout=QrPrintLayout::pack($cards);$seen=[];
    foreach($layout['pages'] as $page) foreach($page as $i=>$card) {
        $seen[]=$card['index'];
        a3check($card['x']>=10&&$card['y']>=10&&$card['x']+$card['width']<=$layout['paperWidth']-10+.0001&&$card['y']+$card['height']<=$layout['paperHeight']-10+.0001,'card inside A3 safe margins');
        [$width,$height]=QrPrintLayout::dimensions($cards[$card['index']]['sticker']);
        a3check($card['width']===$width&&$card['height']===$height,'physical card size and orientation preserved');
        foreach(array_slice($page,$i+1) as $other) a3check(
            $card['x']+$card['width']+3<=$other['x']+.0001 || $other['x']+$other['width']+3<=$card['x']+.0001 || $card['y']+$card['height']+3<=$other['y']+.0001 || $other['y']+$other['height']+3<=$card['y']+.0001,
            'cards never overlap and keep cutting gap');
    }
    sort($seen);a3check($seen===(count($cards)?range(0,count($cards)-1):[]),'every requested card appears exactly once');
    return $layout;
}
foreach(['portrait','landscape'] as $orientation) foreach(['small','medium','large'] as $size) {
    $sticker=['orientation'=>$orientation,'card_size'=>$size];$grid=QrPrintLayout::grid($sticker);
    $layout=verifyA3(array_fill(0,$grid['capacity'],['sticker'=>$sticker]));
    a3check(count($layout['pages'])===1,"full $orientation $size grid fits one A3 sheet");
    $layout=verifyA3(array_fill(0,$grid['capacity']+1,['sticker'=>$sticker]));
    a3check(count($layout['pages'])===2,'overflow continues on another sheet');
}
mt_srand(17);$mixed=[];
for($i=0;$i<100;$i++)$mixed[]=['sticker'=>['orientation'=>['portrait','landscape'][mt_rand(0,1)],'card_size'=>['small','medium','large'][mt_rand(0,2)]]];
verifyA3($mixed);verifyA3([]);
echo "Passed $checks A3 packing checks.\n";
