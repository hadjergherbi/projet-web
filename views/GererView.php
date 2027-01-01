<?php
require_once 'views/Composants.php';
require_once 'views/NationalView.php';

// La vue mère des pages « une liste + un formulaire ».
// Chaque page donne ses textes, et écrit seulement afficherChamps() et afficherCellules().
class GererView extends NationalView
{
    public $titre;
    public $sousTitre;
    public $bouton;              // '+ Ajouter un appel'
    public $titreModifier;       // 'Modifier cet appel'
    public $colonnes;
    public $nomsFiltres;         // ['etat' => ['État', 'Tous']]

    public function afficher($d)
    {
        $titre = $this->titre;
        $styles = ['public/css/national.css', 'public/css/administration.css'];
        $scripts = ['public/js/filtres.js'];
        $lienAjouter = 'index.php?page=' . $d['page'] . '&modifier=0';
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage($titre, $this->sousTitre, $this->bouton, $lienAjouter); ?>
    <?php Composants::reussite($d['message']); ?>
    <?php Composants::lien($d['lien']); ?>
    <?php $this->afficherAvant($d); ?>
    <?php if ($d['id'] >= 0): ?>
        <?php $this->afficherFormulaire($d); ?>
    <?php endif; ?>
    <?php $this->afficherFiltresPage($d['page'], $d['filtres'], $d['listes']); ?>
    <?php $this->afficherLignes($d); ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // Une page peut ajouter quelque chose ici (un bandeau par exemple)
    public function afficherAvant($d)
    {
    }

    // ---------- Le formulaire : le même pour ajouter et pour modifier ----------

    public function afficherFormulaire($d)
    {
        $lien = 'index.php?page=' . $d['page'];
?>
<form method="post" action="<?= $lien ?>&modifier=<?= $d['id'] ?>" enctype="multipart/form-data" class="carte n-bloc m-form">
    <h2><?= $d['id'] > 0 ? $this->titreModifier : trim($this->bouton, '+ ') ?></h2>
    <input type="hidden" name="action" value="enregistrer">
    <div class="m-champs">
        <?php $this->afficherChamps($d['saisie'], $d['listes']); ?>
    </div>
    <?php if ($d['erreur'] != ''): ?>
        <p class="m-erreur" role="alert"><?= htmlspecialchars($d['erreur']) ?></p>
    <?php endif; ?>
    <div class="n-boutons">
        <button type="submit" class="bouton-vert">Enregistrer</button>
        <a href="<?= $lien ?>" class="bouton-clair">Annuler</a>
    </div>
</form>
<?php
    }

    // Un champ du formulaire, avec une petite aide facultative
    public function afficherChamp($nom, $etiquette, $saisie, $type = 'text', $aide = '')
    {
?>
<div class="n-champ">
    <label for="c-<?= $nom ?>"><?= $etiquette ?></label>
    <input type="<?= $type ?>" id="c-<?= $nom ?>" name="<?= $nom ?>" value="<?= htmlspecialchars($saisie[$nom] ?? '') ?>">
    <?php if ($aide != ''): ?><span class="n-petit"><?= $aide ?></span><?php endif; ?>
</div>
<?php
    }

    // Une liste déroulante du formulaire
    public function afficherChoixListe($nom, $etiquette, $saisie, $options, $aide = '')
    {
?>
<div class="n-champ">
    <label for="c-<?= $nom ?>"><?= $etiquette ?></label>
    <select id="c-<?= $nom ?>" name="<?= $nom ?>"><?php Composants::options($options, $saisie[$nom], 'Choisir'); ?></select>
    <?php if ($aide != ''): ?><span class="n-petit"><?= $aide ?></span><?php endif; ?>
</div>
<?php
    }

    // ---------- Les filtres et la liste ----------

    public function afficherFiltresPage($page, $filtres, $listes)
    {
?>
<form method="get" action="index.php" class="m-filtres" data-auto>
    <input type="hidden" name="page" value="<?= $page ?>">
    <?php foreach ($this->nomsFiltres as $nom => [$etiquette, $tous]): ?>
        <?php $this->afficherListe($nom, $etiquette, $tous, $listes[$nom], $filtres[$nom]); ?>
    <?php endforeach; ?>
    <button type="submit" class="bouton-clair">Filtrer</button>
</form>
<?php
    }

    public function afficherLignes($d)
    {
        if (count($d['lignes']) == 0) {
?>
<p class="n-vide">Aucun résultat.</p>
<?php
            return;
        }
?>
<div class="carte n-cadre">
    <table class="n-tableau m-tableau">
        <?php Composants::enTetes(array_merge($this->colonnes, ['<span class="m-cache">Actions</span>'])); ?>
        <tbody>
            <?php foreach ($d['lignes'] as $ligne): ?>
                <tr>
                    <?php $this->afficherCellules($ligne); ?>
                    <td><?php $this->afficherActions($d['page'], $ligne); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
    }

    // « Modifier » et « Supprimer »
    public function afficherActions($page, $ligne)
    {
?>
<div class="m-actions">
    <?php $this->afficherPlus($page, $ligne); ?>
    <a href="index.php?page=<?= $page ?>&modifier=<?= $ligne['id'] ?>" class="bouton-clair">Modifier</a>
    <?php Composants::confirmation($page, $ligne['id'], 'supprimer', $this->texteSupprimer($ligne), $this->texteQuestion($ligne)); ?>
</div>
<?php
    }

    // Une page peut ajouter un bouton avant « Modifier »
    public function afficherPlus($page, $ligne)
    {
    }

    public function texteSupprimer($ligne)
    {
        return 'Supprimer';
    }

    public function texteQuestion($ligne)
    {
        return 'Ses projets sont gardés.';
    }
}
