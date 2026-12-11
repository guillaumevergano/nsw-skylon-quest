<?php
// Inscriptions : comptage par session, plafond (sold out) et enregistrement CSV.

const SKYLON_CSV_HEADER = ['date', 'nom', 'prenom', 'naissance', 'adresse', 'email', 'session'];
const SKYLON_COL_SESSION = 6;

/** Lit les lignes d'un CSV déjà ouvert (le curseur est remis au début). */
function skylon_read_rows($fh): array
{
    rewind($fh);
    $rows = [];
    $first = true;
    while (($row = fgetcsv($fh, 0, ';', '"', '\\')) !== false) {
        if ($first) { $first = false; continue; } // en-tête
        if (count($row) >= count(SKYLON_CSV_HEADER)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/** Nombre d'inscrit·es par session, à partir d'une liste de lignes CSV. */
function skylon_count_rows(array $cfg, array $rows): array
{
    $counts = array_fill_keys(array_keys($cfg['sessions']), 0);
    foreach ($rows as $row) {
        $id = $row[SKYLON_COL_SESSION] ?? '';
        if (isset($counts[$id])) {
            $counts[$id]++;
        }
    }
    return $counts;
}

/** Toutes les lignes d'un fichier CSV (lecture seule, tableau vide si absent). */
function skylon_rows(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $fh = fopen($file, 'r');
    if ($fh === false) {
        return [];
    }
    flock($fh, LOCK_SH);
    $rows = skylon_read_rows($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $rows;
}

/** Nombre d'inscrit·es par session (lecture seule). */
function skylon_counts(array $cfg): array
{
    return skylon_count_rows($cfg, skylon_rows($cfg['storage']));
}

/** Capacité d'une session : session_capacity + ses places 'extra'. */
function skylon_capacity(array $cfg, string $id): int
{
    return (int)$cfg['session_capacity'] + (int)($cfg['sessions'][$id]['extra'] ?? 0);
}

/** Places restantes par session. */
function skylon_remaining(array $cfg, array $counts): array
{
    $r = [];
    foreach (array_keys($cfg['sessions']) as $id) {
        $r[$id] = max(0, skylon_capacity($cfg, $id) - ($counts[$id] ?? 0));
    }
    return $r;
}

/** Vrai si toutes les sessions sont complètes. */
function skylon_sold_out(array $cfg, array $counts): bool
{
    foreach (skylon_remaining($cfg, $counts) as $n) {
        if ($n > 0) {
            return false;
        }
    }
    return true;
}

/** « 18:00 — Session SLOW #1 » */
function skylon_session_label(array $cfg, string $id): string
{
    $s = $cfg['sessions'][$id] ?? null;
    return $s ? $s['time'] . ' — ' . $s['label'] : $id;
}

/** Tempo (BPM) d'une session, d'après le mot SLOW / MID / SPEED de son libellé. */
function skylon_session_bpm(array $cfg, string $id): int
{
    $label = strtoupper($cfg['sessions'][$id]['label'] ?? '');
    foreach ($cfg['tempo_bpm'] as $word => $bpm) {
        if (preg_match('/\\b' . preg_quote($word, '/') . '\\b/', $label)) {
            return (int)$bpm;
        }
    }
    return (int)$cfg['tempo_default'];
}

/**
 * Traite le formulaire.
 * Retourne ['ok' => bool, 'sold_out' => bool, 'errors' => [...], 'values' => [...]].
 */
function skylon_handle_inscription(array $cfg, array $post): array
{
    $v = static function (string $k) use ($post): string {
        return trim((string)($post[$k] ?? ''));
    };

    $values = [
        'nom'     => $v('nom'),
        'prenom'  => $v('prenom'),
        'jour'    => $v('jour'),
        'mois'    => $v('mois'),
        'annee'   => $v('annee'),
        'adresse' => $v('adresse'),
        'email'   => $v('email'),
        'session' => $v('session'),
        'cgu'     => isset($post['cgu']),
    ];
    $errors = [];

    // Honeypot : un humain ne remplit pas ce champ.
    if ($v('website') !== '') {
        return ['ok' => true, 'sold_out' => false, 'errors' => [], 'values' => $values];
    }

    // Jeton anti-CSRF.
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $v('csrf'))) {
        $errors['global'] = 'Session expirée, merci de réessayer.';
    }

    if (mb_strlen($values['nom']) < 2 || mb_strlen($values['nom']) > 80) {
        $errors['nom'] = 'Indique ton nom.';
    }
    if (mb_strlen($values['prenom']) < 2 || mb_strlen($values['prenom']) > 80) {
        $errors['prenom'] = 'Indique ton prénom.';
    }

    // Date de naissance (JJ / MM / AAAA) et âge minimum.
    $d = ctype_digit($values['jour']) ? (int)$values['jour'] : 0;
    $m = ctype_digit($values['mois']) ? (int)$values['mois'] : 0;
    $y = ctype_digit($values['annee']) ? (int)$values['annee'] : 0;
    $naissance = '';
    if ($y < 1900 || !checkdate($m, $d, $y)) {
        $errors['naissance'] = 'Indique ta date de naissance (JJ / MM / AAAA).';
    } else {
        $birth = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
        $age = $birth->diff(new DateTimeImmutable('today'))->y;
        if ($birth > new DateTimeImmutable('today') || $age > 120) {
            $errors['naissance'] = 'Indique ta date de naissance (JJ / MM / AAAA).';
        } elseif ($age < (int)$cfg['age_min']) {
            $errors['naissance'] = 'L’événement est réservé aux ' . (int)$cfg['age_min'] . ' ans et plus.';
        }
        $naissance = $birth->format('Y-m-d');
    }

    if (mb_strlen($values['adresse']) < 8 || mb_strlen($values['adresse']) > 250) {
        $errors['adresse'] = 'Indique ton adresse postale.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 150) {
        $errors['email'] = 'Indique une adresse mail valide.';
    }
    if (!isset($cfg['sessions'][$values['session']])) {
        $errors['session'] = 'Choisis ta session.';
    }
    if (!$values['cgu']) {
        $errors['cgu'] = 'Tu dois accepter les conditions d’utilisation.';
    }

    if ($errors) {
        return ['ok' => false, 'sold_out' => skylon_sold_out($cfg, skylon_counts($cfg)), 'errors' => $errors, 'values' => $values];
    }

    $fh = fopen($cfg['storage'], 'c+');
    if ($fh === false) {
        return ['ok' => false, 'sold_out' => false, 'errors' => ['global' => 'Impossible d’enregistrer l’inscription. Réessaie plus tard.'], 'values' => $values];
    }
    flock($fh, LOCK_EX);

    // Vérification sous verrou : la session peut s'être remplie entre l'affichage et l'envoi.
    $counts = skylon_count_rows($cfg, skylon_read_rows($fh));
    if ($counts[$values['session']] >= skylon_capacity($cfg, $values['session'])) {
        flock($fh, LOCK_UN);
        fclose($fh);
        $soldOut = skylon_sold_out($cfg, $counts);
        return ['ok' => false, 'sold_out' => $soldOut, 'errors' => [
            'session' => $soldOut ? 'Toutes les sessions sont sold out.' : 'Cette session vient d’être sold out, choisis-en une autre.',
        ], 'values' => $values];
    }

    fseek($fh, 0, SEEK_END);
    if (ftell($fh) === 0) {
        fputcsv($fh, SKYLON_CSV_HEADER, ';', '"', '\\');
    }
    fputcsv($fh, [
        date('Y-m-d H:i:s'),
        $values['nom'], $values['prenom'], $naissance,
        $values['adresse'], $values['email'], $values['session'],
    ], ';', '"', '\\');
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return ['ok' => true, 'sold_out' => false, 'errors' => [], 'values' => $values];
}
