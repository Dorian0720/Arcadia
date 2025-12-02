<?php
require __DIR__ . '/db.php';
session_start(); // <-- nécessaire pour utiliser $_SESSION

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];

// Configuration admin
$admin_email = "admin@LKPS.com";
$admin_password = "LKPSds";
$error = '';

// logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Vérification connexion admin (login form sends login=1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === $admin_email && $password === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $email;
        $_SESSION['csrf'] = bin2hex(random_bytes(16)); // regenerate token
        header("Location: admin.php");
        exit;
    } else {
        $error = "Identifiants invalides.";
    }
}

// Vérification session
$is_admin = $_SESSION['admin_logged_in'] ?? false;
$is_employe = $_SESSION['employe_logged_in'] ?? false; // garde la variable définie si utilisée plus loin

// gestion data

// data file
$dbFile = __DIR__ . '/data/animals.json';
if (!file_exists($dbFile)) file_put_contents($dbFile, "[]", LOCK_EX);
$json = file_get_contents($dbFile);
$animals = json_decode($json, true);
if (!is_array($animals)) $animals = [];

// helpers
function save_db(array $data, $dbFile) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return (bool) file_put_contents($dbFile, $json, LOCK_EX);
}
function find_by_id(array $arr, int $id) {
    foreach ($arr as $k => $v) if ((int)($v['id'] ?? 0) === $id) return [$k, $v];
    return [null, null];
}

// ADMIN actions (only when logged in)
$flash = '';
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic CSRF
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        http_response_code(400);
        $flash = 'Jeton CSRF invalide.';
    } else {
        // delete animal
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            [$idx, $found] = find_by_id($animals, $id);
            if ($idx !== null) {
                array_splice($animals, $idx, 1);
                if (save_db($animals, $dbFile)) {
                    $flash = 'Animal supprimé.';
                } else $flash = 'Erreur lors de la suppression.';
            } else $flash = 'Animal introuvable.';
            header('Location: admin.php');
            exit;
        }

        // save/create animal (edit form)
        if (isset($_POST['action']) && $_POST['action'] === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $latin = trim($_POST['latin'] ?? '');
            $habitat = trim($_POST['habitat'] ?? '');
            $diet = trim($_POST['diet'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($name === '') {
                $flash = 'Le nom est requis.';
            } else {
                if ($id > 0) {
                    [$idx, $existing] = find_by_id($animals, $id);
                    if ($idx !== null) {
                        $animals[$idx]['name'] = $name;
                        $animals[$idx]['latin'] = $latin;
                        $animals[$idx]['habitat'] = $habitat;
                        $animals[$idx]['diet'] = $diet;
                        $animals[$idx]['description'] = $description;
                        if (save_db($animals, $dbFile)) $flash = 'Animal mis à jour.';
                        else $flash = 'Erreur en sauvegardant.';
                    } else $flash = 'Animal introuvable.';
                } else {
                    $max = 0; foreach ($animals as $a) $max = max($max, (int)($a['id'] ?? 0));
                    $newId = $max + 1;
                    $animals[] = [
                        'id' => $newId,
                        'name' => $name,
                        'latin' => $latin,
                        'image' => '',
                        'gallery' => [],
                        'habitat' => $habitat,
                        'diet' => $diet,
                        'description' => $description,
                    ];
                    if (save_db($animals, $dbFile)) $flash = 'Animal ajouté.';
                    else $flash = 'Erreur en sauvegardant.';
                }
                header('Location: admin.php');
                exit;
            }
        }

        // upload images and attach to a specific animal
        if (isset($_POST['upload_images']) && isset($_POST['animal_id'])) {
            $id = (int)$_POST['animal_id'];
            [$idx, $found] = find_by_id($animals, $id);
            if ($idx === null) {
                $flash = 'Animal introuvable pour upload.';
            } else {
                if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
                    $uploadDir = __DIR__ . '/image/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $added = [];
                    for ($i=0;$i<count($_FILES['images']['name']);$i++) {
                        if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                        $tmp = $_FILES['images']['tmp_name'][$i];
                        $orig = basename($_FILES['images']['name'][$i]);
                        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                        $allowed = ['jpg','jpeg','png','webp','gif'];
                        if (!in_array($ext, $allowed)) continue;
                        $fileName = time() . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
                        $target = $uploadDir . $fileName;
                        if (move_uploaded_file($tmp, $target)) {
                            $path = 'image/' . $fileName;
                            // ensure gallery array exists
                            if (empty($animals[$idx]['gallery']) || !is_array($animals[$idx]['gallery'])) $animals[$idx]['gallery'] = [];
                            $animals[$idx]['gallery'][] = $path;
                            // set main image if empty
                            if (empty($animals[$idx]['image'])) $animals[$idx]['image'] = $path;
                            $added[] = $path;
                        }
                    }
                    if (!empty($added) && save_db($animals, $dbFile)) {
                        $flash = 'Images ajoutées: ' . implode(', ', $added);
                    } else {
                        $flash = 'Aucune image ajoutée ou erreur en sauvegarde.';
                    }
                } else {
                    $flash = 'Aucun fichier uploadé.';
                }
            }
            header('Location: admin.php?edit=' . $id);
            exit;
        }

        // remove single image from gallery
        if (isset($_POST['remove_image']) && isset($_POST['animal_id']) && isset($_POST['image_path'])) {
            $id = (int)$_POST['animal_id'];
            $img = $_POST['image_path'];
            [$idx, $found] = find_by_id($animals, $id);
            if ($idx !== null && !empty($animals[$idx]['gallery']) && is_array($animals[$idx]['gallery'])) {
                $animals[$idx]['gallery'] = array_values(array_filter($animals[$idx]['gallery'], function($g) use ($img) { return $g !== $img; }));
                // if main image equals removed image, set main to first gallery or empty
                if (($animals[$idx]['image'] ?? '') === $img) {
                    $animals[$idx]['image'] = $animals[$idx]['gallery'][0] ?? '';
                }
                if (save_db($animals, $dbFile)) $flash = 'Image supprimée de la galerie.';
                else $flash = 'Erreur lors de la suppression de l\'image.';
            } else $flash = 'Image introuvable.';
            header('Location: admin.php?edit=' . $id);
            exit;
        }
    }
}

