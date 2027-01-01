<?php
require_once 'views/GererView.php';

// La page « Établissements ». Le reste de la page est dans GererView.
class EtablissementsView extends GererView
{
    public $titre = 'Établissements';
    public $sousTitre = 'Les universités et écoles qui utilisent la plateforme.';
    public $bouton = '+ Ajouter un établissement';
    public $titreModifier = 'Modifier cet établissement';
    public $colonnes = ['Établissement', 'Région', 'Gestionnaire', 'Projets'];
    public $nomsFiltres = ['region' => ['Région', 'Toutes']];

    public function afficherChamps($s, $listes)
    {
        $this->afficherChamp('nom', 'Nom', $s);
        $this->afficherChamp('ville', 'Ville', $s);
        $this->afficherChoixListe('id_wilaya', 'Wilaya', $s, $listes['wilaya'], 'La région est trouvée automatiquement.');
        $this->afficherChamp('domaine_email', 'Domaine des adresses e-mail', $s, 'text',
                             'Par exemple : usthb.dz. Seules ces adresses peuvent s\'inscrire.');
?>
<div class="n-champ">
    <label for="c-logo">Logo (facultatif)</label>
    <input type="file" id="c-logo" name="logo" accept="image/png,image/jpeg">
    <span class="n-petit">PNG ou JPG, 500 Ko au maximum.</span>
</div>
<?php
    }

    public function afficherCellules($e)
    {
?>
<td>
    <div class="m-etab">
        <?php if ($e['a_logo']): ?><img src="index.php?page=logo&id=<?= $e['id'] ?>" alt="" class="m-logo"><?php endif; ?>
        <div>
            <strong><?= htmlspecialchars($e['nom']) ?></strong>
            <span class="n-petit"><?= htmlspecialchars($e['ville']) ?><?php if ($e['domaine_email'] != ''): ?>, @<?= htmlspecialchars($e['domaine_email']) ?><?php endif; ?></span>
        </div>
    </div>
</td>
<td><?= htmlspecialchars($e['region']) ?><span class="n-petit"><?= htmlspecialchars($e['wilaya']) ?></span></td>
<td>
    <?php if ($e['gestionnaires'] != ''): ?>
        <?= htmlspecialchars($e['gestionnaires']) ?>
    <?php else: ?>
        <a href="index.php?page=gestionnaires&modifier=0&etablissement=<?= $e['id'] ?>" class="n-titre">Créer un gestionnaire</a>
    <?php endif; ?>
</td>
<td><?= $e['nb_projets'] ?> <span class="m-mot">projet(s)</span></td>
<?php
    }
}
