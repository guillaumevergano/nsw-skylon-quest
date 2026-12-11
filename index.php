<?php
$cfg = require __DIR__ . '/config.php';
require __DIR__ . '/lib/layout.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php skylon_head($cfg, $cfg['site_title']); ?>
</head>
<body class="page-welcome">
<?php skylon_header($cfg); ?>

<main class="hero">
  <div class="hero__stage">
    <h1 class="title hero__title">Not <br class="br-m">a run.<br>Just <br class="br-m">music.</h1>
    <img class="hero__shoe" src="assets/img/shoe.webp" alt="Nike Skylon 11, coloris rouge et argent" width="749" height="576">
  </div>
  <p class="hero__text">À l’occasion du lancement de la Skylon 11, Nike Sportswear s’associe à Eight Lines pour un after run total décompression. <strong>Viens décompresser au BPM de ton choix.</strong></p>
  <a href="inscription" class="hero__next">
    <span>Formulaire d’inscription</span>
    <svg viewBox="0 0 15 27" width="15" height="27" aria-hidden="true"><path d="M7.5 1v24M1.3 19l6.2 6.2 6.2-6.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
  </a>
</main>

<?php skylon_footer($cfg); ?>
</body>
</html>