// --- BLOG (MySQL) : create / update / delete posts ---
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['blog_action'])) {
    // basic CSRF protection for blog actions
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        http_response_code(400);
        $flash = 'Jeton CSRF invalide.';
    } else {
        $act = $_POST['blog_action'];
        if ($act === 'create' || $act === 'update') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            $author = trim($_POST['author'] ?? ($_SESSION['admin_email'] ?? 'admin'));
            $published = isset($_POST['published']) ? 1 : 0;

            if ($title === '' || $content === '') {
                $flash = 'Titre et contenu requis.';
            } else {
                // generate slug if missing
                if ($slug === '') $slug = substr(preg_replace('~[^a-z0-9]+~i', '-', strtolower($title)), 0, 200);

                // optional image upload
                $imgPath = null;
                if (!empty($_FILES['post_image']['tmp_name'])) {
                    $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
                    $allowed = ['jpg','jpeg','png','webp','gif'];
                    if (in_array($ext, $allowed)) {
                        $upDir = __DIR__ . '/image/';
                        if (!is_dir($upDir)) mkdir($upDir, 0755, true);
                        $fileName = time() . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['post_image']['tmp_name'], $upDir . $fileName)) {
                            $imgPath = 'image/' . $fileName;
                        }
                    }
                }

                if ($act === 'create') {
                    $stmt = $pdo->prepare("INSERT INTO blog_posts (title,slug,content,image,published,author) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $slug, $content, ($imgPath ?? null), $published, $author]);
                    $flash = 'Article créé.';
                    header('Location: admin.php?blog_edit=' . $pdo->lastInsertId());
                    exit;
                }

                // update
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    if ($imgPath !== null) {
                        $stmt = $pdo->prepare("UPDATE blog_posts SET title=?, slug=?, content=?, image=?, published=?, author=?, updated_at=NOW() WHERE id=?");
                        $stmt->execute([$title, $slug, $content, $imgPath, $published, $author, $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE blog_posts SET title=?, slug=?, content=?, published=?, author=?, updated_at=NOW() WHERE id=?");
                        $stmt->execute([$title, $slug, $content, $published, $author, $id]);
                    }
                    $flash = 'Article mis à jour.';
                    header('Location: admin.php?blog_edit=' . $id);
                    exit;
                } else {
                    $flash = 'ID article invalide.';
                }
            }
        } elseif ($act === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
                $stmt->execute([$id]);
                $flash = 'Article supprimé.';
                header('Location: admin.php');
                exit;
            } else {
                $flash = 'ID article invalide.';
            }
        }
    }
}
?><?php
// edit mode
$edit = null;
if ($is_admin && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    [$idx, $found] = find_by_id($animals, $id);
    if ($found) $edit = $found;
}

