<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Repositories\BookRepository;
use App\Repositories\UserRepository;
use App\Services\StripeService;
use App\Services\UploadService;

session_start();

spl_autoload_register(function ($class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(__DIR__ . '/../.env');

if (($_GET['route'] ?? '') === 'asset') {
    $requested = str_replace('..', '', (string) ($_GET['path'] ?? ''));
    $relative = ltrim($requested, '/');
    if (!str_starts_with($relative, 'storage/uploads/')) {
        http_response_code(404);
        exit;
    }

    $fullPath = realpath(__DIR__ . '/../' . $relative);
    $storageRoot = realpath(__DIR__ . '/../storage/uploads');
    if ($fullPath === false || $storageRoot === false || !str_starts_with($fullPath, $storageRoot) || !is_file($fullPath)) {
        http_response_code(404);
        exit;
    }

    $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($fullPath));
    readfile($fullPath);
    exit;
}

$app = require __DIR__ . '/../config/app.php';
$dbConfig = require __DIR__ . '/../config/database.php';
$db = new Database($dbConfig);

$users = new UserRepository($db->pdo());
$books = new BookRepository($db->pdo());
$authController = new AuthController($users);
$bookController = new BookController($books, new UploadService($app), new StripeService());

$route = $_GET['route'] ?? 'home';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    match ($route) {
        'register' => $authController->register(),
        'login' => $authController->login(),
        'logout' => $authController->logout(),
        'book/upload' => $bookController->upload(),
        'book/approve' => $bookController->approve(),
        'book/like' => $bookController->like(),
        'book/boost' => $bookController->boost(),
        default => http_response_code(404),
    };
    exit;
}

$latestBooks = $books->latestApproved();

if ($route === 'book' && isset($_GET['slug'])) {
    $book = $books->approvedBySlug((string) $_GET['slug']);
    if ($book === null) {
        http_response_code(404);
        echo 'Book not found';
        exit;
    }

    $books->incrementViews((int) $book['id']);
    require __DIR__ . '/../templates/book_view.php';
    exit;
}

if ($route === 'dashboard' && !Auth::check()) {
    header('Location: ?route=login');
    exit;
}

if ($route === 'admin' && !Auth::isAdmin()) {
    header('Location: /');
    exit;
}

$pendingBooks = Auth::isAdmin() ? $books->pending() : [];

require __DIR__ . '/../templates/layout.php';
