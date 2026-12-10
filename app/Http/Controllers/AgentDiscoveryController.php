<?php

namespace App\Http\Controllers;

use App\Support\PublicBusiness;
use Illuminate\Http\Request;

class AgentDiscoveryController extends Controller
{
    public const PROTOCOLS=['2025-11-25','2025-06-18','2025-03-26'];
    public const NAME='com.zemtab/public';
    public const VERSION='1.0.0';

    public function page(Request $request, string $page)
    {
        abort_unless(isset(PublicBusiness::pages()[$page]) && $page!=='home',404);
        if ($request->prefers(['text/html','text/markdown'])==='text/markdown') return $this->markdown($page);
        return response()->view('public.information-page',['page'=>PublicBusiness::pages()[$page]])->header('Vary','Accept');
    }

    public function markdown(string $page='home')
    {
        abort_unless(isset(PublicBusiness::pages()[$page]),404);
        return response(PublicBusiness::markdown($page),200,['Content-Type'=>'text/markdown; charset=utf-8','Vary'=>'Accept','X-Content-Type-Options'=>'nosniff']);
    }

    public function llms()
    {
        return response("# ZemTab\n\n> Room QR menus and guest services for hotels, operated by Maxrez Graphics & Printing plc in Ethiopia.\n\n".
            PublicBusiness::markdown()."\n## Agent access\n\n- [Homepage Markdown](".url('/index.md').")\n- [MCP server card](".url('/.well-known/mcp/server-card.json').")\n- MCP endpoint: ".url('/mcp')." (public information only; no customer records or write actions).\n",200,['Content-Type'=>'text/plain; charset=utf-8']);
    }

    public function card()
    {
        return response()->json([
            '$schema'=>'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
            'name'=>self::NAME,'title'=>'ZemTab public information','version'=>self::VERSION,
            'description'=>'Read-only public ZemTab features and contact information. No customer data, account operations or payment processing.',
            'websiteUrl'=>url('/'),
            'capabilities'=>self::capabilities(),
            'remotes'=>[['type'=>'streamable-http','url'=>url('/mcp'),'supportedProtocolVersions'=>self::PROTOCOLS]],
        ])->header('Access-Control-Allow-Origin','*')->header('Cache-Control','public, max-age=3600');
    }

    public static function tools(): array
    {
        return [['name'=>'get_zemtab_information','description'=>'Get public ZemTab features, provider and contact information. Does not access venue accounts or personal records.',
            'inputSchema'=>['type'=>'object','properties'=>(object)[],'additionalProperties'=>false],
            'annotations'=>['readOnlyHint'=>true,'destructiveHint'=>false,'idempotentHint'=>true,'openWorldHint'=>false]]];
    }

    public static function capabilities(): array
    {
        return ['tools'=>['listChanged'=>false]];
    }

    public function mcp(Request $request)
    {
        $origin=$request->header('Origin');
        $allowed=array_unique([rtrim(config('app.url'),'/'),'https://zemtab.com','https://www.zemtab.com']);
        if ($origin && !in_array($origin,$allowed,true)) return $this->error(null,-32600,'Origin not allowed',403);
        if (!$request->isMethod('post')) return response('',405)->header('Allow','POST');
        if (!$request->isJson()) return $this->error(null,-32600,'Use application/json',415);
        if (strlen($request->getContent())>16384) return $this->error(null,-32600,'Request too large',413);
        $version=$request->header('MCP-Protocol-Version');
        if ($version && !in_array($version,self::PROTOCOLS,true)) return $this->error(null,-32600,'Unsupported protocol version',400);
        try {$message=json_decode($request->getContent(),true,32,JSON_THROW_ON_ERROR);} catch (\JsonException) {return $this->error(null,-32700,'Parse error',400);}
        if (!is_array($message)||array_is_list($message)||($message['jsonrpc']??null)!=='2.0'||!is_string($message['method']??null)) return $this->error(null,-32600,'Invalid request',400);
        $id=$message['id']??null;
        if ($id!==null&&!is_int($id)&&!is_string($id)) return $this->error(null,-32600,'Invalid request id',400);
        if (!array_key_exists('id',$message)) return response('',202);
        $params=$message['params']??[];
        if (!is_array($params)) return $this->error($id,-32602,'Invalid params');
        if ($message['method']==='initialize' && (
            !is_string($params['protocolVersion']??null) || !is_array($params['capabilities']??null) ||
            !is_string($params['clientInfo']['name']??null) || !is_string($params['clientInfo']['version']??null)
        )) return $this->error($id,-32602,'Initialization requires protocolVersion, capabilities and clientInfo');
        $result=match($message['method']) {
            'initialize'=>['protocolVersion'=>in_array($params['protocolVersion']??null,self::PROTOCOLS,true)?$params['protocolVersion']:self::PROTOCOLS[0],
                'capabilities'=>self::capabilities(),'serverInfo'=>['name'=>self::NAME,'version'=>self::VERSION],
                'instructions'=>'Only public ZemTab information is available. No account, venue or payment operations are supported.'],
            'ping'=>(object)[],
            'tools/list'=>['tools'=>self::tools()],
            'tools/call'=>null,
            default=>false,
        };
        if ($result===false) return $this->error($id,-32601,'Method not found');
        if ($message['method']==='tools/call') {
            if (($params['name']??null)!=='get_zemtab_information') return $this->error($id,-32602,'Unknown tool');
            if (!is_array($params['arguments']??[])||($params['arguments']??[])!==[]) return $this->error($id,-32602,'This tool takes no arguments');
            $result=['content'=>[['type'=>'text','text'=>json_encode(PublicBusiness::info(),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]],'isError'=>false];
        }
        return response()->json(['jsonrpc'=>'2.0','id'=>$id,'result'=>$result])->header('Cache-Control','no-store');
    }

    private function error($id,int $code,string $message,int $status=200)
    {
        return response()->json(['jsonrpc'=>'2.0','id'=>$id,'error'=>compact('code','message')],$status)->header('Cache-Control','no-store');
    }
}
