<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'Accueil') ?> — PNSPU</title>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..125,400..800&display=swap" rel="stylesheet">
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

    // Le menu de gauche s'affiche pour le chercheur et pour le gestionnaire
    $avecMenu = isset($_SESSION['id_utilisateur']) && ($role === 'porteur' || $role === 'gestionnaire');

    // Les petites icônes du menu (dessins SVG)
    $icones = [
        'tableau' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'dossier' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'idee' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'cloche' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'personne' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'valider' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 12-5"/><path d="m16 19 2 2 4-4"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>'
    ];

    // Les liens de chaque espace : [page, texte, icône, autres pages qui allument ce lien]
    if ($role === 'gestionnaire') {
        $nomEspace = 'Espace établissement';
        $nomRole = 'Gestionnaire';
        $accueil = 'gestion';
        $liens = [
            ['gestion', 'Tableau de bord', 'tableau', []],
            ['gestion-comptes', 'Comptes à valider', 'valider', []],
            ['gestion-projets', 'Projets de l\'établissement', 'dossier', ['projet']],
            ['gestion-ajout', 'Ajouter un projet', 'plus', []],
            ['compte', 'Mon compte', 'personne', []]
        ];
    } else {
        $nomEspace = 'Espace chercheur';
        $nomRole = 'Chercheur';
        $accueil = 'tableau-de-bord';
        $liens = [
            ['tableau-de-bord', 'Tableau de bord', 'tableau', []],
            ['mes-projets', 'Projets et intentions', 'dossier', ['projet']],
            ['intention', 'Déclarer une intention', 'idee', []],
            ['notifications', 'Notifications', 'cloche', []],
            ['compte', 'Mon compte', 'personne', []]
        ];
    }
    ?>

    <?php if ($avecMenu): ?>

    <?php
    // Initiales pour l'avatar (ex. Amina Benali -> AB)
    $mots = explode(' ', $_SESSION['nom']);
    $initiales = mb_strtoupper(mb_substr($mots[0], 0, 1) . mb_substr(end($mots), 0, 1));
    ?>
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
                    <?php $actif = ($pageActuelle === $lien[0] || in_array($pageActuelle, $lien[3])); ?>
                    <a href="index.php?page=<?= $lien[0] ?>" <?php if ($actif): ?>aria-current="page"<?php endif; ?>>
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><?= $icones[$lien[2]] ?></svg>
                        <span><?= $lien[1] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="menu-bas">
                <a href="index.php?page=compte" class="menu-profil">
                    <span class="avatar" aria-hidden="true"><?= $initiales ?></span>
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
                <?php if (isset($_SESSION['id_utilisateur'])): ?>
                    <?php $mots = explode(' ', $_SESSION['nom']); ?>
                    <span class="avatar" aria-hidden="true"><?= mb_strtoupper(mb_substr($mots[0], 0, 1) . mb_substr(end($mots), 0, 1)) ?></span>
                    <span class="compte-nom"><?= htmlspecialchars($_SESSION['nom']) ?></span>
                    <a href="index.php?page=deconnexion" class="bouton bouton-vide">Se déconnecter</a>
                <?php else: ?>
                    <a href="index.php?page=inscription" class="bouton bouton-vide">Créer un compte</a>
                    <a href="index.php?page=connexion" class="bouton bouton-plein">Se connecter</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php endif; ?>