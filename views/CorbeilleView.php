<?php
require_once 'views/GererView.php';

// La corbeille du super administrateur : restaurer, ou supprimer vraiment
class CorbeilleView extends GererView
{
    public $nomsFiltres = ['type' => ['Type', 'Tous']];
    public $colonnes = ['Élément', 'Supprimé le', 'Encore utilisé par'];
    public $types = [];

    public function afficher($d)
    {
        $titre = 'Corbeille';
        $styles = ['public/css/national.css', 'public/css/administration.css'];
        $scripts = ['public/js/filtres.js'];
        $this->types = $d['types'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage($titre, 'Ce que les administrateurs ont supprimé. Vous pouvez le restaurer ou l\'effacer vraiment de la base.'); ?>
    <?php Composants::reussite($d['message']); ?>
    <?php if ($d['erreur'] != ''): ?>
        <p class="m-erreur" role="alert"><?= htmlspecialchars($d['erreur']) ?></p>
    <?php endif; ?>
    <?php $this->afficherFiltresPage('corbeille', $d['filtres'], ['type' => $d['types']]); ?>
    <?php $this->afficherLignes(['page' => 'corbeille', 'lignes' => $d['lignes']]); ?>
    <p class="n-note">Un élément encore utilisé ne peut pas être effacé : ses projets ou ses comptes perdraient leur lien. Vous pouvez seulement le restaurer.</p>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherCellules($e)
    {
?>
<td><strong><?= htmlspecialchars($e['nom']) ?></strong><span class="n-petit"><?= $this->types[$e['type']] ?></span></td>
<td><?= Composants::date($e['date_action']) ?? '—' ?><span class="n-petit"><?= htmlspecialchars($e['auteur'] ?? '') ?></span></td>
<td><?= count($e['liens']) == 0 ? 'Rien' : implode(', ', $e['liens']) ?></td>
<?php
    }

    public function afficherActions($page, $e)
    {
?>
<div class="m-actions">
    <form method="post" action="index.php?page=corbeille">
        <input type="hidden" name="action" value="restaurer">
        <input type="hidden" name="type" value="<?= $e['type'] ?>">
        <input type="hidden" name="id" value="<?= $e['id'] ?>">
        <button type="submit" class="bouton-clair">Restaurer</button>
    </form>
    <?php if (count($e['liens']) == 0): ?>
        <?php Composants::confirmation('corbeille', $e['id'], 'effacer', 'Supprimer vraiment', 'Impossible d\'annuler après.', $e['type']); ?>
    <?php endif; ?>
</div>
<?php
    }
}
