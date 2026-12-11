<?php
// Fragments communs : <head>, header et footer.

// URL d'un asset avec un paramètre de version (date de modification) : évite que le
// navigateur garde une vieille copie du CSS/JS après une mise à jour.
function skylon_asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return htmlspecialchars($path . '?v=' . $v, ENT_QUOTES, 'UTF-8');
}

function skylon_head(array $cfg, string $title, bool $noindex = false): void
{
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    ?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($title) ?></title>
  <meta name="description" content="Skylon After Run : Nike Sportswear x Eight Lines pour le lancement de la Skylon 11. Not a run. Just music. Choisis ta session et viens décompresser au BPM de ton choix.">
  <meta property="og:title" content="<?= $e($title) ?>">
  <meta property="og:description" content="Not a run. Just music. Un after run total décompression pour le lancement de la Skylon 11. Inscris-toi à la session de ton choix.">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Skylon After Run">
  <meta property="og:url" content="<?= $e($cfg['public_url']) ?>">
  <meta property="og:image" content="<?= $e($cfg['public_url'] . 'assets/img/og.jpg') ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="Skylon, find your tempo — Not a run. Just music.">
  <meta property="og:locale" content="fr_FR">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="<?= $e($cfg['public_url'] . 'assets/img/og.jpg') ?>">
  <?php if ($noindex): ?><meta name="robots" content="noindex"><?php endif; ?>
  <meta name="theme-color" content="#e3262b">
  <link rel="icon" href="favicon.ico" sizes="any">
  <link rel="icon" href="assets/img/favicon-32.png" type="image/png" sizes="32x32">
  <link rel="icon" href="assets/img/icon-192.png" type="image/png" sizes="192x192">
  <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
  <link rel="manifest" href="site.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
  <link rel="preload" as="font" type="font/otf" href="assets/fonts/NikeGravity-Wide.otf" crossorigin>
  <link rel="preload" as="image" href="assets/img/bg.webp">
  <link rel="stylesheet" href="<?= skylon_asset('assets/css/style.css') ?>">
    <?php
}

function skylon_header(array $cfg): void
{
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    ?>
<div class="bg" aria-hidden="true"></div>
<header class="site-header">
  <img class="site-header__nsw" src="assets/img/nsw.svg" alt="NSW" width="348" height="147">
  <a class="brand" href="<?= $e($cfg['site_url']) ?>" aria-label="Skylon — accueil">
    <picture>
      <source media="(max-width: 700px)" srcset="assets/img/skylon-tempo-nsw.svg" width="867" height="339">
      <img src="assets/img/skylon-tempo-wide.svg" alt="NSW — Skylon, find your tempo" width="867" height="279">
    </picture>
  </a>
  <img class="site-header__el" src="assets/img/eightlines.svg" alt="Eight Lines" width="305" height="147">
</header>
    <?php
}

/** Vue « merci ». $session : libellé de la session choisie (vide = complété en JS). */
function skylon_merci(array $cfg, string $session, int $bpm = 0): void
{
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    ?>
<main class="merci"<?= $bpm ? ' data-bpm="' . $bpm . '"' : '' ?>>
  <h1 class="title merci__title"><span class="hide-m">Merci pour<br>ton inscription!</span><span class="show-m">Merci.</span></h1>
  <p class="merci__text">
    Rendez-vous au Skylon After Run<br>
    <?= $e($cfg['event_day']) ?> à <span data-merci-session><?= $e($session) ?></span><br>
    au <?= $e($cfg['event_address']) ?>
  </p>
</main>
    <?php
}

function skylon_footer(array $cfg): void
{
    ?>
<footer class="site-footer">
  <p>Skylon After Run — événement organisé par Eight Lines x NSW à Paris. Les données collectées servent uniquement à la gestion des inscriptions et de l’événement. <a href="<?= htmlspecialchars((string)$cfg['terms_url'], ENT_QUOTES, 'UTF-8') ?>">Conditions d’utilisation</a></p>
</footer>
<script src="<?= skylon_asset('assets/js/main.js') ?>" defer></script>
    <?php
}
