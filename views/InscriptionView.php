<?php
require_once 'views/Composants.php';

class InscriptionView
{
    public function afficher($wilayas, $etablissements, $valeurs, $erreurs)
    {
        $titre = 'Créer un compte chercheur';
        $styles = ['public/css/connexion.css', 'public/css/inscription.css'];
        $scripts = ['public/js/inscription.js'];

        require 'views/gabarit/entete.php';
?>

<div class="connexion">
    <?php $this->afficherSuivi(); ?>

    <section class="connexion-formulaire">
        <div class="connexion-boite inscription-boite">
            <h1>Créer un compte chercheur</h1>
            <div class="filet"></div>
            <p class="connexion-intro">Tous les champs sont obligatoires.</p>

            <form method="post" action="index.php?page=inscription">
                <?php $this->afficherIdentite($valeurs, $erreurs); ?>
                <?php $this->afficherEtablissement($wilayas, $etablissements, $valeurs, $erreurs); ?>
                <?php $this->afficherCoordonnees($valeurs, $erreurs); ?>
                <?php $this->afficherMotsDePasse($erreurs); ?>

                <button type="submit" class="connexion-bouton">Créer mon compte</button>
            </form>

            <p class="connexion-bas">Vous avez déjà un compte ? <a href="index.php?page=connexion">Se connecter</a></p>
        </div>
    </section>
</div>

<?php
        require 'views/gabarit/pied.php';
    }

    // Panneau de gauche : les 4 étapes
    public function afficherSuivi()
    {
        $noms = ['Formulaire', 'Confirmation e-mail', 'Validation par votre établissement', 'Accès à votre espace'];
        $textes = [
            'Nom, e-mail, établissement et mot de passe.',
            'Cliquez sur le lien reçu par e-mail.',
            'Le gestionnaire de votre établissement vérifie votre demande.',
            'Connectez-vous avec votre identifiant.'
        ];

        Composants::suivi(
            'Votre compte en quatre étapes',
            "Cette inscription est réservée aux chercheurs. Les comptes des gestionnaires d'établissement sont créés par le ministère.",
            $noms, $textes, ['ici', '', '', '']
        );
    }

    // Nom et prénom côte à côte
    public function afficherIdentite($valeurs, $erreurs)
    {
?>
                <div class="ligne">
                    <?php Composants::champ('nom', 'Nom', $valeurs['nom'] ?? '', $erreurs['nom'] ?? '', 'text', 'family-name'); ?>
                    <?php Composants::champ('prenom', 'Prénom', $valeurs['prenom'] ?? '', $erreurs['prenom'] ?? '', 'text', 'given-name'); ?>
                </div>
<?php
    }

    // Wilaya et établissement côte à côte
    public function afficherEtablissement($wilayas, $etablissements, $valeurs, $erreurs)
    {
?>
                <div class="ligne">
                    <div class="champ">
                        <label for="wilaya">Wilaya</label>
                        <select id="wilaya" name="wilaya" required>
                            <option value="">Choisir votre wilaya</option>
                            <?php foreach ($wilayas as $w): ?>
                                <option value="<?= $w['id_wilaya'] ?>" <?= ($valeurs['wilaya'] ?? '') == $w['id_wilaya'] ? 'selected' : '' ?>>
                                    <?= $w['id_wilaya'] ?> — <?= htmlspecialchars($w['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erreurs['wilaya'])): ?><p class="erreur-champ"><?= $erreurs['wilaya'] ?></p><?php endif; ?>
                    </div>
                    <div class="champ">
                        <label for="etablissement">Établissement</label>
                        <select id="etablissement" name="etablissement" required>
                            <option value="">Choisissez d'abord une wilaya</option>
                            <?php foreach ($etablissements as $e): ?>
                                <option value="<?= $e['id_etablissement'] ?>"
                                        data-wilaya="<?= $e['id_wilaya'] ?>"
                                        data-domaine="<?= htmlspecialchars($e['domaine_email']) ?>"
                                        <?= ($valeurs['etablissement'] ?? '') == $e['id_etablissement'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($e['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="aide" id="aide-etablissement"></p>
                        <?php if (isset($erreurs['etablissement'])): ?><p class="erreur-champ"><?= $erreurs['etablissement'] ?></p><?php endif; ?>
                    </div>
                </div>
<?php
    }

    // E-mail et identifiant
    public function afficherCoordonnees($valeurs, $erreurs)
    {
        Composants::champ('email', 'Adresse e-mail institutionnelle', $valeurs['email'] ?? '', $erreurs['email'] ?? '', 'email', 'email', '', 'aide-email');
        Composants::champ('login', 'Identifiant', $valeurs['login'] ?? '', $erreurs['login'] ?? '', 'text', 'username', "Vous l'utiliserez pour vous connecter.");
    }

    // Mot de passe et confirmation côte à côte
    public function afficherMotsDePasse($erreurs)
    {
?>
                <div class="ligne">
                    <?php Composants::champ('mot_de_passe', 'Mot de passe', '', $erreurs['mot_de_passe'] ?? '', 'password', 'new-password'); ?>
                    <?php Composants::champ('confirmation', 'Confirmer le mot de passe', '', $erreurs['confirmation'] ?? '', 'password', 'new-password'); ?>
                </div>
                <p class="aide aide-mdp">8 caractères minimum, avec au moins une lettre et un chiffre.</p>
<?php
    }
}
