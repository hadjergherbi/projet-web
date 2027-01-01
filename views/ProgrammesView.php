<?php
require_once 'views/GererView.php';

// La page « Programmes et appels ». Le reste de la page est dans GererView.
class ProgrammesView extends GererView
{
    public $titre = 'Programmes et appels';
    public $sousTitre = 'Un appel ouvert apparaît tout de suite sur la page d\'accueil et chez les chercheurs.';
    public $bouton = '+ Ajouter un appel';
    public $titreModifier = 'Modifier cet appel';
    public $colonnes = ['Appel', 'Dates', 'État', 'Projets'];
    public $nomsFiltres = ['etat' => ['État', 'Tous'], 'annee' => ['Année', 'Toutes']];
    public $couleurs = ['Ouvert' => '#059669', 'À venir' => '#2563EB', 'Clos' => '#94A3B8'];

    public function afficherChamps($s, $listes)
    {
        $this->afficherChamp('nom', 'Programme', $s, 'text', 'Par exemple : PRIMA');
        $this->afficherChamp('organisme', 'Organisme', $s);
        $this->afficherChamp('annee', 'Année', $s, 'number');
        $this->afficherChamp('date_ouverture', 'Ouverture', $s, 'date');
        $this->afficherChamp('date_cloture', 'Clôture', $s, 'date');
        $this->afficherChamp('date_resultats', 'Date des résultats (facultatif)', $s, 'date');
?>
<div class="n-champ n-champ-large">
    <label for="c-description">Description</label>
    <textarea id="c-description" name="description" rows="3"><?= htmlspecialchars($s['description'] ?? '') ?></textarea>
</div>
<?php
    }

    public function afficherCellules($p)
    {
?>
<td><strong><?= htmlspecialchars($p['nom']) ?></strong><span class="n-petit"><?= htmlspecialchars($p['organisme']) ?></span></td>
<td>
    Du <?= Composants::date($p['date_ouverture']) ?> au <?= Composants::date($p['date_cloture']) ?>
    <span class="n-petit"><?= $p['date_resultats'] ? 'Résultats le ' . Composants::date($p['date_resultats']) : 'Date des résultats non connue' ?></span>
</td>
<td><?php Composants::pastilleEtat($p['etat'], $this->couleurs[$p['etat']]); ?></td>
<td><?= $p['nb_projets'] ?> <span class="m-mot">projet(s)</span></td>
<?php
    }
}
