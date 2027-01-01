<?php
require_once 'views/Composants.php';

// Le formulaire « Ajouter un projet » : trois blocs numérotés
class GestionAjoutView
{
    public function afficher($d, $erreurs, $chercheurs, $appels, $partenaires, $etablissement)
    {
        $titre = 'Ajouter un projet';
        $styles = ['public/css/national.css', 'public/css/gestion.css', 'public/css/gestion-projets.css'];
        $scripts = ['public/js/gestion-ajout.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur gestion">
    <?php Composants::enTetePage($titre, 'Pour un chercheur qui ne saisit pas lui-même son projet sur la plateforme.'); ?>

    <?php if (count($erreurs) > 0): ?>
        <p class="gp-erreur" role="alert">Le projet n'est pas enregistré. Corrigez les champs signalés en rouge.</p>
    <?php endif; ?>

    <form method="post" action="index.php?page=gestion-ajout" class="gp-ajout" novalidate>
        <?php $this->afficherBlocPorteur($d, $erreurs, $chercheurs, $etablissement['domaine_email']); ?>
        <?php $this->afficherBlocProjet($d, $erreurs, $appels, $partenaires); ?>
        <?php $this->afficherBlocEtape($d, $erreurs); ?>
        <div class="gp-fin">
            <a href="index.php?page=gestion-projets" class="bouton-clair">Annuler</a>
            <button type="submit" class="bouton-vert">Enregistrer le projet</button>
        </div>
    </form>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // ==================== Bloc 1 : le porteur ====================

    public function afficherBlocPorteur($d, $erreurs, $chercheurs, $domaine)
    {
?>
<section class="carte n-bloc">
    <?php $this->afficherTitreBloc(1, 'Le porteur du projet', 'Le projet lui appartiendra : c\'est lui qui le fera avancer ensuite.'); ?>

    <div class="gp-choix gp-choix-2">
        <?php $this->afficherChoix('porteur', 'compte', 'Il a déjà un compte', 'Choisissez-le dans la liste', $d['porteur']); ?>
        <?php $this->afficherChoix('porteur', 'sans', 'Il n\'a pas de compte', 'Vous lui en créez un', $d['porteur']); ?>
    </div>

    <!-- data-porteur : gestion-ajout.js montre la zone qui correspond au choix -->
    <div class="n-champ gp-court" data-porteur="compte">
        <label for="id_porteur">Chercheur de l'établissement</label>
        <select id="id_porteur" name="id_porteur">
            <?php Composants::options($chercheurs, $d['id_porteur'], 'Choisir un chercheur'); ?>
        </select>
        <?php $this->afficherErreur($erreurs, 'id_porteur'); ?>
    </div>

    <div class="gp-grille" data-porteur="sans">
        <?php $this->afficherChamp('prenom', 'Prénom', 'text', $d, $erreurs); ?>
        <?php $this->afficherChamp('nom', 'Nom', 'text', $d, $erreurs); ?>
        <?php $this->afficherChamp('email', 'Adresse e-mail de l\'établissement', 'email', $d, $erreurs, $domaine != '' ? 'Elle se termine par @' . $domaine : ''); ?>
        <p class="gp-info">Le compte sera déjà validé. Vous recevrez un lien à lui transmettre : il choisira lui-même son mot de passe.</p>
    </div>
</section>
<?php
    }

    // ==================== Bloc 2 : le projet ====================

    public function afficherBlocProjet($d, $erreurs, $appels, $partenaires)
    {
?>
<section class="carte n-bloc">
    <?php $this->afficherTitreBloc(2, 'Le projet', 'Le chercheur pourra compléter le reste du dossier avant la soumission.'); ?>

    <div class="n-champ gp-court">
        <label for="programme">Programme</label>
        <select id="programme" name="programme">
            <option value="">Choisir un programme</option>
            <?php $this->afficherGroupeAppels('Appels ouverts', 1, $appels, $d['programme']); ?>
            <?php $this->afficherGroupeAppels('Appels clos (projet déjà soumis)', 0, $appels, $d['programme']); ?>
        </select>
        <?php $this->afficherErreur($erreurs, 'programme'); ?>
    </div>

    <?php $this->afficherChamp('titre', 'Titre du projet', 'text', $d, $erreurs); ?>
    <?php $this->afficherPartenaires($partenaires, $d['partenaires'], $erreurs); ?>
</section>
<?php
    }

    // Un groupe de la liste des programmes ($ouvert : 1 = ouverts, 0 = clos)
    public function afficherGroupeAppels($nom, $ouvert, $appels, $choisi)
    {
?>
            <optgroup label="<?= $nom ?>">
                <?php foreach ($appels as $appel): ?>
                    <?php if ($appel['ouvert'] == $ouvert): ?>
                        <option value="<?= $appel['id_programme'] ?>" <?php if ($appel['id_programme'] == $choisi): ?>selected<?php endif; ?>>
                            <?= htmlspecialchars($appel['nom']) ?> <?= $appel['annee'] ?>, clôture le <?= Composants::date($appel['date_cloture']) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </optgroup>
<?php
    }

    // Les partenaires, rangés par pays, dans un bloc fermé au départ
    public function afficherPartenaires($partenaires, $coches, $erreurs)
    {
?>
    <details class="gp-partenaires" <?php if (count($coches) > 0): ?>open<?php endif; ?>>
        <summary>Ajouter des partenaires (facultatif)</summary>
        <div class="gp-pays">
            <?php foreach ($partenaires as $pays => $dUnPays): ?>
                <fieldset>
                    <legend><?= htmlspecialchars($pays) ?></legend>
                    <?php foreach ($dUnPays as $partenaire): ?>
                        <label>
                            <input type="checkbox" name="partenaires[]" value="<?= $partenaire['id_partenaire'] ?>"
                                   <?php if (in_array($partenaire['id_partenaire'], $coches)): ?>checked<?php endif; ?>>
                            <?= htmlspecialchars($partenaire['nom']) ?>, <?= htmlspecialchars($partenaire['ville']) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
        </div>
    </details>
    <?php $this->afficherErreur($erreurs, 'partenaires'); ?>
<?php
    }

    // ==================== Bloc 3 : l'étape ====================

    public function afficherBlocEtape($d, $erreurs)
    {
?>
<section class="carte n-bloc">
    <?php $this->afficherTitreBloc(3, 'Où en est le projet aujourd\'hui ?', 'Choisissez son étape actuelle.'); ?>

    <div class="gp-choix gp-choix-4">
        <?php $this->afficherChoix('etape', 'intention', 'Intention', 'Il y pense', $d['etape']); ?>
        <?php $this->afficherChoix('etape', 'draft', 'Draft', 'Il rédige', $d['etape']); ?>
        <?php $this->afficherChoix('etape', 'preparation', 'Préparation', 'Presque prêt', $d['etape']); ?>
        <?php $this->afficherChoix('etape', 'soumission', 'Déjà soumis', 'Déposé sur le portail', $d['etape']); ?>
    </div>
    <?php $this->afficherErreur($erreurs, 'etape'); ?>

    <div class="gp-court" id="zone-date">
        <?php $this->afficherChamp('date_soumission', 'Date de dépôt sur le portail', 'date', $d, $erreurs, 'Un projet soumis ne peut plus être modifié : vérifiez la date.'); ?>
    </div>
</section>
<?php
    }

    // ==================== Petits morceaux réutilisés ====================

    public function afficherTitreBloc($numero, $titreBloc, $texte)
    {
?>
    <div class="gp-titre">
        <span class="gp-numero" aria-hidden="true"><?= $numero ?></span>
        <div>
            <h2><?= $titreBloc ?></h2>
            <p class="n-petit"><?= $texte ?></p>
        </div>
    </div>
<?php
    }

    // Une grande case à choisir (c'est un bouton radio)
    public function afficherChoix($nom, $valeur, $texte, $aide, $choisi)
    {
?>
        <label class="gp-carte">
            <input type="radio" name="<?= $nom ?>" value="<?= $valeur ?>" <?php if ($valeur == $choisi): ?>checked<?php endif; ?>>
            <span>
                <strong><?= $texte ?></strong>
                <span class="n-petit"><?= $aide ?></span>
            </span>
        </label>
<?php
    }

    public function afficherChamp($nom, $etiquette, $type, $d, $erreurs, $aide = '')
    {
?>
    <div class="n-champ">
        <label for="<?= $nom ?>"><?= $etiquette ?></label>
        <input type="<?= $type ?>" id="<?= $nom ?>" name="<?= $nom ?>" value="<?= htmlspecialchars($d[$nom]) ?>">
        <?php if ($aide != ''): ?>
            <span class="n-petit"><?= htmlspecialchars($aide) ?></span>
        <?php endif; ?>
        <?php $this->afficherErreur($erreurs, $nom); ?>
    </div>
<?php
    }

    // Le message rouge sous un champ
    public function afficherErreur($erreurs, $nom)
    {
        if (isset($erreurs[$nom])):
?>
        <span class="gp-erreur-champ"><?= htmlspecialchars($erreurs[$nom]) ?></span>
<?php
        endif;
    }
}
