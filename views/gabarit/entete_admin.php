<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($titre ?? 'Administration') ?> — PNSPU</title>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..125,400..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>

    <header class="entete">
        <div class="conteneur">
            <a href="index.php?page=admin" class="logo">
                <img src="public/img/logo.png" alt="" width="40" height="34">
                <span>
                    <span class="logo-sigle">PNSPU</span>
                    <span class="logo-nom">Administration</span>
                </span>
            </a>
            <nav class="menu-admin">
                <a href="index.php?page=admin">Tableau de bord</a>
                <a href="#">Comptes</a>
                <a href="#">Ressources</a>
                <?php if ($_SESSION['role'] == 'super_admin'): ?>
                    <a href="#">Journal</a>
                <?php endif; ?>
                <a href="index.php?page=deconnexion">Se déconnecter</a>
            </nav>
        </div>
    </header>