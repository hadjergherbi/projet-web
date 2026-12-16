<?php
require_once 'views/Composants.php';

class MesProjetsView
{
    public function afficher($projets)
    {
        $titre = 'Mes projets';
        $styles = ['public/css/mes-projets.css'];
        $scripts = ['public/js/mes-projets.js'];

        // Les onglets de filtre : clé => nom
        $onglets = [
            'tous' => 'Tous', 'intention' => 'Intentions', 'preparation' => 'En préparation',
            'cours' => 'En cours', 'decides' => 'Décidés', 'archive' => 'Archivés'
        ];

        // On prépare les lignes et le nombre de projets par onglet
        $lignes = $this->preparerLignes($projets);
        $compte = ['tous' => 0, 'intention' => 0, 'preparation' => 0, 'cours' => 0, 'decides' => 0, 'archive' => 0];
        foreach ($lignes as $ligne) {
            $compte['tous']++;
            $compte[$ligne['groupe']]++;
        }

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur mes-projets">

    <?php Composants::enTetePage(
        'Mes projets et intentions',
        "Tous vos dossiers, de l'intention à la décision.",
        '+ Déclarer une intention',
        'index.php?page=intention'
    ); ?>

    <section class="carte">
        <?php $this->afficherFiltres($onglets, $compte); ?>
        <?php $this->afficherTableau($lignes); ?>
        <?php $this->afficherAucun(count($lignes)); ?>
        <p class="pied-tableau" role="status" id="compteur-tableau"></p>
    </section>
</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // Ajoute à chaque projet son groupe, son statut et sa couleur
    public function preparerLignes($projets)
    {
        $groupes = [
            'intention' => 'intention', 'draft' => 'preparation', 'preparation' => 'preparation',
            'soumission' => 'cours', 'evaluation' => 'cours',
            'accepte' => 'decides', 'refuse' => 'decides'
        ];

        $lignes = [];
        foreach ($projets as $projet) {
            if ($projet['archive'] == 1) {
                $projet['groupe'] = 'archive';
                $projet['statut'] = 'Archivé';
                $projet['couleur'] = '#78716C';
            } else {
                $projet['groupe'] = $groupes[$projet['etape_actuelle']];
                $projet['statut'] = Composants::nomEtape($projet['etape_actuelle']);
                $projet['couleur'] = Composants::couleurEtape($projet['etape_actuelle']);
            }
            $projet['modifiable'] = ($projet['groupe'] == 'intention' || $projet['groupe'] == 'preparation');
            $lignes[] = $projet;
        }
        return $lignes;
    }

    // Boutons de filtre, recherche et tri
    public function afficherFiltres($onglets, $compte)
    {
?>
        <div class="barre-filtres">
            <div class="filtres" role="group" aria-label="Filtrer par état">
                <?php foreach ($onglets as $cle => $nom): ?>
                    <button type="button" class="filtre" data-filtre="<?= $cle ?>"
                            aria-pressed="<?= $cle == 'tous' ? 'true' : 'false' ?>">
                        <?= $nom ?>
                        <span class="filtre-nombre"><?= $compte[$cle] ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="outils">
                <label class="recherche">
                    <span class="sr-only">Rechercher un projet</span>
                    <input type="search" id="recherche" placeholder="Rechercher un projet">
                </label>
                <button type="button" class="bouton-clair" id="bouton-tri">Plus récents</button>
            </div>
        </div>
<?php
    }

    // Le tableau : en-tête puis une ligne par projet
    public function afficherTableau($lignes)
    {
?>
        <div class="tableau-defile">
            <table class="tableau">
                <caption class="sr-only">Mes projets et intentions</caption>
                <thead>
                    <tr>
                        <th scope="col">Projet</th>
                        <th scope="col">Programme</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Type</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody id="corps-tableau">
                    <?php foreach ($lignes as $projet): ?>
                        <?php $this->afficherLigne($projet); ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php
    }

    // Une ligne du tableau (cette fonction sert pour chaque projet)
    public function afficherLigne($projet)
    {
        $lien = 'index.php?page=projet&id=' . $projet['id_projet'];
?>
                        <tr data-groupe="<?= $projet['groupe'] ?>"
                            data-texte="<?= htmlspecialchars(mb_strtolower($projet['titre'] . ' ' . $projet['programme'] . ' ' . $projet['annee'])) ?>"
                            data-titre="<?= htmlspecialchars(mb_strtolower($projet['titre'])) ?>"
                            data-date="<?= strtotime($projet['date_creation']) ?>">
                            <th scope="row" class="cellule-projet">
                                <a href="<?= $lien ?>"><?= htmlspecialchars($projet['titre']) ?></a>
                                <span class="cellule-detail">
                                    N° <?= $projet['id_projet'] ?>, créé le <?= date('d/m/Y', strtotime($projet['date_creation'])) ?>
                                </span>
                            </th>
                            <td><?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?></td>
                            <td><?php Composants::pastilleEtat($projet['statut'], $projet['couleur']); ?></td>
                            <td><?= $projet['type'] != '' ? htmlspecialchars($projet['type']) : '—' ?></td>
                            <td class="cellule-action">
                                <button type="button" class="bouton-clair bouton-menu" aria-expanded="false"
                                        aria-label="Actions pour <?= htmlspecialchars($projet['titre']) ?>">•••</button>
                                <div class="menu-ligne" role="menu" hidden>
                                    <a role="menuitem" href="<?= $lien ?>">Voir le détail</a>
                                    <?php if ($projet['modifiable']): ?>
                                        <a role="menuitem" href="<?= $lien ?>">Changer d'étape ou soumettre</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
<?php
    }

    // Message quand il n'y a rien à montrer
    public function afficherAucun($nbLignes)
    {
?>
        <div class="aucun" id="aucun-resultat" <?php if ($nbLignes > 0): ?>hidden<?php endif; ?>>
            <?php if ($nbLignes == 0): ?>
                <p class="aucun-titre">Aucun projet pour le moment</p>
                <p>Déposez une intention pour démarrer votre premier projet.</p>
                <a href="index.php?page=intention" class="bouton-vert">+ Déclarer une intention</a>
            <?php else: ?>
                <p class="aucun-titre">Aucun projet trouvé</p>
                <p>Changez le filtre ou la recherche.</p>
                <button type="button" class="bouton-clair" id="bouton-effacer">Effacer les filtres</button>
            <?php endif; ?>
        </div>
<?php
    }
}
