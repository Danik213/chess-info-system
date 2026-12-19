<?php
declare(strict_types=1);

/** @var Router $router */


$router->get('/', 'HomeController@index');


$router->get('/login', 'AuthController@loginForm');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@registerForm');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout', ['auth' => true]);
$router->get('/forgot-password', 'AuthController@forgotForm');
$router->post('/forgot-password', 'AuthController@forgot');
$router->get('/reset-password/{token}', 'AuthController@resetForm');
$router->post('/reset-password/{token}', 'AuthController@reset');


$router->get('/players', 'PlayerController@index');
$router->post('/players/lookup', 'PlayerController@lookup', ['auth' => true]);
$router->post('/players/{id}/import', 'PlayerController@importGames', ['auth' => true]);
$router->get('/players/{id}', 'PlayerController@show');


$router->get('/games', 'GameController@index');
$router->get('/games/{id}', 'GameController@show');
$router->post('/games/{id}/save', 'GameController@save', ['auth' => true]);
$router->post('/games/{id}/comments', 'GameController@comment', ['auth' => true]);


$router->get('/openings', 'OpeningController@index');
$router->get('/openings/{id}', 'OpeningController@show');


$router->get('/clubs', 'ClubController@index');
$router->get('/clubs/create', 'ClubController@create', ['auth' => true]);
$router->post('/clubs', 'ClubController@store', ['auth' => true]);
$router->get('/clubs/{id}', 'ClubController@show');
$router->get('/clubs/{id}/edit', 'ClubController@edit', ['auth' => true]);
$router->post('/clubs/{id}/update', 'ClubController@update', ['auth' => true]);
$router->post('/clubs/{id}/delete', 'ClubController@destroy', ['auth' => true]);
$router->post('/clubs/{id}/join', 'ClubController@join', ['auth' => true]);
$router->post('/clubs/{id}/leave', 'ClubController@leave', ['auth' => true]);


$router->get('/clubs/{id}/tournaments/create', 'TournamentController@create', ['auth' => true]);
$router->post('/clubs/{id}/tournaments', 'TournamentController@store', ['auth' => true]);
$router->get('/tournaments/{id}', 'TournamentController@show');
$router->get('/tournaments/{id}/edit', 'TournamentController@edit', ['auth' => true]);
$router->post('/tournaments/{id}/update', 'TournamentController@update', ['auth' => true]);
$router->post('/tournaments/{id}/delete', 'TournamentController@destroy', ['auth' => true]);


$router->get('/compare', 'CompareController@index');


$router->get('/account', 'AccountController@profile', ['auth' => true]);
$router->post('/account/update', 'AccountController@update', ['auth' => true]);
$router->post('/account/password', 'AccountController@changePassword', ['auth' => true]);
$router->get('/account/import', 'AccountController@importForm', ['auth' => true]);
$router->post('/account/import', 'AccountController@import', ['auth' => true]);
$router->post('/account/import/game', 'AccountController@importGame', ['auth' => true]);
$router->get('/account/games', 'AccountController@games', ['auth' => true]);
$router->post('/account/games/{id}/note', 'AccountController@saveNote', ['auth' => true]);
$router->post('/account/games/{id}/remove', 'AccountController@removeSaved', ['auth' => true]);
$router->get('/account/clubs', 'AccountController@clubs', ['auth' => true]);


$router->get('/passport', 'PassportController@index', ['auth' => true]);
$router->get('/passport/print', 'PassportController@print', ['auth' => true]);


$moderator = ['roles' => ['moderator', 'admin']];
$router->get('/moderator', 'ModeratorController@index', $moderator);
$router->post('/moderator/comments/{id}/hide', 'ModeratorController@hide', $moderator);
$router->post('/moderator/comments/{id}/show', 'ModeratorController@show', $moderator);


$admin = ['roles' => ['admin']];
$router->get('/admin/users', 'AdminController@users', $admin);
$router->post('/admin/users/{id}/role', 'AdminController@setRole', $admin);
$router->post('/admin/users/{id}/toggle', 'AdminController@toggleActive', $admin);
$router->get('/admin/openings', 'AdminController@openings', $admin);
$router->post('/admin/openings', 'AdminController@openingStore', $admin);
$router->post('/admin/openings/{id}/update', 'AdminController@openingUpdate', $admin);
$router->post('/admin/openings/{id}/delete', 'AdminController@openingDelete', $admin);
$router->get('/admin/sync', 'AdminController@syncForm', $admin);
$router->post('/admin/sync', 'AdminController@sync', $admin);
$router->get('/admin/reports', 'AdminController@reports', $admin);
$router->get('/admin/reports/{type}/csv', 'AdminController@reportCsv', $admin);