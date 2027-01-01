<?php
require_once 'views/GererView.php';

// Les pages « Gestionnaires » et « Administrateurs ». Le reste de la page est dans GererView.
class ComptesView extends GererView
{
    public $nomsFiltres = ['statut' => ['État', 'Tous']];
    // Le texte et la couleur de chaque état
    public $etats = ['valide' => ['Actif', '#059669'], 'invite' => ['Invité', '#D97706'], 'desactive' => ['Désactivé', '#94A3B8']];
    public $gestionnaires;   // true pour la page « Gestionnaires »

    // Les textes changent selon le rôle
    public function __construct($role)
    {
        $this->gestionnaires = ($role == 'gestionnaire');
        if ($this->gestionnaires) {
            $this->titre = 'Gestionnaires';
            $this->sousTitre = 'Chaque gestionnaire valide les comptes et suit les projets de son établissement.';
            $this->bouton = '+ Créer un gestionnaire';
            $this->titreModifier = 'Modifier ce gestionnaire';
            $this->colonnes = ['Gestionnaire', 'Établissement', 'État'];
        } else {
            $this->titre = 'Administrateurs';
            $this->sousTitre = 'Les comptes du ministère. Seul le super administrateur peut les créer.';
            $this->bouton = '+ Créer un administrateur';
            $this->titreModifier = 'Modifier cet administrateur';
            $this->colonnes = ['Administrateur', 'Créé le', 'État'];
        }
    }

    // Le bandeau jaune : les établissements sans gestionnaire
    public function afficherAvant($d)
    {
        if (empty($d['listes']['manque'])) {
            return;
        }
?>
<p class="carte m-bandeau"><strong>Sans gestionnaire :</strong> <?= htmlspecialchars(implode(', ', $d['listes']['manque'])) ?>. Les chercheurs ne peuvent pas y être validés.</p>
<?php
    }

    public function afficherChamps($s, $listes)
    {
        $this->afficherChamp('prenom', 'Prénom', $s);
        $this->afficherChamp('nom', 'Nom', $s);
        if ($this->gestionnaires) {
            $this->afficherChoixListe('id_etablissement', 'Établissement', $s, $listes['etablissement']);
        }
        $this->afficherChamp('email', 'Adresse e-mail', $s, 'email', $this->gestionnaires ? 'Une adresse de l\'établissement.' : '');
    }

    public function afficherCellules($c)
    {
?>
<td>
    <strong><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></strong>
    <span class="n-petit"><?= htmlspecialchars($c['email']) ?>, identifiant : <?= htmlspecialchars($c['login']) ?></span>
</td>
<td><?= $this->gestionnaires ? htmlspecialchars($c['etablissement'] ?? '—') : (Composants::date($c['date_validation']) ?? '—') ?></td>
<td>
    <?php Composants::pastilleEtat(...$this->etats[$c['etat']]); ?>
</td>
<?php
    }

    // « Invité » : il n'a pas encore choisi son mot de passe
    public function afficherPlus($page, $c)
    {
        if ($c['etat'] != 'desactive') {
            Composants::bouton($page, $c['id'], 'lien', $c['etat'] == 'invite' ? 'Renvoyer l\'invitation' : 'Nouveau mot de passe');
        }
    }

    public function texteSupprimer($c)
    {
        return $c['etat'] == 'desactive' ? 'Réactiver' : 'Désactiver';
    }

    public function texteQuestion($c)
    {
        return $c['etat'] == 'desactive' ? 'Il pourra de nouveau se connecter.' : 'Il ne pourra plus se connecter.';
    }
}
