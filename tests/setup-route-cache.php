<?php
$app = require __DIR__.'/e2e-bootstrap.php';
use App\Http\Controllers\SetupController;
use App\Models\User;
use Illuminate\Http\Request;

$controller = new SetupController;
foreach ([null, new User(['role'=>'owner'])] as $user) {
    $request = Request::create('/setup/run', 'POST', ['clear_route_cache'=>1]);
    $request->setUserResolver(fn () => $user);
    try {
        $controller->run($request);
        throw new RuntimeException('Unauthorized cache clear allowed');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() !== 403) throw $e;
    }
}
putenv('APP_ROUTES_CACHE=tmp/e2e/setup-routes-test.php');
$cache = $app->getCachedRoutesPath();
file_put_contents($cache, '<?php return [];');
$request = Request::create('/setup/run', 'POST', ['clear_route_cache'=>1, 'db_host'=>'must-not-be-applied']);
$request->setUserResolver(fn () => new User(['role'=>'admin']));
$host = config('database.connections.mysql.host');
$view = $controller->run($request);
if (is_file($cache) || !$view->getData()['success']) throw new RuntimeException('Route cache was not cleared');
if (config('database.connections.mysql.host') !== $host) throw new RuntimeException('Database config changed');
if (!str_contains(file_get_contents(resource_path('views/setup/show.blade.php')), 'name="clear_route_cache"')) throw new RuntimeException('Button missing');
echo "Passed setup cache clearing, admin authorization and database isolation checks.\n";
