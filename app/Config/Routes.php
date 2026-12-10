<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->addPlaceholder('bookingId', '[1-9][0-9]{0,9}');
$routes->get('/', 'Home::index');
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->post('login/demo', 'Auth::demo');
$routes->post('logout', 'Auth::logout', ['filter' => 'portal']);

$routes->group('', ['filter' => 'portal'], static function (RouteCollection $routes): void {
    $routes->get('overview', 'Workspace::overview');
    $routes->get('calendar', 'Calendar::index');
    $routes->get('facilities', 'Workspace::facilities');
    $routes->get('policies', 'Workspace::policies');
    $routes->get('bookings/(:bookingId)', 'Bookings::show/$1');
    $routes->get('bookings/(:bookingId)/slip', 'Bookings::slip/$1');
});

$routes->group('', ['filter' => 'portal:User'], static function (RouteCollection $routes): void {
    $routes->get('bookings', 'Bookings::index');
    $routes->get('bookings/new', 'Bookings::form');
    $routes->get('bookings/availability', 'Calendar::availability');
    $routes->post('bookings', 'Bookings::save');
    $routes->post('bookings/(:bookingId)/edit', 'Bookings::save/$1');
    $routes->post('bookings/(:bookingId)/delete', 'Bookings::delete/$1');
    $routes->get('calendar/slots', 'Calendar::slots');
});

$routes->group('', ['filter' => 'portal:Administrator'], static function (RouteCollection $routes): void {
    $routes->get('approvals', 'Bookings::approvals');
    $routes->get('approvals/(:bookingId)/reject', 'Bookings::rejectionForm/$1');
    $routes->post('approvals/(:bookingId)/decision', 'Bookings::decide/$1');
});
