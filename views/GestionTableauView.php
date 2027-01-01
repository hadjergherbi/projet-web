<?php
require_once 'views/Composants.php';
class GestionTableauView
{
    public $nomsMois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    public function afficher($d)
    {
        $titre = 'Tableau de bord';
        $styles = ['public/css/gestion.css'];

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur gestion">

    <?php $this->afficherEntete($d); ?>

    <?php $this->afficherATraiter($d['enAttente'], $d['pasPrets'], $d['bloques']); ?>

    <div class="g-ligne g-ligne-2-1">
        <?php $this->afficherEntonnoir($d['chiffres']); ?>
        <?php $this->afficherTaux($d['chiffres'], $d['avant'], $d['tauxNational']); ?>
    </div>

    <?php $this->afficherChiffres($d); ?>

    <div class="g-ligne g-ligne-3-2">
        <?php $this->afficherMois($d['mois'], $d['anneeGraphique']); ?>
        <?php $this->afficherCauses($d['causes']); ?>
    </div>

    <?php $this->afficherAppels($d['appels']); ?>

    <div class="g-ligne g-ligne-2-3">
        <?php $this->afficherEcheances($d['echeances']); ?>
        <?php $this->afficherChercheurs($d['chercheursActifs']); ?>
    </div>

    <?php $this->afficherLienPartenaires($d['partenaires']); ?>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // Une ligne sur les partenaires, avec un lien vers la page qui contient la carte
    public function afficherLienPartenaires($nombres)
    {
?>
    <div class="carte g-atraiter">
        <span>
            <strong><?= $nombres['partenaires'] ?> partenaire(s) étranger(s)</strong>
            dans <?= $nombres['pays'] ?> pays travaillent avec votre établissement.
        </span>
        <a href="index.php?page=partenaires" class="bouton-clair">Voir la carte</a>
    </div>
<?php
    }

    // ==================== Haut de page ====================

    // Nom de l'établissement, choix de la période et boutons
    public function afficherEntete($d)
    {
        $prenom = explode(' ', $_SESSION['nom'])[0];
        $annee = $d['anneeCourante'];
        // Les trois périodes possibles : [valeur dans l'adresse, texte du bouton, est-ce la période choisie ?]
        $periodes = [
            [$annee, $annee, $d['annee'] == $annee],
            [$annee - 1, $annee - 1, $d['annee'] == $annee - 1],
            ['tout', 'Depuis le début', $d['annee'] == 0]
        ];
?>
    <div class="page-haut">
        <div>
            <h1><?= htmlspecialchars($d['etablissement']['nom']) ?></h1>
            <p class="page-sous-titre">Bonjour <?= htmlspecialchars($prenom) ?>. Voici l'activité de votre établissement au <?= date('d/m/Y') ?>.</p>
        </div>
        <div class="g-haut-droite">
            <nav class="g-periodes" aria-label="Période">
                <?php foreach ($periodes as $periode): ?>
                    <a href="index.php?page=gestion&periode=<?= $periode[0] ?>" <?php if ($periode[2]): ?>aria-current="true"<?php endif; ?>><?= $periode[1] ?></a>
                <?php endforeach; ?>
            </nav>
            <a href="index.php?page=gestion-ajout" class="bouton-vert">+ Ajouter un projet</a>
        </div>
    </div>
<?php
    }

    // La ligne « À traiter » (n'apparaît que s'il y a quelque chose)
    public function afficherATraiter($enAttente, $pasPrets, $bloques)
    {
        if ($enAttente == 0 && $pasPrets == 0 && $bloques == 0) {
            return;
        }
?>
    <div class="carte g-atraiter">
        <strong>À traiter :</strong>
        <?php if ($enAttente > 0): ?>
            <?php $this->afficherPointATraiter($enAttente, 'inscription(s) en attente', 'index.php?page=gestion-comptes', 'orange'); ?>
        <?php endif; ?>
        <?php if ($pasPrets > 0): ?>
            <?php $this->afficherPointATraiter($pasPrets, 'projet(s) pas prêt(s), clôture dans moins de 15 jours', 'index.php?page=gestion-projets&surveiller=1', 'orange'); ?>
        <?php endif; ?>
        <?php if ($bloques > 0): ?>
            <?php $this->afficherPointATraiter($bloques, 'projet(s) bloqué(s) depuis plus de 30 jours', 'index.php?page=gestion-projets&surveiller=1', 'rouge'); ?>
        <?php endif; ?>
    </div>
<?php
    }

    // Un point à traiter (sert 3 fois)
    public function afficherPointATraiter($nombre, $texte, $lien, $couleur)
    {
?>
        <a href="<?= $lien ?>" class="g-point">
            <span class="g-nombre g-<?= $couleur ?>"><?= $nombre ?></span><?= $texte ?>
        </a>
<?php
    }

    // ==================== Entonnoir et taux ====================

    // « Du projet déclaré au projet accepté » : 4 colonnes de hauteurs différentes
    public function afficherEntonnoir($c)
    {
        // La plus grande colonne mesure 150 px ; les autres sont proportionnelles
        $max = max($c['declares'], 1);
?>
        <section class="carte g-bloc" aria-labelledby="titre-entonnoir">
            <h2 id="titre-entonnoir">Du projet déclaré au projet accepté</h2>
            <div class="entonnoir">
                <?php $this->afficherColonne('Déclarés', 'intentions', $c['declares'], $max, '#64748B'); ?>
                <?php $this->afficherFleche($c['prepares'], $c['declares']); ?>
                <?php $this->afficherColonne('Préparés', 'arrivés en Préparation', $c['prepares'], $max, '#0EA5E9'); ?>
                <?php $this->afficherFleche($c['soumis'], $c['prepares']); ?>
                <?php $this->afficherColonne('Soumis', 'déposés sur un portail', $c['soumis'], $max, '#2563EB'); ?>
                <?php $this->afficherFleche($c['acceptes'], $c['soumis']); ?>
                <?php $this->afficherColonne('Acceptés', 'sur ' . $c['soumis'] . ' soumis', $c['acceptes'], $max, '#059669'); ?>
            </div>
        </section>
<?php
    }

    // Une colonne de l'entonnoir (sert 4 fois)
    public function afficherColonne($nom, $note, $nombre, $max, $couleur)
    {
        $hauteur = round($nombre * 150 / $max);
?>
                <div class="entonnoir-colonne">
                    <div class="entonnoir-haut">
                        <span class="entonnoir-nombre"><?= $nombre ?></span>
                        <span class="entonnoir-barre" style="height: <?= $hauteur ?>px; background: <?= $couleur ?>"></span>
                    </div>
                    <span class="entonnoir-nom"><?= $nom ?></span>
                    <span class="entonnoir-note"><?= $note ?></span>
                </div>
<?php
    }

    // La flèche entre deux colonnes, avec le pourcentage qui passe à l'étape suivante
    public function afficherFleche($nombre, $avant)
    {
        $pourcentage = ($avant > 0) ? round($nombre * 100 / $avant) . ' %' : '—';
?>
                <div class="entonnoir-fleche" aria-hidden="true">
                    <span><?= $pourcentage ?></span>→
                </div>
<?php
    }

    // Le taux de réussite, comparé à l'année d'avant et à la moyenne nationale
    public function afficherTaux($c, $avant, $tauxNational)
    {
        $decides = $c['acceptes'] + $c['refuses'];
        $taux = ($decides > 0) ? round($c['acceptes'] * 100 / $decides) : 0;
?>
        <section class="carte g-bloc" aria-labelledby="titre-taux">
            <h2 id="titre-taux">Taux de réussite</h2>
            <?php if ($decides == 0): ?>
                <p class="g-vide">Aucune décision sur cette période.</p>
            <?php else: ?>
                <p class="taux-grand"><?= $taux ?> %</p>
                <p><?= $c['acceptes'] ?> projet(s) accepté(s) sur <?= $decides ?> décision(s)</p>
                <div class="taux-comparaison">
                    <?php $this->afficherBarreTaux('Votre établissement', $taux, '#059669'); ?>
                    <?php $this->afficherBarreTaux('Moyenne nationale', $tauxNational, '#94A3B8'); ?>
                </div>
            <?php endif; ?>
        </section>
<?php
    }

    // Une petite barre horizontale de pourcentage (sert 2 fois)
    public function afficherBarreTaux($libelle, $pourcentage, $couleur)
    {
?>
                    <div>
                        <span class="taux-ligne"><span><?= $libelle ?></span><strong><?= $pourcentage ?> %</strong></span>
                        <span class="g-barre"><span style="width: <?= $pourcentage ?>%; background: <?= $couleur ?>"></span></span>
                    </div>
<?php
    }

    // ==================== Les 4 chiffres ====================

    public function afficherChiffres($d)
    {
        $c = $d['chiffres'];
        $a = $d['avant'];
?>
    <section class="g-chiffres" aria-label="Chiffres clés">
        <?php $this->afficherChiffre('Chercheurs actifs', $d['chercheurs'], null, 'comptes validés'); ?>
        <?php $this->afficherChiffre('Projets déclarés', $c['declares'], $a ? $c['declares'] - $a['declares'] : null, 'intentions déclarées'); ?>
        <?php $this->afficherChiffre('Soumis', $c['soumis'], $a ? $c['soumis'] - $a['soumis'] : null, 'dépôts sur les portails'); ?>
        <?php $this->afficherChiffre('Non concrétisés', $c['non_concretises'], $a ? $c['non_concretises'] - $a['non_concretises'] : null, 'appels ratés', true); ?>
    </section>
<?php
    }

    // Une carte de chiffre, avec la flèche ▲ ▼ si on connaît l'année d'avant.
    // $baisseBonne = true quand une baisse est une bonne nouvelle (moins d'échecs)
    public function afficherChiffre($libelle, $nombre, $ecart, $note, $baisseBonne = false)
    {
        $classe = '';
        $fleche = '';
        if ($ecart !== null && $ecart != 0) {
            $fleche = ($ecart > 0 ? '▲ ' : '▼ ') . abs($ecart);
            $bonne = ($ecart > 0) != $baisseBonne;   // une hausse est bonne, sauf pour les échecs
            $classe = $bonne ? 'g-hausse' : 'g-baisse';
        }
?>
        <div class="carte g-chiffre">
            <span class="g-chiffre-libelle"><?= $libelle ?></span>
            <span class="g-chiffre-valeur">
                <?= $nombre ?>
                <?php if ($fleche != ''): ?><span class="<?= $classe ?>"><?= $fleche ?></span><?php endif; ?>
            </span>
            <span class="g-chiffre-note"><?= $note ?></span>
        </div>
<?php
    }

    // ==================== Graphiques ====================

    // Les projets soumis par mois : une barre par mois, la partie verte = acceptés
    public function afficherMois($mois, $annee)
    {
        // La plus haute barre mesure 140 px
        $max = 1;
        foreach ($mois as $m) {
            $max = max($max, $m['soumis']);
        }
?>
        <section class="carte g-bloc" aria-labelledby="titre-mois">
            <div class="g-bloc-haut">
                <h2 id="titre-mois">Projets soumis par mois en <?= $annee ?></h2>
                <span class="g-legende"><span class="carre" style="background:#4A121F"></span>Soumis
                    <span class="carre" style="background:#059669"></span>dont acceptés</span>
            </div>
            <div class="mois">
                <?php foreach ($mois as $numero => $m): ?>
                    <?php $this->afficherBarreMois($this->nomsMois[$numero - 1], $m['soumis'], $m['acceptes'], $max); ?>
                <?php endforeach; ?>
            </div>
        </section>
<?php
    }

    // Une barre du graphique (sert 12 fois)
    public function afficherBarreMois($nom, $soumis, $acceptes, $max)
    {
        $hauteur = ($soumis > 0) ? round($soumis * 140 / $max) : 2;
        $hauteurVerte = round($acceptes * 140 / $max);
?>
                    <div class="mois-colonne" title="<?= $nom ?> : <?= $soumis ?> soumis, <?= $acceptes ?> accepté(s)">
                        <span class="mois-nombre"><?= $soumis > 0 ? $soumis : '' ?></span>
                        <span class="mois-barre <?= $soumis == 0 ? 'mois-vide' : '' ?>" style="height: <?= $hauteur ?>px">
                            <?php if ($acceptes > 0): ?>
                                <span style="height: <?= $hauteurVerte ?>px"></span>
                            <?php endif; ?>
                        </span>
                        <span class="mois-nom"><?= $nom ?></span>
                    </div>
<?php
    }

    // Pourquoi les projets échouent : une barre par cause
    public function afficherCauses($causes)
    {
        $total = 0;
        foreach ($causes as $cause) {
            $total += $cause['nombre'];
        }
?>
        <section class="carte g-bloc" aria-labelledby="titre-causes">
            <h2 id="titre-causes">Pourquoi les projets échouent</h2>
            <?php if ($total == 0): ?>
                <p class="g-vide">Aucun échec enregistré sur cette période.</p>
            <?php else: ?>
                <ul class="causes">
                    <?php foreach ($causes as $cause): ?>
                        <?php $this->afficherCause(Listes::CAUSES[$cause['type_cause']], $cause['nombre'], $total); ?>
                    <?php endforeach; ?>
                </ul>
                <?php $principale = $causes[0]; // la première est la plus fréquente (ORDER BY nombre DESC) ?>
                <p class="g-piste"><strong>Piste :</strong> la cause la plus fréquente est
                    « <?= Listes::CAUSES[$principale['type_cause']] ?> »
                    (<?= round($principale['nombre'] * 100 / $total) ?> % des échecs). Un accompagnement sur ce point aiderait vos chercheurs.</p>
            <?php endif; ?>
        </section>
<?php
    }

    // Une cause avec sa barre (sert pour chaque cause)
    public function afficherCause($nom, $nombre, $total)
    {
        $pourcentage = round($nombre * 100 / $total);
?>
                    <li>
                        <span class="cause-ligne"><span><?= $nom ?></span><span><strong><?= $nombre ?></strong> (<?= $pourcentage ?> %)</span></span>
                        <span class="g-barre"><span style="width: <?= $pourcentage ?>%; background: #AE3A41"></span></span>
                    </li>
<?php
    }

    // ==================== Appels ouverts ====================

    public function afficherAppels($appels)
    {
?>
    <section class="carte g-tableau" aria-labelledby="titre-appels">
        <h2 id="titre-appels">Appels ouverts : où en sont vos chercheurs ?</h2>
        <?php if (empty($appels)): ?>
            <p class="g-vide">Aucun appel n'est ouvert en ce moment.</p>
        <?php else: ?>
            <table>
                <?php Composants::enTetes(['Programme', 'Clôture', 'Avancement des projets']); ?>
                <tbody>
                    <?php foreach ($appels as $appel): ?>
                        <?php $this->afficherAppel($appel); ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php
    }

    // Une ligne d'appel, avec la barre « pas prêts / en préparation / soumis »
    public function afficherAppel($appel)
    {
        $jours = Composants::joursRestants($appel['date_cloture']);
        $soumis = (int) $appel['nb_soumis'];
        $preparation = (int) $appel['nb_preparation'];
        $pasPrets = $appel['nb_projets'] - $preparation - $soumis;
?>
                    <tr>
                        <th scope="row"><?= htmlspecialchars($appel['nom']) ?> <?= $appel['annee'] ?>
                            <span class="g-petit"><?= htmlspecialchars($appel['organisme']) ?></span></th>
                        <td><?= Composants::date($appel['date_cloture']) ?>
                            <span class="g-jours <?= $jours <= 15 ? 'g-urgent' : '' ?>">J-<?= $jours ?></span></td>
                        <td class="g-avancement">
                            <span class="avancement" aria-hidden="true">
                                <?php if ($pasPrets > 0): ?><span style="flex: <?= $pasPrets ?>; background: #94A3B8"></span><?php endif; ?>
                                <?php if ($preparation > 0): ?><span style="flex: <?= $preparation ?>; background: #0EA5E9"></span><?php endif; ?>
                                <?php if ($soumis > 0): ?><span style="flex: <?= $soumis ?>; background: #2563EB"></span><?php endif; ?>
                            </span>
                            <span class="g-petit"><strong><?= $appel['nb_projets'] ?></strong> projet(s) ·
                                <strong><?= $preparation ?></strong> en préparation · <strong><?= $soumis ?></strong> soumis</span>
                        </td>
                    </tr>
<?php
    }

    // ==================== Échéances et chercheurs ====================

    public function afficherEcheances($echeances)
    {
?>
        <section class="carte g-bloc" aria-labelledby="titre-echeances">
            <h2 id="titre-echeances">Prochaines échéances</h2>
            <?php if (empty($echeances)): ?>
                <p class="g-vide">Aucune échéance dans les 90 prochains jours.</p>
            <?php else: ?>
                <ul class="echeances">
                    <?php foreach ($echeances as $echeance): ?>
                        <?php $this->afficherEcheance($echeance); ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
<?php
    }

    // Une échéance : la date dans un petit carré, puis le texte
    public function afficherEcheance($echeance)
    {
        $temps = strtotime($echeance['date']);
?>
                    <li>
                        <span class="echeance-date echeance-<?= $echeance['type'] ?>">
                            <strong><?= date('j', $temps) ?></strong><?= $this->nomsMois[date('n', $temps) - 1] ?>
                        </span>
                        <span>
                            <span class="echeance-titre"><?= htmlspecialchars($echeance['titre']) ?></span>
                            <span class="g-petit"><?= $echeance['texte'] ?></span>
                        </span>
                    </li>
<?php
    }

    public function afficherChercheurs($chercheurs)
    {
?>
        <section class="carte g-tableau" aria-labelledby="titre-chercheurs">
            <h2 id="titre-chercheurs">Chercheurs les plus actifs</h2>
            <?php if (empty($chercheurs)): ?>
                <p class="g-vide">Aucun chercheur n'a encore de projet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th scope="col">Chercheur</th><th scope="col" class="g-centre">Projets</th><th scope="col" class="g-centre">En cours</th>
                            <th scope="col" class="g-centre">Acceptés</th><th scope="col" class="g-centre">Réussite</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chercheurs as $chercheur): ?>
                            <?php $this->afficherChercheur($chercheur); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
<?php
    }

    // Une ligne de chercheur
    public function afficherChercheur($c)
    {
        $initiales = Composants::initiales($c['prenom'] . ' ' . $c['nom']);
        $reussite = ($c['decides'] > 0) ? round($c['acceptes'] * 100 / $c['decides']) . ' %' : '—';
?>
                        <tr>
                            <th scope="row"><span class="g-personne"><span class="g-initiales"><?= $initiales ?></span>
                                <?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></span></th>
                            <td class="g-centre"><?= $c['nb_projets'] ?></td>
                            <td class="g-centre"><?= (int) $c['en_cours'] ?></td>
                            <td class="g-centre"><?= (int) $c['acceptes'] ?></td>
                            <td class="g-centre"><strong><?= $reussite ?></strong></td>
                        </tr>
<?php
    }
}
