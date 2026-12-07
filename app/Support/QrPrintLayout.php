<?php

namespace App\Support;

/** Millimetre-based A4 layouts. Card orientation and physical size stay unchanged. */
final class QrPrintLayout
{
    private const PAPER_SIZES = ['portrait' => [210, 297], 'landscape' => [297, 210]];

    public const MARGIN = 10;
    public const GAP = 3;

    public static function dimensions(array $sticker): array
    {
        $scale = match ($sticker['card_size'] ?? 'large') {'small'=>2/3, 'medium'=>5/6, default=>1};
        return ($sticker['orientation'] ?? 'portrait') === 'landscape'
            ? [140*$scale, 75*$scale] : [75*$scale, 140*$scale];
    }

    public static function grid(array $sticker): array
    {
        [$width,$height] = self::dimensions($sticker);
        $best = null;
        foreach (self::PAPER_SIZES as $orientation=>[$paperWidth,$paperHeight]) {
            $columns = (int) floor(($paperWidth-2*self::MARGIN+self::GAP)/($width+self::GAP));
            $rows = (int) floor(($paperHeight-2*self::MARGIN+self::GAP)/($height+self::GAP));
            $candidate = compact('orientation','paperWidth','paperHeight','width','height','columns','rows') + ['capacity'=>$columns*$rows];
            if ($best === null || $candidate['capacity'] > $best['capacity']) $best=$candidate;
        }
        return $best;
    }

    /** Try several MaxRects packing orders and both sheet orientations. */
    public static function pack(array $cards, bool $sample = false): array
    {
        $rectangles=[];
        foreach (array_values($cards) as $index=>$card) {
            [$width,$height]=self::dimensions($card['sticker']);
            $rectangles[]=compact('index','width','height');
        }
        $best=null;
        foreach (($sample ? ['portrait' => [297, 420]] : self::PAPER_SIZES) as $orientation=>[$paperWidth,$paperHeight]) {
            foreach (['area','long','height','width','small'] as $order) {
                $sorted=$rectangles;
                usort($sorted, function ($a,$b) use ($order) {
                    $score=fn($r)=>match($order) {
                        'long'=>max($r['width'],$r['height']), 'height'=>$r['height'],
                        'width'=>$r['width'], 'small'=>-$r['width']*$r['height'], default=>$r['width']*$r['height'],
                    };
                    return ($score($b)<=>$score($a)) ?: ($a['index']<=>$b['index']);
                });
                $pages=[];
                foreach ($sorted as $rectangle) {
                    $placement=null;
                    foreach ($pages as $pageIndex=>$page) {
                        $fit=self::fit($rectangle,$page['free']);
                        if ($fit !== null) { $placement=$fit+['page'=>$pageIndex]; break; }
                    }
                    if ($placement === null) {
                        $pages[]=['free'=>[['x'=>0,'y'=>0,'width'=>$paperWidth-2*self::MARGIN+self::GAP,'height'=>$paperHeight-2*self::MARGIN+self::GAP]],'cards'=>[]];
                        $placement=self::fit($rectangle,$pages[array_key_last($pages)]['free'])+['page'=>array_key_last($pages)];
                    }
                    $pageIndex=$placement['page'];
                    $occupied=['x'=>$placement['x'],'y'=>$placement['y'],'width'=>$rectangle['width']+self::GAP,'height'=>$rectangle['height']+self::GAP];
                    $pages[$pageIndex]['free']=self::split($pages[$pageIndex]['free'],$occupied);
                    $pages[$pageIndex]['cards'][]=$rectangle+['x'=>$placement['x']+self::MARGIN,'y'=>$placement['y']+self::MARGIN];
                }
                $candidate=compact('orientation','paperWidth','paperHeight')+['pages'=>array_column($pages,'cards')];
                // First minimize sheets, then favour fuller early sheets.
                $score=[count($pages), -array_sum(array_map(fn($p)=>count($p['cards'])**2,$pages))];
                if ($best === null || $score < $best['score']) $best=$candidate+['score'=>$score];
            }
        }
        return $best;
    }

    private static function fit(array $card, array $free): ?array
    {
        $width=$card['width']+self::GAP; $height=$card['height']+self::GAP;
        $best=null;
        foreach ($free as $space) {
            if ($width>$space['width']+0.00001 || $height>$space['height']+0.00001) continue;
            $score=[min($space['width']-$width,$space['height']-$height),max($space['width']-$width,$space['height']-$height),$space['y'],$space['x']];
            if ($best===null || $score<$best['score']) $best=['x'=>$space['x'],'y'=>$space['y'],'score'=>$score];
        }
        return $best;
    }

    private static function split(array $free, array $used): array
    {
        $next=[];
        foreach ($free as $space) {
            $right=$space['x']+$space['width'];$bottom=$space['y']+$space['height'];
            $usedRight=$used['x']+$used['width'];$usedBottom=$used['y']+$used['height'];
            if ($used['x'] >= $right || $usedRight <= $space['x'] || $used['y'] >= $bottom || $usedBottom <= $space['y']) { $next[]=$space;continue; }
            if ($used['x']>$space['x']) $next[]=array_replace($space,['width'=>$used['x']-$space['x']]);
            if ($usedRight<$right) $next[]=array_replace($space,['x'=>$usedRight,'width'=>$right-$usedRight]);
            if ($used['y']>$space['y']) $next[]=array_replace($space,['height'=>$used['y']-$space['y']]);
            if ($usedBottom<$bottom) $next[]=array_replace($space,['y'=>$usedBottom,'height'=>$bottom-$usedBottom]);
        }
        return array_values(array_filter($next, function ($space,$i) use ($next) {
            foreach ($next as $j=>$other) {
                if ($i===$j) continue;
                if ($space['x'] >= $other['x'] && $space['y'] >= $other['y'] && $space['x']+$space['width'] <= $other['x']+$other['width']+0.00001 && $space['y']+$space['height'] <= $other['y']+$other['height']+0.00001) {
                    if ($space!==$other || $j<$i) return false;
                }
            }
            return true;
        },ARRAY_FILTER_USE_BOTH));
    }
}
