<?php
require_once 'views/GererView.php';

// Le journal. Les filtres viennent de GererView, et la pagination de NationalView.
class JournalView extends GererView
{
    public $nomsFiltres = ['action' => ['Action', 'Toutes'], 'role' => ['Fait par', 'Tous']];

    public function afficher($d)
    {
        $titre = 'Journal';
        $styles = ['public/css/national.css', 'public/css/administration.css'];
        $scripts = ['public/js/filtres.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage($titre, 'Qui a fait quoi, de l\'action la plus récente à la plus ancienne.'); ?>
    <?php $this->afficherFiltresPage('journal', $d['filtres'], $d['listes']); ?>
    <?php if (count($d['lignes']) == 0): ?>
        <p class="n-vide">Aucune action pour ce filtre.</p>
    <?php else: ?>
        <?php $this->afficherTableau($d['lignes']); ?>
        <?php $this->afficherPagination($d['filtres'], $d['page'], $d['nbPages'], 'journal'); ?>
    <?php endif; ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherTableau($lignes)
    {
?>
<div class="carte n-cadre">
    <table class="n-tableau">
        <?php Composants::enTetes(['Date', 'Qui', 'Action', 'Détail']); ?>
        <tbody>
            <?php foreach ($lignes as $ligne): ?>
                <?php $this->afficherLigne($ligne); ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
    }

    public function afficherLigne($a)
    {
        $roles = ['super_admin' => 'Super administrateur', 'admin' => 'Administrateur',
                  'gestionnaire' => 'Gestionnaire', 'porteur' => 'Chercheur'];
        $action = Listes::ACTIONS[$a['action']] ?? $a['action'];
        $element = $a['element'] ?? $a['details'] ?? '—';
?>
<tr>
    <td><?= Composants::date($a['date_action']) ?><span class="n-petit"><?= substr($a['date_action'], 11, 5) ?></span></td>
    <td><strong><?= htmlspecialchars($a['auteur'] ?? 'Compte supprimé') ?></strong><span class="n-petit"><?= $roles[$a['role']] ?? '' ?></span></td>
    <td><?= htmlspecialchars($action) ?></td>
    <td>
        <?= htmlspecialchars($element) ?>
        <!-- Les précisions, sauf si elles répètent ce qui est déjà écrit -->
        <?php if ($a['details'] != '' && !in_array($a['details'], [$element, $action])): ?>
            <span class="n-petit"><?= htmlspecialchars($a['details']) ?></span>
        <?php endif; ?>
    </td>
</tr>
<?php
    }
}
