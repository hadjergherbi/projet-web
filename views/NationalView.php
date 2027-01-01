<?php
require_once 'views/Composants.php';

// Le tableau national : tous les projets, avec la recherche et les filtres
class NationalView
{
    // La page complète
    public function afficher($donnees)
    {
        $titre = 'Projets nationaux';
        $styles = ['public/css/national.css'];
        $scripts = ['public/js/ajax.js', 'public/js/national.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage('Projets nationaux', 'Les projets de tous les établissements. Les appels ouverts sont affichés en premier.'); ?>
    <?php $this->afficherFiltres($donnees['filtres'], $donnees['listes']); ?>

    <!-- national.js remplace seulement le contenu de cette zone -->
    <div id="n-resultats" aria-live="polite">
        <?php $this->afficherResultats($donnees); ?>
    </div>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // ---------- Les filtres ----------

    // method="get" : les filtres vont dans l'adresse de la page
    public function afficherFiltres($filtres, $listes)
    {
?>
<form method="get" action="index.php" class="carte n-filtres" id="n-filtres">
    <input type="hidden" name="page" value="national">

    <div class="n-champ n-champ-large">
        <label for="recherche">Rechercher</label>
        <input type="search" id="recherche" name="recherche" value="<?= htmlspecialchars($filtres['recherche']) ?>"
               placeholder="Titre, établissement, porteur ou programme">
    </div>

    <?php $this->afficherListe('region', 'Région', 'Toutes', $listes['region'], $filtres['region']); ?>
    <?php $this->afficherListe('etablissement', 'Établissement', 'Tous', $listes['etablissement'], $filtres['etablissement']); ?>
    <?php $this->afficherListe('programme', 'Programme', 'Tous', $listes['programme'], $filtres['programme']); ?>
    <?php $this->afficherListe('portee', 'National ou international', 'Les deux', $listes['portee'], $filtres['portee']); ?>
    <?php $this->afficherListe('type', 'Type de projet', 'Tous', $listes['type'], $filtres['type']); ?>
    <?php $this->afficherListe('etape', 'Statut', 'Tous', $listes['etape'], $filtres['etape']); ?>
    <?php $this->afficherListe('resultat', 'Résultat', 'Tous', $listes['resultat'], $filtres['resultat']); ?>
    <?php $this->afficherDate('du', 'Déclaré à partir du', $filtres['du']); ?>
    <?php $this->afficherDate('au', 'Déclaré jusqu\'au', $filtres['au']); ?>

    <div class="n-filtres-bas">
        <label class="n-case">
            <input type="checkbox" name="anciens" value="1" <?php if ($filtres['anciens'] == '1'): ?>checked<?php endif; ?>>
            Afficher aussi les appels clos des années précédentes
        </label>
        <div class="n-boutons">
            <a href="index.php?page=national" class="bouton-clair">Tout effacer</a>
            <button type="submit" class="bouton-fonce">Filtrer</button>
        </div>
    </div>
</form>
<?php
    }

    // Une liste déroulante. $options : [valeur => texte affiché]
    public function afficherListe($nom, $etiquette, $choixVide, $options, $valeur)
    {
?>
    <div class="n-champ">
        <label for="<?= $nom ?>"><?= $etiquette ?></label>
        <select id="<?= $nom ?>" name="<?= $nom ?>">
            <?php Composants::options($options, $valeur, $choixVide); ?>
        </select>
    </div>
<?php
    }

    public function afficherDate($nom, $etiquette, $valeur)
    {
?>
    <div class="n-champ">
        <label for="<?= $nom ?>"><?= $etiquette ?></label>
        <input type="date" id="<?= $nom ?>" name="<?= $nom ?>" value="<?= $valeur ?>">
    </div>
<?php
    }

    // ---------- Les résultats ----------

    // Cette partie est aussi renvoyée seule quand national.js la demande
    public function afficherResultats($donnees)
    {
        $this->afficherResume($donnees['resume']);
        if ($donnees['caches'] > 0) {
            $this->afficherCaches($donnees['caches']);
        }
        if (count($donnees['projets']) == 0) {
            $this->afficherVide();
        } else {
            $this->afficherExport($donnees['filtres']);
            $this->afficherTableau($donnees['projets']);
            $this->afficherPagination($donnees['filtres'], $donnees['page'], $donnees['nbPages']);
        }
    }

    // Les chiffres suivent les filtres : si on choisit un établissement, ce sont ses résultats
    public function afficherResume($resume)
    {
        $decides = $resume['acceptes'] + $resume['refuses'];
        // On ne divise jamais par zéro
        $taux = ($decides > 0) ? round($resume['acceptes'] * 100 / $decides) . ' %' : '—';
?>
<dl class="carte n-resume">
    <div><dt>Projets trouvés</dt><dd><?= $resume['total'] ?></dd></div>
    <div><dt>Soumis</dt><dd><?= $resume['soumis'] ?></dd></div>
    <div><dt>En attente</dt><dd><?= $resume['attente'] ?></dd></div>
    <div><dt>Acceptés</dt><dd><?= $resume['acceptes'] ?></dd></div>
    <div><dt>Refusés</dt><dd><?= $resume['refuses'] ?></dd></div>
    <div><dt>Taux d'acceptation</dt><dd><?= $taux ?></dd></div>
</dl>
<?php
    }

    // Le lien contient les filtres : il est dans la zone rechargée, donc toujours à jour
    public function afficherExport($filtres)
    {
        $lienExport = 'index.php?' . http_build_query(['page' => 'national', 'export' => 1] + $filtres);
?>
<p class="n-export"><a href="<?= htmlspecialchars($lienExport) ?>" class="bouton-clair">Exporter pour Excel</a></p>
<?php
    }

    public function afficherCaches($nombre)
    {
?>
<p class="n-note">
    <?php if ($nombre == 1): ?>
        1 projet d'une année précédente est caché.
    <?php else: ?>
        <?= $nombre ?> projets des années précédentes sont cachés.
    <?php endif; ?>
    Cochez la case ci-dessus pour tout afficher.
</p>
<?php
    }

    public function afficherVide()
    {
?>
<p class="n-vide">Aucun projet ne correspond à ces filtres. Retirez un filtre ou cliquez sur « Tout effacer ».</p>
<?php
    }

    public function afficherTableau($projets)
    {
?>
<div class="carte n-cadre">
    <table class="n-tableau">
        <?php Composants::enTetes(['Projet', 'Établissement', 'Programme', 'Statut']); ?>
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
        <a href="index.php?page=national-projet&id=<?= $projet['id_projet'] ?>" class="n-titre"><?= htmlspecialchars($projet['titre']) ?></a>
        <span class="n-petit"><?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?></span>
    </td>
    <td>
        <?= htmlspecialchars($projet['etablissement']) ?>
        <span class="n-petit">Région <?= htmlspecialchars($projet['region']) ?></span>
    </td>
    <td>
        <?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?>
        <?php if ($projet['en_cours']): ?>
            <span class="n-petit n-ouvert">Ouvert jusqu'au <?= Composants::date($projet['date_cloture']) ?></span>
        <?php else: ?>
            <span class="n-petit"><?= $this->texteAppel($projet['date_cloture']) ?></span>
        <?php endif; ?>
    </td>
    <td><?php $this->afficherStatut($projet); ?></td>
</tr>
<?php
    }

    // Un appel qui n'est pas en cours est soit clos, soit pas encore ouvert
    public function texteAppel($dateCloture)
    {
        $date = Composants::date($dateCloture);
        if ($dateCloture < date('Y-m-d')) {
            return 'Clos le ' . $date;
        }
        return 'Pas encore ouvert';
    }

    // Sert aussi dans les autres vues qui montrent un projet
    public function afficherStatut($projet)
    {
        Composants::pastilleEtat(...Composants::statutProjet($projet));
    }

    public function afficherPagination($filtres, $page, $nbPages, $nomPage = 'national')
    {
        if ($nbPages == 1) {
            return;
        }
        // http_build_query écrit les filtres dans l'adresse : ils restent quand on change de page
        $lien = 'index.php?' . http_build_query(['page' => $nomPage] + $filtres) . '&p=';
?>
<nav class="n-pages" aria-label="Pages du tableau">
    <?php if ($page > 1): ?>
        <a href="<?= htmlspecialchars($lien . ($page - 1)) ?>" class="bouton-clair">Précédent</a>
    <?php endif; ?>
    <span>Page <?= $page ?> sur <?= $nbPages ?></span>
    <?php if ($page < $nbPages): ?>
        <a href="<?= htmlspecialchars($lien . ($page + 1)) ?>" class="bouton-clair">Suivant</a>
    <?php endif; ?>
</nav>
<?php
    }
}
