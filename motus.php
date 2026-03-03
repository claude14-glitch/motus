<?php
session_start();
require_once __DIR__ . '/classes/Motus.php';

// Charger JSON
$jsonPath = __DIR__ . '/data/mots.json';
if (!file_exists($jsonPath)) {
    die("Erreur: fichier mots.json introuvable dans /data");
}
$data = json_decode(file_get_contents($jsonPath), true);
if (!is_array($data) || count($data) === 0) {
    die("Erreur: JSON invalide ou vide");
}

// Nouveau jeu si pas de secret
if (!isset($_SESSION['secret'])) {
    $pick = $data[array_rand($data)];
    $_SESSION['secret'] = strtolower($pick['mot']);
    $_SESSION['tries'] = 0;
    $_SESSION['history'] = []; // chaque item: ['guess'=>..., 'result'=>...]
    $_SESSION['status'] = 'playing'; // playing | win | lose
}

$motus = new Motus($_SESSION['secret']);
$secret = $_SESSION['secret'];

$error = "";

// RESET (bouton recommencer)
if (isset($_POST['reset'])) {
    session_destroy();
    header("Location: motus.php");
    exit;
}

// Soumission d'une tentative
if (isset($_POST['guess']) && $_SESSION['status'] === 'playing') {
    $guess = trim($_POST['guess']);
    $guess = strtolower($guess);
$guess[0] = strtolower($motus->getSecret()[0]); // force la 1ère lettre

    // règles simples : même longueur que le mot
    if (strlen($guess) !== strlen($motus->getSecret())) {
        $error = "Le mot doit contenir " . strlen($motus->getSecret()) . " lettres.";
    } else {
        $_SESSION['tries']++;

        $result = $motus->checkGuess($guess);
        $_SESSION['history'][] = [
            'guess' => strtoupper($guess),
            'result' => $result
        ];

        if ($motus->isWin($guess)) {
            $_SESSION['status'] = 'win';
        } elseif ($_SESSION['tries'] >= $motus->getMaxTries()) {
            $_SESSION['status'] = 'lose';
        }
    }
}

$firstLetter = $motus->getFirstLetter();
$wordLen = strlen($motus->getSecret());
$status = $_SESSION['status'];
$triesLeft = $motus->getMaxTries() - $_SESSION['tries'];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Motus</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body{font-family:Arial, sans-serif; max-width:720px; margin:40px auto; padding:0 16px;}
    .card{border:1px solid #ddd; border-radius:12px; padding:16px; margin:12px 0;}
    .row{display:flex; gap:6px; margin:6px 0; flex-wrap:wrap;}
    .box{width:38px; height:38px; display:flex; align-items:center; justify-content:center;
         border-radius:10px; border:1px solid #ccc; font-weight:700;}
    .good{background:#d9f7d9;}
    .bad{background:#f3f3f3;}
    .hint{font-size:14px; opacity:0.85;}
    input{padding:10px; font-size:16px; width:220px;}
    button{padding:10px 14px; font-size:16px; cursor:pointer;}
    .error{color:#b00020; font-weight:600;}
    .win{color:#0a7a0a; font-weight:700;}
    .lose{color:#b00020; font-weight:700;}
    .present{background:#fff3c4;} 
  </style>
</head>
<body>

<h1>Motus</h1>

<div class="card">
  <p class="hint">Première lettre : <strong><?= htmlspecialchars($firstLetter) ?></strong> — Longueur : <strong><?= $wordLen ?></strong> — Essais restants : <strong><?= $triesLeft ?></strong></p>

  <?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <?php if ($status === 'win'): ?>
    <p class="win">Bravo ! Tu as trouvé le mot 🎉</p>
  <?php elseif ($status === 'lose'): ?>
    <p class="lose">Perdu 😢 Le mot était : <?= htmlspecialchars(strtoupper($motus->getSecret())) ?></p>
  <?php endif; ?>

  <?php if ($status === 'playing'): ?>
    <form method="post">
      <input name="guess" maxlength="<?= $wordLen ?>" placeholder="Entre un mot (<?= $wordLen ?> lettres)" required>
      <button type="submit">Tester</button>
    </form>
  <?php endif; ?>

  <form method="post" style="margin-top:10px;">
    <button type="submit" name="reset" value="1">Recommencer</button>
  </form>
</div>

<div class="card">
  <h2>Grille</h2>

  <?php
    $max = $motus->getMaxTries();
    $history = $_SESSION['history'];
    $first = $motus->getFirstLetter();

    for ($row = 0; $row < $max; $row++):
      echo '<div class="row">';

      // Si ligne déjà jouée
      if (isset($history[$row])) {
        $guessLetters = str_split($history[$row]['guess']);
        for ($i = 0; $i < $wordLen; $i++) {
          $state = $history[$row]['result'][$i]; // B / P / _
          $class = ($state==='B' ? 'good' : ($state==='P' ? 'present' : 'bad'));
          $ch = $guessLetters[$i] ?? '';
          echo '<div class="box ' . $class . '">' . htmlspecialchars($ch) . '</div>';
        }
      } else {
        // Lignes vides : on affiche juste la 1ère lettre, le reste vide
        for ($i = 0; $i < $wordLen; $i++) {
          $ch = ($i === 0) ? $first : '';
          echo '<div class="box bad">' . htmlspecialchars($ch) . '</div>';
        }
      }

      echo '</div>';
    endfor;
  ?>
</div>

</body>
</html>