// POST handler pour upload d'images : uniquement quand admin connecté et formulaire upload envoyé
$uploadedPaths = [];
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_images'])) {
    if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $uploadDir = __DIR__ . '/image/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        foreach ($_FILES['images']['name'] as $i => $name) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $tmp = $_FILES['images']['tmp_name'][$i];
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array(strtolower($ext), $allowed)) continue;
            $fileName = time() . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
            $target = $uploadDir . $fileName;
            if (move_uploaded_file($tmp, $target)) {
                $uploadedPaths[] = 'image/' . $fileName;
            }
        }
        // tu peux maintenant utiliser $uploadedPaths (ex: afficher confirmation ou ajouter au JSON)
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin - Arcadia</title>
    <link rel="stylesheet" href="index.css">
</head>
<body>
    <h1>Administration Arcadia</h1>

    <?php if (!$is_admin): ?>
        <form class="admin-login" method="post">
            <h2>Connexion Admin</h2>
            <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <input type="hidden" name="login" value="1">
            <input type="email" name="email" placeholder="Adresse email" required>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button type="submit">Se connecter</button>
        </form>
    <?php else: ?>
        <p>connecté en tant que <strong>Administrateur</strong>. <a href="admin.php?logout=1">Déconnexion</a></p>

        <!-- upload form : enctype et champ distinct pour détecter upload -->
        <form method="post" enctype="multipart/form-data" style="margin-top:12px;">
            <input type="hidden" name="upload_images" value="1">
            <h2>Ajouter des images</h2>
            <label>Images (upload multiple)</label>
            <input type="file" name="images[]" accept="image/*" multiple>
            <button type="submit">Uploader</button>
        </form>

        <?php if (!empty($uploadedPaths)): ?>
            <div class="flash">Images uploadées :<ul>
                <?php foreach ($uploadedPaths as $p): ?><li><?= htmlspecialchars($p) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>





        <div class="grid">
        <!-- liste des animaux -->
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <strong>Liste des animaux (<?= count($animals) ?>)</strong>
                <a class="btn" href="admin.php">Rafraîchir</a>
            </div>

            <table>
                <thead><tr><th>ID</th><th>Nom</th><th class="small">Latin / Habitat</th><th style="width:200px"></th></tr></thead>
                <tbody>
                    <?php foreach ($animals as $a): ?>
                    <tr>
                        <td><?= (int)$a['id'] ?></td>
                        <td><?= htmlspecialchars($a['name']) ?></td>
                        <td class="small"><?= htmlspecialchars(($a['latin'] ?? '') . ' — ' . ($a['habitat'] ?? '')) ?></td>
                        <td style="text-align:right">
                            <a class="btn" href="admin.php?edit=<?= (int)$a['id'] ?>">Modifier</a>
                            <form style="display:inline-block;margin-left:8px" method="post" onsubmit="return confirm('Supprimer cet animal ?');">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                <button style="background:#ef4444;border-radius:8px;padding:8px 10px;color:white;border:0">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($animals) === 0): ?>
                        <tr><td colspan="4" class="small">Aucun animal trouvé.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- quick add -->
            <form class="card" method="post" style="margin-top:12px">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="0">
                <h3>Ajouter un animal</h3>
                <label>Nom *</label><input type="text" name="name" required>
                <label>Nom latin</label><input type="text" name="latin">
                <label>Habitat</label><input type="text" name="habitat">
                <label>Régime</label><input type="text" name="diet">
                <label>Description</label><textarea name="description" rows="4"></textarea>
                <div style="text-align:right;margin-top:8px"><button class="btn" type="submit">Ajouter</button></div>
            </form>
        </section>

        <!-- edit / detail panel -->
        <aside>
            <div class="card">
                <?php if ($edit): ?>
                    <h3>Modifier #<?= (int)$edit['id'] ?> — <?= htmlspecialchars($edit['name']) ?></h3>

                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                        <label>Nom</label>
                        <input type="text" name="name" required value="<?= htmlspecialchars($edit['name']) ?>">
                        <label>Nom latin</label>
                        <input type="text" name="latin" value="<?= htmlspecialchars($edit['latin'] ?? '') ?>">
                        <label>Habitat</label>
                        <input type="text" name="habitat" value="<?= htmlspecialchars($edit['habitat'] ?? '') ?>">
                        <label>Régime</label>
                        <input type="text" name="diet" value="<?= htmlspecialchars($edit['diet'] ?? '') ?>">
                        <label>Description</label>
                        <textarea name="description" rows="5"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>

                        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px">
                            <a class="btn" href="admin.php">Annuler</a>
                            <button class="btn" type="submit">Enregistrer</button>
                        </div>
                    </form>

                    <hr style="margin:12px 0">

                    <h4>Galerie</h4>
                    <?php $gallery = $edit['gallery'] ?? []; ?>
                    <div class="gallery-list">
                        <?php if (!empty($gallery)): ?>
                            <?php foreach ($gallery as $g): ?>
                                <div style="position:relative;">
                                    <img src="<?= htmlspecialchars($g) ?>" alt="" />
                                    <form method="post" style="position:absolute;right:6px;top:6px;" onsubmit="return confirm('Supprimer cette image de la galerie ?');">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                        <input type="hidden" name="animal_id" value="<?= (int)$edit['id'] ?>">
                                        <input type="hidden" name="image_path" value="<?= htmlspecialchars($g) ?>">
                                        <input type="hidden" name="remove_image" value="1">
                                        <button style="background:rgba(255,255,255,0.9);border:0;padding:6px;border-radius:6px;cursor:pointer">✕</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="small">Aucune image pour cet animal.</div>
                        <?php endif; ?>
                    </div>

                    <form method="post" enctype="multipart/form-data" style="margin-top:12px">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="upload_images" value="1">
                        <input type="hidden" name="animal_id" value="<?= (int)$edit['id'] ?>">
                        <label>Ajouter des photos (plusieurs)</label>
                        <input type="file" name="images[]" accept="image/*" multiple>
                        <div style="text-align:right;margin-top:8px">
                            <button class="btn" type="submit">Ajouter au gallery</button>
                        </div>
                    </form>

                    <p class="small" style="margin-top:10px">Astuce : l'image principale utilisée sur la fiche est le champ "image" dans JSON — si vous voulez changer l'image principale, réorganisez la galerie dans le fichier JSON ou supprimez puis rechargez l'image souhaitée en premier.</p>
                <?php else: ?>
                    <h3>Sélectionner un animal</h3>
                    <p class="small">Clique sur "Modifier" sur la ligne correspondante pour ajouter des photos ou modifier les informations.</p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
        <!-- ...ici le reste de l'interface admin (édition JSON, liste, suppression) ... -->
    <?php endif; ?>
    <style>
        body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background-color: #f4f6f8;
    margin: 0;
    padding: 20px;
    color: #333;
}

