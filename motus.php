<?php
session_start();
require_once __DIR__ . '/classes/Motus.php';

$jsonPath = __DIR__ . '/data/mots.json';
if (!file_exists($jsonPath)) {
    die("Erreur: fichier mots.json introuvable dans /data");
}

$data = json_decode(file_get_contents($jsonPath), true);
if (!is_array($data) || count($data) === 0) {
    die("Erreur: JSON invalide ou vide");
}

if (!isset($_SESSION['secret'])) {
    $pick = $data[array_rand($data)];
    $_SESSION['secret'] = strtolower($pick['mot']);
    $_SESSION['tries'] = 0;
    $_SESSION['history'] = [];
    $_SESSION['status'] = 'playing';
}

$motus = new Motus($_SESSION['secret']);
$error = "";

if (isset($_POST['reset'])) {
    session_destroy();
    header("Location: motus.php");
    exit;
}

if (isset($_POST['guess']) && $_SESSION['status'] === 'playing') {
    $guess = strtolower(trim($_POST['guess']));
    $guess[0] = strtolower($motus->getSecret()[0]);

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
$max = $motus->getMaxTries();
$history = $_SESSION['history'];
$first = $motus->getFirstLetter();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Motus</title>
  <link rel="stylesheet" href="css/style.css">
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

  <?php for ($row = 0; $row < $max; $row++): ?>
    <div class="row">
      <?php if (isset($history[$row])): ?>
        <?php
          $guessLetters = str_split($history[$row]['guess']);
          for ($i = 0; $i < $wordLen; $i++) {
              $state = $history[$row]['result'][$i];
              $class = ($state === 'B') ? 'good' : (($state === 'P') ? 'present' : 'bad');
              $ch = $guessLetters[$i] ?? '';
              echo '<div class="box ' . $class . '">' . htmlspecialchars($ch) . '</div>';
          }
        ?>
      <?php else: ?>
        <?php
          for ($i = 0; $i < $wordLen; $i++) {
              $ch = ($i === 0) ? $first : '';
              echo '<div class="box bad">' . htmlspecialchars($ch) . '</div>';
          }
        ?>
      <?php endif; ?>
    </div>
  <?php endfor; ?>

</div>

</body>
</html>