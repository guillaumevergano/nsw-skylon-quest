<?php
// Configuration de la landing Skylon After Run.
// Modifiez ici les listes affichées dans le formulaire.

return [
    'site_title' => 'Skylon After Run — Eight Lines x NSW',
    // Lien du logo (page d'accueil). './' = le dossier du site, quel que soit l'emplacement d'installation.
    'site_url'   => './',
    // Adresse publique, pour les aperçus de partage (Open Graph).
    'public_url' => 'https://skylonfindyourtempo.com/',

    // Infos pratiques affichées sur la page merci.
    'event_day'     => 'le dimanche',
    'event_address' => '10 Rue Vivienne, 75002 Paris',

    // Sessions de 20 minutes. Clé = identifiant enregistré dans le CSV (ne pas la modifier
    // une fois les inscriptions ouvertes), valeur = heure et libellé affichés.
    // 'extra' (facultatif) = places ajoutées à session_capacity pour cette session.
    'sessions' => [
        'slow-1'  => ['time' => '18:00', 'label' => 'Session SLOW #1', 'extra' => 2],
        'mid-1'   => ['time' => '18:30', 'label' => 'Session MID #1', 'extra' => 1],
        'speed-1' => ['time' => '19:00', 'label' => 'Session SPEED #1'],
        'slow-2'  => ['time' => '19:30', 'label' => 'Session SLOW #2'],
        'mid-2'   => ['time' => '20:00', 'label' => 'Session MID #2'],
        'speed-2' => ['time' => '20:30', 'label' => 'Session SPEED #2'],
        'slow-3'  => ['time' => '21:00', 'label' => 'Session SLOW #3'],
        'mid-3'   => ['time' => '21:20', 'label' => 'Session MID #3', 'extra' => 1],
        'speed-3' => ['time' => '21:40', 'label' => 'Session SPEED #3', 'extra' => 2],
    ],

    // Tempo des animations du site (BPM) selon le type de session choisi.
    'tempo_bpm'     => ['SLOW' => 90, 'MID' => 120, 'SPEED' => 150],
    'tempo_default' => 110,

    // Nombre maximum d'inscrit·es par session (+ 'extra' de la session, s'il y en a). Une session pleine est « sold out » ;
    // quand toutes le sont, le formulaire est fermé (pas de liste d'attente).
    'session_capacity' => 15,

    'age_min' => 18,

    // Fichier où sont stockées les inscriptions (hors web via .htaccess).
    'storage' => __DIR__ . '/data/after-run.csv',

    // Panneau d'administration (admin.php) : identifiant et mot de passe (haché).
    // Le mot de passe en clair n'est pas stocké ici : seul son hash l'est.
    // Pour générer un nouveau hash : php -r "echo password_hash('monmotdepasse', PASSWORD_DEFAULT);"
    'admin_user' => 'admin',
    'admin_password_hash' => '$2y$10$aiYr6Ce3qAi5kY0/d9k0SuBEZi61CNgcJzCA3R3P8eo2VUn3dFriK',

    // Lien vers les conditions d'utilisation (page conditions.php, servie en /conditions).
    'terms_url' => 'conditions',
];
