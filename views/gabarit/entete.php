<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($titre ?? 'Accueil') ?> — PNSPU</title>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..125,400..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>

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
                    <span class="compte-nom"><?= htmlspecialchars($_SESSION['nom']) ?></span>
                    <a href="index.php?page=deconnexion" class="bouton bouton-vide">Se déconnecter</a>
                <?php else: ?>
                    <a href="index.php?page=inscription" class="bouton bouton-vide">Créer un compte</a>
                    <a href="index.php?page=connexion" class="bouton bouton-plein">Se connecter</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>