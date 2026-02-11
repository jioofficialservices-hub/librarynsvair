<?php

use App\Core\Csrf;

?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($book['title']) ?> | Flipbook</title>
  <meta name="description" content="<?= htmlspecialchars($book['description']) ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/turn.js/3/turn.min.js"></script>
</head>
<body class="bg-slate-900 text-white min-h-screen">
  <div class="max-w-6xl mx-auto p-6">
    <a href="/" class="text-sky-300">← Back</a>
    <h1 class="text-2xl font-bold mt-2"><?= htmlspecialchars($book['title']) ?></h1>
    <p class="text-slate-300">By <?= htmlspecialchars($book['author_name']) ?></p>

    <div id="flipbook" class="mt-6 bg-slate-800 rounded p-3 grid grid-cols-1 md:grid-cols-2 gap-2"></div>

    <form method="post" action="?route=book/like" class="mt-4">
      <input type="hidden" name="_csrf" value="<?= Csrf::token() ?>">
      <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
      <button class="bg-pink-600 px-3 py-2 rounded">Like this book ❤️</button>
    </form>
  </div>
  <script>
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    const pdfUrl = '?route=asset&path=<?= urlencode($book['pdf_path']) ?>';
    const flipbook = document.getElementById('flipbook');

    pdfjsLib.getDocument(pdfUrl).promise.then(async (pdf) => {
      const pages = Math.min(pdf.numPages, 12);
      for (let i = 1; i <= pages; i++) {
        const page = await pdf.getPage(i);
        const viewport = page.getViewport({ scale: 1.0 });
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        await page.render({ canvasContext: ctx, viewport }).promise;
        canvas.className = 'w-full rounded bg-white';
        flipbook.appendChild(canvas);
      }

      if (window.jQuery && window.jQuery.fn.turn) {
        window.jQuery('#flipbook').turn({ autoCenter: true });
      }
    });
  </script>
</body>
</html>
