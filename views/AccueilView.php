<?php
class AccueilView {
    public function afficher($appels, $projets, $topPays, $chiffres, $resultats) {
        $titre = 'Plateforme nationale de suivi des projets universitaires';
        require 'views/gabarit/entete.php';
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
            <p class="chiffre"><strong><?= $chiffres['nb_projets'] ?></strong> projets acceptés</p>
            <p class="chiffre"><strong><?= $chiffres['nb_etablissements'] ?></strong> établissements</p>
            <p class="chiffre"><strong><?= $chiffres['nb_pays'] ?></strong> pays partenaires</p>
        </div>
    </section>

    <nav class="onglets">
        <div class="conteneur">
            <a href="#appels" class="onglet onglet-appels actif">Appels ouverts</a>
            <a href="#parcours" class="onglet onglet-parcours">Comment soumettre</a>
            <a href="#types" class="onglet onglet-types">Types de projets</a>
            <a href="#projets" class="onglet onglet-projets">Projets acceptés</a>
            <a href="#carte" class="onglet onglet-carte">Partenaires</a>
            <a href="#faq" class="onglet onglet-faq">Questions fréquentes</a>
        </div>
    </nav>

<!-- Dossier 1 : appels ouverts -->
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
                    <li class="appel">
                        <div class="appel-haut">
                            <h3><?= htmlspecialchars($appel['nom']) ?> <?= $appel['annee'] ?></h3>
                            <span class="appel-cloture">Clôture le <?= date('d/m/Y', strtotime($appel['date_cloture'])) ?></span>
                        </div>
                        <!-- pour préparer un projet, il faut être connecté -->
                        <p><?= htmlspecialchars($appel['description']) ?></p>
                        <a href="index.php?page=connexion" class="bouton bouton-peche">Préparer un projet</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<!-- Dossier 2 : comment soumettre -->
<section id="parcours" class="dossier dossier-parcours">
    <div class="conteneur">
        <h2 class="sr-only">Comment soumettre</h2>
        <p class="dossier-intro">Un projet passe par cinq étapes, toujours dans cet ordre.</p>
        <ol class="etapes">
            <li class="etape">
                <span class="etape-numero">1</span>
                <h3>Intention</h3>
                <p>Vous choisissez l'appel et annoncez votre projet.</p>
            </li>
            <li class="etape">
                <span class="etape-numero">2</span>
                <h3>Brouillon</h3>
                <p>Budget, dates, partenaires et documents.</p>
            </li>
            <li class="etape">
                <span class="etape-numero">3</span>
                <h3>Préparation</h3>
                <p>Le dossier est finalisé avant le dépôt.</p>
            </li>
            <li class="etape">
                <span class="etape-numero">4</span>
                <h3>Soumission</h3>
                <p>Déposé sur le portail, il n'est plus modifiable.</p>
            </li>
            <li class="etape">
                <span class="etape-numero">5</span>
                <h3>Décision</h3>
                <p>Accepté ou refusé, avec l'avis des évaluateurs.</p>
            </li>
        </ol>
    </div>
</section>

<!-- Dossier 3 : types de projets -->
<section id="types" class="dossier dossier-types">
    <div class="conteneur">
        <h2 class="sr-only">Types de projets</h2>
        <p class="dossier-intro">Chaque projet a une portée et une nature.</p>
        <div class="types-listes">
            <div class="types-ligne">
                <strong>Portée</strong>
                <a href="#projets" class="pastille">National</a>
                <a href="#projets" class="pastille">International</a>
            </div>
            <div class="types-ligne">
                <strong>Nature</strong>
                <a href="#projets" class="pastille">Recherche</a>
                <a href="#projets" class="pastille">Coopération</a>
                <a href="#projets" class="pastille">Mobilité</a>
                <a href="#projets" class="pastille">Formation</a>
            </div>
        </div>
    </div>
</section>

<!-- Dossier 4 : projets acceptés -->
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
                        <span>Annoncés le <?= date('d/m/Y', strtotime($resultat['date_resultats'])) ?></span>
                        <span class="resultat-nombre"><?= $resultat['nb_acceptes'] ?> projet(s) accepté(s)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<!-- Dossier 5 : partenaires -->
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

<!-- Dossier 6 : questions fréquentes -->
<section id="faq" class="dossier dossier-faq">
    <div class="conteneur">
        <h2>Questions fréquentes</h2>

        <div class="faq">
            <details class="question">
                <summary>Qui peut déposer un projet ?</summary>
                <p>Les chercheurs rattachés à un établissement universitaire, une fois leur compte validé.</p>
            </details>

            <details class="question">
                <summary>Comment créer un compte ?</summary>
                <p>Cliquez sur « Créer un compte », remplissez le formulaire, puis attendez la validation de votre compte.</p>
            </details>

            <details class="question">
                <summary>Qui valide mon compte ?</summary>
                <p>Le chercheur est validé par le gestionnaire de son établissement. Le gestionnaire est validé par l'administrateur du ministère.</p>
            </details>

            <details class="question">
                <summary>Comment participer à un appel ouvert ?</summary>
                <p>Connectez-vous, choisissez un appel ouvert et suivez les étapes du parcours présenté plus haut.</p>
            </details>

            <details class="question">
                <summary>Où voir les projets acceptés ?</summary>
                <p>Ils sont affichés publiquement dans la section « Projets acceptés » de cette page.</p>
            </details>
        </div>
    </div>
</section>

<?php
        $scripts = ['public/js/onglets.js'];
        require 'views/gabarit/pied.php';
    }
}