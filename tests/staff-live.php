<?php

use App\Support\StaffLive;
use App\Support\WorkBoardRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

$app = require __DIR__.'/e2e-bootstrap.php';
config(['database.connections.sqlite.database'=>':memory:', 'services.pusher'=>[]]);
DB::purge('sqlite');
Http::preventStrayRequests();
Http::fake(['https://api-eu.pusher.com/*' => Http::response([], 200)]);
if (StaffLive::enabled()) throw new RuntimeException('Missing credentials should disable live updates');
config(['services.pusher'=>['id'=>'123','key'=>'demo','secret'=>'test-secret','cluster'=>'eu']]);
$request = Request::create('/restaurant/staff/live/auth', 'POST', ['socket_id'=>'123.45','channel_name'=>'private-hotel-19']);
$app->instance('request', $request);
$request->setUserResolver(fn () => (object)['restaurant_id'=>18]);
try {
    StaffLive::authorize($request);
    throw new RuntimeException('Foreign hotel was authorized');
} catch (HttpException $e) {
    if ($e->getStatusCode() !== 403) throw $e;
}
$request->merge(['channel_name'=>'private-hotel-18']);
$auth = StaffLive::authorize($request)->getData()->auth;
if ($auth !== 'demo:'.hash_hmac('sha256','123.45:private-hotel-18','test-secret')) throw new RuntimeException('Bad channel signature');
DB::beginTransaction();
WorkBoardRevision::bumpAfterCommit(19);
DB::rollBack();
DB::transaction(function () {
    WorkBoardRevision::bumpAfterCommit(18);
    WorkBoardRevision::bumpAfterCommit(18);
});
$app->terminate();
$sent = Http::recorded();
if ($sent->count() !== 1) throw new RuntimeException('Expected one coalesced event');
$event = $sent->first()[0];
parse_str(parse_url($event->url(), PHP_URL_QUERY),$params);
$signature = $params['auth_signature'];
unset($params['auth_signature']);
$expected = hash_hmac('sha256',"POST\n/apps/123/events\n".http_build_query($params),'test-secret');
if ($expected !== $signature || $params['body_md5'] !== md5($event->body())
    || json_decode($event->body(),true) !== ['name'=>'board.changed','channels'=>['private-hotel-18'],'data'=>'{}']) {
    throw new RuntimeException('Unexpected Pusher event');
}
echo "PASS private channel authorization, commit, rollback, event deduplication and signed refresh signal.\n";
