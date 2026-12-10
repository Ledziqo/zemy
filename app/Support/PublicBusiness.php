<?php

namespace App\Support;

final class PublicBusiness
{
    public static function info(): array
    {
        return [
            'name'=>'ZemTab', 'legalName'=>'Maxrez Graphics & Printing plc',
            'url'=>url('/'), 'telephone'=>'+251974217074', 'email'=>'zemtab.support@gmail.com',
            'address'=>'House no. 359, Gabon Street, Woreda 02, Addis Ababa 7202, Ethiopia',
            'sameAs'=>['https://t.me/Zemtab'],
            'description'=>'ZemTab helps hotels in Ethiopia offer QR room service menus, housekeeping and maintenance requests, Do Not Disturb, hotel directories, and private guest feedback.',
            'paymentNote'=>'ZemTab displays payment instructions and lets staff record payments. It does not process payments or transfer money.',
            'links'=>['about'=>url('/about'),'contact'=>url('/contact'),'terms'=>url('/terms'),'privacy'=>url('/privacy'),'demo'=>url('/demo')],
        ];
    }

    public static function pages(): array
    {
        $i=self::info();
        return [
            'home'=>['title'=>'ZemTab — Hotel room QR and guest services','sections'=>[
                'What ZemTab does'=>$i['description'],
                'Digital menus'=>'Create and update menus, categories, item descriptions, prices and availability. Separate menus can have their own QR cards. Guest menus open in a browser without an app download.',
                'Optional services'=>'Hotels can choose which services appear on the main room QR or on separate cards. Staff receive food orders on the Work Board and handle housekeeping, maintenance, and reception requests in Guest Services.',
                'Payments'=>$i['paymentNote'],
                'Get started'=>'Request a demonstration at '.$i['url'].'/#demo or contact '.$i['email'].'. Pricing and available services depend on the agreed subscription.',
            ]],
            'about'=>['title'=>'About ZemTab','sections'=>[
                'Our business'=>'ZemTab operates under '.$i['legalName'].' in Addis Ababa, Ethiopia. '.$i['description'],
                'How it works'=>'Guests scan the QR code in their room to see the services their hotel offers. A room code unlocks ordering and room requests, and reception ends access when the guest leaves.',
                'Our location'=>$i['address'],
            ]],
            'contact'=>['title'=>'Contact ZemTab','sections'=>[
                'Phone'=>$i['telephone'], 'Email'=>$i['email'], 'Telegram'=>'https://t.me/Zemtab',
                'Company and address'=>$i['legalName'].' — '.$i['address'],
                'Request a demo'=>'Tell us your venue name, location and the services you need through the demo request form at '.$i['url'].'/#demo.',
            ]],
            'terms'=>['title'=>'Service terms','sections'=>[
                'Provider'=>'ZemTab is operated by '.$i['legalName'].'. Contact '.$i['email'].' for questions about service terms.',
                'Service scope'=>'ZemTab provides digital menus and optional hospitality software services. Features depend on the venue configuration and its subscription agreement.',
                'Subscription agreements'=>'Your written service agreement or accepted subscription terms specify fees, billing, access, support and termination. This public overview does not replace or change that agreement.',
                'Venue responsibilities'=>'Venues are responsible for their menu content, prices, availability and account access, and for having permission to publish uploaded content. Do not use the service for unlawful activity or unauthorized access.',
                'Payments'=>$i['paymentNote'].' Contact ZemTab for subscription payment instructions and verification.',
                'Questions'=>'Ask ZemTab for the applicable agreement before subscribing. Mandatory legal rights continue to apply.',
            ]],
            'privacy'=>['title'=>'Privacy information','sections'=>[
                'Who to contact'=>'ZemTab is operated by '.$i['legalName'].'. For privacy questions or requests, contact '.$i['email'].'.',
                'Information used by the service'=>'Demo enquiries can include contact and venue details. Service accounts contain login and business information. Depending on the enabled features, venues may collect order details, service requests or optional guest feedback and contact details.',
                'Purpose and access'=>'Information is used to provide the requested services, respond to enquiries, support accounts and maintain the software. Guest feedback is intended for the venue owner or manager rather than public publication.',
                'Hosting and service providers'=>'The service uses hosting and technical providers to operate ZemTab. Hosting is provided through Hostinger in Germany. Account and technical records may contain personal information; enabling guest forms can also introduce personal information.',
                'Cookies'=>'Login sessions and security cookies support account access and request protection. The interface can store display preferences such as theme and language.',
                'Requests'=>'Contact ZemTab to ask about access, correction or removal of information. For information submitted directly to a venue through its menu or feedback form, identify the venue so the request can be routed appropriately. Applicable retention obligations may affect removal.',
            ]],
        ];
    }

    public static function markdown(string $page='home'): string
    {
        $content=self::pages()[$page];$text='# '.$content['title']."\n\n";
        foreach ($content['sections'] as $title=>$paragraph) $text.='## '.$title."\n\n".$paragraph."\n\n";
        $text.="## Key pages\n\n";
        foreach (self::info()['links'] as $name=>$link) $text.='- ['.ucfirst($name).']('.$link.")\n";
        return $text;
    }
}
