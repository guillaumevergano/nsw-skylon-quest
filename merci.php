<?php
session_start();
$cfg = require __DIR__ . '/config.php';
require __DIR__ . '/lib/form.php';
require __DIR__ . '/lib/layout.php';
if (empty($_SESSION['inscrit'])) {
    header('Location: inscription');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php skylon_head($cfg, 'Merci — ' . $cfg['site_title'], true); ?>
</head>
<body class="page-merci">
<?php skylon_header($cfg); ?>

<?php $sid = (string)$_SESSION['inscrit']; skylon_merci($cfg, skylon_session_label($cfg, $sid), skylon_session_bpm($cfg, $sid)); ?>

<?php skylon_footer($cfg); ?>
</body>
</html>
