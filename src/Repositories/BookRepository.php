<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BookRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(array $payload): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO books (user_id, title, slug, description, pdf_path, cover_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            $payload['user_id'],
            $payload['title'],
            $payload['slug'],
            $payload['description'],
            $payload['pdf_path'],
            $payload['cover_path'],
            'pending',
        ]);
    }

    public function pending(): array
    {
        return $this->pdo->query('SELECT b.*, u.email FROM books b JOIN users u ON u.id = b.user_id WHERE b.status = "pending" ORDER BY b.created_at DESC')->fetchAll();
    }

    public function approve(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE books SET status = "approved", approved_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function reject(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE books SET status = "rejected" WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function approvedBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT b.*, u.name as author_name FROM books b JOIN users u ON u.id = b.user_id WHERE b.slug = ? AND b.status = "approved" LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function latestApproved(int $limit = 12): array
    {
        $stmt = $this->pdo->prepare('SELECT id, title, slug, cover_path, views_count, likes_count FROM books WHERE status = "approved" ORDER BY approved_at DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function incrementViews(int $bookId): void
    {
        $stmt = $this->pdo->prepare('UPDATE books SET views_count = views_count + 1 WHERE id = ?');
        $stmt->execute([$bookId]);
    }

    public function incrementLikes(int $bookId): void
    {
        $stmt = $this->pdo->prepare('UPDATE books SET likes_count = likes_count + 1 WHERE id = ?');
        $stmt->execute([$bookId]);
    }
}
