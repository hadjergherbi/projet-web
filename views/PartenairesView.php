<?php
require_once 'views/Composants.php';
require_once 'views/NationalView.php';

// La page « Partenaires ».
// « extends NationalView » : on récupère afficherListe() pour les listes déroulantes.
class PartenairesView extends NationalView
{
    public function afficher($d)
    {
        $titre = 'Partenaires';
        $styles = ['public/css/national.css', 'public/css/partenaires.css'];
        $scripts = ['public/js/partenaires.js'];
        $sousTitre = $d['ministere'] ? 'Les collaborations de tous les établissements.' : 'Les partenaires des projets de votre établissement.';
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <?php Composants::enTetePage('Partenaires internationaux', $sousTitre); ?>
    <?php Composants::reussite($d['message']); ?>
    <?php if (count($d['aVerifier']) > 0): ?>
        <?php $this->afficherAVerifier($d['aVerifier']); ?>
    <?php endif; ?>
    <?php $this->afficherFiltresPartenaires($d['filtres'], $d['listes'], $d['ministere']); ?>

    <?php if (count($d['collaborations']) == 0): ?>
        <p class="n-vide">Aucun partenaire étranger pour ces filtres.</p>
    <?php else: ?>
        <?php $this->afficherCarte($d['collaborations'], $d['ministere']); ?>
        <?php $this->afficherActifs($d['actifs']); ?>
    <?php endif; ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // ---------- Les partenaires à vérifier (ministère) ----------

    public function afficherAVerifier($partenaires)
    {
        // On montre les 5 derniers. Quand on en vérifie un, le suivant prend sa place.
        $visibles = array_slice($partenaires, 0, 5);
?>
<section class="carte p-bloc p-a-verifier">
    <div>
        <h2><?= count($partenaires) ?> partenaire(s) à vérifier</h2>
        <p class="n-petit">Ils ont été ajoutés avec un projet.
            <?php if (count($partenaires) > 5): ?>Voici les 5 derniers.<?php endif; ?></p>
    </div>
    <?php foreach ($visibles as $p): ?>
        <div class="p-verif-ligne">
            <span>
                <strong><?= htmlspecialchars($p['nom']) ?></strong>
                <span class="n-petit"><?= htmlspecialchars($p['ville'] . ', ' . $p['pays']) ?><?php if ($p['porteur'] != ''): ?>, projet de <?= htmlspecialchars($p['porteur']) ?><?php endif; ?></span>
            </span>
            <a href="index.php?page=partenaire&id=<?= $p['id_partenaire'] ?>" class="bouton-clair" aria-label="Vérifier <?= htmlspecialchars($p['nom']) ?>">Vérifier</a>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }

    // ---------- Les filtres ----------

    public function afficherFiltresPartenaires($filtres, $listes, $ministere)
    {
?>
<form method="get" action="index.php" class="carte p-filtres" id="p-filtres">
    <input type="hidden" name="page" value="partenaires">
    <?php $this->afficherListe('pays', 'Pays', 'Tous', $listes['pays'], $filtres['pays']); ?>
    <?php $this->afficherListe('programme', 'Programme', 'Tous', $listes['programme'], $filtres['programme']); ?>
    <?php if ($ministere): ?>
        <?php $this->afficherListe('etablissement', 'Établissement', 'Tous', $listes['etablissement'], $filtres['etablissement']); ?>
    <?php endif; ?>
    <?php $this->afficherListe('annee', 'Année du projet', 'Toutes', $listes['annee'], $filtres['annee']); ?>
    <!-- Sans JavaScript, ce bouton envoie les filtres. partenaires.js le cache. -->
    <button type="submit" class="bouton-fonce" id="p-filtrer">Filtrer</button>
    <a href="index.php?page=partenaires" class="bouton-clair">Tout effacer</a>
</form>
<?php
    }

    // ---------- La carte ----------

    public function afficherCarte($collaborations, $ministere)
    {
        // array_column prend une colonne, array_unique enlève les doublons, count compte
        $nbPartenaires = count(array_unique(array_column($collaborations, 'id_partenaire')));
        $nbPays = count(array_unique(array_column($collaborations, 'pays')));
?>
<section class="carte p-bloc">
    <div>
        <h2>Carte des partenaires</h2>
        <p class="n-petit"><?= $nbPartenaires ?> partenaire(s) dans <?= $nbPays ?> pays. L'Algérie est en bordeaux foncé.</p>
    </div>
    <div class="p-colonnes">
        <div>
            <div class="p-carte" id="p-carte">
                <?= file_get_contents('public/img/monde.svg') ?>
                <div id="p-ronds"></div>
                <div class="p-zoom">
                    <button type="button" id="p-plus" aria-label="Agrandir la carte">+</button>
                    <button type="button" id="p-moins" aria-label="Réduire la carte">−</button>
                </div>
            </div>
            <p class="n-petit p-aide">Cliquez sur un rond pour zoomer. Vous pouvez aussi déplacer la carte avec la souris.</p>
        </div>
        <div aria-live="polite">
            <nav id="p-chemin" aria-label="Niveau de la carte"></nav>
            <div id="p-liste"></div>
        </div>
    </div>
    <?php $this->afficherDonnees($collaborations, $ministere); ?>
</section>
<?php
    }

    // Les données pour le JavaScript, écrites en JSON dans la page.
    // Le navigateur n'affiche pas une balise script de type application/json.
    public function afficherDonnees($collaborations, $ministere)
    {
        $pageFiche = $ministere ? 'national-projet' : 'gestion-projet';
        $donnees = [];
        foreach ($collaborations as $c) {
            $donnees[] = [
                'id' => $c['id_partenaire'],
                'nom' => $c['nom'],
                'ville' => $c['ville'],
                'pays' => $c['pays'],
                'continent' => Listes::CONTINENTS[$c['continent']],
                'latitude' => (float) $c['latitude'],
                'longitude' => (float) $c['longitude'],
                'etablissement' => $c['etablissement'],
                'projet' => $c['titre'],
                'lien' => 'index.php?page=' . $pageFiche . '&id=' . $c['id_projet'],
                'etape' => Composants::nomEtape($c['etape_actuelle']),
                'couleur' => Composants::couleurEtape($c['etape_actuelle'])
            ];
        }
        // JSON_HEX_TAG écrit < et > autrement : un titre ne peut pas fermer la balise script
?>
<script type="application/json" id="p-donnees"><?= json_encode($donnees, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?></script>
<?php
    }

    // ---------- Les partenaires les plus actifs ----------

    public function afficherActifs($actifs)
    {
?>
<section class="carte p-actifs">
    <div class="p-actifs-haut">
        <h2>Partenaires les plus actifs</h2>
        <p class="n-petit">Classés par nombre de projets communs.</p>
    </div>
    <div class="n-cadre">
        <table class="n-tableau p-tableau">
            <?php Composants::enTetes(['Partenaire', 'Pays', 'Projets', 'Soumis', 'Acceptés']); ?>
            <tbody>
                <?php foreach ($actifs as $a): ?>
                    <tr>
                        <td><a href="index.php?page=partenaire&id=<?= $a['id_partenaire'] ?>" class="n-titre"><?= htmlspecialchars($a['nom']) ?></a><span class="n-petit"><?= htmlspecialchars($a['ville']) ?></span></td>
                        <td><?= htmlspecialchars($a['pays']) ?><span class="n-petit"><?= Listes::CONTINENTS[$a['continent']] ?></span></td>
                        <td data-nom="Projets"><?= $a['nb_projets'] ?></td>
                        <td data-nom="Soumis"><?= $a['nb_soumis'] ?></td>
                        <td data-nom="Acceptés"><?= $a['nb_acceptes'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
    }
}
