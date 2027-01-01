<?php require_once 'views/Composants.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'Accueil') ?> — PNSPU</title>
    <link rel="stylesheet" href="public/css/style.css?v=<?= filemtime('public/css/style.css') ?>">
    <link rel="stylesheet" href="public/css/menu-chercheur.css?v=<?= filemtime('public/css/menu-chercheur.css') ?>">
    <?php foreach (($styles ?? []) as $style): ?>
        <link rel="stylesheet" href="<?= $style ?>?v=<?= filemtime($style) ?>">
    <?php endforeach; ?>
</head>
<body>
    <?php
    $pageActuelle = $_GET['page'] ?? '';
    $role = $_SESSION['role'] ?? '';

    // Le menu de gauche s'affiche dès qu'on est connecté, quel que soit le rôle
    $avecMenu = $avecMenu ?? isset($_SESSION['id_utilisateur']);

    // Les petites icônes du menu (dessins SVG)
    $icones = [
        'tableau' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'dossier' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'idee' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'cloche' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'personne' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'valider' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 12-5"/><path d="m16 19 2 2 4-4"/>',
        'liste' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M3 15h18"/><path d="M9 10v10"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18"/>',
        'alerte' => '<path d="M12 3 2 20h20Z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
        'bulle' => '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/><path d="M8 8h8"/><path d="M8 12h5"/>',
        'agenda' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>',
        'batiment' => '<path d="M3 21h18"/><path d="M5 21V10"/><path d="M19 21V10"/><path d="M3 10 12 4l9 6Z"/><path d="M10 21v-6h4v6"/>',
        'groupe' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4a4 4 0 0 1 0 8"/><path d="M18 15a7 7 0 0 1 4 6"/>',
        'bouclier' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        'corbeille' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="m6 7 1 13h10l1-13"/><path d="M10 11v5"/><path d="M14 11v5"/>',
        'reglages' => '<path d="M4 6h10"/><path d="M18 6h2"/><circle cx="16" cy="6" r="2"/><path d="M4 12h2"/><path d="M10 12h10"/><circle cx="8" cy="12" r="2"/><path d="M4 18h10"/><path d="M18 18h2"/><circle cx="16" cy="18" r="2"/>',
        'horloge' => '<path d="M12 8v4l3 2"/><path d="M3.05 11a9 9 0 1 1 .5 4"/><path d="M3 4v5h5"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>'
    ];

    // Le nombre rouge du menu (comptes à valider, ou demandes d'aide)
    $nombre = $_SESSION['nb_a_traiter'] ?? 0;

    // Les liens de chaque espace : [page, texte, icône, autres pages qui allument ce lien, nombre facultatif]
    if ($role === 'gestionnaire') {
        $nomEspace = 'Espace établissement';
        $nomRole = 'Gestionnaire';
        $accueil = 'gestion';
        $liens = [
            ['gestion', 'Tableau de bord', 'tableau', []],
            ['gestion-comptes', 'Comptes', 'valider', [], $nombre],
            ['gestion-projets', 'Projets de l\'établissement', 'dossier', ['gestion-projet', 'projet']],
            ['gestion-ajout', 'Ajouter un projet', 'plus', []],
            ['partenaires', 'Partenaires', 'globe', ['partenaire']],
            ['compte', 'Mon compte', 'personne', []]
        ];
    } else if ($role === 'admin' || $role === 'super_admin') {
        $nomEspace = 'Espace ministère';
        $nomRole = ($role === 'super_admin') ? 'Super administrateur' : 'Administrateur';
        $accueil = 'admin';
        $liens = [
            ['admin', 'Tableau de bord', 'tableau', []],
            ['national', 'Projets nationaux', 'liste', ['national-projet']],
            ['partenaires', 'Partenaires', 'globe', ['partenaire']],
            ['causes', 'Causes d\'échec', 'alerte', []],
            ['aide', 'Demandes d\'aide', 'bulle', [], $nombre]
        ];
        // Ces pages sont rangées dans « Gestion », qui s'ouvre quand on clique dessus
        $gestion = [
            ['programmes', 'Programmes et appels', 'agenda', []],
            ['etablissements', 'Établissements', 'batiment', []],
            ['gestionnaires', 'Gestionnaires', 'groupe', []],
            ['journal', 'Journal', 'horloge', []]
        ];
        // Deux pages en plus pour le super administrateur
        if ($role === 'super_admin') {
            $nomEspace = 'Super administration';
            $gestion[] = ['administrateurs', 'Administrateurs', 'bouclier', []];
            $gestion[] = ['corbeille', 'Corbeille', 'corbeille', []];
        }
        // Un groupe n'a pas de page : sa première case est vide, et la dernière contient ses liens
        $liens[] = ['', 'Gestion', 'reglages', $gestion];
        $liens[] = ['compte', 'Mon compte', 'personne', []];
    } else {
        $nomEspace = 'Espace chercheur';
        $nomRole = 'Chercheur';
        $accueil = 'tableau-de-bord';
        $liens = [
            ['tableau-de-bord', 'Tableau de bord', 'tableau', []],
            ['mes-projets', 'Projets et intentions', 'dossier', ['projet']],
            ['intention', 'Déclarer une intention', 'idee', []],
            ['notifications', 'Notifications', 'cloche', [], $_SESSION['nb_notifications'] ?? 0],
            ['compte', 'Mon compte', 'personne', []]
        ];
    }
    ?>

    <?php if ($avecMenu): ?>

    <div class="espace">

        <aside class="menu-lateral">
            <a href="index.php?page=<?= $accueil ?>" class="menu-logo">
                <img src="public/img/logo.png" alt="" width="40" height="34">
                <span>
                    <span class="logo-sigle">PNSPU</span>
                    <span class="menu-logo-sous"><?= $nomEspace ?></span>
                </span>
            </a>

            <nav class="menu-liens" aria-label="<?= $nomEspace ?>">
                <?php foreach ($liens as $lien): ?>
                    <?php if ($lien[0] != ''): ?>
                        <?php Composants::lienMenu($lien, $icones, $pageActuelle); ?>
                    <?php else: ?>
                        <!-- Un groupe : ouvert si la page actuelle est dedans -->
                        <details class="menu-groupe" <?php if (in_array($pageActuelle, array_column($lien[3], 0))): ?>open<?php endif; ?>>
                            <summary><?php Composants::icone($icones[$lien[2]]); ?><span><?= $lien[1] ?></span></summary>
                            <?php foreach ($lien[3] as $sousLien): ?>
                                <?php Composants::lienMenu($sousLien, $icones, $pageActuelle); ?>
                            <?php endforeach; ?>
                        </details>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <div class="menu-bas">
                <a href="index.php?page=compte" class="menu-profil">
                    <span class="avatar" aria-hidden="true"><?= Composants::initiales($_SESSION['nom']) ?></span>
                    <span class="menu-profil-texte">
                        <span class="menu-profil-nom"><?= htmlspecialchars($_SESSION['nom']) ?></span>
                        <span class="menu-profil-role"><?= $nomRole ?></span>
                    </span>
                </a>
                <a href="index.php?page=deconnexion" class="menu-sortie">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span>Se déconnecter</span>
                </a>
            </div>
        </aside>

        <div class="espace-contenu">

    <?php else: ?>

    <header class="entete">
        <div class="conteneur">
            <a href="index.php" class="logo">
                <img src="public/img/logo.png" alt="" width="40" height="34">
                <span>
                    <span class="logo-sigle">PNSPU</span>
                    <span class="logo-nom">Plateforme nationale de suivi des projets universitaires</span>
                </span>
            </a>

            <nav class="compte">
                <a href="index.php?page=inscription" class="bouton bouton-vide">Créer un compte</a>
                <a href="index.php?page=connexion" class="bouton bouton-plein">Se connecter</a>
            </nav>
        </div>
    </header>

    <?php endif; ?>
