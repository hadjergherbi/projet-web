<?php
require_once 'views/Composants.php';
require_once 'views/AvisView.php';

class ProjetView
{
    // Les 6 étapes du parcours guidé : titre et petite explication
    public $etapes = [
        ['Commencer la rédaction', 'Passer le projet en Draft'],
        ['Compléter le dossier', 'Titre, type, budget et dates'],
        ['Ajouter les partenaires et les documents', 'Ceux qui sont associés au projet'],
        ['Déposer et déclarer la soumission', 'Sur le portail du programme'],
        ['Attendre l\'évaluation', 'Automatique après la clôture'],
        ['Enregistrer la décision', 'Accepté ou refusé']
    ];

    public function afficher($projet, $details, $dossier, $etat, $erreurs, $message)
    {
        $titre = $projet['titre'];
        $styles = ['public/css/projet.css', 'public/css/avis.css'];
        $scripts = ['public/js/projet.js'];

        // L'étape du guide où se trouve le chercheur (de 0 à 6 ; 6 = tout est fini)
        $actuelle = $this->etapeActuelle($projet);

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur fiche">

    <?php if ($etat['gestionnaire']): ?>
        <a href="index.php?page=gestion-projets" class="retour">← Projets de l'établissement</a>
    <?php else: ?>
        <a href="index.php?page=mes-projets" class="retour">← Mes projets et intentions</a>
    <?php endif; ?>

    <?php $this->afficherEntete($projet); ?>

    <?php if ($etat['gestionnaire']): ?>
        <p class="encadre"><strong>Vous avez ajouté ce projet pour <?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?>.</strong>
            Vous pouvez le compléter à sa place. Cette personne peut aussi le continuer depuis son espace.</p>
    <?php endif; ?>

    <?php Composants::reussite($message); ?>

    <div class="fiche-colonnes">
        <div class="fiche-principale">
            <?php
            if ($etat['nonConcretise']) {
                // Appel clôturé sans soumission : une seule chose à faire
                $this->afficherJustification($projet, $erreurs['etape'] ?? '');
            } elseif ($projet['archive'] == 1) {
                $this->afficherCarteFin(($details['cause']['nature'] ?? '') == 'abandon' ? 'Projet abandonné' : 'Projet archivé : non concrétisé',
                    $this->texteCause('Raison', $details['cause']), false);
                if ($etat['reprenable']) {
                    $this->afficherRetour($projet, 'reprendre', 'L\'appel est ouvert jusqu\'au ' . Composants::date($projet['date_cloture']) . '.', 'Reprendre le projet');
                }
            } else {
                $this->afficherProgression($actuelle);
                $this->afficherGuide($projet, $details, $dossier, $etat, $erreurs, $actuelle);
                if ($etat['modifiable']) {
                    $this->afficherAbandon($projet, $erreurs['abandon'] ?? '');
                }
                if ($etat['decide']) {
                    $this->afficherRetour($projet, 'corriger', 'La décision enregistrée est fausse ?', 'Corriger la décision');
                }
            }
            ?>
        </div>

        <aside class="fiche-cote">
            <?php if (!$etat['gestionnaire']): ?>
                <?php $this->afficherAide($projet, $details['demandes'], $erreurs['besoin'] ?? ''); ?>
            <?php endif; ?>
            <?php $this->afficherAvis($projet, $details['avis'], $details['saisieAvis']); ?>
            <?php $this->afficherHistorique($details['historique']); ?>
        </aside>
    </div>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // ==================== Où en est le chercheur ? ====================

    // Renvoie le numéro de l'étape du guide à faire maintenant
    public function etapeActuelle($projet)
    {
        $etape = $projet['etape_actuelle'];

        // En Draft, on regarde ce qui est déjà rempli
        if ($etape == 'draft') {
            return ($this->champsRemplis($projet) < 5) ? 1 : 2;
        }
        $numeros = ['intention' => 0, 'preparation' => 3, 'soumission' => 4, 'evaluation' => 5, 'accepte' => 6, 'refuse' => 6];
        return $numeros[$etape];
    }

    // Combien des 5 champs du dossier sont remplis
    public function champsRemplis($projet)
    {
        $champs = [$projet['portee'], $projet['type'], $projet['budget'], $projet['date_debut'], $projet['date_fin']];
        // array_filter garde seulement les valeurs qui passent le test
        return count(array_filter($champs, fn($champ) => $champ !== null && $champ !== ''));
    }

    // ==================== Haut de page ====================

    // Titre, programme, clôture (avec le compte à rebours) et état du projet
    public function afficherEntete($projet)
    {
        if ($projet['archive'] == 1) {
            $libelle = 'Archivé';
            $couleur = '#78716C';
        } else {
            $libelle = Composants::nomEtape($projet['etape_actuelle']);
            $couleur = Composants::couleurEtape($projet['etape_actuelle']);
        }

        // Nombre de jours avant la clôture de l'appel
        $jours = Composants::joursRestants($projet['date_cloture']);
?>
    <div class="page-haut">
        <div>
            <h1><?= htmlspecialchars($projet['titre']) ?></h1>
            <p class="page-sous-titre">
                <?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?>
                · Clôture de l'appel le <?= Composants::date($projet['date_cloture']) ?>
                <?php if ($jours >= 0): ?>
                    · <strong class="compte-rebours">J-<?= $jours ?></strong>
                <?php else: ?>
                    · appel clôturé
                <?php endif; ?>
            </p>
        </div>
        <?php Composants::pastilleEtat($libelle, $couleur); ?>
    </div>
<?php
    }

    // La barre « Étape 3 sur 6 : … » avec le pourcentage
    public function afficherProgression($actuelle)
    {
        $pourcentage = round($actuelle * 100 / 6);

        if ($actuelle >= 6) {
            $texte = 'Parcours terminé';
        } else {
            $texte = 'Étape ' . ($actuelle + 1) . ' sur 6 : ' . $this->etapes[$actuelle][0];
        }
?>
    <div class="carte progression">
        <div class="progression-texte">
            <p><?= $texte ?></p>
            <div class="progression-barre" aria-hidden="true">
                <span style="width: <?= $pourcentage ?>%"></span>
            </div>
        </div>
        <span class="progression-nombre"><?= $pourcentage ?> %</span>
    </div>
<?php
    }

    // ==================== Le parcours guidé ====================

    public function afficherGuide($projet, $details, $dossier, $etat, $erreurs, $actuelle)
    {
?>
    <section aria-labelledby="titre-guide">
        <h2 id="titre-guide" class="guide-titre">Votre parcours, étape par étape</h2>
        <ol class="guide">
            <?php foreach ($this->etapes as $numero => $textes): ?>
                <?php $this->afficherEtape($numero, $projet, $details, $dossier, $etat, $erreurs, $actuelle); ?>
            <?php endforeach; ?>
        </ol>

        <?php if ($projet['etape_actuelle'] == 'accepte'): ?>
            <?php $this->afficherCarteFin('Projet accepté', 'Félicitations, la décision du programme est enregistrée.', true); ?>
        <?php elseif ($projet['etape_actuelle'] == 'refuse'): ?>
            <?php $this->afficherCarteFin('Projet refusé', $this->texteCause('Cause', $details['cause'])
                . ' Les avis des évaluateurs peuvent vous aider pour un prochain appel.', false); ?>
        <?php endif; ?>
    </section>
<?php
    }

    // Une étape du guide : numéro (ou ✓), titre, explication, état, et son contenu si elle est ouverte
    public function afficherEtape($numero, $projet, $details, $dossier, $etat, $erreurs, $actuelle)
    {
        $fait = $numero < $actuelle;
        $ici = $numero == $actuelle;
        // Les étapes 2 et 3 (dossier, partenaires et documents) restent modifiables jusqu'à la soumission
        $modifiable = $fait && $etat['modifiable'] && ($numero == 1 || $numero == 2);
        $ouvert = $ici || ($modifiable && $etat['ouvrir'] == $numero);

        if ($ici) {
            $classe = 'etape-ici';
            $mention = 'À faire maintenant';
        } elseif ($fait) {
            $classe = 'etape-faite';
            $mention = $modifiable ? 'Fait · Modifier' : 'Fait';
        } else {
            $classe = 'etape-avenir';
            $mention = 'À venir';
        }
?>
            <li class="guide-etape <?= $classe ?>">
                <?php if ($modifiable): ?>
                    <button type="button" class="etape-haut etape-bouton" data-etape="<?= $numero ?>"
                            aria-expanded="<?= $ouvert ? 'true' : 'false' ?>" aria-controls="contenu-<?= $numero ?>">
                        <?php $this->afficherTitreEtape($numero, $fait, $mention); ?>
                    </button>
                <?php else: ?>
                    <div class="etape-haut"><?php $this->afficherTitreEtape($numero, $fait, $mention); ?></div>
                <?php endif; ?>

                <!-- Une étape faite mais modifiable a son contenu caché : « Modifier » l'ouvre -->
                <?php if ($ici || $modifiable): ?>
                    <div class="etape-contenu" id="contenu-<?= $numero ?>" <?php if (!$ouvert): ?>hidden<?php endif; ?>>
                        <?php $this->afficherContenu($numero, $projet, $details, $dossier, $etat, $erreurs); ?>
                    </div>
                <?php endif; ?>
            </li>
<?php
    }

    public function afficherTitreEtape($numero, $fait, $mention)
    {
?>
                        <span class="etape-rond" aria-hidden="true"><?= $fait ? '✓' : $numero + 1 ?></span>
                        <span class="etape-textes">
                            <span class="etape-nom"><?= $this->etapes[$numero][0] ?></span>
                            <span class="etape-resume"><?= $this->etapes[$numero][1] ?></span>
                        </span>
                        <span class="etape-mention"><?= $mention ?></span>
<?php
    }

    // Chaque numéro d'étape a sa méthode
    public function afficherContenu($numero, $projet, $details, $dossier, $etat, $erreurs)
    {
        switch ($numero) {
            case 0: $this->contenuRedaction($projet); break;
            case 1: $this->contenuDossier($projet, $dossier, $erreurs['dossier'] ?? ''); break;
            case 2: $this->contenuAssocies($projet, $details, $erreurs); break;
            case 3: $this->contenuSoumission($projet, $erreurs['etape'] ?? ''); break;
            case 4: $this->contenuAttente($projet); break;
            case 5: $this->contenuDecision($projet, $erreurs['etape'] ?? ''); break;
        }
    }

    // ---------- Contenu des étapes ----------

    // Le bouton vert qui fait passer le projet à une autre étape (petit formulaire POST)
    public function boutonEtape($projet, $etape, $libelle, $classe = 'bouton-vert')
    {
?>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>">
                            <input type="hidden" name="action" value="aller">
                            <button type="submit" name="etape" value="<?= $etape ?>" class="<?= $classe ?>"><?= $libelle ?></button>
                        </form>
<?php
    }

    // Étape 1
    public function contenuRedaction($projet)
    {
?>
                        <p>Votre intention est déclarée auprès du ministère. Quand vous commencez à rédiger le dossier,
                           passez à l'étape suivante : le projet passera en <strong>Draft</strong>.</p>
                        <?php $this->boutonEtape($projet, 'draft', 'Je commence la rédaction'); ?>
<?php
    }

    // Étape 2
    public function contenuDossier($projet, $dossier, $erreur)
    {
?>
                        <p>Vous pourrez modifier ces informations jusqu'à la soumission.
                           Remplissez tous les champs pour passer à la suite.</p>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" novalidate>
                            <input type="hidden" name="action" value="dossier">
                            <div class="dossier-grille">
                                <?php $this->afficherSaisie('titre', 'Titre du projet', 'text', $dossier['titre'], ''); ?>
                                <?php $this->afficherListe('portee', 'National ou international', Listes::PORTEES, $dossier['portee']); ?>
                                <?php $this->afficherListe('type', 'Type de projet', Listes::TYPES, $dossier['type']); ?>
                                <?php $this->afficherSaisie('budget', 'Budget demandé (DA)', 'number', $dossier['budget'], 'En dinars, sans espaces'); ?>
                                <?php $this->afficherSaisie('date_debut', 'Date de début prévue', 'date', $dossier['date_debut'], ''); ?>
                                <?php $this->afficherSaisie('date_fin', 'Date de fin prévue', 'date', $dossier['date_fin'], ''); ?>
                            </div>
                            <p class="note">Rempli automatiquement : programme <?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?>,
                                <?= htmlspecialchars($projet['etablissement']) ?>, région <?= htmlspecialchars($projet['region']) ?>,
                                porteur <?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?>.</p>
                            <?php $this->afficherErreur($erreur); ?>
                            <button type="submit" class="bouton-vert">Enregistrer et continuer</button>
                        </form>
<?php
    }

    // Étape 3 : les partenaires, puis les documents
    public function contenuAssocies($projet, $details, $erreurs)
    {
?>
                        <h3>Partenaires</h3>
                        <?php $this->afficherPartenaires($projet, $details['partenaires']); ?>
                        <?php $this->afficherAjoutPartenaire($projet, $details, $erreurs['partenaire'] ?? ''); ?>

                        <h3 class="coupure">Documents associés</h3>
                        <ul class="liste-lignes">
                            <?php foreach ($details['documents'] as $document): ?>
                                <?php $this->afficherDocument($projet, $document); ?>
                            <?php endforeach; ?>
                        </ul>
                        <?php $this->afficherAjoutDocument($projet, $erreurs['document'] ?? ''); ?>

                        <?php if ($projet['etape_actuelle'] == 'draft'): ?>
                            <div class="coupure">
                                <?php $this->boutonEtape($projet, 'preparation', 'Le dossier est prêt : passer en Préparation'); ?>
                            </div>
                        <?php endif; ?>
<?php
    }

    // Étape 4
    public function contenuSoumission($projet, $erreur)
    {
?>
                        <ol class="consignes">
                            <li>Déposez votre dossier sur le <strong>portail du programme <?= htmlspecialchars($projet['programme']) ?></strong>,
                                avant le <?= Composants::date($projet['date_cloture']) ?>.</li>
                            <li>Revenez ici et indiquez la date à laquelle vous l'avez déposé.</li>
                        </ol>
                        <p class="avertissement">Après cette déclaration, le projet est verrouillé : le dossier ne pourra plus être modifié.</p>

                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="etape-form">
                            <input type="hidden" name="action" value="soumettre">
                            <label for="date_soumission">Date de dépôt sur le portail</label>
                            <input type="date" id="date_soumission" name="date_soumission" max="<?= date('Y-m-d') ?>">
                            <?php $this->afficherErreur($erreur); ?>
                            <button type="submit" class="bouton-vert">Déclarer la soumission</button>
                        </form>

                        <div class="retour-etape">
                            <?php $this->boutonEtape($projet, 'draft', 'Revenir en Draft pour modifier', 'lien-retour'); ?>
                        </div>
<?php
    }

    // Étape 5
    public function contenuAttente($projet)
    {
?>
                        <p>Rien à faire pour l'instant. Le projet passera automatiquement en <strong>Évaluation</strong>
                           le lendemain de la clôture de l'appel (<?= Composants::date($projet['date_cloture']) ?>).</p>
<?php
    }

    // Étape 6
    public function contenuDecision($projet, $erreur)
    {
?>
                        <p>Le programme vous a communiqué son résultat ? Enregistrez-le ici.</p>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="etape-form">
                            <input type="hidden" name="action" value="decider">

                            <fieldset class="choix-decision">
                                <legend>Décision du programme</legend>
                                <label><input type="radio" name="decision" value="accepte" id="radio-accepte"> Accepté</label>
                                <label><input type="radio" name="decision" value="refuse" id="radio-refuse"> Refusé</label>
                            </fieldset>

                            <div id="zone-refus" hidden>
                                <?php $this->afficherChoixCause('Cause du refus', 'Choisir une cause'); ?>
                                <?php $this->afficherPrecisions(); ?>
                            </div>

                            <?php $this->afficherErreur($erreur); ?>
                            <button type="submit" class="bouton-vert">Enregistrer la décision</button>
                        </form>
<?php
    }

    // ==================== Cartes spéciales ====================

    // Carte de fin : accepté, refusé ou archivé
    public function afficherCarteFin($titreCarte, $texte, $succes)
    {
?>
        <div class="carte carte-fin <?= $succes ? 'carte-fin-ok' : '' ?>">
            <p class="carte-fin-titre"><?= $titreCarte ?></p>
            <p><?= $texte ?></p>
        </div>
<?php
    }

    // Appel clôturé sans soumission : la raison, puis archivage
    public function afficherJustification($projet, $erreur)
    {
?>
        <section class="carte carte-justif" aria-labelledby="titre-justif">
            <p class="etape-sur">Action attendue</p>
            <h2 id="titre-justif">Justifier la non-soumission</h2>
            <p>L'appel est clôturé et le projet n'a pas été soumis. Expliquez pourquoi : le projet sera ensuite archivé.</p>
            <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="etape-form">
                <input type="hidden" name="action" value="justifier">
                <?php $this->afficherChoixCause('Raison principale', 'Choisir une raison'); ?>
                <?php $this->afficherPrecisions(); ?>
                <?php $this->afficherErreur($erreur); ?>
                <button type="submit" class="bouton-vert">Enregistrer et archiver le projet</button>
            </form>
        </section>
<?php
    }

    // « Cause : Budget. Précisions… »
    public function texteCause($mot, $cause)
    {
        if (!$cause) {
            return '';
        }
        $texte = $mot . ' : ' . Listes::CAUSES[$cause['type_cause']] . '.';
        if ($cause['commentaire'] != '') {
            $texte .= ' ' . htmlspecialchars($cause['commentaire']);
        }
        return $texte;
    }

    // ==================== Petits morceaux de formulaire ====================

    // Une liste déroulante (portée, type, pays)
    public function afficherListe($id, $etiquette, $options, $valeur, $invite = 'Non renseigné')
    {
?>
                                <div class="champ-fiche">
                                    <label for="<?= $id ?>"><?= $etiquette ?></label>
                                    <select id="<?= $id ?>" name="<?= $id ?>">
                                        <?php Composants::options($options, $valeur, $invite); ?>
                                    </select>
                                </div>
<?php
    }

    // Une zone de saisie (titre, budget, dates), avec une petite aide facultative
    public function afficherSaisie($id, $etiquette, $type, $valeur, $aide)
    {
?>
                                <div class="champ-fiche">
                                    <label for="<?= $id ?>"><?= $etiquette ?></label>
                                    <input type="<?= $type ?>" id="<?= $id ?>" name="<?= $id ?>" value="<?= htmlspecialchars($valeur) ?>"
                                           <?php if ($type == 'number'): ?>min="0" step="1"<?php endif; ?>>
                                    <?php if ($aide != ''): ?>
                                        <span class="champ-aide"><?= $aide ?></span>
                                    <?php endif; ?>
                                </div>
<?php
    }

    // La liste déroulante des causes (refus, non-soumission et abandon)
    public function afficherChoixCause($etiquette, $invite)
    {
?>
                <label for="type_cause"><?= $etiquette ?></label>
                <select id="type_cause" name="type_cause">
                    <?php Composants::options(Listes::CAUSES, '', $invite); ?>
                </select>
<?php
    }

    // Les précisions facultatives
    public function afficherPrecisions()
    {
?>
                <label for="commentaire">Précisions (facultatif)</label>
                <textarea id="commentaire" name="commentaire" rows="3"></textarea>
<?php
    }

    // Le message d'erreur sous un formulaire
    public function afficherErreur($erreur)
    {
        if ($erreur != '') {
?>
                <p class="erreur" role="alert"><?= $erreur ?></p>
<?php
        }
    }

    // ==================== Documents et partenaires ====================

    // Une ligne de document : nom, taille, télécharger, supprimer
    public function afficherDocument($projet, $document)
    {
        $lien = 'index.php?page=projet&id=' . $projet['id_projet'] . '&telecharger=' . $document['id_document'];
?>
                                <li>
                                    <span class="ligne-titre"><?= htmlspecialchars($document['nom_fichier']) ?></span>
                                    <span class="ligne-detail"><?= $this->tailleLisible($document['taille']) ?></span>
                                    <span class="ligne-actions">
                                        <a href="<?= $lien ?>" class="bouton-petit">Télécharger</a>
                                        <?php $this->boutonRetirer($projet, 'supprimer_document', 'id_document', $document['id_document'], 'Supprimer'); ?>
                                    </span>
                                </li>
<?php
    }

    // Le petit bouton rouge d'une ligne (sert pour les documents et pour les partenaires)
    public function boutonRetirer($projet, $action, $champ, $id, $texte)
    {
?>
                                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>">
                                            <input type="hidden" name="action" value="<?= $action ?>">
                                            <input type="hidden" name="<?= $champ ?>" value="<?= $id ?>">
                                            <button type="submit" class="bouton-petit bouton-retirer"><?= $texte ?></button>
                                        </form>
<?php
    }

    // Un seul bouton : choisir un fichier l'envoie tout de suite (voir projet.js)
    // enctype="multipart/form-data" est obligatoire pour envoyer un fichier
    public function afficherAjoutDocument($projet, $erreur)
    {
?>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>"
                              enctype="multipart/form-data" class="ajout-document">
                            <input type="hidden" name="action" value="document">
                            <input type="file" id="fichier" name="fichier" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                            <label for="fichier" class="bouton-clair">Ajouter un document</label>
                            <span>PDF, Word, Excel, PNG ou JPG, 5 Mo au maximum</span>
                        </form>
                        <?php $this->afficherErreur($erreur); ?>
<?php
    }

    // 245760 -> « 240 Ko »
    public function tailleLisible($octets)
    {
        if ($octets >= 1024 * 1024) {
            return round($octets / (1024 * 1024), 1) . ' Mo';
        }
        return max(1, round($octets / 1024)) . ' Ko';
    }

    public function afficherPartenaires($projet, $partenaires)
    {
?>
                        <?php if (empty($partenaires)): ?>
                            <p class="vide-fiche">Aucun partenaire pour ce projet.</p>
                        <?php endif; ?>
                        <ul class="liste-lignes">
                            <?php foreach ($partenaires as $partenaire): ?>
                                <li>
                                    <span class="ligne-titre"><?= htmlspecialchars($partenaire['nom']) ?></span>
                                    <span class="ligne-detail"><?= htmlspecialchars($partenaire['ville']) ?>, <?= htmlspecialchars($partenaire['pays']) ?></span>
                                    <?php if ($partenaire['verifie'] == 0): ?>
                                        <span class="badge badge-attente">À vérifier par le ministère</span>
                                    <?php endif; ?>
                                    <span class="ligne-actions">
                                        <?php $this->boutonRetirer($projet, 'retirer_partenaire', 'id_partenaire', $partenaire['id_partenaire'], 'Retirer'); ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
<?php
    }

    // Le pays, puis le partenaire. projet.js garde seulement les partenaires du pays choisi,
    // et montre le nom et la ville si le partenaire n'est pas dans la liste.
    public function afficherAjoutPartenaire($projet, $details, $erreur)
    {
        $saisi = $details['partenaireSaisi'];
        $pays = array_column($details['pays'], 'nom', 'id_pays');
?>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>">
                            <input type="hidden" name="action" value="partenaire">
                            <div class="dossier-grille">
                                <?php $this->afficherListe('id_pays', 'Pays', $pays, $saisi['id_pays'], 'Choisir un pays'); ?>
                                <div class="champ-fiche">
                                    <label for="id_partenaire">Partenaire</label>
                                    <select id="id_partenaire" name="id_partenaire">
                                        <option value="">Choisir un partenaire</option>
                                        <?php foreach ($details['tousPartenaires'] as $p): ?>
                                            <option value="<?= $p['id_partenaire'] ?>" data-pays="<?= $p['id_pays'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                                        <?php endforeach; ?>
                                        <option value="nouveau" <?php if ($saisi['id_partenaire'] == 'nouveau'): ?>selected<?php endif; ?>>Il n'est pas dans la liste</option>
                                    </select>
                                </div>
                            </div>
                            <div class="dossier-grille" id="zone-nouveau" hidden>
                                <?php $this->afficherSaisie('nom', 'Nom du partenaire', 'text', $saisi['nom'], ''); ?>
                                <?php $this->afficherSaisie('ville', 'Ville', 'text', $saisi['ville'], ''); ?>
                            </div>
                            <?php $this->afficherErreur($erreur); ?>
                            <button type="submit" class="bouton-clair">Ajouter ce partenaire</button>
                        </form>
<?php
    }

    // ==================== Revenir en arrière, ou abandonner ====================

    // Une phrase et un bouton : corriger la décision, ou reprendre un projet abandonné
    public function afficherRetour($projet, $action, $texte, $bouton)
    {
?>
        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="ligne-choix">
            <input type="hidden" name="action" value="<?= $action ?>">
            <span><?= $texte ?></span>
            <button type="submit" class="bouton-clair"><?= $bouton ?></button>
        </form>
<?php
    }


    // <details> : le bouton ouvre le formulaire, sans JavaScript
    public function afficherAbandon($projet, $erreur)
    {
        $page = 'index.php?page=projet&id=' . $projet['id_projet'];
?>
        <details class="abandon" <?php if ($erreur != ''): ?>open<?php endif; ?>>
            <summary><span>Vous ne voulez plus continuer ce projet ?</span> <span class="bouton-clair">Abandonner le projet</span></summary>
            <form method="post" action="<?= $page ?>" class="carte etape-form">
                <input type="hidden" name="action" value="abandonner">
                <h3>Abandonner ce projet</h3>
                <p>Il sera archivé : vous pourrez toujours le consulter, mais plus le modifier.</p>
                <?php $this->afficherChoixCause('Pourquoi abandonnez-vous ?', 'Choisir une raison'); ?>
                <?php $this->afficherPrecisions(); ?>
                <?php $this->afficherErreur($erreur); ?>
                <div class="abandon-boutons">
                    <button type="submit" class="bouton-fonce">Abandonner le projet</button>
                    <a href="<?= $page ?>" class="bouton-clair">Garder le projet</a>
                </div>
            </form>
        </details>
<?php
    }

    // ==================== Colonne de droite ====================

    // « Besoin d'aide ? » : toujours visible, à toutes les étapes
    public function afficherAide($projet, $demandes, $erreur)
    {
?>
        <section class="carte cote-carte aide" aria-labelledby="titre-aide">
            <h2 id="titre-aide">Besoin d'aide ?</h2>
            <p>Le ministère peut vous aider pour le budget, les partenaires ou la rédaction.</p>

            <?php if ($projet['archive'] == 0): ?>
                <!-- <details> s'ouvre et se ferme tout seul au clic, sans JavaScript -->
                <details class="aide-details" <?php if ($erreur != ''): ?>open<?php endif; ?>>
                    <summary class="bouton-clair">Demander de l'aide</summary>
                    <?php $this->afficherNouvelleDemande($projet, $erreur); ?>
                </details>
            <?php endif; ?>

            <?php foreach ($demandes as $demande): ?>
                <?php $this->afficherDemande($demande); ?>
            <?php endforeach; ?>
        </section>
<?php
    }

    // Le formulaire d'une nouvelle demande
    public function afficherNouvelleDemande($projet, $erreur)
    {
?>
                    <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="nouvelle-demande">
                        <input type="hidden" name="action" value="besoin">
                        <div class="champ-fiche">
                            <label for="type_besoin">Type d'aide</label>
                            <select id="type_besoin" name="type_besoin">
                                <?php Composants::options(Listes::BESOINS, '', 'Choisir'); ?>
                            </select>
                        </div>
                        <div class="champ-fiche">
                            <label for="description">Votre besoin</label>
                            <textarea id="description" name="description" rows="3" maxlength="1000"
                                      placeholder="Ex. : je cherche un partenaire en Italie."></textarea>
                        </div>
                        <?php $this->afficherErreur($erreur); ?>
                        <button type="submit" class="bouton-fonce">Envoyer</button>
                    </form>
<?php
    }

    // Une demande avec son état et, s'il y en a une, la réponse du ministère
    public function afficherDemande($demande)
    {
        $statuts = [
            'en_attente' => ['En attente', 'badge-attente'],
            'en_cours' => ['En cours', 'badge-cours'],
            'traite' => ['Répondu', 'badge-ok']
        ];
        $statut = $statuts[$demande['statut']];
?>
            <div class="demande">
                <div class="demande-haut">
                    <span class="ligne-titre"><?= Listes::BESOINS[$demande['type_besoin']] ?></span>
                    <span class="badge <?= $statut[1] ?>"><?= $statut[0] ?></span>
                </div>
                <span class="ligne-detail">Demandé le <?= Composants::date($demande['date_demande']) ?></span>
                <?php if ($demande['reponse'] != ''): ?>
                    <p class="encadre"><strong>Réponse :</strong> <?= nl2br(htmlspecialchars($demande['reponse'])) ?></p>
                <?php endif; ?>
            </div>
<?php
    }

    // Les commentaires des évaluateurs : la carte apparaît après la décision
    public function afficherAvis($projet, $avis, $saisie)
    {
        $decide = in_array($projet['etape_actuelle'], ['accepte', 'refuse']);
        if (!$decide && count($avis) == 0) {
            return;
        }
        $vue = new AvisView();
?>
        <section class="carte cote-carte">
            <?php $vue->afficher($avis, $projet['id_projet'], $decide, $saisie); ?>
        </section>
<?php
    }

    // Les changements d'étape, datés et signés
    public function afficherHistorique($historique)
    {
?>
        <section class="carte cote-carte" aria-labelledby="titre-historique">
            <h2 id="titre-historique">Historique</h2>
            <ol class="historique">
                <?php foreach ($historique as $ligne): ?>
                    <li>
                        <span class="ligne-titre"><?= Composants::nomEtape($ligne['etape']) ?></span>
                        <span class="ligne-detail">
                            <?= date('d/m/Y à H:i', strtotime($ligne['date_changement'])) ?>
                            par <?= htmlspecialchars($ligne['prenom'] . ' ' . $ligne['nom']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
<?php
    }
}
