<?php
require_once 'views/Composants.php';
require_once 'views/AdminView.php';
require_once 'views/AvisView.php';

// La page « Causes d'échec ».
// « extends AdminView » : on récupère afficherListe() et afficherUneCarte().
// Elle utilise aussi le même CSS (t-) et le même JavaScript que le tableau de bord.
class CausesView extends AdminView
{
    // Le conseil affiché pour l'étape où le plus de projets s'arrêtent
    public $conseils = [
        'intention' => 'beaucoup d\'idées ne sont jamais commencées. Un rappel avant la clôture aiderait.',
        'draft' => 'la rédaction du dossier bloque les chercheurs. Une aide à la rédaction serait utile.',
        'preparation' => 'les dossiers sont presque prêts. Il faut les relancer avant la clôture.',
        'evaluation' => 'les dossiers partent, mais ne passent pas l\'évaluation. Il faut améliorer leur contenu.'
    ];

    // Les sujets des commentaires : les mêmes que dans le formulaire des évaluateurs
    public $sujets = [];

    // Les causes, plus celle des projets que personne n'a encore expliqués
    public $causes = Listes::CAUSES + ['inconnue' => 'Pas encore expliquée'];

    // Le constructeur s'exécute tout seul au moment du « new CausesView() »
    public function __construct()
    {
        $vueAvis = new AvisView();
        $this->sujets = $vueAvis->categories;
    }

