<?php
require_once 'views/Composants.php';
require_once 'views/NationalView.php';

// Les projets de l'établissement.
// « extends NationalView » : on récupère afficherListe() et afficherStatut(),
// et on réécrit ici les méthodes qui changent (filtres, tableau, ligne).
class GestionProjetsView extends NationalView
{
    public function afficher($d)
    {
        $titre = 'Projets de l\'établissement';
        $styles = ['public/css/national.css', 'public/css/gestion.css', 'public/css/gestion-projets.css'];
        $scripts = ['public/js/gestion-projets.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur gestion">
    <?php Composants::enTetePage($titre, 'Suivez les projets de vos chercheurs et saisissez leur résultat.', '+ Ajouter un projet', 'index.php?page=gestion-ajout'); ?>

    <?php Composants::reussite($d['message']); ?>
    <?php Composants::lien($d['lien']); ?>
    <?php if ($d['erreur'] != ''): ?>
        <p class="gp-erreur" role="alert"><?= htmlspecialchars($d['erreur']) ?></p>
    <?php endif; ?>

    <?php $this->afficherFiltres($d['filtres'], $d['listes'], $d['nbSurveiller']); ?>
    <?php $this->afficherBilan($d['projets'], $d['filtres']); ?>

    <?php
    if (count($d['projets']) == 0) {
        $this->afficherVide();
    } else {
        $this->afficherTableau($d['projets']);
    }
    ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // ---------- Les filtres ----------

    public function afficherFiltres($filtres, $listes, $nbSurveiller = 0)
    {
?>
<form method="get" action="index.php" class="carte gp-filtres" id="gp-filtres">
    <input type="hidden" name="page" value="gestion-projets">
    <div class="n-champ">
        <label for="recherche">Rechercher</label>
        <input type="search" id="recherche" name="recherche" value="<?= htmlspecialchars($filtres['recherche']) ?>" placeholder="Projet ou chercheur">
    </div>
    <?php $this->afficherListe('etape', 'Étape', 'Toutes les étapes', $listes['etape'], $filtres['etape']); ?>
    <?php $this->afficherListe('programme', 'Programme', 'Tous les programmes', $listes['programme'], $filtres['programme']); ?>
    <button type="submit" class="bouton-fonce">Filtrer</button>
    <label class="n-case gp-surveiller">
        <input type="checkbox" name="surveiller" value="1" <?php if ($filtres['surveiller'] == '1'): ?>checked<?php endif; ?>>
        Seulement les projets à surveiller (<?= $nbSurveiller ?>)
    </label>
</form>
<?php
    }

    // « 12 projets, 3 acceptés, 1 refusé » et le bouton d'export
    public function afficherBilan($projets, $filtres)
    {
        // array_count_values compte combien de fois chaque étape apparaît
        $nombres = array_count_values(array_column($projets, 'etape_actuelle'));
        $lienExport = 'index.php?' . http_build_query(['page' => 'gestion-projets', 'export' => 1] + $filtres);
?>
<div class="gp-bilan">
    <p><strong><?= count($projets) ?></strong> projet(s), <?= $nombres['accepte'] ?? 0 ?> accepté(s), <?= $nombres['refuse'] ?? 0 ?> refusé(s)</p>
    <a href="<?= htmlspecialchars($lienExport) ?>" class="bouton-clair">Exporter pour Excel</a>
</div>
<?php
    }

    public function afficherVide()
    {
?>
<p class="n-vide">
    Aucun projet à afficher. <a href="index.php?page=gestion-projets">Effacer les filtres</a>
</p>
<?php
    }

    // ---------- Le tableau ----------

    public function afficherTableau($projets)
    {
?>
<div class="carte n-cadre">
    <table class="n-tableau">
        <?php Composants::enTetes(['Projet et porteur', 'Programme', 'Étape', 'Action']); ?>
        <tbody>
            <?php foreach ($projets as $projet): ?>
                <?php $this->afficherLigne($projet); ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
    }

    public function afficherLigne($projet)
    {
?>
<tr>
    <td>
        <a href="index.php?page=gestion-projet&id=<?= $projet['id_projet'] ?>" class="n-titre"><?= htmlspecialchars($projet['titre']) ?></a>
        <span class="n-petit"><?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?></span>
        <?php if ($projet['id_createur'] == $_SESSION['id_utilisateur']): ?>
            <span class="g-badge">Saisi par vous</span>
        <?php endif; ?>
    </td>
    <td>
        <?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?>
        <?php $this->afficherCloture($projet); ?>
    </td>
    <td>
        <?php $this->afficherStatut($projet); ?>
        <?php $this->afficherDetailEtape($projet); ?>
    </td>
    <td><?php $this->afficherActions($projet); ?></td>
</tr>
<?php
    }

    public function afficherCloture($projet)
    {
        $jours = $projet['jours_restants'];
?>
        <?php if ($jours < 0): ?>
            <span class="n-petit">Clos le <?= Composants::date($projet['date_cloture']) ?></span>
        <?php elseif ($jours == 0): ?>
            <span class="n-petit gp-attention">Clôture aujourd'hui</span>
        <?php else: ?>
            <span class="n-petit <?= $jours <= 15 ? 'gp-attention' : '' ?>">Clôture dans <?= $jours ?> j</span>
        <?php endif; ?>
<?php
    }

    // Sous l'étape : la cause d'échec, ou depuis quand l'étape n'a pas changé
    public function afficherDetailEtape($projet)
    {
        if ($projet['type_cause'] != null) {
?>
        <span class="n-petit">Cause : <?= Listes::CAUSES[$projet['type_cause']] ?></span>
<?php
        } elseif ($projet['jours_etape'] !== null && $projet['etape_actuelle'] != 'accepte') {
            $bloque = $projet['a_surveiller'] && $projet['jours_etape'] > 30;
?>
        <span class="n-petit <?= $bloque ? 'gp-bloque' : '' ?>">
            <?= $projet['jours_etape'] == 0 ? 'Depuis aujourd\'hui' : 'Depuis ' . $projet['jours_etape'] . ' j' ?>
        </span>
<?php
        }
    }

    // Une seule action par ligne, selon la situation du projet
    public function afficherActions($projet)
    {
        // Un projet qu'il a ajouté lui-même : il peut le compléter jusqu'à la soumission
        $saisi = $projet['id_createur'] == $_SESSION['id_utilisateur'];
        $avant = in_array($projet['etape_actuelle'], Listes::AVANT_SOUMISSION) && $projet['archive'] == 0;

        if ($projet['etape_actuelle'] == 'evaluation') {
            $this->afficherResultat($projet['id_projet']);
        } elseif ($saisi && $avant) {
?>
        <a href="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="bouton-vert gp-bouton">Continuer</a>
<?php
        } elseif ($projet['a_surveiller']) {
?>
        <a href="<?= htmlspecialchars($this->lienRelance($projet)) ?>" class="bouton-clair gp-bouton">Relancer par e-mail</a>
<?php
        }
    }

    // Un lien « mailto: » ouvre la messagerie du gestionnaire avec le message déjà écrit
    public function lienRelance($projet)
    {
        $sujet = 'Votre projet « ' . $projet['titre'] . ' »';
        $texte = 'Bonjour ' . $projet['prenom'] . ' ' . $projet['nom'] . ",\r\n\r\n"
               . 'Votre projet « ' . $projet['titre'] . ' » (' . $projet['programme'] . ' ' . $projet['annee'] . ') '
               . 'n\'est pas encore soumis.';
        if ($projet['jours_restants'] >= 0) {
            $texte .= ' L\'appel ferme le ' . Composants::date($projet['date_cloture']) . '.';
            $texte .= "\r\n\r\nMerci de mettre à jour son avancement sur la plateforme PNSPU.";
        } else {
            $texte .= ' L\'appel est maintenant clos.';
            $texte .= "\r\n\r\nMerci d'indiquer la raison sur la plateforme PNSPU.";
        }
        $texte .= "\r\n\r\n" . $_SESSION['nom'];

        // rawurlencode : les espaces et les accents deviennent valides dans un lien
        return 'mailto:' . $projet['email'] . '?subject=' . rawurlencode($sujet) . '&body=' . rawurlencode($texte);
    }

    // Le formulaire du résultat, caché dans <details>
    public function afficherResultat($id)
    {
?>
        <details class="gp-resultat">
            <summary class="bouton-fonce gp-bouton">Saisir le résultat</summary>
            <form method="post" action="index.php?page=gestion-projets" class="gp-form">
                <input type="hidden" name="id" value="<?= $id ?>">
                <fieldset>
                    <legend>Décision du programme</legend>
                    <label><input type="radio" name="decision" value="accepte" required> Accepté</label>
                    <label><input type="radio" name="decision" value="refuse" required> Refusé</label>
                </fieldset>

                <!-- gestion-projets.js montre cette zone seulement pour « Refusé » -->
                <div class="gp-refus">
                    <div class="n-champ">
                        <label for="cause-<?= $id ?>">Cause du refus</label>
                        <select id="cause-<?= $id ?>" name="cause">
                            <?php Composants::options(Listes::CAUSES, '', 'Choisir une cause'); ?>
                        </select>
                    </div>
                    <div class="n-champ">
                        <label for="commentaire-<?= $id ?>">Précisions (facultatif)</label>
                        <textarea id="commentaire-<?= $id ?>" name="commentaire" rows="3" maxlength="1000"></textarea>
                    </div>
                </div>
                <button type="submit" class="bouton-vert">Enregistrer le résultat</button>
            </form>
        </details>
<?php
    }
}
