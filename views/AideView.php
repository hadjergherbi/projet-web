<?php
require_once 'views/Composants.php';
require_once 'views/NationalView.php';

// La page « Demandes d'aide » du ministère.
// « extends NationalView » : on récupère afficherListe() pour les filtres.
class AideView extends NationalView
{
    public $nomsStatuts = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'traite' => 'Répondu'];
    public $couleursStatuts = ['en_attente' => '#D97706', 'en_cours' => '#2563EB', 'traite' => '#059669'];

    public function afficher($d)
    {
        $titre = 'Demandes d\'aide';
        $styles = ['public/css/national.css', 'public/css/aide.css'];
        $scripts = ['public/js/aide.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage($titre, 'Les chercheurs demandent un accompagnement. Les demandes en attente sont en premier.'); ?>

    <?php Composants::reussite($d['message']); ?>

    <div class="a-colonnes">
        <div class="a-principale">
            <?php $this->afficherFiltresAide($d['filtres'], $d['listes']); ?>
            <p class="a-resume"><?= count($d['demandes']) ?> demande(s) affichée(s), <?= $d['enAttente'] ?> en attente de réponse</p>

            <?php if (count($d['demandes']) == 0): ?>
                <p class="n-vide">Aucune demande pour ces choix.</p>
            <?php endif; ?>
            <?php foreach ($d['demandes'] as $demande): ?>
                <?php $this->afficherDemande($demande, $d['erreur']); ?>
            <?php endforeach; ?>
        </div>
        <?php $this->afficherTypes($d['parType']); ?>
    </div>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherFiltresAide($filtres, $listes)
    {
?>
<form method="get" action="index.php" class="carte a-filtres" id="a-filtres">
    <input type="hidden" name="page" value="aide">
    <?php $this->afficherListe('statut', 'Statut', 'Tous', $listes['statut'], $filtres['statut']); ?>
    <?php $this->afficherListe('type', 'Type d\'aide', 'Tous', $listes['type'], $filtres['type']); ?>
    <?php $this->afficherListe('etablissement', 'Établissement', 'Tous', $listes['etablissement'], $filtres['etablissement']); ?>
    <!-- Sans JavaScript, ce bouton envoie les filtres. aide.js le cache. -->
    <button type="submit" class="bouton-fonce" id="a-filtrer">Filtrer</button>
</form>
<?php
    }

    // ---------- Une demande ----------

    public function afficherDemande($demande, $erreur)
    {
?>
<section class="carte n-bloc" id="demande-<?= $demande['id_besoin'] ?>">
    <div class="a-haut">
        <div>
            <h2><?= Listes::BESOINS[$demande['type_besoin']] ?></h2>
            <span class="n-petit"><?= htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']) ?>, <?= htmlspecialchars($demande['etablissement']) ?></span>
        </div>
        <?php Composants::pastilleEtat($this->nomsStatuts[$demande['statut']], $this->couleursStatuts[$demande['statut']]); ?>
    </div>

    <?php if ($demande['description'] != ''): ?>
        <p><?= nl2br(htmlspecialchars($demande['description'])) ?></p>
    <?php endif; ?>

    <p class="n-petit">
        Projet : <a href="index.php?page=national-projet&id=<?= $demande['id_projet'] ?>" class="n-titre"><?= htmlspecialchars($demande['titre']) ?></a>,
        demandé le <?= Composants::date($demande['date_demande']) ?>
    </p>

    <?php if ($demande['statut'] == 'traite'): ?>
        <p class="a-reponse">
            <strong>Réponse du <?= Composants::date($demande['date_traitement'] ?? $demande['date_demande']) ?> :</strong>
            <?= nl2br(htmlspecialchars($demande['reponse'] ?? '')) ?>
        </p>
    <?php else: ?>
        <?php $this->afficherFormulaire($demande, $erreur); ?>
    <?php endif; ?>
</section>
<?php
    }

    // <details> cache le formulaire. Il reste ouvert s'il y a une erreur pour CETTE demande.
    public function afficherFormulaire($demande, $erreur)
    {
        $id = $demande['id_besoin'];
        $aUneErreur = ($erreur['id'] == $id);
?>
<details class="a-details" <?php if ($aUneErreur): ?>open<?php endif; ?>>
    <summary class="bouton-fonce">Répondre</summary>
    <form method="post" action="index.php?page=aide" class="a-form">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="n-champ">
            <label for="reponse-<?= $id ?>">Réponse au chercheur</label>
            <textarea id="reponse-<?= $id ?>" name="reponse" rows="3" maxlength="2000"
                      placeholder="Ex. : une formation est prévue le 12 janvier, inscrivez-vous."></textarea>
        </div>
        <?php if ($aUneErreur): ?>
            <p class="a-erreur" role="alert"><?= $erreur['texte'] ?></p>
        <?php endif; ?>
        <div class="n-boutons a-boutons">
            <button type="submit" name="action" value="repondre" class="bouton-vert">Envoyer la réponse</button>
            <?php if ($demande['statut'] == 'en_attente'): ?>
                <button type="submit" name="action" value="en_cours" class="bouton-clair">Marquer « En cours »</button>
            <?php endif; ?>
        </div>
    </form>
</details>
<?php
    }

    // ---------- Les aides les plus demandées ----------

    public function afficherTypes($parType)
    {
?>
<section class="carte n-bloc">
    <div>
        <h2>Aides les plus demandées</h2>
        <span class="n-petit">Pour préparer les formations.</span>
    </div>
    <?php if (count($parType) == 0): ?>
        <p class="n-petit">Aucune demande pour le moment.</p>
    <?php endif; ?>
    <?php foreach ($parType as $ligne): ?>
        <div>
            <div class="a-type"><span><?= Listes::BESOINS[$ligne['type_besoin']] ?></span><strong><?= $ligne['nombre'] ?></strong></div>
            <!-- Les lignes sont triées : la première a le plus grand nombre -->
            <span class="a-barre"><span style="width: <?= round($ligne['nombre'] * 100 / $parType[0]['nombre']) ?>%"></span></span>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }
}
