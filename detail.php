<?php
// detail.php — affiche la fiche animal depuis data/animals.json
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$dbFile = __DIR__ . '/data/animals.json';

if (!file_exists($dbFile)) {
    http_response_code(500);
    echo 'Base de données "NoSQL" introuvable. Créez data/animals.json';
    exit;
}

$json = file_get_contents($dbFile);
$animals = json_decode($json, true);
if (!is_array($animals)) {
    http_response_code(500);
    echo 'Erreur de lecture de la base JSON.';
    exit;
}

$found = null;
foreach ($animals as $a) {
    if (isset($a['id']) && (int)$a['id'] === $id) {
        $found = $a;
        break;
    }
}

$title = $found ? $found['name'] : 'Espèce introuvable';

// gallery fallback: either array 'gallery' or single 'image'
$gallery = [];
if ($found) {
    if (!empty($found['gallery']) && is_array($found['gallery'])) {
        $gallery = $found['gallery'];
    } elseif (!empty($found['image'])) {
        $gallery = [$found['image']];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Détail — <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="index.css">
    <style>
        main{max-width:1100px;margin:28px auto;padding:22px;background:#fff;border-radius:12px;box-shadow:0 8px 30px rgba(10,20,10,0.06)}
        .hero{border-radius:10px;overflow:hidden}
         /* Carousel */
        .carousel { position:relative; width:100%; height:520px; background:#111; display:flex; align-items:center; justify-content:center; overflow:hidden; border-radius:10px; }
        .carousel .slide { position:absolute; inset:0; display:none; align-items:center; justify-content:center; }
        .carousel .slide.active { display:flex; }
        .carousel img { max-width:100%; max-height:100%; object-fit:cover; display:block; }

        .carousel .controls { position:absolute; inset:0; pointer-events:none; display:flex; align-items:center; justify-content:space-between; padding:0 12px; }
        .carousel .controls button { pointer-events:auto; background: rgba(0,0,0,0.45); border:0; color:#fff; padding:10px 12px; border-radius:10px; cursor:pointer; transition:transform .12s ease; }
        .carousel .controls button:active { transform:translateY(1px) scale(.98); }

        .carousel .dots { position:absolute; left:50%; transform:translateX(-50%); bottom:14px; display:flex; gap:8px; }
        .carousel .dot { width:10px; height:10px; border-radius:99px; background:rgba(255,255,255,0.4); cursor:pointer; border: 2px solid rgba(255,255,255,0.12); }
        .carousel .dot.active { background:#fff; width:12px; height:12px; }

        /* thumbnails */
        .thumbs { display:flex; gap:8px; margin-top:12px; flex-wrap:wrap; }
        .thumbs button { border:0; padding:0; background:transparent; border-radius:8px; overflow:hidden; cursor:pointer; border:2px solid transparent; }
        .thumbs button.active { border-color: rgba(0,0,0,0.12); box-shadow: 0 6px 18px rgba(10,20,10,0.06); }
        .thumbs img { display:block; width:110px; height:70px; object-fit:cover; }

        .meta{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}
        .meta .tag{background:#f3f9f6;padding:8px 12px;border-radius:8px;font-weight:600;color:#0b3b28}
        .desc{margin-top:16px;line-height:1.6;color:#333}
        .back{display:inline-block;margin-bottom:12px;color:inherit;text-decoration:none;background:rgba(2,70,36,0.08);padding:8px 12px;border-radius:8px}
    </style>
</head>
<body>
<nav>
    <a href="index.php">Voir les espèces</a>
    <a href="contact.php">nous contacter</a>
    <a href="about.php">à propos de nous</a>
</nav>

<main>
<?php if (!$found): ?>
    <h1>Espèce introuvable</h1>
    <p>Aucun animal trouvé pour l'id <?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>.</p>
<?php else: ?>
    <h1><?= htmlspecialchars($found['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    <div class="hero">
        <img src="<?= htmlspecialchars($found['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($found['name'], ENT_QUOTES, 'UTF-8') ?>" style="width:100%;height:auto;display:block">
    </div>

    <div class="meta" role="list">
        <div class="tag" role="listitem">Nom latin: <?= htmlspecialchars($found['latin'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
        <div class="tag" role="listitem">Habitat: <?= htmlspecialchars($found['habitat'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
        <div class="tag" role="listitem">Régime: <?= htmlspecialchars($found['diet'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <section class="desc">
        <h2>Description</h2>
        <p><?= nl2br(htmlspecialchars($found['description'] ?? 'Aucune description disponible.', ENT_QUOTES, 'UTF-8')) ?></p>
    </section>
<?php endif; ?>

<div id="carousel" class="carousel" aria-roledescription="carousel" aria-label="Galerie d'images">
            <?php foreach ($gallery as $i => $img): ?>
            <div class="slide<?= $i === 0 ? ' active' : '' ?>" data-index="<?= $i ?>">
                <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($found['name'] . ' — image ' . ($i+1), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <?php endforeach; ?>
</div>
</main>

<script>
(function(){
    const carousel = document.getElementById('carousel');
    if (!carousel) return;

    const slides = Array.from(carousel.querySelectorAll('.slide'));
    const dots = Array.from(carousel.querySelectorAll('.dot'));
    const thumbs = Array.from(document.querySelectorAll('.thumbs button'));
    let idx = 0;

    function show(0) {
        idx = (n + slides.length) % slides.length;
        slides.forEach((s,i)=> s.classList.toggle('active', i===idx));
        dots.forEach((d,i)=> { d.classList.toggle('active', i===idx); d.setAttribute('aria-selected', i===idx ? 'true' : 'false'); });
        thumbs.forEach((t,i)=> t.classList.toggle('active', i===idx));
    }

    document.getElementById('prevBtn').addEventListener('click', ()=> show(idx-1));
    document.getElementById('nextBtn').addEventListener('click', ()=> show(idx+1));

    dots.forEach(d => d.addEventListener('click', () => show(parseInt(d.dataset.index,10))));
    dots.forEach(d => d.addEventListener('keydown', (e)=> { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); d.click(); } }));

    thumbs.forEach(t => t.addEventListener('click', ()=> show(parseInt(t.dataset.index,10))));

    // keyboard
    document.addEventListener('keydown', (e)=> {
        if (e.key === 'ArrowLeft') show(idx-1);
        if (e.key === 'ArrowRight') show(idx+1);
    });

    // touch / swipe support
    let startX = null;
    carousel.addEventListener('touchstart', e => { startX = e.changedTouches[0].clientX; }, {passive:true});
    carousel.addEventListener('touchend', e => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 40) {
            if (dx > 0) show(idx-1); else show(idx+1);
        }
        startX = null;
    }, {passive:true});

    // optional autoplay (comment out if not wanted)
    // let autoplay = setInterval(()=> show(idx+1), 5000);
    // carousel.addEventListener('mouseenter', ()=> clearInterval(autoplay));
    // carousel.addEventListener('mouseleave', ()=> autoplay = setInterval(()=> show(idx+1), 5000));
})();
</script>
</body>
</html>