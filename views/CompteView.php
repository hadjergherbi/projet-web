<?php
require_once 'views/Composants.php';
class CompteView
{
    public function afficher($profil, $chiffres, $prenom, $nom, $erreursInfos, $erreursMotDePasse, $message)
    {
        $titre = 'Mon compte';
        $styles = ['public/css/compte.css'];
        $scripts = ['public/js/compte.js'];

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur">

    <?php Composants::reussite($message); ?>

    <?php $this->afficherBandeau($profil); ?>

    <?php if ($chiffres != null): ?>
        <?php $this->afficherChiffres($chiffres); ?>
    <?php endif; ?>

    <div class="compte-colonnes">
        <?php $this->afficherInfos($profil, $prenom, $nom, $erreursInfos); ?>
        <?php $this->afficherSecurite($erreursMotDePasse); ?>
    </div>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // La carte du haut : bande grenat, initiales, nom et établissement
    public function afficherBandeau($profil)
    {
        $initiales = Composants::initiales($profil['prenom'] . ' ' . $profil['nom']);
?>
    <section class="carte bandeau">
        <div class="bandeau-couleur"></div>
        <div class="bandeau-contenu">
            <span class="bandeau-avatar" aria-hidden="true"><?= $initiales ?></span>
            <div class="bandeau-texte">
                <h1><?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></h1>
                <p class="bandeau-etablissement"><?= $this->texteRole($profil) ?></p>
            </div>
        </div>
    </section>
<?php
    }

    // Les quatre petits chiffres
    public function afficherChiffres($chiffres)
    {
?>
    <section class="compte-chiffres" aria-label="Mes projets en chiffres">
        <?php $this->afficherChiffre('Projets', $chiffres['nb_total']); ?>
        <?php $this->afficherChiffre('Acceptés', $chiffres['nb_acceptes']); ?>
        <?php $this->afficherChiffre('Refusés', $chiffres['nb_refuses']); ?>
        <?php $this->afficherChiffre('Non concrétisés', $chiffres['nb_archives']); ?>
    </section>
<?php
    }

    // Une petite carte de chiffre (sert 4 fois)
    public function afficherChiffre($libelle, $nombre)
    {
?>
        <div class="carte compte-chiffre">
            <span class="compte-chiffre-libelle"><?= $libelle ?></span>
            <span class="compte-chiffre-nombre"><?= $nombre ?></span>
        </div>
<?php
    }

    // Le formulaire « Informations personnelles »
    public function afficherInfos($profil, $prenom, $nom, $erreurs)
    {
?>
        <section class="carte compte-bloc" aria-labelledby="titre-infos">
            <h2 id="titre-infos">Informations personnelles</h2>
            <p class="compte-aide"><?= $this->texteValidation($profil) ?></p>

            <form method="post" action="index.php?page=compte" novalidate>
                <input type="hidden" name="action" value="infos">

                <div class="compte-grille">
                    <?php $this->afficherChamp('prenom', 'Prénom', $prenom, $erreurs['prenom'] ?? ''); ?>
                    <?php $this->afficherChamp('nom', 'Nom', $nom, $erreurs['nom'] ?? ''); ?>
                    <?php $this->afficherLecture('Identifiant', $profil['login'], 'Non modifiable'); ?>
                    <?php $this->afficherLecture('Adresse e-mail', $profil['email'], 'Non modifiable'); ?>
                    <?php $this->afficherLecture('Établissement', $profil['etablissement'] ?? '—', 'Changer d\'établissement demande une nouvelle validation'); ?>
                </div>

                <button type="submit" class="bouton-vert">Enregistrer les modifications</button>
            </form>
        </section>
<?php
    }

    // « Validé le … par … » sous le titre
    public function texteValidation($profil)
    {
        if ($profil['date_validation'] == null) {
            return 'Seuls le prénom et le nom peuvent être modifiés ici.';
        }

        $texte = 'Compte validé le ' . Composants::date($profil['date_validation']);
        if ($profil['nom_validateur'] != null) {
            $texte .= ' par ' . htmlspecialchars($profil['prenom_validateur'] . ' ' . $profil['nom_validateur']);
        }
        return $texte . '.';
    }

    // Un champ modifiable (sert pour le prénom et le nom)
    public function afficherChamp($id, $etiquette, $valeur, $erreur)
    {
?>
                    <div class="compte-champ">
                        <label for="<?= $id ?>"><?= $etiquette ?></label>
                        <input type="text" id="<?= $id ?>" name="<?= $id ?>" maxlength="100"
                               value="<?= htmlspecialchars($valeur) ?>"
                               <?php if ($erreur != ''): ?>aria-invalid="true"<?php endif; ?>>
                        <?php if ($erreur != ''): ?>
                            <p class="compte-erreur"><?= $erreur ?></p>
                        <?php endif; ?>
                    </div>
<?php
    }

    // Un champ en lecture seule (identifiant, e-mail, établissement)
    public function afficherLecture($etiquette, $valeur, $aide)
    {
?>
                    <div class="compte-champ">
                        <span class="compte-etiquette"><?= $etiquette ?></span>
                        <span class="compte-lecture"><?= htmlspecialchars($valeur) ?></span>
                        <span class="compte-note"><?= $aide ?></span>
                    </div>
<?php
    }

    // Le formulaire « Sécurité du compte »
    public function afficherSecurite($erreurs)
    {
?>
        <section class="carte compte-bloc" aria-labelledby="titre-securite">
            <h2 id="titre-securite">Sécurité du compte</h2>
            <p class="compte-aide">Choisissez un mot de passe que vous n'utilisez nulle part ailleurs.</p>

            <form method="post" action="index.php?page=compte" novalidate>
                <input type="hidden" name="action" value="mot_de_passe">

                <?php $this->afficherMotDePasse('actuel', 'Mot de passe actuel', 'current-password', $erreurs['actuel'] ?? ''); ?>
                <?php $this->afficherMotDePasse('nouveau', 'Nouveau mot de passe', 'new-password', $erreurs['nouveau'] ?? ''); ?>
                <?php $this->afficherForce(); ?>
                <?php $this->afficherMotDePasse('confirmation', 'Confirmer le nouveau mot de passe', 'new-password', $erreurs['confirmation'] ?? ''); ?>

                <button type="submit" class="bouton-fonce">Changer le mot de passe</button>
            </form>
        </section>
<?php
    }

    // Un champ mot de passe avec le bouton « Afficher » (sert 3 fois)
    public function afficherMotDePasse($id, $etiquette, $autocomplete, $erreur)
    {
?>
                <div class="compte-champ">
                    <label for="<?= $id ?>"><?= $etiquette ?></label>
                    <span class="compte-mdp">
                        <input type="password" id="<?= $id ?>" name="<?= $id ?>" autocomplete="<?= $autocomplete ?>"
                               <?php if ($erreur != ''): ?>aria-invalid="true"<?php endif; ?>>
                        <button type="button" class="bouton-voir" data-champ="<?= $id ?>">Afficher</button>
                    </span>
                    <?php if ($erreur != ''): ?>
                        <p class="compte-erreur"><?= $erreur ?></p>
                    <?php endif; ?>
                </div>
<?php
    }

    // La jauge de force du nouveau mot de passe (remplie par le JavaScript)
    public function afficherForce()
    {
?>
                <div class="force" aria-live="polite">
                    <div class="force-barres">
                        <span></span><span></span><span></span><span></span>
                    </div>
                    <p class="force-texte" id="force-texte">Au moins 8 caractères.</p>
                </div>
<?php
    }

    // « Chercheur · USTHB », « Gestionnaire · USTHB » ou « Ministère »
    public function texteRole($profil)
    {
        $role = $_SESSION['role'];
        if ($role == 'admin' || $role == 'super_admin') {
            return 'Ministère';
        }
        $nomRole = ($role == 'gestionnaire') ? 'Gestionnaire' : 'Chercheur';
        return $nomRole . ' · ' . htmlspecialchars($profil['etablissement'] ?? 'Établissement non renseigné');
    }
}
