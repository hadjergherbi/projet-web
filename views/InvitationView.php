<?php
require_once 'views/Composants.php';

class InvitationView
{
    // $cas : 'choisir', 'fini' ou 'expire'
    public function afficher($cas, $personne, $token, $erreur)
    {
        $titre = 'Choisir mon mot de passe';
        $styles = ['public/css/connexion.css'];
        // Cette page est publique, même si quelqu'un d'autre est connecté dans ce navigateur
        $avecMenu = false;
        require 'views/gabarit/entete.php';
?>
<div class="connexion">
    <?php $this->afficherSuivi($cas); ?>
    <section class="connexion-formulaire">
        <div class="connexion-boite">
            <?php
            if ($cas == 'choisir') {
                $this->afficherFormulaire($personne, $token, $erreur);
            } elseif ($cas == 'fini') {
                $this->afficherFini($personne);
            } else {
                $this->afficherExpire();
            }
            ?>
        </div>
    </section>
</div>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherSuivi($cas)
    {
        $etats = [
            'choisir' => ['fait', 'ici', ''],
            'fini' => ['fait', 'fait', 'ici'],
            'expire' => ['refus', '', '']
        ];
        Composants::suivi(
            'Votre accès en trois étapes', 'Votre mot de passe reste secret : personne d\'autre ne le connaît.',
            ['Lien reçu', 'Mot de passe', 'Accès à votre espace'],
            ['Il marche une seule fois, pendant 7 jours.', 'Vous le choisissez vous-même.', 'Connectez-vous avec votre identifiant.'],
            $etats[$cas]
        );
    }

    public function afficherFormulaire($p, $token, $erreur)
    {
?>
            <h1>Choisissez votre mot de passe</h1>
            <div class="filet"></div>
            <p>
                Bonjour <strong><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></strong>.
                <?php if ($p['invite'] && $p['etablissement'] != ''): ?>
                    Un compte a été créé pour vous, rattaché à : <?= htmlspecialchars($p['etablissement']) ?>.
                <?php elseif ($p['invite']): ?>
                    Un compte a été créé pour vous.
                <?php endif; ?>
            </p>
            <p class="connexion-intro">Votre identifiant : <strong><?= htmlspecialchars($p['login']) ?></strong></p>

            <form method="post" action="index.php?page=invitation&token=<?= htmlspecialchars($token) ?>">
                <?php Composants::champ('mot_de_passe', 'Mot de passe', '', '', 'password', 'new-password', '8 caractères minimum, avec une lettre et un chiffre.'); ?>
                <?php Composants::champ('confirmation', 'Répétez le mot de passe', '', $erreur, 'password', 'new-password'); ?>
                <button type="submit" class="connexion-bouton"><?= $p['invite'] ? 'Activer mon compte' : 'Enregistrer mon mot de passe' ?></button>
            </form>
<?php
    }

    public function afficherFini($p)
    {
?>
            <h1>C'est prêt</h1>
            <div class="filet"></div>
            <p>Votre mot de passe est enregistré. Connectez-vous avec l'identifiant <strong><?= htmlspecialchars($p['login']) ?></strong>.</p>
            <p><a href="index.php?page=connexion">Aller à la connexion</a></p>
<?php
    }

    public function afficherExpire()
    {
?>
            <h1>Lien invalide</h1>
            <div class="filet"></div>
            <?php Composants::message('erreur', "Ce lien n'est plus valable", 'Il a déjà été utilisé ou il a expiré. Demandez un nouveau lien à la personne qui vous l\'a envoyé.'); ?>
            <p><a href="index.php?page=connexion">Aller à la connexion</a></p>
<?php
    }
}
