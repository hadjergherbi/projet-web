<?php
require_once 'views/Composants.php';

class ConfirmationView
{
    public function afficher($cas, $email, $role, $lien, $erreur = '')
    {
        $titre = 'Confirmation du compte';
        $styles = ['public/css/connexion.css'];

        require 'views/gabarit/entete.php';
?>

<div class="connexion">
    <?php $this->afficherSuivi($cas, $role); ?>

    <section class="connexion-formulaire">
        <div class="connexion-boite">
            <?php
            if ($cas == 'envoye') {
                $this->afficherEnvoye($email, $role, $lien);
            } elseif ($cas == 'confirme') {
                $this->afficherConfirme($email, $role);
            } else {
                $this->afficherInvalide($email, $erreur);
            }
            ?>
        </div>
    </section>
</div>

<?php
        require 'views/gabarit/pied.php';
    }

    // Qui valide le compte selon le profil
    public function validateur($role)
    {
        if ($role == 'gestionnaire') {
            return "l'administration du ministère";
        }
        return 'le gestionnaire de votre établissement';
    }

    // Panneau de gauche : les 4 étapes
    public function afficherSuivi($cas, $role)
    {
        if ($role == 'gestionnaire') {
            $etape3 = 'Validation par le ministère';
            $texte3 = "L'administration du ministère vérifie votre demande.";
        } else {
            $etape3 = 'Validation par votre établissement';
            $texte3 = 'Le gestionnaire de votre établissement vérifie votre demande.';
        }

        $noms = ['Formulaire', 'Confirmation e-mail', $etape3, 'Accès à votre espace'];
        $textes = [
            'Nom, e-mail, établissement et mot de passe.',
            'Cliquez sur le lien reçu par e-mail.',
            $texte3,
            'Connectez-vous avec votre identifiant.'
        ];

        // État de chaque étape selon la situation
        $etats = [
            'envoye'   => ['fait', 'ici', '', ''],
            'confirme' => ['fait', 'fait', 'ici', ''],
            'invalide' => ['fait', 'ici', '', '']
        ];

        Composants::suivi(
            'Votre compte en quatre étapes',
            "Chaque compte passe par quatre étapes avant d'ouvrir l'accès à la plateforme.",
            $noms, $textes, $etats[$cas]
        );
    }

    // Cas 1 : le lien vient d'être envoyé
    public function afficherEnvoye($email, $role, $lien)
    {
?>
            <h1>Confirmez votre e-mail</h1>
            <div class="filet"></div>
            <p>Votre demande est enregistrée. Le lien de confirmation est destiné à <strong><?= htmlspecialchars($email) ?></strong>. Cliquez dessus pour passer à l'étape suivante.</p>
            <p class="connexion-intro">Ensuite, <?= $this->validateur($role) ?> validera votre compte. Vous pourrez alors vous connecter.</p>

            <!-- À SUPPRIMER quand l'envoi réel des e-mails sera branché -->
            <div class="message message-info">
                <strong>Mode test</strong>
                <p>L'e-mail n'est pas encore envoyé. Utilisez ce lien : <a href="<?= $lien ?>">Confirmer mon adresse e-mail</a></p>
            </div>
<?php
    }

    // Cas 2 : l'e-mail est confirmé
    public function afficherConfirme($email, $role)
    {
?>
            <h1>E-mail confirmé</h1>
            <div class="filet"></div>
            <p>Merci, votre adresse <strong><?= htmlspecialchars($email) ?></strong> est confirmée.</p>
            <p class="connexion-intro">Votre compte attend maintenant la validation de <?= $this->validateur($role) ?>. Vous pourrez vous connecter dès qu'il sera validé.</p>
            <p><a href="index.php?page=connexion">Aller à la connexion</a></p>
<?php
    }

    // Cas 3 : le lien ne marche plus
    public function afficherInvalide($email, $erreur)
    {
?>
            <h1>Lien invalide</h1>
            <div class="filet"></div>
            <?php Composants::message('erreur', "Ce lien n'est plus valable", 'Il a déjà été utilisé ou il a expiré. Votre inscription est gardée : il faut seulement un nouveau lien.'); ?>
            <form method="post" action="index.php?page=nouveau-lien">
                <?php Composants::champ('email', 'Votre adresse e-mail', $email, $erreur, 'email', 'email'); ?>
                <button type="submit" class="connexion-bouton">Recevoir un nouveau lien</button>
            </form>
            <p><a href="index.php?page=connexion">Aller à la connexion</a></p>
<?php
    }
}
