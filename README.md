# Skylon After Run — landing Eight Lines x NSW

Landing d'inscription au Skylon After Run (« Not a run. Just music. », lancement Nike Skylon 11), conforme à la maquette Figma SKYLON-FYT_DESIGN (desktop 1512 et iPhone 402).

## Lancer en local
MAMP → `http://localhost:8888/nsw-skylon-quest/` (PHP ≥ 8.0).

## Mise en ligne
https://skylonfindyourtempo.com (www redirige vers l'apex). VPS partagé `root@217.15.170.29` : ne toucher qu'aux fichiers de ce projet.
- Projet Docker `/opt/skylon-after-run` (conteneur `skylon_web`, PHP 8.3 + Apache, publié sur `127.0.0.1:8096` uniquement).
- HTTPS et domaine : `/etc/caddy/conf.d/skylon-after-run.caddy` (Caddy de l'hôte, certificat Let's Encrypt automatique). Après modification : `caddy validate --config /etc/caddy/Caddyfile && systemctl reload caddy`.
- Déployer le code :
```
rsync -az --no-o --no-g --delete --exclude .git --exclude .DS_Store --exclude README.md --exclude 'data/*.csv' ./ root@217.15.170.29:/opt/skylon-after-run/app/
ssh root@217.15.170.29 'chown www-data:www-data /opt/skylon-after-run/app/data && chmod 750 /opt/skylon-after-run/app/data'
```
(`--exclude 'data/*.csv'` préserve les inscriptions. Le dossier `data` doit rester accessible en écriture à www-data.)
- Inscriptions : `/opt/skylon-after-run/app/data/after-run.csv` sur le VPS.

## Pages
1. `index.php` — accueil (logo, chaussure, « Not a run. Just music. », lien vers le formulaire)
2. `/inscription` (fichier `inscription.php`) — chaussure + formulaire (nom, prénom, date de naissance, adresse, e-mail, session, CGU). Envoi en AJAX : la vue « merci » remplace le formulaire sans recharger la page, pendant la pluie de baskets.
3. `merci.php` — confirmation (repli sans JavaScript) ; rappelle la session choisie et l'adresse.
4. `/conditions` (fichier `conditions.php`) — conditions d'utilisation
5. `/admin` (fichier `admin.php`) — panneau d'administration protégé par identifiant + mot de passe
Les URL `/inscription`, `/conditions` et `/admin` sont réécrites par `.htaccess` (`Options -MultiViews` obligatoire).

## Administration (`/admin`)
- Identifiants dans `config.php` : `admin_user` et `admin_password_hash`. Pour changer le mot de passe :
  `php -r "echo password_hash('nouveau-mot-de-passe', PASSWORD_DEFAULT);"` puis coller le résultat dans `admin_password_hash`.
- Vues : par session (barres + listing de chaque session) et listing complet.
- Téléchargements CSV (UTF-8 avec BOM, séparateur `;`) : toutes les inscriptions, ou une session seule.

## Sessions et sold out
- Sessions de 20 minutes définies dans `config.php` (`sessions` : heure + libellé). Ne pas changer les clés (`slow-1`…) une fois les inscriptions ouvertes : elles sont enregistrées dans le CSV.
- `session_capacity` places par session (15), plus les places `extra` éventuelles de la session (ex. `'extra' => 2`). Une session pleine apparaît « sold out » et n'est plus sélectionnable ; le plafond est re-vérifié côté serveur sous verrou fichier.
- Quand toutes les sessions sont pleines, le formulaire est remplacé par « Sold out. » Pas de liste d'attente.
- Âge minimum (`age_min`, 18) contrôlé à partir de la date de naissance.

## Fichiers
- `lib/form.php` — validation et enregistrement CSV
- `lib/layout.php` — head, header (NSW + logo + Eight Lines), vue merci et footer communs
- `config.php` — sessions, capacité, âge minimum, date et adresse de l'événement, lien CGU
- `data/after-run.csv` — inscriptions (séparateur `;`), bloqué côté web par `.htaccess`
- `assets/` — CSS, JS, images WebP, logos SVG

## Effets
- Effets aléatoires (`assets/js/main.js`, section « Vibes ») : salves de micro-vibrations du titre principal avec flou et halo, flou ponctuel du fond, nappes de brouillard qui floutent des zones de la page (accueil et merci seulement, pas sur le formulaire). Leur fréquence suit le tempo de la session choisie : SLOW 90, MID 120, SPEED 150 BPM (`tempo_bpm` dans `config.php`).
- Curseur en forme de basket sur tout le site (`assets/img/cursor-shoe.png` et `@2x`).
- Pluie de baskets au clic sur « S'inscrire » (désactivée si `prefers-reduced-motion`).

## Polices
- Grands titres : Nike Gravity Wide (`assets/fonts/NikeGravity-Wide.otf`, fichier d'origine non modifié, déclaré en `@font-face` dans `assets/css/style.css`). Licence Dinamo : vérifier que la licence de Nike couvre l'usage web avant la mise en ligne.
- Textes et formulaire : Roboto (Google Fonts).
- Logo « Skylon Find your tempo » : `skylon-tempo-nsw.svg` (avec NSW, mobile) et `skylon-tempo-wide.svg` (même fichier recadré sans NSW, desktop).

## À compléter
- Confirmer la licence web de Nike Gravity Wide (voir ci-dessus).
- Le texte des conditions d'utilisation (`conditions.php`) décrit encore la chasse au trésor Skylon Quest : à remplacer par la décharge de l'After Run.
- Date exacte et horaires de l'événement (`event_day` dans `config.php`).
