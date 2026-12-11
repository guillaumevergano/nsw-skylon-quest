<?php
session_start();
$cfg = require __DIR__ . '/config.php';
require __DIR__ . '/lib/form.php';
require __DIR__ . '/lib/layout.php';

$errors = [];
$values = [];
$ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = skylon_handle_inscription($cfg, $_POST);
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($result['ok']) {
            unset($_SESSION['csrf']);
            echo json_encode([
                'ok'      => true,
                'session' => skylon_session_label($cfg, $result['values']['session']),
                'bpm'     => skylon_session_bpm($cfg, $result['values']['session']),
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'ok'        => false,
                'sold_out'  => $result['sold_out'],
                'errors'    => $result['errors'],
                'remaining' => skylon_remaining($cfg, skylon_counts($cfg)),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    if ($result['ok']) {
        unset($_SESSION['csrf']);
        $_SESSION['inscrit'] = $result['values']['session'];
        header('Location: merci.php');
        exit;
    }
    $errors = $result['errors'];
    $values = $result['values'];
}

$counts    = skylon_counts($cfg);
$remaining = skylon_remaining($cfg, $counts);
$soldOut   = skylon_sold_out($cfg, $counts);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$old = static fn(string $k) => $e($values[$k] ?? '');
$sel = static fn(string $k, string $opt) => (($values[$k] ?? '') === $opt) ? ' selected' : '';
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="field__error" id="err-' . $k . '">' . $e($errors[$k]) . '</p>' : '';
$inv = static fn(string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php skylon_head($cfg, 'Inscription — ' . $cfg['site_title']); ?>
</head>
<body class="page-inscription">
<?php skylon_header($cfg); ?>

<main class="signup">
  <figure class="signup__shoe">
    <img src="assets/img/shoe.webp" alt="Nike Skylon 11, coloris rouge et argent" width="749" height="576">
  </figure>

  <div class="signup__form" id="inscription">
    <?php if ($soldOut): ?>
      <h1 class="title signup__soldout">Sold out.</h1>
      <p class="signup__intro">Toutes les sessions sont complètes. Merci pour ton intérêt et à très vite&nbsp;!</p>
    <?php else: ?>
      <h1 class="sr-only">Formulaire d’inscription</h1>

      <?php if (isset($errors['global'])): ?>
        <p class="alert" role="alert"><?= $e($errors['global']) ?></p>
      <?php elseif ($errors): ?>
        <p class="alert" role="alert">Quelques champs sont à corriger ci-dessous.</p>
      <?php endif; ?>

      <form method="post" action="inscription#inscription" class="form" novalidate>
        <input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
        <div class="hp" aria-hidden="true">
          <label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="field">
          <label for="nom">Nom</label>
          <input id="nom" name="nom" type="text" autocomplete="family-name" required maxlength="80" value="<?= $old('nom') ?>"<?= $inv('nom') ?>>
          <?= $err('nom') ?>
        </div>
        <div class="field">
          <label for="prenom">Prénom</label>
          <input id="prenom" name="prenom" type="text" autocomplete="given-name" required maxlength="80" value="<?= $old('prenom') ?>"<?= $inv('prenom') ?>>
          <?= $err('prenom') ?>
        </div>

        <fieldset class="field field--date" data-field="naissance">
          <legend id="lbl-naissance">Date de naissance</legend>
          <div class="field__date"<?= $inv('naissance') ?>>
            <input name="jour" type="text" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" placeholder="JJ" autocomplete="bday-day" aria-label="Jour" required value="<?= $old('jour') ?>">
            <input name="mois" type="text" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" placeholder="MM" autocomplete="bday-month" aria-label="Mois" required value="<?= $old('mois') ?>">
            <input name="annee" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="AAAA" autocomplete="bday-year" aria-label="Année" required value="<?= $old('annee') ?>">
          </div>
          <?= $err('naissance') ?>
        </fieldset>
        <div class="field">
          <label for="email">E-mail</label>
          <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="150" value="<?= $old('email') ?>"<?= $inv('email') ?>>
          <?= $err('email') ?>
        </div>
        <div class="field field--wide">
          <label for="adresse">Adresse</label>
          <input id="adresse" name="adresse" type="text" autocomplete="street-address" required maxlength="250" value="<?= $old('adresse') ?>"<?= $inv('adresse') ?>>
          <?= $err('adresse') ?>
        </div>
        <div class="field">
          <label for="session">Choisis ta session</label>
          <select id="session" name="session" required<?= $inv('session') ?>>
            <option value=""></option>
            <?php foreach ($cfg['sessions'] as $id => $s): $n = $remaining[$id]; ?>
              <option value="<?= $e($id) ?>" data-bpm="<?= skylon_session_bpm($cfg, $id) ?>" data-label="<?= $e(skylon_session_label($cfg, $id)) ?>"<?= $sel('session', $id) ?><?= $n <= 0 ? ' disabled' : '' ?>><?= $e(skylon_session_label($cfg, $id)) ?><?= $n <= 0 ? ' — sold out' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('session') ?>
        </div>
        <div class="field field--check">
          <label>
            <input type="checkbox" name="cgu" value="1" required<?= !empty($values['cgu']) ? ' checked' : '' ?><?= $inv('cgu') ?>>
            <span>J’accepte les <a href="<?= $e($cfg['terms_url']) ?>" target="_blank" rel="noopener">conditions d’utilisation</a></span>
          </label>
          <?= $err('cgu') ?>
        </div>
        <div class="form__actions">
          <button type="submit" class="btn btn--submit">S’inscrire</button>
        </div>

      </form>
    <?php endif; ?>
  </div>
</main>

<!-- Vue « merci » injectée dans la page après validation (sans rechargement) -->
<template id="tpl-merci">
<?php skylon_merci($cfg, ''); ?>
</template>

<?php skylon_footer($cfg); ?>
</body>
</html>
