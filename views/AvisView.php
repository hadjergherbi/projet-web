<?php
require_once 'views/Composants.php';
// Les commentaires des évaluateurs : la liste et le formulaire.
// Ces morceaux servent à la fiche du chercheur, à celle du gestionnaire et à celle du ministère.
class AvisView
{
    public $categories = [
        'eligibilite' => 'Éligibilité', 'partenaires' => 'Partenaires', 'delais' => 'Délais',
        'budget' => 'Budget', 'qualite_scientifique' => 'Qualité scientifique',
        'criteres_evaluation' => 'Critères d\'évaluation', 'autre' => 'Autre'
    ];

    // $peutEcrire : true pour montrer le formulaire et les boutons « Retirer »
    public function afficher($avis, $idProjet, $peutEcrire, $saisie)
    {
?>
<div class="v-avis" id="avis">
    <h2>Commentaires des évaluateurs</h2>
    <?php if (count($avis) == 0 && $peutEcrire): ?>
        <p class="v-petit">Le programme a envoyé des remarques avec sa décision ? Recopiez-les ici : elles aideront pour les prochains projets.</p>
    <?php elseif (count($avis) == 0): ?>
        <p class="v-petit">Aucun commentaire pour ce projet.</p>
    <?php endif; ?>

    <?php foreach ($avis as $unAvis): ?>
        <?php $this->afficherUn($unAvis, $idProjet, $peutEcrire); ?>
    <?php endforeach; ?>

    <?php if ($peutEcrire): ?>
        <?php $this->afficherFormulaire($idProjet, $saisie); ?>
    <?php endif; ?>
</div>
<?php
    }

    // Un commentaire : sujet, date, texte et recommandation
    public function afficherUn($avis, $idProjet, $peutEcrire)
    {
?>
    <div class="v-un">
        <div class="v-haut">
            <strong><?= $this->categories[$avis['categorie']] ?></strong>
            <span class="v-petit"><?= Composants::date($avis['date_commentaire']) ?></span>
        </div>
        <p><?= nl2br(htmlspecialchars($avis['texte'])) ?></p>
        <?php if ($avis['recommandation'] != ''): ?>
            <p class="v-recommandation"><strong>Recommandation :</strong> <?= nl2br(htmlspecialchars($avis['recommandation'])) ?></p>
        <?php endif; ?>
        <?php if ($peutEcrire): ?>
            <form method="post" action="index.php?page=avis">
                <input type="hidden" name="action" value="retirer">
                <input type="hidden" name="id_projet" value="<?= $idProjet ?>">
                <input type="hidden" name="id_commentaire" value="<?= $avis['id_commentaire'] ?>">
                <button type="submit" class="v-retirer">Retirer</button>
            </form>
        <?php endif; ?>
    </div>
<?php
    }

    // <details> cache le formulaire. S'il y a une erreur, il reste ouvert.
    public function afficherFormulaire($idProjet, $saisie)
    {
        $s = $saisie['saisi'];
?>
    <details class="v-ajout" <?php if ($saisie['erreur'] != ''): ?>open<?php endif; ?>>
        <summary class="bouton-clair">Ajouter un commentaire</summary>
        <form method="post" action="index.php?page=avis" class="v-form">
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="id_projet" value="<?= $idProjet ?>">

            <?php if ($saisie['erreur'] != ''): ?>
                <p class="v-erreur" role="alert"><?= htmlspecialchars($saisie['erreur']) ?></p>
            <?php endif; ?>

            <label for="v-categorie">Sujet</label>
            <select id="v-categorie" name="categorie" required>
                <?php Composants::options($this->categories, $s['categorie'], 'Choisir un sujet'); ?>
            </select>

            <label for="v-texte">Commentaire de l'évaluateur</label>
            <textarea id="v-texte" name="texte" rows="4" maxlength="3000" required><?= htmlspecialchars($s['texte']) ?></textarea>

            <label for="v-recommandation">Sa recommandation (facultatif)</label>
            <textarea id="v-recommandation" name="recommandation" rows="3" maxlength="3000"><?= htmlspecialchars($s['recommandation']) ?></textarea>

            <label for="v-date">Date du commentaire</label>
            <input type="date" id="v-date" name="date" value="<?= htmlspecialchars($s['date']) ?>" max="<?= date('Y-m-d') ?>" required>

            <button type="submit" class="bouton-vert">Enregistrer le commentaire</button>
        </form>
    </details>
<?php
    }
}
