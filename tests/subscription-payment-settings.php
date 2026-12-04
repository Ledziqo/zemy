<?php
$app=require __DIR__.'/e2e-bootstrap.php';
$app->useStoragePath(base_path('tmp/payment-settings-test-'.uniqid()));
use App\Support\SubscriptionPaymentSettings as Settings;
use Illuminate\Http\Request;
$session=app('session')->driver();$session->start();
$controller=new App\Http\Controllers\Admin\PaymentController;
$checks=0;
function paymentCheck($condition,$message){global $checks;if(!$condition)throw new RuntimeException($message);$checks++;}
function paymentRequest($data){global $session;$q=Request::create('/admin/payment-settings','POST',$data);$q->setLaravelSession($session);app()->instance('request',$q);return $q;}
$initial=Settings::all();
paymentCheck(count($initial['methods'])===4&&$initial['methods'][0]['account']===config('payment.telebirr'),'existing payment details carried over');
$controller->saveSettings(paymentRequest(['methods_present'=>1,'telegram'=>'@TestSupport','methods'=>[
 ['id'=>'telebirr','name'=>'Renamed wallet','account'=>'123456','account_name'=>'Maxrez Graphics & Printing plc','image_size'=>120],['name'=>'New Bank','account'=>'987654'],
]]));
$saved=Settings::all();paymentCheck(count($saved['methods'])===2,'add and remove methods persisted');
paymentCheck($saved['methods'][0]['name']==='Renamed wallet'&&$saved['methods'][0]['account']==='123456','name and account editable');
paymentCheck(Settings::telegram()==='@TestSupport','support contact persisted');
$html=view('restaurant.subscription-payment-methods')->render();
paymentCheck($saved['methods'][0]['account_name']==='Maxrez Graphics & Printing plc'&&str_contains($html,'Maxrez Graphics &amp; Printing plc'),'account holder saved and displayed safely');
paymentCheck($saved['methods'][1]['account_name']==='','account holder remains optional');
paymentCheck($saved['methods'][0]['image_size']===120&&$saved['methods'][1]['image_size']===64,'image size saved with backward compatible default');
paymentCheck(str_contains($html,'Renamed wallet')&&str_contains($html,'New Bank')&&!str_contains($html,'Awash'),'instructions use only configured methods');
$saved['methods'][0]['image_path']='uploads/subscription-payment-methods/test.png';Settings::save($saved);
$html=view('restaurant.subscription-payment-methods')->render();paymentCheck(str_contains($html,'width:120px;height:120px'),'customer instructions use selected image size');
$controller->saveSettings(paymentRequest(['methods_present'=>1,'telegram'=>'@TestSupport','methods'=>[['id'=>'telebirr','name'=>'Wallet','account'=>'123456']]]));
paymentCheck(Settings::all()['methods'][0]['image_path']==='uploads/subscription-payment-methods/test.png','unchanged image retained');
$html=view('restaurant.subscription-payment-methods')->render();paymentCheck(str_contains($html,'test.png'),'method image appears in instructions');
$controller->saveSettings(paymentRequest(['methods_present'=>1,'telegram'=>'@TestSupport','methods'=>[['id'=>'telebirr','name'=>'Wallet','account'=>'123456','remove_image'=>1]]]));
paymentCheck(Settings::all()['methods'][0]['image_path']===null,'image can be removed');
$originalPublic=public_path();$app->usePublicPath(storage_path('test-public'));
Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path('app'));
$imageFile=storage_path('app/test.png');
file_put_contents($imageFile,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aM1sAAAAASUVORK5CYII='));
clearstatcache();
$imageFile=realpath($imageFile);
$q=paymentRequest(['methods_present'=>1,'telegram'=>'@TestSupport','methods'=>[['id'=>'telebirr','name'=>'Wallet','account'=>'123456']]]);
$q->files->set('methods',[['image'=>new Illuminate\Http\UploadedFile($imageFile,'test.png','image/png',null,true)]]);
$controller->saveSettings($q);
paymentCheck(is_file(public_path(Settings::all()['methods'][0]['image_path'])),'uploaded image stored and linked to method');
$app->usePublicPath($originalPublic);
foreach([
 ['methods'=>[['id'=>'unknown','name'=>'Bank','account'=>'1']]],
 ['methods'=>[['name'=>'','account'=>'1']]],
 ['methods'=>[['name'=>'Bank','account'=>'1','image_size'=>999]]],
 ['methods'=>[['name'=>'Bank','account'=>'1','image_path'=>'https://bad.example/image']]],
] as $invalid){try{$controller->saveSettings(paymentRequest($invalid+['methods_present'=>1,'telegram'=>'@TestSupport']));throw new RuntimeException('Invalid method accepted');}catch(Illuminate\Validation\ValidationException $e){$checks++;}}
$controller->saveSettings(paymentRequest(['methods_present'=>1,'telegram'=>'@TestSupport']));
paymentCheck(Settings::all()['methods']===[],'remove all does not restore old default methods');
paymentCheck(str_contains(view('restaurant.subscription-payment-methods')->render(),'Contact ZemTab'),'empty methods display support guidance');
$admin=new App\Models\User(['name'=>'Test Admin','role'=>'admin']);Illuminate\Support\Facades\Auth::setUser($admin);
paymentRequest([]);view()->share('errors',new Illuminate\Support\ViewErrorBag());
$html=$controller->settings()->render();
paymentCheck(str_contains($html,'Add payment method')&&str_contains($html,'multipart/form-data'),'admin form renders add controls and image upload form');
echo "Passed $checks subscription payment settings checks.\n";
