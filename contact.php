<?php
// contact.php
// Page de contact + tarifs saisonniers
session_start();

// -- CONFIG --
$adminEmail = 'contact@localhost'; // modifier si vous avez une adresse réelle
$logFile = __DIR__ . '/data/contacts.log'; // dossier data/ doit être créé et accessible en écriture
// ---------------

// Génère/valide token CSRF simple
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

// Définitions des saisons et tarifs (prix par nuit en euros)
$seasons = [
    'Hiver'     => ['months' => [12, 1, 2], 'price_night' => 70,  'price_week' => 420],
    'Printemps' => ['months' => [3, 4, 5],  'price_night' => 90,  'price_week' => 540],
    'Été'       => ['months' => [6, 7, 8],  'price_night' => 150, 'price_week' => 900],
    'Automne'   => ['months' => [9, 10, 11],'price_night' => 95,  'price_week' => 570],
];

function getCurrentSeason($seasons) {
    $m = (int)date('n');
    foreach ($seasons as $name => $info) {
        if (in_array($m, $info['months'])) return $name;
    }
    return key($seasons);
}

$currentSeason = getCurrentSeason($seasons);

// Traitement du formulaire
$errors = [];
$success = false;
$sentData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf'])) {
        $errors[] = "Requête invalide (token manquant).";
    }

    // Nettoyage & validation
    $name     = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING));
    $email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $phone    = trim(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING));
    $subject  = trim(filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING));
    $message  = trim(filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING));
    $prefSeason = trim(filter_input(INPUT_POST, 'season', FILTER_SANITIZE_STRING));
    $arrival  = trim(filter_input(INPUT_POST, 'arrival', FILTER_SANITIZE_STRING));
    $departure= trim(filter_input(INPUT_POST, 'departure', FILTER_SANITIZE_STRING));

    if ($name === '') $errors[] = 'Le nom est requis.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail invalide.';
    if ($subject === '') $errors[] = 'Le sujet est requis.';
    if ($message === '') $errors[] = 'Le message est requis.';

    if (empty($errors)) {
        $now = date('Y-m-d H:i:s');
        $entry = [
            'date' => $now,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
            'preferred_season' => $prefSeason,
            'arrival' => $arrival,
            'departure' => $departure,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'N/A',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'N/A'
        ];

        // Enregistrement local (log JSON)
        if (!is_dir(dirname($logFile))) @mkdir(dirname($logFile), 0755, true);
        @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

        // Tentative d'envoi d'email (peut ne pas fonctionner en local)
        $mailSubject = "[Contact] $subject";
        $mailBody = "Date: $now\nNom: $name\nEmail: $email\nTéléphone: $phone\nSaison préférée: $prefSeason\nArrivée: $arrival\nDépart: $departure\n\nMessage:\n$message\n";
        @mail($adminEmail, $mailSubject, $mailBody, "From: $name <$email>");

        $success = true;
        $sentData = $entry;

        // Générer un nouveau token POST-success pour éviter double envoi
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        $csrf = $_SESSION['csrf_token'];
    }
}

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Affichage HTML
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact & Tarifs saisonniers</title>
<link rel="stylesheet" href="index.css">
<style>
    :root{font-family:Arial,Helvetica,sans-serif;color:#222;background:#f7f7f7}
    body{margin:0;padding:20px}
    .container{max-width:980px;margin:0 auto;background:#fff;padding:24px;border-radius:8px;box-shadow:0 4px 18px rgba(0,0,0,.08)}
    header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
    h1{font-size:20px;margin:0}
    .grid{display:grid;grid-template-columns:1fr 380px;gap:22px}
    .box{padding:14px;border-radius:6px;background:#fbfbfb;border:1px solid #eee}
    table{width:100%;border-collapse:collapse}
    th,td{padding:8px 6px;text-align:left;border-bottom:1px dashed #eee}
    th{background:#fafafa}
    form label{display:block;margin:8px 0 4px;font-weight:600}
    input[type="text"],input[type="email"],input[type="date"],textarea,select{width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;font-size:14px}
    textarea{min-height:120px;resize:vertical}
    button{background:#0078D4;color:#fff;border:0;padding:10px 14px;border-radius:6px;cursor:pointer}
    .muted{color:#666;font-size:13px}
    .success{background:#e6ffed;border:1px solid #a6efbf;color:#155724;padding:10px;border-radius:6px}
    .error{background:#ffeef0;border:1px solid #ffb3bf;color:#7a1f2b;padding:10px;border-radius:6px}
    @media (max-width:900px){ .grid{grid-template-columns:1fr} }
</style>
</head>
<body>
     <nav>
    <a href="index.php">Voir les espèces</a>
    <a href="contact.php">nous contacter</a>
    <a href="about.php">à propos de nous</a>
</nav>
<div class="container">
    <header>
        <div>
            <h1>Contactez-nous — Tarifs saisonniers</h1>
            <div class="muted">Préparez votre séjour, consultez nos prix selon la saison et envoyez-nous une demande.</div>
        </div>
        <div class="muted">Saison actuelle: <strong><?php echo h($currentSeason); ?></strong></div>
    </header>

    <div class="grid">
        <div>
            <?php if ($success): ?>
                <div class="success">Merci <?php echo h($sentData['name']); ?>, votre message a bien été envoyé. Nous reviendrons vers vous rapidement.</div>
                <br>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="error"><strong>Erreurs :</strong><ul><?php foreach ($errors as $e) echo "<li>".h($e)."</li>"; ?></ul></div><br>
            <?php endif; ?>

            <div class="box">
                <h2>Formulaire de contact</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                    <label for="name">Nom *</label>
                    <input id="name" name="name" type="text" required value="<?php if (!empty($_POST['name'])) echo h($_POST['name']); ?>">

                    <label for="email">E-mail *</label>
                    <input id="email" name="email" type="email" required value="<?php if (!empty($_POST['email'])) echo h($_POST['email']); ?>">

                    <label for="phone">Téléphone</label>
                    <input id="phone" name="phone" type="text" value="<?php if (!empty($_POST['phone'])) echo h($_POST['phone']); ?>">

                    <label for="subject">Sujet *</label>
                    <input id="subject" name="subject" type="text" required value="<?php if (!empty($_POST['subject'])) echo h($_POST['subject']); ?>">

                    <label for="message">Message *</label>
                    <textarea id="message" name="message" required><?php if (!empty($_POST['message'])) echo h($_POST['message']); ?></textarea>

                    <label for="season">Saison préférée</label>
                    <select id="season" name="season">
                        <option value="">-- Indifférent --</option>
                        <?php foreach ($seasons as $sname => $info): ?>
                            <option value="<?php echo h($sname); ?>" <?php if (!empty($_POST['season']) && $_POST['season']===$sname) echo 'selected'; ?>><?php echo h($sname); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div style="display:flex;gap:10px;margin-top:8px">
                        <div style="flex:1">
                            <label for="arrival">Date d'arrivée</label>
                            <input id="arrival" name="arrival" type="date" value="<?php if (!empty($_POST['arrival'])) echo h($_POST['arrival']); ?>">
                        </div>
                        <div style="flex:1">
                            <label for="departure">Date de départ</label>
                            <input id="departure" name="departure" type="date" value="<?php if (!empty($_POST['departure'])) echo h($_POST['departure']); ?>">
                        </div>
                    </div>

                    <div style="margin-top:12px;display:flex;align-items:center;gap:10px">
                        <button type="submit">Envoyer la demande</button>
                        <div class="muted" style="font-size:13px">* champs obligatoires</div>
                    </div>
                </form>
            </div>

            <br>

            <div class="box">
                <h3>Infos pratiques</h3>
                <p class="muted">Vous pouvez aussi appeler au <strong>+33 1 23 45 67 89</strong> ou nous écrire directement : <em><?php echo h($adminEmail); ?></em></p>
            </div>
        </div>

        <aside>
            <div class="box">
                <h2>Tarifs saisonniers</h2>
                <table>
                    <thead><tr><th>Saison</th><th>Nuit</th><th>Semaine</th></tr></thead>
                    <tbody>
                    <?php foreach ($seasons as $sname => $info): ?>
                        <tr <?php if ($sname === $currentSeason) echo 'style="background:#f0fff4"'; ?>>
                            <td><?php echo h($sname); if ($sname === $currentSeason) echo ' • maintenant'; ?></td>
                            <td><?php echo number_format($info['price_night'], 0, ',', ' '); ?> €</td>
                            <td><?php echo number_format($info['price_week'], 0, ',', ' '); ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top:12px">
                    <strong>Exemples :</strong>
                    <ul class="muted">
                        <li>Séjour de 3 nuits en été : 3 × 150 € = 450 €</li>
                        <li>Réduction 10% pour réservation d'une semaine ou plus (appliquée sur la semaine)</li>
                    </ul>
                </div>
            </div>

            <div class="box" style="margin-top:14px">
                <h3>Promotions & options</h3>
                <ul class="muted">
                    <li>Réduction familles : -10% pour 2 enfants <12 ans</li>
                    <li>Option ménage final disponible (+40 €)</li>
                    <li>Réservation flexible et conditions d'annulation indiquées dans le contrat</li>
                </ul>
            </div>
        </aside>
    </div>

    <footer style="text-align:center;margin-top:16px;font-size:13px;color:#777">Page de contact générée localement — Les e-mails peuvent ne pas être envoyés si PHP mail() n'est pas configuré.</footer>
</div>
</body>
</html>