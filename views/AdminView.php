<?php
require_once 'views/Composants.php';

// Le tableau de bord national.
// Les graphiques sont faits en CSS (barres) et en SVG (diagramme circulaire et courbe).
class AdminView
{
    // Une couleur garde toujours le même sens dans la page
    public $couleurs = [
        'declares' => '#8A2C33', 'soumis' => '#2563EB', 'evalues' => '#7C3AED',
        'acceptes' => '#059669', 'refuses' => '#DC2626', 'attente' => '#7C3AED'
    ];
    public $choixRepartition = [
        'programme' => 'Programme', 'etablissement' => 'Établissement',
        'region' => 'Région', 'annee' => 'Année'
    ];

    // La page complète
    public function afficher($d)
    {
        $titre = 'Tableau de bord national';
        $styles = ['public/css/tableau-national.css'];
        $scripts = ['public/js/ajax.js', 'public/js/tableau-national.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur t-page">
    <?php $this->afficherEntete($d); ?>

    <!-- tableau-national.js remplace seulement le contenu de cette zone -->
    <div id="t-contenu">
        <?php $this->afficherContenu($d); ?>
    </div>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // Tout ce qui change avec les filtres
    public function afficherContenu($d)
    {
        $c = $d['chiffres'];
        if ($c['declares'] == 0) {
            $this->afficherVide();
        } else {
            $this->afficherCartes($c, $d['parPays']);
?>
<div class="t-ligne t-ligne-2-1">
    <?php $this->afficherParcours($c); ?>
    <?php $this->afficherResultats($c); ?>
</div>
<?php
            $this->afficherRepartition($d);
        }
        // La courbe montre toutes les années : elle reste utile même si l'année choisie est vide
        $this->afficherEvolution($d['evolution']);
?>
<div class="t-ligne t-ligne-1-1">
    <?php $this->afficherBarres('Partenaires par pays', 'Les 5 pays les plus représentés.', array_slice($d['parPays'], 0, 5), true); ?>
    <?php $this->afficherBarres('Partenaires par région', 'Région de l\'établissement algérien associé.', $d['parRegion'], false); ?>
</div>
<?php
    }

    // ==================== Le haut de la page ====================

    public function afficherEntete($d)
    {
?>
<div class="page-haut">
    <div>
        <h1>Tableau de bord national</h1>
        <p class="page-sous-titre">L'activité de tous les établissements.</p>
    </div>
    <form method="get" action="index.php" id="t-filtres" class="t-filtres">
        <input type="hidden" name="page" value="admin">
        <?php $this->afficherListe('annee', 'Année', 'Toutes', $d['listes']['annee'], $d['filtres']['annee']); ?>
        <?php $this->afficherListe('region', 'Région', 'Toutes', $d['listes']['region'], $d['filtres']['region']); ?>
        <!-- Sans JavaScript, ce bouton envoie les filtres. tableau-national.js le cache. -->
        <button type="submit" class="bouton-fonce" id="t-afficher">Afficher</button>
    </form>
</div>
<?php
    }

    // Une liste déroulante. form="t-filtres" la rattache au formulaire, même si elle est plus bas dans la page
    public function afficherListe($nom, $etiquette, $choixVide, $options, $valeur)
    {
?>
<label class="t-champ">
    <span><?= $etiquette ?></span>
    <select name="<?= $nom ?>" id="t-<?= $nom ?>" form="t-filtres">
        <?php if ($choixVide != ''): ?>
            <option value=""><?= $choixVide ?></option>
        <?php endif; ?>
        <?php Composants::options($options, $valeur); ?>
    </select>
</label>
<?php
    }

    public function afficherVide()
    {
?>
<p class="t-vide">Aucun projet déclaré pour ces choix. Changez l'année ou la région.</p>
<?php
    }

    // ==================== Les 4 cartes ====================

    public function afficherCartes($c, $parPays)
    {
        // array_sum additionne le nombre de partenaires de chaque pays
        $partenaires = array_sum(array_column($parPays, 'nombre'));
?>
<div class="t-cartes">
    <?php $this->afficherUneCarte('Intentions déclarées', $c['declares'], $c['non_concretises'] . ' non concrétisée(s)'); ?>
    <?php $this->afficherUneCarte('Drafts non soumis', $c['drafts'], 'en draft ou en préparation'); ?>
    <?php $this->afficherUneCarte('Projets soumis', $c['soumis'], $c['attente'] . ' en attente de décision'); ?>
    <?php $this->afficherUneCarte('Partenaires étrangers', $partenaires, 'dans ' . count($parPays) . ' pays'); ?>
</div>
<?php
    }

    public function afficherUneCarte($nom, $nombre, $note)
    {
?>
<div class="carte t-carte">
    <span class="t-petit"><?= $nom ?></span>
    <span class="t-nombre"><?= $nombre ?></span>
    <span class="t-petit"><?= $note ?></span>
</div>
<?php
    }

    // ==================== Le parcours des projets (pipeline) ====================

    public function afficherParcours($c)
    {
        // Un projet est évalué quand il a une réponse : accepté ou refusé
        $evalues = $c['acceptes'] + $c['refuses'];
        $transformation = Composants::pourcent($c['soumis'], $c['declares']);
        $acceptation = Composants::pourcent($c['acceptes'], $evalues);
?>
<section class="carte t-bloc">
    <div>
        <h2>Parcours des projets</h2>
        <p class="t-petit">Combien de projets arrivent à chaque étape.</p>
    </div>
    <div class="t-parcours">
        <?php $this->afficherColonne('Déclarés', $c['declares'], $c['declares'], 'declares'); ?>
        <?php $this->afficherFleche($transformation); ?>
        <?php $this->afficherColonne('Soumis', $c['soumis'], $c['declares'], 'soumis'); ?>
        <?php $this->afficherFleche(Composants::pourcent($evalues, $c['soumis'])); ?>
        <?php $this->afficherColonne('Évalués', $evalues, $c['declares'], 'evalues'); ?>
        <?php $this->afficherFleche($acceptation); ?>
        <?php $this->afficherColonne('Acceptés', $c['acceptes'], $c['declares'], 'acceptes'); ?>
    </div>
    <div class="t-taux">
        <p><strong>Taux de transformation : <?= $transformation ?></strong><span class="t-petit">Intentions devenues des soumissions</span></p>
        <p><strong>Taux d'acceptation : <?= $acceptation ?></strong><span class="t-petit">Projets acceptés parmi les évalués</span></p>
    </div>
</section>
<?php
    }

    // Une barre verticale : sa hauteur est proportionnelle au nombre de projets déclarés
    public function afficherColonne($nom, $nombre, $maximum, $couleur)
    {
        $hauteur = max(3, round($nombre * 145 / $maximum));
?>
<div class="t-etape">
    <div class="t-etape-haut">
        <span class="t-etape-nombre"><?= $nombre ?></span>
        <span class="t-etape-barre" style="height: <?= $hauteur ?>px; background: <?= $this->couleurs[$couleur] ?>"></span>
    </div>
    <strong><?= $nom ?></strong>
</div>
<?php
    }

    public function afficherFleche($taux)
    {
?>
<div class="t-fleche"><strong><?= $taux ?></strong><span aria-hidden="true">→</span></div>
<?php
    }

    // ==================== Le résultat des projets soumis (diagramme circulaire) ====================

    public function afficherResultats($c)
    {
        // Chaque part : [nom, nombre, couleur]
        $parts = [
            ['Acceptés', $c['acceptes'], $this->couleurs['acceptes']],
            ['Refusés', $c['refuses'], $this->couleurs['refuses']],
            ['En attente', $c['attente'], $this->couleurs['attente']]
        ];
?>
<section class="carte t-bloc">
    <h2>Résultat des projets soumis</h2>
    <?php $this->afficherCercle($parts, $c['soumis']); ?>
    <?php foreach ($parts as $part): ?>
        <div class="t-part">
            <span class="t-carre" style="background: <?= $part[2] ?>"></span>
            <span><?= $part[0] ?></span>
            <strong><?= $part[1] ?></strong>
            <span class="t-petit"><?= Composants::pourcent($part[1], $c['soumis']) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }

    // Chaque part est un cercle dont on dessine seulement un morceau.
    // pathLength="100" : le tour complet vaut 100, donc une part de 45 % mesure 45.
    // stroke-dasharray="45 100" : 45 de trait, puis du vide. stroke-dashoffset : où la part commence.
    public function afficherCercle($parts, $total)
    {
        $debut = 0;
?>
<div class="t-cercle">
    <svg viewBox="0 0 100 100" role="img" aria-label="Résultat des projets soumis">
        <circle cx="50" cy="50" r="40" stroke="#F0E7E4"/>
        <?php foreach ($parts as $part): ?>
            <?php if ($part[1] > 0): ?>
                <?php $taille = $part[1] * 100 / $total; ?>
                <circle cx="50" cy="50" r="40" pathLength="100" stroke="<?= $part[2] ?>"
                        stroke-dasharray="<?= round($taille, 2) ?> 100" stroke-dashoffset="<?= round(-$debut, 2) ?>">
                    <title><?= $part[0] ?> : <?= $part[1] ?></title>
                </circle>
                <?php $debut += $taille; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </svg>
    <div class="t-cercle-centre"><strong><?= $total ?></strong><span class="t-petit">soumis</span></div>
</div>
<?php
    }

    // ==================== La répartition (histogramme et tableau) ====================

    public function afficherRepartition($d)
    {
        $lignes = $d['repartition'];
        // L'histogramme montre 6 groupes au maximum ; le tableau les montre tous.
        // Pour les années, on garde les 6 dernières.
        $barres = ($d['filtres']['par'] == 'annee') ? array_slice($lignes, -6) : array_slice($lignes, 0, 6);
        $maximum = max(array_column($barres, 'declares'));
?>
<section class="carte t-bloc">
    <div class="t-bloc-haut">
        <h2>Répartition des projets</h2>
        <?php $this->afficherListe('par', 'Répartir par', '', $this->choixRepartition, $d['filtres']['par']); ?>
    </div>
    <?php $this->afficherLegende(); ?>
    <div class="t-ligne t-ligne-2-3">
        <div>
            <div class="t-histogramme">
                <?php foreach ($barres as $ligne): ?>
                    <?php $this->afficherGroupe($ligne, $maximum); ?>
                <?php endforeach; ?>
            </div>
            <?php if (count($lignes) > 6): ?>
                <p class="t-petit">Le graphique montre 6 groupes, le tableau les montre tous.</p>
            <?php endif; ?>
        </div>
        <?php $this->afficherTableau($lignes, $d); ?>
    </div>
</section>
<?php
    }

    // La légende sert à l'histogramme et à la courbe
    public function afficherLegende()
    {
?>
<div class="t-legende">
    <span><span class="t-carre" style="background: <?= $this->couleurs['declares'] ?>"></span>Déclarés</span>
    <span><span class="t-carre" style="background: <?= $this->couleurs['soumis'] ?>"></span>Soumis</span>
    <span><span class="t-carre" style="background: <?= $this->couleurs['acceptes'] ?>"></span>Acceptés</span>
</div>
<?php
    }

    // Les 3 barres d'un groupe, avec son nom en dessous
    public function afficherGroupe($ligne, $maximum)
    {
        $noms = ['declares' => 'déclarés', 'soumis' => 'soumis', 'acceptes' => 'acceptés'];
?>
<div class="t-groupe">
    <div class="t-groupe-barres">
        <?php foreach ($noms as $cle => $mot): ?>
            <span title="<?= htmlspecialchars($ligne['nom_groupe']) ?> : <?= $ligne[$cle] ?> <?= $mot ?>"
                  style="height: <?= round($ligne[$cle] * 100 / $maximum, 1) ?>%; background: <?= $this->couleurs[$cle] ?>"></span>
        <?php endforeach; ?>
    </div>
    <span class="t-groupe-nom"><?= htmlspecialchars($ligne['nom_groupe']) ?></span>
</div>
<?php
    }

    public function afficherTableau($lignes, $d)
    {
?>
<div class="t-defile">
    <table class="t-tableau">
        <?php Composants::enTetes([$this->choixRepartition[$d['filtres']['par']], 'Déclarés', 'Soumis', 'Acceptés', '<span title="Projets acceptés parmi les évalués">Taux</span>']); ?>
        <tbody>
            <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><a href="<?= htmlspecialchars($this->lienProjets($ligne, $d)) ?>"><?= htmlspecialchars($ligne['nom_groupe']) ?></a></td>
                    <td><?= $ligne['declares'] ?></td>
                    <td><?= $ligne['soumis'] ?></td>
                    <td><?= $ligne['acceptes'] ?></td>
                    <td><?= Composants::pourcent($ligne['acceptes'], $ligne['acceptes'] + $ligne['refuses']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
    }

    // Un clic sur une ligne ouvre le tableau national, déjà filtré sur ces projets
    public function lienProjets($ligne, $d)
    {
        // anciens = 1 : on compte aussi les appels clos des années précédentes
        $filtres = ['page' => 'national', 'anciens' => 1, 'region' => $d['filtres']['region']];
        $annee = $d['filtres']['annee'];

        if ($d['filtres']['par'] == 'programme') {
            $filtres['recherche'] = $ligne['nom_groupe'];
        } elseif ($d['filtres']['par'] == 'annee') {
            $annee = $ligne['id_groupe'];
        } else {
            $filtres[$d['filtres']['par']] = $ligne['id_groupe'];   // etablissement ou region
        }
        if ($annee != '') {
            $filtres['du'] = $annee . '-01-01';
            $filtres['au'] = $annee . '-12-31';
        }
        return 'index.php?' . http_build_query($filtres);
    }

    // ==================== L'évolution (courbe) ====================

    // Le dessin mesure 880 sur 240. Le 0 est à la hauteur 205, le maximum à la hauteur 10.
    public function afficherEvolution($evolution)
    {
        $annees = array_keys($evolution);
        // Le haut de l'échelle : un multiple de 3, car on dessine 3 intervalles
        $pas = max(1, ceil(max(array_column($evolution, 'declares')) / 3));
        $maximum = $pas * 3;
?>
<section class="carte t-bloc">
    <div>
        <h2>Évolution depuis <?= $annees[0] ?></h2>
        <p class="t-petit">Projets déclarés chaque année, et ce qu'ils sont devenus. Ce graphique suit la région, pas l'année choisie.</p>
    </div>
    <?php $this->afficherLegende(); ?>
    <svg class="t-courbe" viewBox="0 0 880 240" role="img" aria-label="Évolution des projets déclarés, soumis et acceptés">
        <?php for ($i = 0; $i <= 3; $i++): ?>
            <?php $y = 205 - $i * 65; ?>
            <line x1="40" x2="830" y1="<?= $y ?>" y2="<?= $y ?>" stroke="#F0E7E4"/>
            <text x="30" y="<?= $y + 5 ?>" text-anchor="end"><?= $i * $pas ?></text>
        <?php endfor; ?>
        <?php foreach ($annees as $i => $annee): ?>
            <text x="<?= 60 + $i * 190 ?>" y="230" text-anchor="middle"><?= $annee ?></text>
        <?php endforeach; ?>
        <?php $this->afficherLigne($evolution, 'declares', 'déclarés', $maximum); ?>
        <?php $this->afficherLigne($evolution, 'soumis', 'soumis', $maximum); ?>
        <?php $this->afficherLigne($evolution, 'acceptes', 'acceptés', $maximum); ?>
    </svg>
</section>
<?php
    }

    // Une ligne de la courbe : on calcule la place de chaque point, puis on les relie
    public function afficherLigne($evolution, $cle, $mot, $maximum)
    {
        $points = [];
        $i = 0;
        foreach ($evolution as $annee => $nombres) {
            $points[] = [
                'x' => 60 + $i * 190,
                'y' => round(205 - $nombres[$cle] * 195 / $maximum),
                'texte' => $annee . ' : ' . $nombres[$cle] . ' ' . $mot
            ];
            $i++;
        }

        // polyline attend « x,y x,y x,y... »
        $trace = '';
        foreach ($points as $point) {
            $trace .= $point['x'] . ',' . $point['y'] . ' ';
        }
?>
        <polyline points="<?= $trace ?>" fill="none" stroke="<?= $this->couleurs[$cle] ?>" stroke-width="2"/>
        <?php foreach ($points as $point): ?>
            <circle cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="5" fill="<?= $this->couleurs[$cle] ?>" stroke="#FFFFFF" stroke-width="2">
                <title><?= $point['texte'] ?></title>
            </circle>
        <?php endforeach; ?>
<?php
    }

    // ==================== Les partenaires (barres horizontales) ====================

    public function afficherBarres($titreBloc, $texte, $lignes, $avecLien)
    {
        // max() a besoin d'au moins une valeur : on ajoute 1
        $maximum = max(array_merge([1], array_column($lignes, 'nombre')));
?>
<section class="carte t-bloc">
    <div class="t-bloc-haut">
        <div>
            <h2><?= $titreBloc ?></h2>
            <p class="t-petit"><?= $texte ?></p>
        </div>
        <?php if ($avecLien): ?>
            <a href="index.php?page=partenaires" class="t-lien">Voir la carte</a>
        <?php endif; ?>
    </div>
    <?php if (count($lignes) == 0): ?>
        <p class="t-petit">Aucun partenaire étranger pour ces choix.</p>
    <?php endif; ?>
    <?php foreach ($lignes as $ligne): ?>
        <div class="t-barre">
            <span><?= htmlspecialchars($ligne['nom']) ?></span>
            <span class="t-barre-fond"><span style="width: <?= round($ligne['nombre'] * 100 / $maximum) ?>%"></span></span>
            <strong><?= $ligne['nombre'] ?></strong>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }
}
