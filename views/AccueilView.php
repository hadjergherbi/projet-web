<?php
require_once 'views/Composants.php';
class AccueilView
{
    public function afficher($appels, $projets, $topPays, $chiffres, $resultats)
    {
        $titre = 'Plateforme nationale de suivi des projets universitaires';
        require 'views/gabarit/entete.php';

        $this->afficherPresentation($chiffres);
        $this->afficherOnglets();
        $this->afficherAppels($appels);
        $this->afficherParcours();
        $this->afficherTypes();
        $this->afficherProjets($projets, $resultats);
        $this->afficherPartenaires($topPays);
        $this->afficherQuestions();

        $scripts = ['public/js/onglets.js'];
        require 'views/gabarit/pied.php';
    }

    // En-tête de la page : grand titre et chiffres
    public function afficherPresentation($chiffres)
    {
?>

    <section class="conteneur presentation">
        <div class="presentation-texte">
            <h1>Chaque projet universitaire a son dossier. Suivez-le jusqu'à la décision.</h1>
            <p class="presentation-intro">Consultez les appels ouverts, préparez votre dossier avec vos partenaires et suivez votre soumission jusqu'au résultat.</p>
            <div class="boutons">
                <a href="#appels" class="bouton bouton-plein">Voir les appels ouverts</a>
                <a href="#parcours" class="bouton bouton-vide">Comment soumettre un projet</a>
            </div>
        </div>
        <div class="chiffres">
            <?php $this->afficherChiffre($chiffres['nb_projets'], 'projets acceptés'); ?>
            <?php $this->afficherChiffre($chiffres['nb_etablissements'], 'établissements'); ?>
            <?php $this->afficherChiffre($chiffres['nb_pays'], 'pays partenaires'); ?>
        </div>
    </section>
<?php
    }

    // Un chiffre clé (sert pour les trois chiffres)
    public function afficherChiffre($nombre, $texte)
    {
?>
            <p class="chiffre"><strong><?= $nombre ?></strong> <?= $texte ?></p>
<?php
    }

    // La barre d'onglets qui mène aux sections
    public function afficherOnglets()
    {
        // lien => [classe, texte]
        $onglets = [
            'appels' => ['onglet-appels actif', 'Appels ouverts'],
            'parcours' => ['onglet-parcours', 'Comment soumettre'],
            'types' => ['onglet-types', 'Types de projets'],
            'projets' => ['onglet-projets', 'Projets acceptés'],
            'carte' => ['onglet-carte', 'Partenaires'],
            'faq' => ['onglet-faq', 'Questions fréquentes']
        ];
?>

    <nav class="onglets">
        <div class="conteneur">
            <?php foreach ($onglets as $lien => $onglet): ?>
                <a href="#<?= $lien ?>" class="onglet <?= $onglet[0] ?>"><?= $onglet[1] ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
<?php
    }

    // Dossier 1 : appels ouverts
    public function afficherAppels($appels)
    {
?>

<section id="appels" class="dossier dossier-appels">
    <div class="conteneur">
        <h2 class="sr-only">Appels ouverts</h2>
        <p class="dossier-intro">Les appels dont la date limite n'est pas encore passée, la plus proche en premier.</p>

        <?php if (empty($appels)) : ?>
            <div class="vide">
                <h3>Aucun appel ouvert pour le moment</h3>
                <p>Les prochains appels apparaîtront ici dès leur ouverture.</p>
            </div>
        <?php else : ?>
            <ul class="appels">
                <?php foreach ($appels as $appel) : ?>
                    <?php $this->afficherAppel($appel); ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php
    }

    // Un appel ouvert
    public function afficherAppel($appel)
    {
?>
                    <li class="appel">
                        <div class="appel-haut">
                            <h3><?= htmlspecialchars($appel['nom']) ?> <?= $appel['annee'] ?></h3>
                            <span class="appel-cloture">Clôture le <?= Composants::date($appel['date_cloture']) ?></span>
                        </div>
                        <!-- pour préparer un projet, il faut être connecté -->
                        <p><?= htmlspecialchars((string) $appel['description']) ?></p>
                        <a href="index.php?page=connexion" class="bouton bouton-peche">Préparer un projet</a>
                    </li>
<?php
    }

    // Dossier 2 : comment soumettre
    public function afficherParcours()
    {
        $etapes = [
            ['Intention', 'Vous choisissez l\'appel et annoncez votre projet.'],
            ['Brouillon', 'Budget, dates, partenaires et documents.'],
            ['Préparation', 'Le dossier est finalisé avant le dépôt.'],
            ['Soumission', 'Déposé sur le portail, il n\'est plus modifiable.'],
            ['Décision', 'Accepté ou refusé, avec l\'avis des évaluateurs.']
        ];
?>

<section id="parcours" class="dossier dossier-parcours">
    <div class="conteneur">
        <h2 class="sr-only">Comment soumettre</h2>
        <p class="dossier-intro">Un projet passe par cinq étapes, toujours dans cet ordre.</p>
        <ol class="etapes">
            <?php foreach ($etapes as $i => $etape): ?>
                <li class="etape">
                    <span class="etape-numero"><?= $i + 1 ?></span>
                    <h3><?= $etape[0] ?></h3>
                    <p><?= $etape[1] ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php
    }

