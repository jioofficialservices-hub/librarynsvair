<?php

use App\Core\Auth;
use App\Core\Csrf;

?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($app['name']) ?></title>
  <meta name="description" content="Publish and read interactive flipbooks.">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900">
<nav class="bg-white shadow">
  <div class="max-w-6xl mx-auto p-4 flex justify-between">
    <a href="/" class="font-bold">LibraryNSV Air</a>
    <div class="space-x-3">
      <?php if (Auth::check()): ?>
      <a href="?route=dashboard">Dashboard</a>
      <?php if (Auth::isAdmin()): ?><a href="?route=admin">Admin</a><?php endif; ?>
      <form class="inline" method="post" action="?route=logout"><button class="text-red-600">Logout</button></form>
      <?php else: ?>
      <a href="?route=login">Login</a>
      <a href="?route=register">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="max-w-6xl mx-auto p-6">
  <?php if ($flash !== null): ?><p class="mb-4 p-3 bg-amber-100 rounded"><?= htmlspecialchars($flash) ?></p><?php endif; ?>

  <?php if ($route === 'login' || $route === 'register'): ?>
    <form method="post" class="bg-white p-4 rounded shadow max-w-md" action="?route=<?= $route ?>">
      <input type="hidden" name="_csrf" value="<?= Csrf::token() ?>">
      <?php if ($route === 'register'): ?><input class="w-full mb-3 p-2 border" name="name" placeholder="Name" required><?php endif; ?>
      <input class="w-full mb-3 p-2 border" name="email" type="email" placeholder="Email" required>
      <input class="w-full mb-3 p-2 border" name="password" type="password" placeholder="Password" required>
      <button class="bg-blue-600 text-white px-4 py-2 rounded"><?= ucfirst($route) ?></button>
    </form>

  <?php elseif ($route === 'dashboard'): ?>
    <section class="grid md:grid-cols-2 gap-6">
      <form class="bg-white p-4 rounded shadow" method="post" action="?route=book/upload" enctype="multipart/form-data">
        <h2 class="font-semibold mb-3">Upload Book</h2>
        <input type="hidden" name="_csrf" value="<?= Csrf::token() ?>">
        <input class="w-full mb-3 p-2 border" name="title" placeholder="Book title" required>
        <textarea class="w-full mb-3 p-2 border" name="description" placeholder="Short description"></textarea>
        <label class="block text-sm mb-1">PDF (max <?= (int)$app['upload_max_mb'] ?>MB)</label>
        <input class="mb-3" type="file" name="pdf" accept="application/pdf" required>
        <label class="block text-sm mb-1">Cover image</label>
        <input class="mb-3" type="file" name="cover" accept="image/*" required>
        <button class="bg-blue-600 text-white px-4 py-2 rounded">Submit for Approval</button>
      </form>
      <div class="bg-white p-4 rounded shadow">
        <h2 class="font-semibold mb-2">Boost Visibility</h2>
        <p class="text-sm text-slate-600 mb-3">Use Stripe checkout to boost ranking placement.</p>
        <form method="post" action="?route=book/boost">
          <input type="hidden" name="_csrf" value="<?= Csrf::token() ?>">
          <input class="w-full mb-3 p-2 border" type="number" name="book_id" placeholder="Book ID" required>
          <button class="bg-emerald-600 text-white px-4 py-2 rounded">Checkout Boost</button>
        </form>
      </div>
    </section>

  <?php elseif ($route === 'admin'): ?>
    <section class="bg-white rounded shadow p-4">
      <h2 class="font-semibold mb-3">Pending Approvals</h2>
      <?php foreach ($pendingBooks as $pending): ?>
      <form method="post" action="?route=book/approve" class="border-b py-3 flex items-center justify-between gap-3">
        <input type="hidden" name="_csrf" value="<?= Csrf::token() ?>">
        <input type="hidden" name="book_id" value="<?= (int)$pending['id'] ?>">
        <div>
          <p class="font-medium"><?= htmlspecialchars($pending['title']) ?></p>
          <p class="text-xs text-slate-500">by <?= htmlspecialchars($pending['email']) ?></p>
        </div>
        <div class="space-x-2">
          <button class="bg-green-600 text-white px-3 py-1 rounded" name="action" value="approve">Approve</button>
          <button class="bg-red-600 text-white px-3 py-1 rounded" name="action" value="reject">Reject</button>
        </div>
      </form>
      <?php endforeach; ?>
    </section>

  <?php else: ?>
    <section class="mb-6">
      <h1 class="text-2xl font-bold">Launch-ready Flipbook Publishing</h1>
      <p class="text-slate-600">SEO-friendly publishing with approval workflow and shared-hosting-safe architecture.</p>
    </section>
    <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <?php foreach ($latestBooks as $item): ?>
      <article class="bg-white rounded shadow p-3">
        <img src="?route=asset&amp;path=<?= urlencode($item['cover_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="h-40 w-full object-cover rounded mb-2">
        <h3 class="font-medium text-sm"><?= htmlspecialchars($item['title']) ?></h3>
        <p class="text-xs text-slate-500">👁 <?= (int)$item['views_count'] ?> · ❤️ <?= (int)$item['likes_count'] ?></p>
        <a class="text-blue-600 text-sm" href="?route=book&slug=<?= urlencode($item['slug']) ?>">Read now</a>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