    public function afficher($d)
    {
        $titre = 'Causes d\'échec';
        $styles = ['public/css/tableau-national.css', 'public/css/causes.css'];
        $scripts = ['public/js/ajax.js', 'public/js/tableau-national.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur t-page">
    <?php Composants::enTetePage($titre, 'Pourquoi des projets sont refusés ou ne sont jamais soumis.'); ?>
    <?php $this->afficherFiltres($d['filtres'], $d['listes']); ?>
    <div id="t-contenu">
        <?php $this->afficherContenu($d); ?>
    </div>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    public function afficherFiltres($f, $listes)
    {
?>
<form method="get" action="index.php" id="t-filtres" class="carte e-filtres">
    <input type="hidden" name="page" value="causes">
    <?php $this->afficherListe('annee', 'Année', 'Toutes', $listes['annee'], $f['annee']); ?>
    <?php $this->afficherListe('programme', 'Programme', 'Tous', $listes['programme'], $f['programme']); ?>
    <?php $this->afficherListe('etablissement', 'Établissement', 'Tous', $listes['etablissement'], $f['etablissement']); ?>
    <button type="submit" class="bouton-fonce" id="t-afficher">Afficher</button>
    <a href="index.php?page=causes" class="bouton-clair">Tout effacer</a>
</form>
<?php
    }

    // Tout ce qui change avec les filtres
    public function afficherContenu($d)
    {
        $echecs = $d['chiffres']['refuses'] + $d['chiffres']['jamais_soumis'];

        if ($echecs == 0) {
?>
<p class="t-vide">Aucun projet non abouti pour ces choix. Changez un filtre ou cliquez sur « Tout effacer ».</p>
<?php
        } else {
            $this->afficherResume($d['chiffres'], $echecs, $d['causes'][0]);
?>
<div class="t-ligne e-ligne-3-2">
    <?php $this->afficherCauses($d['causes'], $echecs); ?>
    <?php $this->afficherArrets($d['arrets']); ?>
</div>
<?php
            $this->afficherComparaison($d['comparaison'], $d['filtres'], $d['listes']);
        }
        $this->afficherAvis($d['avis'], $d['filtres'], $d['listes']);
    }

    // ---------- Les 4 cartes ----------

    public function afficherResume($c, $echecs, $premiere)
    {
        $termines = $echecs + $c['acceptes'];
?>
<div class="t-cartes">
    <?php $this->afficherUneCarte('Projets non aboutis', $echecs, 'sur ' . $termines . ' projets terminés'); ?>
    <?php $this->afficherUneCarte('Refusés', $c['refuses'], 'après l\'évaluation'); ?>
    <?php $this->afficherUneCarte('Jamais soumis', $c['jamais_soumis'], 'appel clos avant la soumission'); ?>
    <div class="carte t-carte">
        <span class="t-petit">Première cause</span>
        <span class="e-premiere"><?= $this->causes[$premiere['cause']] ?></span>
        <span class="t-petit"><?= Composants::pourcent($premiere['nombre'], $echecs) ?> des échecs</span>
    </div>
</div>
<?php
    }

    // ---------- Les causes les plus fréquentes ----------

    public function afficherCauses($causes, $echecs)
    {
        // La cause la plus fréquente a la barre la plus longue
        $maximum = max(array_column($causes, 'nombre'));
?>
<section class="carte t-bloc">
    <div>
        <h2>Causes les plus fréquentes</h2>
        <p class="t-petit">Classées de la plus à la moins fréquente.</p>
    </div>
    <div class="t-legende">
        <span><span class="t-carre e-refuse"></span>Refusés</span>
        <span><span class="t-carre e-jamais"></span>Jamais soumis</span>
    </div>
    <?php foreach ($causes as $cause): ?>
        <div class="e-cause">
            <span><?= $this->causes[$cause['cause']] ?></span>
            <span class="e-barre">
                <?php $this->afficherMorceau($cause['refuses'], $maximum, 'e-refuse', 'refusé(s)'); ?>
                <?php $this->afficherMorceau($cause['jamais_soumis'], $maximum, 'e-jamais', 'jamais soumis'); ?>
            </span>
            <strong><?= $cause['nombre'] ?></strong>
            <span class="t-petit"><?= Composants::pourcent($cause['nombre'], $echecs) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }

    // Un morceau de barre (rien du tout si le nombre est 0)
    public function afficherMorceau($nombre, $maximum, $classe, $mot)
    {
        if ($nombre == 0) {
            return;
        }
?>
<span class="<?= $classe ?>" style="width: <?= round($nombre * 100 / $maximum, 1) ?>%" title="<?= $nombre ?> <?= $mot ?>"></span>
<?php
    }

    // ---------- L'étape où les projets s'arrêtent ----------

    public function afficherArrets($arrets)
    {
        $maximum = max($arrets);
        // array_search donne la clé de cette valeur : l'étape qui a le plus grand nombre
        $pire = array_search($maximum, $arrets);
?>
<section class="carte t-bloc">
    <div>
        <h2>Étape où les projets s'arrêtent</h2>
        <p class="t-petit">Pour savoir quelle étape améliorer.</p>
    </div>
    <?php foreach ($arrets as $etape => $nombre): ?>
        <div class="t-barre">
            <span><?= Composants::nomEtape($etape) ?></span>
            <span class="e-barre"><span class="<?= $etape == $pire ? 'e-pire' : 'e-normal' ?>" style="width: <?= round($nombre * 100 / $maximum) ?>%"></span></span>
            <strong><?= $nombre ?></strong>
        </div>
    <?php endforeach; ?>
    <p class="e-conseil"><strong><?= Composants::nomEtape($pire) ?> :</strong> <?= $this->conseils[$pire] ?></p>
</section>
<?php
    }

    // ---------- La comparaison ----------

    public function afficherComparaison($lignes, $f, $listes)
    {
?>
<section class="carte t-bloc">
    <div class="t-bloc-haut">
        <div>
            <h2>Comparaison</h2>
            <p class="t-petit">Du taux d'échec le plus élevé au plus faible.</p>
        </div>
        <?php $this->afficherListe('par', 'Comparer les', '', $listes['par'], $f['par']); ?>
    </div>
    <div class="t-defile">
        <table class="t-tableau e-tableau">
            <?php Composants::enTetes([$f['par'] == 'programme' ? 'Programme' : 'Établissement', 'Terminés', 'Non aboutis', 'Taux d\'échec', 'Première cause']); ?>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($ligne['nom']) ?></strong></td>
                        <td><?= $ligne['termines'] ?></td>
                        <td><?= $ligne['echecs'] ?></td>
                        <td><?= round($ligne['taux']) ?> %</td>
                        <td><?= $this->causes[$ligne['cause']] ?? '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
    }

    // ---------- Les commentaires des évaluateurs ----------

    public function afficherAvis($avis, $f, $listes)
    {
?>
<section class="carte t-bloc">
    <div class="t-bloc-haut">
        <div>
            <h2>Commentaires des évaluateurs</h2>
            <p class="t-petit">Les 10 dernières remarques reçues avec les décisions.</p>
        </div>
        <?php $this->afficherListe('sujet', 'Sujet', 'Tous', $listes['sujet'], $f['sujet']); ?>
    </div>
    <?php if (count($avis) == 0): ?>
        <p class="t-petit">Aucun commentaire pour ces choix.</p>
    <?php endif; ?>
    <?php foreach ($avis as $a): ?>
        <div class="e-avis">
            <div class="t-bloc-haut">
                <strong><?= $this->sujets[$a['categorie']] ?></strong>
                <span class="t-petit"><?= Composants::date($a['date_commentaire']) ?></span>
            </div>
            <p><?= nl2br(htmlspecialchars($a['texte'])) ?></p>
            <?php if ($a['recommandation'] != ''): ?>
                <p><strong>Recommandation :</strong> <?= nl2br(htmlspecialchars($a['recommandation'])) ?></p>
            <?php endif; ?>
            <a href="index.php?page=national-projet&id=<?= $a['id_projet'] ?>" class="t-lien"><?= htmlspecialchars($a['titre']) ?></a>
        </div>
    <?php endforeach; ?>
</section>
<?php
    }
}
