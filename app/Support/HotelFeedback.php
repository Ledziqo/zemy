<?php
namespace App\Support;
final class HotelFeedback
{
    public const GROUPS = [
        'Front office' => ['reservation'=>'Reservation', 'welcoming'=>'Welcoming', 'check_in'=>'Check-in', 'rooming'=>'Rooming', 'guest_service'=>'Guest service', 'checkout'=>'Checkout'],
        'Housekeeping' => ['room_cleanliness'=>'Cleanliness of the room', 'luggage'=>'Luggage service', 'laundry'=>'Laundry service'],
        'Restaurant' => ['ambience'=>'Ambience', 'food'=>'Food', 'staff'=>'Staff', 'value'=>'Value'],
        'Other services' => ['internet'=>'Internet access'],
    ];
    public static function groups(?array $schema = null): array {
        if (!$schema) return self::GROUPS;
        $groups=[];
        foreach($schema['sections']??[] as $section) {
            foreach($section['questions'] as $question) $groups[$section['title']][$question['id']]=$question['label'];
        }
        return $groups;
    }
    public static function keysFor(?array $schema = null): array {
        $groups=self::groups($schema);
        return $groups ? array_merge(...array_map('array_keys',array_values($groups))) : [];
    }
    public static function keys(): array { return array_merge(...array_map('array_keys', array_values(self::GROUPS))); }
}
