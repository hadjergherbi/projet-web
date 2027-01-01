<?php
require_once 'views/Composants.php';

class ConnexionView
{
    public function afficher($cas, $login)
    {
        $titre = 'Connexion';
        $styles = ['public/css/connexion.css'];

        require 'views/gabarit/entete.php';
?>

<div class="connexion">
    <?php $this->afficherSuivi($cas); ?>
    <?php $this->afficherFormulaire($cas, $login); ?>
</div>

<?php
        require 'views/gabarit/pied.php';
    }

    // Panneau de gauche : où en est le compte
    public function afficherSuivi($cas)
    {
        $noms = ['Inscription envoyée', 'E-mail confirmé', 'Compte validé', 'Accès à votre espace'];
        $textes = [
            'Vous avez rempli le formulaire.',
            'Vous avez cliqué sur le lien reçu par e-mail.',
            'Un responsable valide votre compte.',
            'Vous vous connectez avec votre identifiant.'
        ];

        // État de chaque étape selon le cas : fait, ici (en cours), refus, ou vide
        $etats = [
            ''          => ['', '', '', ''],
            'incorrect' => ['', '', '', ''],
            'email'     => ['fait', 'ici', '', ''],
            'attente'   => ['fait', 'fait', 'ici', ''],
            'refuse'    => ['fait', 'fait', 'refus', ''],
            'desactive' => ['fait', 'fait', 'fait', 'refus']
        ];

        // Petit mot à côté de l'étape concernée
        $badges = [
            'email' => 'À confirmer', 'attente' => 'En attente',
            'refuse' => 'Refusé', 'desactive' => 'Désactivé'
        ];

        Composants::suivi(
            'Où en est votre compte ?',
            'Chaque compte passe par quatre étapes avant d\'ouvrir l\'accès à la plateforme.',
            $noms, $textes, $etats[$cas], $badges[$cas] ?? ''
        );
    }

    // Le message affiché au-dessus du formulaire selon le cas
    public function afficherMessage($cas)
    {
        $messages = [
            'incorrect' => ['erreur', 'Connexion impossible', 'Identifiant ou mot de passe incorrect. Vérifiez-les, puis réessayez.'],
            'email' => ['info', 'Confirmez votre adresse e-mail', 'Ouvrez le message que nous vous avons envoyé et cliquez sur le lien. Il a expiré ? <a href="index.php?page=nouveau-lien">Recevoir un nouveau lien</a>.'],
            'attente' => ['info', 'Votre compte attend sa validation', "Un responsable doit valider votre inscription. Revenez vous connecter une fois qu'elle est validée."],
            'refuse' => ['erreur', 'Votre inscription a été refusée', 'Contactez le gestionnaire de votre établissement pour en connaître la raison.'],
            'desactive' => ['erreur', 'Votre compte est désactivé', "Contactez le gestionnaire de votre établissement, ou le ministère si vous êtes gestionnaire."]
        ];

        if (isset($messages[$cas])) {
            Composants::message($messages[$cas][0], $messages[$cas][1], $messages[$cas][2]);
        }
    }

    // <details> : le texte s'ouvre au clic, sans JavaScript
    public function afficherOubli()
    {
?>
            <details class="oubli">
                <summary>Mot de passe oublié ?</summary>
                <p><strong>Chercheur :</strong> contactez le gestionnaire de votre établissement.</p>
                <p><strong>Gestionnaire :</strong> contactez le ministère.</p>
                <p>Vous recevrez un lien pour choisir vous-même un nouveau mot de passe.</p>
            </details>
<?php
    }

    // Formulaire de droite
    public function afficherFormulaire($cas, $login)
    {
?>
    <section class="connexion-formulaire">
        <div class="connexion-boite">
            <h1>Se connecter</h1>
            <div class="filet"></div>
            <p class="connexion-intro">Accédez à votre espace de suivi avec votre identifiant.</p>

            <?php $this->afficherMessage($cas); ?>

            <form method="post" action="index.php?page=connexion">
                <?php Composants::champ('login', 'Identifiant', $login, '', 'text', 'username'); ?>
                <?php Composants::champ('mot_de_passe', 'Mot de passe', '', '', 'password', 'current-password'); ?>

                <button type="submit" class="connexion-bouton">Se connecter</button>
            </form>

            <?php $this->afficherOubli(); ?>

            <p class="connexion-bas">Pas encore de compte ? <a href="index.php?page=inscription">Créer un compte</a></p>
        </div>
    </section>
<?php
    }
}
