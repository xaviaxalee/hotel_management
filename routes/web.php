<?php
/*
|--------------------------------------------------------------------------
| Web Routes File
|--------------------------------------------------------------------------
| Defines application URL routes.
|--------------------------------------------------------------------------
*/

$request = $_SERVER['REQUEST_URI'];

/*
|--------------------------------------------------------------------------
| Basic Routing Logic
|--------------------------------------------------------------------------
| Later this will evolve into a full router system.
|--------------------------------------------------------------------------
*/

if ($request === '/hotel-management-system/public/' || $request === '/hotel-management-system/public') {
    echo "Welcome to " . APP_NAME;
} else {
    echo "404 - Page Not Found";
}