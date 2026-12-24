<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Base Path
|--------------------------------------------------------------------------
*/

define('BASE_PATH', 
    dirname(__DIR__, 2)
);

/*
|--------------------------------------------------------------------------
| Imports
|--------------------------------------------------------------------------
*/

use App\Core\LogManager;
use App\Routing\Router;

/*
|--------------------------------------------------------------------------
| Bootstrap Framework
|--------------------------------------------------------------------------
*/

$app = require_once BASE_PATH . '/bootstrap/console.php';

/*
|--------------------------------------------------------------------------
| Resolve Logger & Router
|--------------------------------------------------------------------------
*/

$logger = $app->get(LogManager::class);
$router = $app->get(Router::class);

/*
|--------------------------------------------------------------------------
| Load Route Config
|--------------------------------------------------------------------------
*/

$routeConfig = $app->config()
    ->get('router');

/*
|--------------------------------------------------------------------------
| Check Caching Configuration
|--------------------------------------------------------------------------
*/

if ($routeConfig['cache'] === false) {

    $logger->channel('router')
        ->error('Route caching disabled in the configuration', [
            'fix' => 'Go to `/config/router.php`, set cache to `true` and try again.'
        ]);

    echo "Route caching is currently disabled in the configuration and therefore, this process cannot continue. \n";

    exit;
}

/*
|--------------------------------------------------------------------------
| Load Route Collections
|--------------------------------------------------------------------------
*/
$routeCollections = $routeConfig['collections'] ?? ['api', 'web'];

$totalCollections = 0;

foreach ($routeCollections as $collection) {

    $file = BASE_PATH . "/routes/{$collection}.php";

    if (!file_exists($file)) {

        $logger->channel('router')
            ->info('Route file missing for cache operation', [
                'file' => $file,
                'fix' => "Go to `/routes` and check if `{$collection}.php` exists."
            ]);

        echo "Skipping missing route file: {$collection}.php\n";

        continue;
    }

    $router->loadCollection($collection, $file);

    $totalCollections++;
}

/*
|--------------------------------------------------------------------------
| Convert Route Objects To Cacheable Arrays
|--------------------------------------------------------------------------
*/

$cacheRoutes = $router->cacheRoutes();

/*
|--------------------------------------------------------------------------
| Cache Location
|--------------------------------------------------------------------------
*/

$cacheDirectory = BASE_PATH . '/storage/framework/cache/route';

$cacheFile = $cacheDirectory . '/routes.php';

/*
|--------------------------------------------------------------------------
| Create Cache Directory
|--------------------------------------------------------------------------
*/

if (!is_dir($cacheDirectory)) {

    mkdir(
        $cacheDirectory,
        0777,
        true
    );
}

/*
|--------------------------------------------------------------------------
| Write Route Cache
|--------------------------------------------------------------------------
*/

$cacheContents =
    "<?php\n\n" .
    "return " .
    var_export($cacheRoutes, true) .
    ";\n";

file_put_contents(
    $cacheFile,
    $cacheContents,
    LOCK_EX
);

/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

$totalRoutes = 0;

foreach ($cacheRoutes as $collection => $routeSet) {

    $static = 0;
    $dynamic = 0;

    /*
    |--------------------------------------------------------------------------
    | Static Count
    |--------------------------------------------------------------------------
    */

    foreach ($routeSet['static'] ?? [] as $methodRoutes) {

        $static += count($methodRoutes);
    }

    /*
    |--------------------------------------------------------------------------
    | Dynamic Count
    |--------------------------------------------------------------------------
    */

    foreach ($routeSet['dynamic'] ?? [] as $methodRoutes) {

        foreach ($methodRoutes as $group) {

            $dynamic += count($group);
        }
    }

    $count = $static + $dynamic;

    $totalRoutes += $count;

    echo sprintf(
        "%-10s : %d routes\n",
        strtoupper($collection),
        $count
    );
}

/*
|--------------------------------------------------------------------------
| Summary
|--------------------------------------------------------------------------
*/

echo "----------------------------------------\n";

echo "Collections : {$totalCollections}\n";

echo "Total Routes: {$totalRoutes}\n";

echo "----------------------------------------\n";

echo "Route cache generated successfully.\n";

echo "Cache File : {$cacheFile}\n";