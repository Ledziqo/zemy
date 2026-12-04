<?php
$app=require __DIR__.'/e2e-bootstrap.php';
config(['session.driver'=>'array']);
use Illuminate\Http\Request;
use App\Http\Controllers\AgentDiscoveryController;
$checks=0;
function agentCheck($condition,$message){global $checks;if(!$condition)throw new RuntimeException($message);$checks++;}
$controller=new AgentDiscoveryController;
$session=app('session')->driver();$session->start();view()->share('errors',new Illuminate\Support\ViewErrorBag());
function agentRequest($uri='/', $accept='text/html') {global $session;$q=Request::create($uri,'GET',[],[],[],['HTTP_ACCEPT'=>$accept]);$q->setLaravelSession($session);app()->instance('request',$q);return $q;}
$home=new App\Http\Controllers\PublicController;
$response=$home->landing(agentRequest('/','text/markdown'));
agentCheck(str_starts_with($response->headers->get('Content-Type'),'text/markdown'),'homepage negotiates Markdown');
agentCheck(str_contains($response->getContent(),'does not process payments'),'Markdown accurately describes payments');
agentCheck(str_contains($response->headers->get('Link'),'/llms.txt')&&str_contains($response->headers->get('Link'),'/index.md'),'homepage advertises resources');
agentCheck($response->headers->get('Vary')==='Accept','alternate content varies by Accept');
$html=$home->landing(agentRequest())->getContent();
agentCheck(str_contains($html,'public-agent-tools.js')&&str_contains($html,'zemtab-public-information'),'public browser tools load on homepage');
preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s',$html,$blocks);
$organization=null;foreach($blocks[1] as $json){try{$node=json_decode($json,true,512,JSON_THROW_ON_ERROR);}catch(JsonException $e){file_put_contents(base_path('tmp/invalid-public-schema.txt'),$json);throw $e;}if(($node['@type']??'')==='Organization')$organization=$node;}
agentCheck($organization['telephone']==='+251974217074'&&!empty($organization['sameAs']),'schema has real phone and external profile');
foreach(['about','contact','terms','privacy'] as $page){
 agentCheck(str_contains($html,'/'.$page.'"'),'homepage links '.$page);
 $q=agentRequest('/'.$page);$pageResponse=$controller->page($q,$page);agentCheck($pageResponse->getStatusCode()===200&&str_contains($pageResponse->getContent(),'<h1'),'HTML page renders '.$page);
 agentCheck(str_starts_with($controller->page(agentRequest('/'.$page,'text/markdown'),$page)->headers->get('Content-Type'),'text/markdown'),'page supports Markdown '.$page);
}
agentCheck(str_contains($controller->llms()->getContent(),'/contact')&&str_contains($controller->llms()->getContent(),'/mcp'),'llms file links useful resources');
$card=$controller->card()->getData(true);agentCheck($card['remotes'][0]['url']===url('/mcp')&&$card['name']===AgentDiscoveryController::NAME,'card points to real endpoint');
function rpc($method,$params=[], $origin=null,$version=null){global $controller;$q=Request::create('/mcp','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json, text/event-stream'],json_encode(['jsonrpc'=>'2.0','id'=>1,'method'=>$method,'params'=>$params]));if($origin)$q->headers->set('Origin',$origin);if($version)$q->headers->set('MCP-Protocol-Version',$version);return $controller->mcp($q);}
$initialize=rpc('initialize',['protocolVersion'=>'2025-11-25','capabilities'=>new stdClass,'clientInfo'=>['name'=>'test','version'=>'1']])->getData(true);
agentCheck(isset($card['capabilities']['tools'])&&$card['capabilities']===$initialize['result']['capabilities'],'card declares exactly the capabilities supported by the endpoint');
agentCheck($initialize['result']['serverInfo']['name']===$card['name']&&$initialize['result']['protocolVersion']==='2025-11-25','MCP initializes consistently with card');
agentCheck(isset(rpc('initialize')->getData(true)['error']),'malformed initialization rejected');
$tools=rpc('tools/list')->getData(true)['result']['tools'];agentCheck(count($tools)===1&&$tools[0]['annotations']['readOnlyHint'],'only public read-only tool exposed');
$result=rpc('tools/call',['name'=>'get_zemtab_information','arguments'=>new stdClass])->getData(true)['result'];
$info=json_decode($result['content'][0]['text'],true);agentCheck($info['name']==='ZemTab'&&$info['telephone']==='+251974217074'&&!isset($info['restaurants']),'tool returns public information only');
agentCheck(rpc('tools/call',['name'=>'delete_account'])->getData(true)['error']['code']===-32602,'unknown tool rejected');
agentCheck(rpc('tools/call',['name'=>'get_zemtab_information','arguments'=>['restaurant_id'=>1]])->getData(true)['error']['code']===-32602,'private record parameters rejected');
agentCheck(rpc('tools/list',[],'https://evil.example')->getStatusCode()===403,'foreign browser origins rejected');
agentCheck(rpc('ping',[],null,'invalid')->getStatusCode()===400,'unsupported protocol rejected');
agentCheck($controller->mcp(Request::create('/mcp','GET'))->getStatusCode()===405,'nonstreaming GET returns 405');
$q=Request::create('/mcp','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],'bad-json');agentCheck($controller->mcp($q)->getData(true)['error']['code']===-32700,'invalid JSON rejected');
$q=Request::create('/mcp','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode(['jsonrpc'=>'2.0','method'=>'notifications/initialized']));agentCheck($controller->mcp($q)->getStatusCode()===202,'notifications acknowledged without body');
agentCheck(str_contains(file_get_contents(public_path('robots.txt')),'Content-Signal: search=yes, ai-train=no'),'robots declares requested content signals');
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/about','/contact','/terms','/privacy','/llms.txt','/index.md','/.well-known/mcp/server-card.json'] as $uri) {
 $q=Request::create($uri,'GET');$response=$kernel->handle($q);
 agentCheck($response->getStatusCode()===200,'public HTTP route responds '.$uri);
 $kernel->terminate($q,$response);
}
$q=Request::create('/','GET',[],[],[],['HTTP_ACCEPT'=>'text/markdown']);$response=$kernel->handle($q);
agentCheck($response->getStatusCode()===200&&str_starts_with($response->headers->get('Content-Type'),'text/markdown'),'HTTP homepage negotiates Markdown');$kernel->terminate($q,$response);
$q=Request::create('/mcp','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json, text/event-stream'],json_encode(['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/list']));$response=$kernel->handle($q);
agentCheck($response->getStatusCode()===200&&isset($response->getData(true)['result']['tools']),'public MCP route works through middleware');$kernel->terminate($q,$response);
echo "Passed $checks agent discovery checks.\n";
