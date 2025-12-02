<?php
require __DIR__ . '/db.php';

// détail si ?id=#
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post) { http_response_code(404); echo "Article introuvable."; exit; }
    // affichage simple
    ?>
    <!doctype html><html lang="fr"><head><meta charset="utf-8"><title><?=htmlspecialchars($post['title'])?></title><link rel="stylesheet" href="index.css"></head><body>
    <main class="wrap card">
      <a href="actu.php">&larr; Retour aux actualités</a>
      <h1><?=htmlspecialchars($post['title'])?></h1>
      <div class="small">Publié le <?=htmlspecialchars($post['created_at'])?> — <?=htmlspecialchars($post['author'])?></div>
      <?php if (!empty($post['image'])): ?>
        <img src="<?=htmlspecialchars($post['image'])?>" style="max-width:100%;margin-top:12px;border-radius:10px" alt="">
      <?php endif; ?>
      <article style="margin-top:12px;line-height:1.6"><?= nl2br(htmlspecialchars($post['content'])) ?></article>
    </main>
    </body></html>
    <?php
    exit;
}

// liste articles (publiés)
$stmt = $pdo->query("SELECT id,title,slug,created_at,published,image FROM blog_posts WHERE published = 1 ORDER BY created_at DESC");
$posts = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8">
<title>Actualités — Arcadia</title>
<link rel="stylesheet" href="index.css"></head>
<body>
<main class="wrap">
  <h1>Actualités du zoo</h1>
  <?php if (empty($posts)): ?>
    <p>Aucune actualité pour l'instant.</p>
  <?php else: ?>
    <div class="gallery">
      <?php foreach ($posts as $p): ?>
        <a href="actu.php?id=<?= (int)$p['id'] ?>">
          <?php if (!empty($p['image'])): ?><img src="<?=htmlspecialchars($p['image'])?>" alt=""><?php else: ?><img src="https://source.unsplash.com/600x400/?zoo,animal,park" alt=""><?php endif; ?>
          <div style="padding:10px"><strong><?= htmlspecialchars($p['title']) ?></strong><div class="small"><?= htmlspecialchars($p['created_at']) ?></div></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</body></html>