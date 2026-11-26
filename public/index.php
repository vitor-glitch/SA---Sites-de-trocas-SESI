<?php
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';

$route = $_GET['route'] ?? 'home';
$method = $_SERVER['REQUEST_METHOD'];

$routes = require dirname(__DIR__) . '/routes/web.php';
$key = $method . ' ' . '/' . trim($route, '/');
if (!isset($routes[$key])) { http_response_code(404); view('errors/404'); }
[$class, $action] = $routes[$key];
$controller = new $class($pdo);
$controller->$action();
