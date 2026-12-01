<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

Auth::refresh();
$router = new Router();

$router->get('/', fn() => BookController::home());
$router->get('/login', fn() => AuthController::loginForm());
$router->post('/login', fn() => AuthController::login());
$router->get('/register', fn() => AuthController::registerForm());
$router->post('/register', fn() => AuthController::register());
$router->post('/logout', fn() => AuthController::logout());

$router->get('/books', fn() => BookController::index());
$router->get('/books/{id}', fn($p) => BookController::show((int)$p['id']));
$router->get('/books/{id}/read', fn($p) => BookController::read((int)$p['id']));
$router->get('/books/{id}/download', fn($p) => BookController::download((int)$p['id']));
$router->get('/books/{id}/file', fn($p) => BookController::file((int)$p['id']));
$router->post('/books/{id}/delete', fn($p) => BookController::delete((int)$p['id']));

$router->get('/upload', fn() => BookController::uploadForm());
$router->post('/upload', fn() => BookController::upload());

$router->get('/profile', fn() => ProfileController::me());
$router->get('/leaderboard', fn() => ProfileController::leaderboard());
$router->post('/profile/password', fn() => ProfileController::changePassword());

$router->get('/admin', fn() => AdminController::index());
$router->post('/admin/users/{id}/role', fn($p) => AdminController::setRole((int)$p['id']));
$router->post('/admin/users/{id}/toggle', fn($p) => AdminController::toggleUser((int)$p['id']));

$router->post('/api/progress', fn() => ApiController::progress());
$router->post('/api/session/ping', fn() => ApiController::sessionPing());
$router->post('/api/notes', fn() => ApiController::addNote());
$router->get('/api/notes/{bookId}', fn($p) => ApiController::notes((int)$p['bookId']));

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
