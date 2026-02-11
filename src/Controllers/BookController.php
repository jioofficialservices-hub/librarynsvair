<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Repositories\BookRepository;
use App\Services\StripeService;
use App\Services\UploadService;

final class BookController
{
    public function __construct(
        private BookRepository $books,
        private UploadService $uploadService,
        private StripeService $stripeService
    ) {
    }

    public function upload(): void
    {
        if (!Auth::check() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            header('Location: ?route=login');
            return;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($title === '') {
            $_SESSION['flash'] = 'Title is required.';
            header('Location: ?route=dashboard');
            return;
        }

        try {
            $pdfPath = $this->uploadService->save($_FILES['pdf'] ?? [], 'pdf');
            $coverPath = $this->uploadService->save($_FILES['cover'] ?? [], 'cover');

            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) . '-' . bin2hex(random_bytes(3));

            $this->books->create([
                'user_id' => Auth::user()['id'],
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'pdf_path' => $pdfPath,
                'cover_path' => $coverPath,
            ]);

            $_SESSION['flash'] = 'Book uploaded and pending approval.';
        } catch (\Throwable $e) {
            $_SESSION['flash'] = $e->getMessage();
        }

        header('Location: ?route=dashboard');
    }

    public function approve(): void
    {
        if (!Auth::isAdmin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            header('Location: ?route=login');
            return;
        }

        $id = (int) ($_POST['book_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');

        if ($id > 0 && $action === 'approve') {
            $this->books->approve($id);
        }

        if ($id > 0 && $action === 'reject') {
            $this->books->reject($id);
        }

        header('Location: ?route=admin');
    }

    public function like(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(422);
            return;
        }

        $id = (int) ($_POST['book_id'] ?? 0);
        if ($id > 0) {
            $this->books->incrementLikes($id);
        }

        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'));
    }

    public function boost(): void
    {
        if (!Auth::check() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            header('Location: ?route=login');
            return;
        }

        $bookId = (int) ($_POST['book_id'] ?? 0);

        try {
            $url = $this->stripeService->createCheckoutSession($bookId);
            header('Location: ' . $url);
        } catch (\Throwable $e) {
            $_SESSION['flash'] = $e->getMessage();
            header('Location: ?route=dashboard');
        }
    }
}
