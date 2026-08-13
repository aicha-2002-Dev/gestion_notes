<?php

$routes =[
    '/'=>[
        'controller'=>'controllerEvaluation',
        'action'=>'connexion'
    ],
    '/saisieNote'=>[
        'controller'=>'controllerEvaluation',
        'action'=>'enregistrerNote'
    ],

];

    $uri = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    $route = $routes[$uri] ?? $routes['/'];

    $controller=$route['controller'];
    $action=$route['action'];

    $controllerFile = dirname(__DIR__) . "/controllers/" . $controller . ".php";
    
    if(file_exists($controllerFile)){
        require_once $controllerFile;

        if(function_exists($action)){
            $action();
        }
    }
    else{
        http_response_code(404);
        echo "Page not found";
    }
    
