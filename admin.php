<?php
// Panneau d'administration (URL : /admin via .htaccess) : connexion, effectifs, listing, vue par session, exports CSV.
session_start();
$cfg = require __DIR__ . '/config.php';
require __DIR__ . '/lib/form.php';
require __DIR__ . '/lib/layout.php';

header('Cache-Control: no-store');
$e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$csrfOk = static fn() => isset($_POST['csrf']) && hash_equals($_SESSION['admin_csrf'], (string)$_POST['csrf']);
$logged = !empty($_SESSION['admin_ok']);

// --- Déconnexion -----------------------------------------------------------
if ($logged && isset($_POST['logout']) && $csrfOk()) {
    unset($_SESSION['admin_ok']);
    session_regenerate_id(true);
    header('Location: admin');
    exit;
}

// --- Connexion -------------------------------------------------------------
$loginError = '';
if (!$logged && isset($_POST['login'])) {
    $tries = (int)($_SESSION['admin_tries'] ?? 0);
    $user  = trim((string)($_POST['login'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $valid = $csrfOk()
        && $tries < 10
        && hash_equals((string)$cfg['admin_user'], $user)
        && password_verify($pass, (string)$cfg['admin_password_hash']);
    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['admin_ok'] = true;
        $_SESSION['admin_tries'] = 0;
        header('Location: admin');
        exit;
    }
    $_SESSION['admin_tries'] = $tries + 1;
    sleep(1); // ralentit les tentatives en boucle
    $loginError = $tries + 1 >= 10
        ? 'Trop de tentatives. Ferme le navigateur et réessaie plus tard.'
        : 'Identifiant ou mot de passe incorrect.';
}

// --- Page de connexion -----------------------------------------------------
if (!$logged) {
    http_response_code($loginError ? 401 : 200);
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php skylon_head($cfg, 'Board — ' . $cfg['site_title'], true); ?>
</head>
<body class="page-admin">
<?php skylon_header($cfg); ?>
<main class="merci">
  <div class="panel panel--form panel--login">
    <h1 class="panel__title">Board</h1>
    <?php if ($loginError): ?><p class="alert" role="alert"><?= $e($loginError) ?></p><?php endif; ?>
    <form method="post" action="admin" class="form form--login">
      <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_csrf']) ?>">
      <div class="field">
        <label for="login">Identifiant</label>
        <input id="login" name="login" type="text" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <div class="form__actions">
        <button type="submit" class="btn">Se connecter</button>
      </div>
    </form>
  </div>
</main>
<?php skylon_footer($cfg); ?>
</body>
</html>
    <?php
    exit;
}

// --- Données ---------------------------------------------------------------
$capacity  = (int)$cfg['session_capacity'];
$caps      = [];
foreach (array_keys($cfg['sessions']) as $id) {
    $caps[$id] = skylon_capacity($cfg, $id);
}
$rows      = skylon_rows($cfg['storage']);
$counts    = skylon_count_rows($cfg, $rows);
$total     = count($rows);
$bySession = array_fill_keys(array_keys($cfg['sessions']), []);
foreach ($rows as $r) {
    if (isset($bySession[$r[SKYLON_COL_SESSION]])) {
        $bySession[$r[SKYLON_COL_SESSION]][] = $r;
    }
}
// Libellé lisible de la session dans les tableaux et exports.
$withLabel = static function (array $data) use ($cfg): array {
    return array_map(static function (array $r) use ($cfg) {
        $r[SKYLON_COL_SESSION] = skylon_session_label($cfg, (string)$r[SKYLON_COL_SESSION]);
        return $r;
    }, $data);
};

// --- Exports CSV -----------------------------------------------------------
$export = (string)($_GET['export'] ?? '');
if ($export !== '') {
    $sid = (string)($_GET['session'] ?? '');
    if ($export === 'inscriptions') {
        $data = $rows; $name = 'inscriptions';
    } elseif ($export === 'session' && isset($bySession[$sid])) {
        $data = $bySession[$sid]; $name = 'session-' . $sid;
    } else {
        http_response_code(404);
        exit('Export inconnu.');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="skylon-after-run-' . strtolower(trim($name, '-')) . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM pour Excel
    fputcsv($out, SKYLON_CSV_HEADER, ';', '"', '\\');
    foreach ($withLabel($data) as $r) {
        fputcsv($out, $r, ';', '"', '\\');
    }
    fclose($out);
    exit;
}

// --- Vues ------------------------------------------------------------------
$vue = (string)($_GET['vue'] ?? 'sessions');
if (!in_array($vue, ['sessions', 'liste'], true)) {
    $vue = 'sessions';
}
$labels = ['Date', 'Nom', 'Prénom', 'Naissance', 'Adresse', 'Email', 'Session'];

$table = static function (array $data, bool $withSession = true) use ($e, $labels, $withLabel): void {
    if (!$data) {
        echo '<p class="admin__empty">Aucune inscription pour le moment.</p>';
        return;
    }
    $last = count($labels) - 1;
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>#</th>';
    foreach ($labels as $i => $l) {
        if ($i === $last && !$withSession) continue;
        echo '<th>' . $e($l) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($withLabel($data) as $n => $r) {
        echo '<tr><td>' . ($n + 1) . '</td>';
        foreach ($r as $i => $c) {
            if ($i > $last || ($i === $last && !$withSession)) continue;
            echo '<td>' . $e($c) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php skylon_head($cfg, 'Board — ' . $cfg['site_title'], true); ?>
</head>
<body class="page-admin">
<?php skylon_header($cfg); ?>

<main class="admin">
  <div class="panel panel--admin">
    <div class="admin__top">
      <h1 class="panel__title">Board</h1>
      <form method="post" action="admin" class="admin__logout">
        <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_csrf']) ?>">
        <button type="submit" name="logout" value="1" class="btn btn--small">Se déconnecter</button>
      </form>
    </div>

    <p class="stats__summary">
      <strong><?= $total ?></strong> inscrit·es sur <?= array_sum($caps) ?> places
      (<?= count($cfg['sessions']) ?> sessions de <?= $capacity ?><?= array_sum($caps) > count($caps) * $capacity ? ', + ' . (array_sum($caps) - count($caps) * $capacity) . ' places ajoutées' : '' ?>)
    </p>

    <nav class="tabs" aria-label="Vues">
      <a class="tabs__link<?= $vue === 'sessions' ? ' is-active' : '' ?>" href="admin?vue=sessions">Par session</a>
      <a class="tabs__link<?= $vue === 'liste' ? ' is-active' : '' ?>" href="admin?vue=liste">Listing complet (<?= $total ?>)</a>
    </nav>

    <div class="admin__downloads">
      <span>Télécharger :</span>
      <a class="btn btn--small" href="admin?export=inscriptions" download>Toutes les inscriptions (CSV)</a>
    </div>

    <?php if ($vue === 'sessions'): ?>
      <ul class="teams teams--large">
        <?php foreach ($cfg['sessions'] as $id => $s): $n = $counts[$id]; $cap = $caps[$id]; ?>
          <li class="teams__item<?= $n >= $cap ? ' is-full' : '' ?>">
            <a class="teams__name" href="#session-<?= $e($id) ?>"><?= $e(skylon_session_label($cfg, $id)) ?></a>
            <span class="teams__bar"><span style="width: <?= (int)round(100 * min($n, $cap) / $cap) ?>%"></span></span>
            <span class="teams__count"><?= $n ?>/<?= $cap ?></span>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php foreach ($cfg['sessions'] as $id => $s): $n = $counts[$id]; $cap = $caps[$id]; ?>
        <section class="team" id="session-<?= $e($id) ?>">
          <div class="team__head">
            <h2 class="team__title"><?= $e(skylon_session_label($cfg, $id)) ?> <span class="team__count"><?= $n ?>/<?= $cap ?><?= $n >= $cap ? ' · sold out' : '' ?></span></h2>
            <?php if ($n): ?><a class="btn btn--small" href="admin?export=session&session=<?= urlencode($id) ?>" download>CSV de la session</a><?php endif; ?>
          </div>
          <?php $table($bySession[$id], false); ?>
        </section>
      <?php endforeach; ?>

    <?php else: ?>
      <?php $table($rows, true); ?>
    <?php endif; ?>

    <p class="stats__files">Fichiers : <code>data/after-run.csv</code> (séparateur <code>;</code>, UTF-8)</p>
  </div>
</main>

<?php skylon_footer($cfg); ?>
</body>
</html>
