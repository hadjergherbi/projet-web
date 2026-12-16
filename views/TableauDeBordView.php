<?php
require_once 'views/Composants.php';

class TableauDeBordView
{
    public function afficher($prenom, $chiffres, $aFaire, $repartition, $appels)
    {
        $titre = 'Tableau de bord';
        $styles = ['public/css/tableau-de-bord.css'];

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur">

    <?php $this->afficherEntete($prenom); ?>

    <div class="tdb-ligne">
        <?php $this->afficherAFaire($aFaire); ?>
        <?php $this->afficherTaux($chiffres); ?>
    </div>

    <?php $this->afficherChiffres($chiffres); ?>

    <?php $this->afficherRepartition($repartition); ?>

    <?php $this->afficherAppels($appels); ?>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // « Bonjour Amina », la date du jour et les deux boutons
    public function afficherEntete($prenom)
    {
        $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
                 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        // date('w') donne le jour (0 = dimanche), date('n') le mois (1 = janvier)
        $aujourdhui = $jours[date('w')] . ' ' . date('j') . ' ' . $mois[date('n') - 1] . ' ' . date('Y');
?>
    <div class="page-haut">
        <div>
            <h1>Bonjour <?= htmlspecialchars($prenom) ?></h1>
            <p class="page-sous-titre"><?= $aujourdhui ?></p>
        </div>
        <div class="tdb-boutons">
            <a href="index.php?page=mes-projets" class="bouton-clair">Voir mes projets</a>
            <a href="index.php?page=intention" class="bouton-vert">Déclarer une intention</a>
        </div>
    </div>
<?php
    }

    // Le bloc grenat « N actions vous attendent »
    public function afficherAFaire($aFaire)
    {
        $nombre = count($aFaire);
?>
    <section class="afaire" aria-labelledby="titre-afaire">
        <div class="afaire-haut">
            <?php if ($nombre == 0): ?>
                <h2 id="titre-afaire">Rien à faire pour le moment</h2>
            <?php elseif ($nombre == 1): ?>
                <h2 id="titre-afaire">1 action vous attend</h2>
            <?php else: ?>
                <h2 id="titre-afaire"><?= $nombre ?> actions vous attendent</h2>
            <?php endif; ?>
            <span class="afaire-note">Classées par urgence</span>
        </div>

        <?php if ($nombre == 0): ?>
            <p class="afaire-vide">Tous vos dossiers sont à jour. Déclarez une intention quand un nouvel appel vous intéresse.</p>
        <?php else: ?>
            <ul class="afaire-liste">
                <?php foreach ($aFaire as $tache): ?>
                    <?php $this->afficherTache($tache); ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php
    }

    // Une ligne du bloc « À faire » (sert pour chaque action)
    public function afficherTache($tache)
    {
?>
                <li class="afaire-ligne">
                    <span class="afaire-point" style="background: <?= $tache['couleur'] ?>"></span>
                    <span class="afaire-texte">
                        <span class="afaire-titre"><?= $tache['titre'] ?></span>
                        <span class="afaire-detail"><?= $tache['texte'] ?></span>
                    </span>
                    <a href="<?= $tache['lien'] ?>" class="afaire-bouton"><?= $tache['bouton'] ?></a>
                </li>
<?php
    }

    // L'anneau du taux de réussite
    public function afficherTaux($chiffres)
    {
        $decides = $chiffres['nb_acceptes'] + $chiffres['nb_refuses'];
        if ($decides > 0) {
            $taux = round($chiffres['nb_acceptes'] * 100 / $decides);
        } else {
            $taux = 0;
        }

        // Le tour complet du cercle mesure 2 × π × rayon. La partie verte en est un morceau.
        $tour = 2 * 3.14159 * 52;
        $vert = $tour * $taux / 100;
?>
    <section class="carte taux" aria-labelledby="titre-taux">
        <h2 id="titre-taux">Taux de réussite</h2>

        <?php if ($decides == 0): ?>
            <p class="taux-vide">Aucune décision pour le moment. Le taux apparaîtra après la première évaluation.</p>
        <?php else: ?>
            <div class="taux-contenu">
                <div class="taux-anneau">
                    <svg width="132" height="132" viewBox="0 0 132 132" aria-hidden="true">
                        <circle cx="66" cy="66" r="52" fill="none" stroke="#FDE2E2" stroke-width="14"/>
                        <circle cx="66" cy="66" r="52" fill="none" stroke="#059669" stroke-width="14"
                                stroke-dasharray="<?= $vert ?> <?= $tour ?>" transform="rotate(-90 66 66)"/>
                    </svg>
                    <span class="taux-nombre"><?= $taux ?> %</span>
                </div>
                <ul class="taux-legende">
                    <li><span class="carre" style="background: #059669"></span><?= $chiffres['nb_acceptes'] ?> accepté(s)</li>
                    <li><span class="carre" style="background: #FCA5A5"></span><?= $chiffres['nb_refuses'] ?> refusé(s)</li>
                    <li class="taux-note">sur <?= $decides ?> décision(s)</li>
                </ul>
            </div>
        <?php endif; ?>
    </section>
<?php
    }

    // Les quatre cartes de chiffres
    public function afficherChiffres($chiffres)
    {
        $decides = $chiffres['nb_acceptes'] + $chiffres['nb_refuses'];
?>
    <section class="tdb-chiffres-grille" aria-label="Chiffres clés">
        <?php $this->afficherChiffre('Soumis', $chiffres['nb_soumis'], 'projets', '#E0EAFF', '#1D4ED8'); ?>
        <?php $this->afficherChiffre('En évaluation', $chiffres['nb_evaluation'], 'décision à saisir', '#EDE4FF', '#6D28D9'); ?>
        <?php $this->afficherChiffre('Acceptés', $chiffres['nb_acceptes'], 'sur ' . $decides . ' décision(s)', '#D1FAE5', '#047857'); ?>
        <?php $this->afficherChiffre('Brouillons', $chiffres['nb_brouillons'], 'à terminer', '#FEF3C7', '#B45309'); ?>
    </section>
<?php
    }

    // Une carte de chiffre (sert pour les quatre)
    public function afficherChiffre($libelle, $nombre, $note, $fond, $couleur)
    {
?>
        <a href="index.php?page=mes-projets" class="carte tdb-chiffre">
            <span class="tdb-chiffre-pastille" style="background: <?= $fond ?>">
                <span class="tdb-chiffre-point" style="background: <?= $couleur ?>"></span>
            </span>
            <span>
                <span class="tdb-chiffre-libelle"><?= $libelle ?></span>
                <span class="tdb-chiffre-nombre"><?= $nombre ?></span>
                <span class="tdb-chiffre-note"><?= $note ?></span>
            </span>
        </a>
<?php
    }

    // La barre « Où en sont mes N dossiers »
    public function afficherRepartition($repartition)
    {
        $total = array_sum($repartition);
?>
    <section class="carte repartition" aria-labelledby="titre-repartition">
        <div class="bloc-haut">
            <h2 id="titre-repartition">Où en sont mes <?= $total ?> dossiers</h2>
            <a href="index.php?page=mes-projets" class="lien-tous">Voir tous mes projets</a>
        </div>

        <?php if ($total == 0): ?>
            <p class="bloc-vide">Vous n'avez pas encore de dossier. Déclarez votre première intention pour commencer.</p>
        <?php else: ?>
            <div class="repartition-barre">
                <?php foreach ($repartition as $etape => $nombre): ?>
                    <?php if ($nombre > 0): ?>
                        <span style="flex: <?= $nombre ?>; background: <?= $this->couleur($etape) ?>"></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <ul class="repartition-legende">
                <?php foreach ($repartition as $etape => $nombre): ?>
                    <?php if ($nombre > 0): ?>
                        <li>
                            <span class="carre" style="background: <?= $this->couleur($etape) ?>"></span>
                            <?= $this->nom($etape) ?> <strong><?= $nombre ?></strong>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php
    }

    // Nom et couleur d'une étape (« archive » n'est pas une étape, on la traite ici)
    public function nom($etape)
    {
        if ($etape == 'archive') {
            return 'Archivé';
        }
        return Composants::nomEtape($etape);
    }

    public function couleur($etape)
    {
        if ($etape == 'archive') {
            return '#78716C';
        }
        return Composants::couleurEtape($etape);
    }

    // Les appels ouverts, côte à côte
    public function afficherAppels($appels)
    {
?>
    <section class="carte tdb-appels" aria-labelledby="titre-appels">
        <div class="bloc-haut">
            <h2 id="titre-appels">Appels ouverts</h2>
            <span class="tdb-appels-note">La barre montre le temps écoulé avant la clôture</span>
        </div>

        <?php if (empty($appels)): ?>
            <p class="bloc-vide">Aucun appel n'est ouvert en ce moment.</p>
        <?php else: ?>
            <ul class="tdb-appels-liste">
                <?php foreach ($appels as $appel): ?>
                    <?php $this->afficherAppel($appel); ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php
    }

    // Une carte d'appel (sert pour chaque appel)
    public function afficherAppel($appel)
    {
        $aujourdhui = strtotime(date('Y-m-d'));
        $ouverture = strtotime($appel['date_ouverture']);
        $cloture = strtotime($appel['date_cloture']);

        $joursRestants = (int) round(($cloture - $aujourdhui) / 86400);
        $urgent = $joursRestants <= 30;

        // Pourcentage du délai déjà écoulé, entre l'ouverture et la clôture
        if ($cloture > $ouverture) {
            $ecoule = round(($aujourdhui - $ouverture) * 100 / ($cloture - $ouverture));
        } else {
            $ecoule = 100;
        }
?>
                <li class="tdb-appel">
                    <div class="tdb-appel-haut">
                        <div>
                            <span class="tdb-appel-nom"><?= htmlspecialchars($appel['nom']) ?> <?= $appel['annee'] ?></span>
                            <span class="tdb-appel-organisme"><?= htmlspecialchars($appel['organisme']) ?></span>
                            <span class="tdb-appel-date">Clôture le <?= date('d/m/Y', $cloture) ?></span>
                        </div>
                        <span class="tdb-appel-delai <?= $urgent ? 'urgent' : '' ?>">J-<?= $joursRestants ?></span>
                    </div>

                    <div class="tdb-appel-barre">
                        <span class="<?= $urgent ? 'urgent' : '' ?>" style="width: <?= $ecoule ?>%"></span>
                    </div>

                    <div class="tdb-appel-bas">
                        <?php if ($appel['id_brouillon'] > 0): ?>
                            <span class="tdb-appel-alerte">Brouillon non soumis</span>
                            <a href="index.php?page=projet&id=<?= $appel['id_brouillon'] ?>" class="bouton-clair">Continuer</a>
                        <?php else: ?>
                            <span></span>
                            <a href="index.php?page=intention" class="bouton-clair">Préparer un projet</a>
                        <?php endif; ?>
                    </div>
                </li>
<?php
    }
}