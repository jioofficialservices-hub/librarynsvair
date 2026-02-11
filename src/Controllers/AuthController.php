<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Repositories\UserRepository;

final class AuthController
{
    public function __construct(private UserRepository $users)
    {
    }

    public function register(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash'] = 'Invalid security token.';
            header('Location: ?route=register');
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || $email === false || strlen($password) < 8) {
            $_SESSION['flash'] = 'Please submit valid credentials.';
            header('Location: ?route=register');
            return;
        }

        $this->users->create($name, $email, $password);
        $_SESSION['flash'] = 'Account created. Please login.';
        header('Location: ?route=login');
    }

    public function login(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash'] = 'Invalid security token.';
            header('Location: ?route=login');
            return;
        }

        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $_SESSION['flash'] = 'Invalid login.';
            header('Location: ?route=login');
            return;
        }

        Auth::login($user);
        header('Location: ?route=dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: /');
    }
}
