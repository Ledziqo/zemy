<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class SubscriptionPaymentSettings
{
    public static function all(): array
    {
        $path=storage_path('app/subscription-payment-settings.json');
        if (is_file($path)) return json_decode(File::get($path),true,512,JSON_THROW_ON_ERROR);
        $methods=[];
        foreach (['telebirr'=>'Telebirr','cbe'=>'CBE','awash'=>'Awash Bank','abyssinia'=>'Bank of Abyssinia'] as $id=>$name) {
            $methods[]=['id'=>$id,'name'=>$name,'account'=>(string)config('payment.'.$id),'image_path'=>null];
        }
        return ['methods'=>$methods,'telegram'=>(string)config('payment.telegram','@Zemtab')];
    }

    public static function telegram(): string { return self::all()['telegram']; }

    public static function methodNames(): array
    {
        return collect(self::all()['methods'])->pluck('name')->push('Cash')->unique()->values()->all();
    }

    public static function save(array $settings): void
    {
        $path=storage_path('app/subscription-payment-settings.json');
        File::ensureDirectoryExists(dirname($path));
        File::replace($path,json_encode($settings,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    }
}