    // Dossier 3 : types de projets
    public function afficherTypes()
    {
?>

<section id="types" class="dossier dossier-types">
    <div class="conteneur">
        <h2 class="sr-only">Types de projets</h2>
        <p class="dossier-intro">Chaque projet a une portée et une nature.</p>
        <div class="types-listes">
            <?php $this->afficherLigneType('Portée', ['National', 'International']); ?>
            <?php $this->afficherLigneType('Nature', ['Recherche', 'Coopération', 'Mobilité', 'Formation']); ?>
        </div>
    </div>
</section>
<?php
    }

    // Une ligne de pastilles (sert pour la portée et la nature)
    public function afficherLigneType($nom, $valeurs)
    {
?>
            <div class="types-ligne">
                <strong><?= $nom ?></strong>
                <?php foreach ($valeurs as $valeur): ?>
                    <a href="#projets" class="pastille"><?= $valeur ?></a>
                <?php endforeach; ?>
            </div>
<?php
    }

    // Dossier 4 : projets acceptés et résultats publiés
    public function afficherProjets($projets, $resultats)
    {
?>

<section id="projets" class="dossier dossier-projets">
    <div class="conteneur">
        <h2 class="sr-only">Projets acceptés</h2>
        <p class="dossier-intro">Les projets acceptés</p>

        <?php if (empty($projets)): ?>
            <p class="vide">Aucun projet accepté pour le moment.</p>
        <?php else: ?>
            <div class="projets">
                <?php foreach ($projets as $projet): ?>
                    <article class="projet">
                        <h3><?= htmlspecialchars($projet['titre']) ?></h3>
                        <p><?= htmlspecialchars($projet['etablissement']) ?>, <?= htmlspecialchars($projet['ville']) ?></p>
                        <p class="projet-programme"><?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3 class="sous-titre">Résultats publiés</h3>

        <?php if (empty($resultats)): ?>
            <p class="vide">Aucun résultat publié pour le moment.</p>
        <?php else: ?>
            <ul class="resultats">
                <?php foreach ($resultats as $resultat): ?>
                    <li class="resultat">
                        <span class="resultat-nom"><?= htmlspecialchars($resultat['nom']) ?> <?= $resultat['annee'] ?></span>
                        <span>Annoncés le <?= Composants::date($resultat['date_resultats']) ?></span>
                        <span class="resultat-nombre"><?= $resultat['nb_acceptes'] ?> projet(s) accepté(s)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php
    }

    // Dossier 5 : pays partenaires
    public function afficherPartenaires($topPays)
    {
?>

<section id="carte" class="dossier dossier-carte">
    <div class="conteneur">
        <h2 class="sr-only">Partenaires</h2>
        <p class="dossier-intro">Les 5 pays avec lesquels nos établissements ont mené le plus de projets acceptés.</p>

        <?php if (empty($topPays)): ?>
            <p class="vide">Aucun partenaire pour le moment.</p>
        <?php else: ?>
            <ol class="pays">
                <?php foreach ($topPays as $pays): ?>
                    <li class="pays-ligne">
                        <span class="pays-nom"><?= htmlspecialchars($pays['nom']) ?></span>
                        <span class="pays-nombre"><?= $pays['nb_projets'] ?> projet(s)</span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</section>
<?php
    }

    // Dossier 6 : questions fréquentes
    public function afficherQuestions()
    {
        $questions = [
            ['Qui peut déposer un projet ?', 'Les chercheurs rattachés à un établissement universitaire, une fois leur compte validé.'],
            ['Comment créer un compte ?', 'Cliquez sur « Créer un compte », remplissez le formulaire, puis attendez la validation de votre compte.'],
            ['Qui valide mon compte ?', 'Le chercheur est validé par le gestionnaire de son établissement. Le compte du gestionnaire est créé par le ministère.'],
            ['Comment participer à un appel ouvert ?', 'Connectez-vous, choisissez un appel ouvert et suivez les étapes du parcours présenté plus haut.'],
            ['Où voir les projets acceptés ?', 'Ils sont affichés publiquement dans la section « Projets acceptés » de cette page.']
        ];
?>

<section id="faq" class="dossier dossier-faq">
    <div class="conteneur">
        <h2>Questions fréquentes</h2>

        <div class="faq">
            <?php foreach ($questions as $question): ?>
                <details class="question">
                    <summary><?= $question[0] ?></summary>
                    <p><?= $question[1] ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
    }
}