h1 {
    text-align: center;
    color: #2e7d32;
    margin-bottom: 40px;
}

h2 {
    color: #444;
    margin-top: 40px;
    border-bottom: 2px solid #ccc;
    padding-bottom: 5px;
}

/* Formulaire de connexion */
.admin-login {
    max-width: 400px;
    margin: 0 auto 40px;
    padding: 20px;
    background-color: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.admin-login h2 {
    margin-top: 0;
    color: #2e7d32;
}

.admin-login input[type="email"],
.admin-login input[type="password"] {
    width: 100%;
    padding: 10px;
    margin: 10px 0;
    border: 1px solid #bbb;
    border-radius: 4px;
    box-sizing: border-box;
}

.admin-login button {
    width: 100%;
    padding: 10px;
    background-color: #2e7d32;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.3s ease;
}

.admin-login button:hover {
    background-color: #1b5e20;
}

.error {
    color: red;
    font-weight: bold;
    margin-bottom: 10px;
    text-align: center;
}

/* Variables & reset */
:root{
  --bg:#f5f7f8;
  --card:#fff;
  --accent:#1e7f4a;
  --muted:#6b7280;
  --radius:10px;
  --shadow:0 8px 30px rgba(10,20,10,0.06);
  --glass: rgba(255,255,255,0.6);
}
*{box-sizing:border-box}
html,body{height:100%}
body{
  margin:0;
  font-family:Inter, system-ui, "Segoe UI", Roboto, Arial, sans-serif;
  background:var(--bg);
  color:#111827;
  -webkit-font-smoothing:antialiased;
  -moz-osx-font-smoothing:grayscale;
  line-height:1.45;
  font-size:15px;
}

/* NAV */
nav{
  display:flex;
  gap:12px;
  padding:16px 18px;
  background:linear-gradient(180deg, rgba(255,255,255,0.6), rgba(255,255,255,0.4));
  border-bottom:1px solid rgba(0,0,0,0.04);
  align-items:center;
  justify-content:center;
}
nav a{
  color:var(--accent);
  font-weight:600;
  text-decoration:none;
  padding:8px 12px;
  border-radius:8px;
}
nav a:hover{ background: rgba(30,127,74,0.08) }

/* layout wrappers */
header{ max-width:1200px; margin:22px auto; padding:8px 18px; text-align:center}
main{ max-width:1200px; margin:0 auto; padding:0 18px 48px; }

/* Cards */
.card, .map-card, .gallery-card{
  background:var(--card);
  border-radius:var(--radius);
  padding:16px;
  box-shadow:var(--shadow);
}

/* Small text */
.small{ font-size:13px; color:var(--muted) }

/* Gallery grid */
.gallery{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:14px;
  margin:12px 0 36px;
}
.gallery a{
  display:block;
  border-radius:12px;
  overflow:hidden;
  box-shadow:var(--shadow);
  background:linear-gradient(180deg, #fff 0%, #fafafa 100%);
}
.gallery img{
  width:100%;
  height:170px;
  object-fit:cover;
  display:block;
  transition:transform .22s ease;
}
.gallery a:hover img{ transform:scale(1.03) }

/* Map */
#cerza-map{ width:100%; height:420px; border-radius:12px; box-shadow:var(--shadow); }

/* Carousel common */
.carousel{
  position:relative;
  width:100%;
  height:520px;
  background:#111;
  border-radius:10px;
  overflow:hidden;
  display:flex;
  align-items:center;
  justify-content:center;
}
@media(max-width:700px){ .carousel{ height:320px } }
.carousel .slide{ position:absolute; inset:0; display:none; align-items:center; justify-content:center; }
.carousel .slide.active{ display:flex; }
.carousel img{ width:100%; height:100%; object-fit:cover; display:block; }

/* controls */
.carousel .controls{ position:absolute; inset:0; display:flex; align-items:center; justify-content:space-between; padding:0 8px; pointer-events:none }
.carousel .controls button{
  pointer-events:auto;
  background: rgba(0,0,0,0.45);
  border:0; color:#fff; padding:10px 12px; border-radius:10px; cursor:pointer;
  font-size:20px; line-height:1;
  transition:transform .12s ease;
}
.carousel .controls button:active{ transform:scale(.98) }

/* dots */
.carousel .dots{ position:absolute; left:50%; transform:translateX(-50%); bottom:12px; display:flex; gap:8px; z-index:30 }
.carousel .dot{ width:10px; height:10px; border-radius:99px; background:rgba(255,255,255,0.36); cursor:pointer; border: 2px solid rgba(255,255,255,0.12) }
.carousel .dot.active{ background:#fff; width:12px; height:12px }

/* thumbs */
.thumbs{ display:flex; gap:8px; margin-top:12px; flex-wrap:wrap }
.thumbs button{ border:0; padding:0; background:transparent; border-radius:8px; overflow:hidden; cursor:pointer; border:2px solid transparent }
.thumbs button.active{ border-color: rgba(0,0,0,0.12); box-shadow: 0 6px 18px rgba(10,20,10,0.06) }
.thumbs img{ display:block; width:110px; height:70px; object-fit:cover; }

/* Admin layout */
.wrap{ max-width:1100px; margin:0 auto; padding:18px; }
header.admin{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px; }
.btn{ background:var(--accent); color:#fff; padding:8px 12px; border-radius:8px; text-decoration:none; border:0; cursor:pointer }
.btn.secondary{ background:#f3f4f6; color:#111; border:1px solid rgba(0,0,0,0.06) }

/* admin grid */
.grid{ display:grid; grid-template-columns:1fr 420px; gap:18px; align-items:start; margin-top:12px }
table{ width:100%; border-collapse:collapse; border-radius:8px; overflow:hidden; box-shadow:var(--shadow) }
th,td{ padding:10px 12px; border-bottom:1px solid rgba(0,0,0,0.06); text-align:left; vertical-align:middle; background:var(--card) }
th{ background:#f8faf8; font-weight:600 }
.card{ background:var(--card); padding:14px; border-radius:8px; box-shadow:var(--shadow) }

/* forms */
label{ font-weight:700; display:block; margin-top:10px }
input[type="text"], input[type="email"], input[type="password"], textarea, input[type="file"]{
  width:100%;
  padding:8px;
  border-radius:6px;
  border:1px solid #e6eef0;
  background:transparent;
  box-sizing:border-box;
  margin-top:6px;
  font-size:14px;
}

/* gallery list inside admin */
.gallery-list{ display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
.gallery-list img{ width:110px; height:70px; object-fit:cover; border-radius:8px; border:1px solid rgba(0,0,0,0.06) }

/* flash */
.flash{ background:#f0fff4; border:1px solid #d1fae5; padding:10px; border-radius:8px; color:#064e3b; margin-bottom:12px }

/* login card */
.admin-login{ max-width:420px; margin: 0 auto; padding:20px; background:var(--card); border-radius:8px; box-shadow:var(--shadow) }
.admin-login button{ width:100%; background:var(--accent); color:#fff; padding:10px; border-radius:6px; border:0 }

/* responsive */
@media(max-width:980px){
  .grid{ grid-template-columns: 1fr; }
  .map-card, .card{ padding:12px }
  .gallery img{ height:160px }
}
    </style>
</body>
</html>