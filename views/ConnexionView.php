<?php
class ConnexionView
{
    public function afficher($erreur)
    {
        $titre = 'Connexion';
        require 'views/gabarit/entete.php';
?>

<main class="conteneur formulaire-page">
    <form method="post" action="index.php?page=connexion" class="formulaire">
        <h1>Se connecter</h1>

        <?php if ($erreur != ''): ?>
            <p class="erreur"><?= $erreur ?></p>
        <?php endif; ?>

        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit" class="bouton bouton-plein">Se connecter</button>

        <p>Pas encore de compte ? <a href="index.php?page=inscription">Créer un compte</a></p>
    </form>
</main>

<?php
        require 'views/gabarit/pied.php';
    }
}