<?php
require_once 'views/Composants.php';
require_once 'views/NationalView.php';
require_once 'views/AvisView.php';

// La fiche d'un projet vue par le ministère ou par le gestionnaire : on lit, on ne modifie rien.
// « extends NationalView » : la fiche récupère les méthodes du tableau (ici, afficherStatut).
class FicheNationaleView extends NationalView
{
    // La fiche sert au ministère et au gestionnaire : le contrôleur peut changer ces valeurs
    public $pageFiche = 'national-projet';
    public $texteRetour = 'Retour aux projets nationaux';
    public $message = '';
    // Le ministère lit les commentaires ; le gestionnaire peut en ajouter
    public $peutEcrireAvis = false;
    public $saisieAvis = null;

    public $statutsBesoin = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'traite' => 'Répondu'];

    public function afficherFiche($projet, $details, $retour)
    {
        $titre = $projet['titre'];
        $styles = ['public/css/national.css', 'public/css/avis.css'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <a href="<?= htmlspecialchars($retour) ?>" class="n-retour"><?= $this->texteRetour ?></a>
    <?php $this->afficherEntete($projet); ?>
    <?php Composants::reussite($this->message); ?>

    <div class="n-colonnes">
        <div class="n-colonne">
            <?php $this->afficherCause($details['cause']); ?>
            <?php $this->afficherDossier($projet); ?>
            <?php $this->afficherAvis($projet, $details['avis']); ?>
            <?php $this->afficherPartenaires($details['partenaires']); ?>
            <?php $this->afficherDocuments($details['documents'], $projet['id_projet']); ?>
        </div>
        <div class="n-colonne">
            <?php $this->afficherHistorique($details['historique']); ?>
            <?php $this->afficherDemandes($details['demandes']); ?>
        </div>
    </div>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherEntete($projet)
    {
?>
<div class="page-haut">
    <div>
        <h1><?= htmlspecialchars($projet['titre']) ?></h1>
        <p class="page-sous-titre">
            <?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?>, <?= htmlspecialchars($projet['etablissement']) ?>
        </p>
    </div>
    <?php $this->afficherStatut($projet); ?>
</div>
<?php
    }

    // Pourquoi le projet a été refusé ou n'a pas été soumis
    public function afficherCause($cause)
    {
        if (!$cause) {
            return;
        }
        $titres = [
            'refus' => 'Cause du refus',
            'non_soumission' => 'Pourquoi le projet n\'a pas été soumis',
            'abandon' => 'Pourquoi le projet a été abandonné'
        ];
?>
<section class="carte n-bloc n-cause">
    <h2><?= $titres[$cause['nature']] ?></h2>
    <p><strong><?= Listes::CAUSES[$cause['type_cause']] ?></strong></p>
    <?php if ($cause['commentaire'] != ''): ?>
        <p><?= nl2br(htmlspecialchars($cause['commentaire'])) ?></p>
    <?php endif; ?>
</section>
<?php
    }

    public function afficherDossier($projet)
    {
        // Une information vide devient « Non renseigné »
        $budget = ($projet['budget'] !== null) ? number_format($projet['budget'], 0, ',', ' ') . ' DA' : null;
        $lignes = [
            'Programme' => $projet['programme'] . ' ' . $projet['annee'] . ' (' . $projet['organisme'] . ')',
            'Clôture de l\'appel' => Composants::date($projet['date_cloture']),
            'Région' => $projet['region'],
            'E-mail du porteur' => $projet['email'],
            'Type' => Listes::TYPES[$projet['type']] ?? null,
            'Portée' => Listes::PORTEES[$projet['portee']] ?? null,
            'Budget' => $budget,
            'Début du projet' => Composants::date($projet['date_debut']),
            'Fin du projet' => Composants::date($projet['date_fin']),
            'Soumis le' => Composants::date($projet['date_soumission'])
        ];
?>
<section class="carte n-bloc">
    <h2>Informations</h2>
    <dl class="n-infos">
        <?php foreach ($lignes as $nom => $valeur): ?>
            <div>
                <dt><?= $nom ?></dt>
                <dd><?= htmlspecialchars($valeur ?? 'Non renseigné') ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</section>
<?php
    }

    public function afficherAvis($projet, $avis)
    {
        $vue = new AvisView();
?>
<section class="carte n-bloc">
    <?php $vue->afficher($avis, $projet['id_projet'], $this->peutEcrireAvis, $this->saisieAvis); ?>
</section>
<?php
    }

    public function afficherPartenaires($partenaires)
    {
?>
<section class="carte n-bloc">
    <h2>Partenaires</h2>
    <?php if (count($partenaires) == 0): ?>
        <p class="n-petit">Aucun partenaire déclaré.</p>
    <?php endif; ?>
    <ul class="n-liste">
        <?php foreach ($partenaires as $partenaire): ?>
            <li>
                <a href="index.php?page=partenaire&id=<?= $partenaire['id_partenaire'] ?>"><?= htmlspecialchars($partenaire['nom']) ?></a>
                <span class="n-petit"><?= htmlspecialchars($partenaire['ville'] . ', ' . $partenaire['pays']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
    }

    public function afficherDocuments($documents, $idProjet)
    {
?>
<section class="carte n-bloc">
    <h2>Documents</h2>
    <?php if (count($documents) == 0): ?>
        <p class="n-petit">Aucun document déposé.</p>
    <?php endif; ?>
    <ul class="n-liste">
        <?php foreach ($documents as $document): ?>
            <li>
                <a href="index.php?page=<?= $this->pageFiche ?>&id=<?= $idProjet ?>&telecharger=<?= $document['id_document'] ?>"><?= htmlspecialchars($document['nom_fichier']) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
    }

    public function afficherHistorique($historique)
    {
?>
<section class="carte n-bloc">
    <h2>Historique</h2>
    <?php if (count($historique) == 0): ?>
        <p class="n-petit">Aucun changement d'étape enregistré.</p>
    <?php endif; ?>
    <ol class="n-liste">
        <?php foreach ($historique as $ligne): ?>
            <li>
                <?= Composants::nomEtape($ligne['etape']) ?>
                <span class="n-petit">
                    <?= date('d/m/Y à H:i', strtotime($ligne['date_changement'])) ?>,
                    <?= htmlspecialchars($ligne['prenom'] . ' ' . $ligne['nom']) ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php
    }

    public function afficherDemandes($demandes)
    {
        if (count($demandes) == 0) {
            return;
        }
?>
<section class="carte n-bloc">
    <h2>Demandes d'aide</h2>
    <ul class="n-liste">
        <?php foreach ($demandes as $demande): ?>
            <li>
                <?= Listes::BESOINS[$demande['type_besoin']] ?>
                <span class="n-petit"><?= $this->statutsBesoin[$demande['statut']] ?>, le <?= Composants::date($demande['date_demande']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
    }
}
