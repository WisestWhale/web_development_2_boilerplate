<?php

/**
 * This is the central route handler of the application.
 * It uses FastRoute to map URLs to controller methods.
 * 
 * See the documentation for FastRoute for more information: https://github.com/nikic/FastRoute
 */

// CORS headers for localhost requests
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (preg_match('/^https?:\/\/(localhost|127\.0\.0\.1|::1)(:\d+)?$/', $origin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    // Specifies which HTTP methods are allowed when accessing the resource from the origin
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    // Specifies which HTTP headers can be used when making the actual request
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    // Allows cookies and authentication credentials to be sent with cross-origin requests
    header('Access-Control-Allow-Credentials: true');
    // Specifies how long (in seconds) the browser can cache the preflight response (24 hours)
    header('Access-Control-Max-Age: 86400');
}

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
   

    require __DIR__ . '/../vendor/autoload.php';
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->safeLoad(); 
    use FastRoute\RouteCollector;
    use function FastRoute\simpleDispatcher;

/**
 * Define the routes for the application.
 */
$dispatcher = simpleDispatcher(function (RouteCollector $r) {
    // Article routes
    $r->addRoute('GET', '/articles', ['App\Controllers\ArticleController', 'getAll']);
    $r->addRoute('GET', '/articles/{id}', ['App\Controllers\ArticleController', 'get']);
    $r->addRoute('POST', '/articles', ['App\Controllers\ArticleController', 'create']);
    $r->addRoute('PUT', '/articles/{id}', ['App\Controllers\ArticleController', 'update']);
    $r->addRoute('DELETE', '/articles/{id}', ['App\Controllers\ArticleController', 'delete']);
    $r->addRoute('POST', '/auth/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('POST', '/auth/login',    ['App\Controllers\AuthController', 'login']);
    $r->addRoute('GET',  '/auth/me',       ['App\Controllers\AuthController', 'me']);
    // Breach routes
    // Breach routes
    $r->addRoute('POST', '/breaches/check',           ['App\Controllers\BreachController',  'check']);
    $r->addRoute('GET',  '/breaches/my',              ['App\Controllers\BreachController',  'myBreaches']);
    $r->addRoute('GET',  '/breaches/risk-score',      ['App\Controllers\BreachController',  'myRiskScore']);
    $r->addRoute('GET',  '/breaches/all',             ['App\Controllers\BreachController',  'getAllBreaches']);
    $r->addRoute('GET',  '/breaches/ai-report',       ['App\Controllers\BreachController',  'aiReport']);
    $r->addRoute('GET',  '/breaches/monitors',        ['App\Controllers\MonitorController', 'list']);
    $r->addRoute('POST', '/breaches/monitors',        ['App\Controllers\MonitorController', 'add']);
    $r->addRoute('DELETE', '/breaches/monitors/{id}', ['App\Controllers\MonitorController', 'remove']);
    $r->addRoute('GET',  '/breaches/{id}',            ['App\Controllers\BreachController',  'getById']);
    $r->addRoute('PUT',  '/auth/profile',             ['App\Controllers\AuthController',    'updateProfile']);
    // Admin
    $r->addRoute('GET',    '/admin/users',                 ['App\Controllers\AdminController', 'getUsers']);
    $r->addRoute('GET',    '/admin/users/{id}/profile',    ['App\Controllers\AdminController', 'getUserProfile']);
    $r->addRoute('PUT',    '/admin/users/{id}/profile',    ['App\Controllers\AdminController', 'updateUserProfile']);
    $r->addRoute('PUT',    '/admin/users/{id}/role',       ['App\Controllers\AdminController', 'updateRole']);
    $r->addRoute('DELETE', '/admin/users/{id}',            ['App\Controllers\AdminController', 'deleteUser']);
});


/**
 * Get the request method and URI from the server variables and invoke the dispatcher.
 */
$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

/**
 * Switch on the dispatcher result and call the appropriate controller method if found.
 */
switch ($routeInfo[0]) {
    // Handle not found routes
    case FastRoute\Dispatcher::NOT_FOUND:
        http_response_code(404);
        echo 'Not Found';
        break;
    // Handle routes that were invoked with the wrong HTTP method
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        echo 'Method Not Allowed';
        break;
    // Handle found routes
    case FastRoute\Dispatcher::FOUND:
        $class = $routeInfo[1][0];
        $method = $routeInfo[1][1];
        $controller = new $class();
        $vars = $routeInfo[2];
        $controller->$method($vars);
        break;
}