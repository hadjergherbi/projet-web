<?php
require_once 'views/Composants.php';

class ProjetView
{
    // Les 7 étapes du parcours guidé : titre et petite explication
    public $etapes = [
        ['Commencer la rédaction', 'Passer le projet en Draft'],
        ['Compléter le dossier', 'Portée, type, budget et dates'],
        ['Ajouter les documents', 'Budget, CV, lettres des partenaires'],
        ['Vérifier les partenaires', 'Puis passer en Préparation'],
        ['Déposer et déclarer la soumission', 'Sur le portail du programme'],
        ['Attendre l\'évaluation', 'Automatique après la clôture'],
        ['Enregistrer la décision', 'Accepté ou refusé']
    ];

    public function afficher($projet, $details, $dossier, $etat, $listes, $erreur, $erreurs, $message)
    {
        $titre = $projet['titre'];
        $styles = ['public/css/projet.css'];
        $scripts = ['public/js/projet.js'];

        // L'étape du guide où se trouve le chercheur (de 0 à 7 ; 7 = tout est fini)
        $actuelle = $this->etapeActuelle($projet, $details);

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur fiche">

    <a href="index.php?page=mes-projets" class="retour">← Mes projets et intentions</a>

    <?php $this->afficherEntete($projet); ?>

    <?php if ($message != ''): ?>
        <p class="message-ok" role="status"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <div class="fiche-colonnes">
        <div class="fiche-principale">
            <?php
            if ($etat['nonConcretise']) {
                // Appel clôturé sans soumission : une seule chose à faire
                $this->afficherJustification($projet, $listes['causes'], $erreur);
            } elseif ($projet['archive'] == 1) {
                $this->afficherCarteFin('Projet archivé : non concrétisé',
                    $this->texteCause('Raison', $details['cause'], $listes['causes']), false);
            } else {
                $this->afficherProgression($actuelle);
                $this->afficherGuide($projet, $details, $dossier, $listes, $etat, $erreur, $erreurs, $actuelle);
            }
            ?>
        </div>

        <aside class="fiche-cote">
            <?php $this->afficherAide($projet, $details['demandes'], $listes['besoins'], $erreurs['besoin'] ?? ''); ?>
            <?php $this->afficherAvis($details['avis']); ?>
            <?php $this->afficherHistorique($details['historique']); ?>
        </aside>
    </div>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // ==================== Où en est le chercheur ? ====================

    // Renvoie le numéro de l'étape du guide à faire maintenant
    public function etapeActuelle($projet, $details)
    {
        $etape = $projet['etape_actuelle'];

        if ($etape == 'intention') {
            return 0;
        }
        if ($etape == 'draft') {
            // En Draft, on regarde ce qui est déjà rempli
            if ($this->champsRemplis($projet) < 5) {
                return 1;
            }
            if (count($details['documents']) == 0) {
                return 2;
            }
            return 3;
        }
        if ($etape == 'preparation') {
            return 4;
        }
        if ($etape == 'soumission') {
            return 5;
        }
        if ($etape == 'evaluation') {
            return 6;
        }
        return 7; // accepté ou refusé
    }

    // Combien des 5 champs du dossier sont remplis
    public function champsRemplis($projet)
    {
        $rempli = 0;
        foreach (['portee', 'type', 'budget', 'date_debut', 'date_fin'] as $champ) {
            if ($projet[$champ] !== null && $projet[$champ] !== '') {
                $rempli++;
            }
        }
        return $rempli;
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
        $jours = (int) round((strtotime($projet['date_cloture']) - strtotime(date('Y-m-d'))) / 86400);
?>
    <div class="page-haut">
        <div>
            <h1><?= htmlspecialchars($projet['titre']) ?></h1>
            <p class="page-sous-titre">
                <?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?>
                · Clôture de l'appel le <?= date('d/m/Y', strtotime($projet['date_cloture'])) ?>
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

    // La barre « Étape 3 sur 7 : … » avec le pourcentage
    public function afficherProgression($actuelle)
    {
        $pourcentage = round($actuelle * 100 / 7);

        if ($actuelle >= 7) {
            $texte = 'Parcours terminé';
        } else {
            $texte = 'Étape ' . ($actuelle + 1) . ' sur 7 : ' . $this->etapes[$actuelle][0];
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

    public function afficherGuide($projet, $details, $dossier, $listes, $etat, $erreur, $erreurs, $actuelle)
    {
?>
    <section aria-labelledby="titre-guide">
        <h2 id="titre-guide" class="guide-titre">Votre parcours, étape par étape</h2>
        <ol class="guide">
            <?php
            // Étape 1 : passer en Draft
            $this->afficherDebutEtape(0, $actuelle, $etat);
            if ($this->contenuVisible(0, $actuelle, $etat)) {
                $this->contenuRedaction($projet);
            }
            $this->afficherFinEtape(0, $actuelle, $etat);

            // Étape 2 : le dossier
            $this->afficherDebutEtape(1, $actuelle, $etat);
            if ($this->contenuVisible(1, $actuelle, $etat)) {
                $this->contenuDossier($projet, $dossier, $listes, $erreurs['dossier'] ?? '');
            }
            $this->afficherFinEtape(1, $actuelle, $etat);

            // Étape 3 : les documents
            $this->afficherDebutEtape(2, $actuelle, $etat);
            if ($this->contenuVisible(2, $actuelle, $etat)) {
                $this->contenuDocuments($projet, $details['documents'], $etat['modifiable'], $erreurs['document'] ?? '');
            }
            $this->afficherFinEtape(2, $actuelle, $etat);

            // Étape 4 : les partenaires, puis passer en Préparation
            $this->afficherDebutEtape(3, $actuelle, $etat);
            if ($this->contenuVisible(3, $actuelle, $etat)) {
                $this->contenuPartenaires($projet, $details['partenaires']);
            }
            $this->afficherFinEtape(3, $actuelle, $etat);

            // Étape 5 : déclarer la soumission
            $this->afficherDebutEtape(4, $actuelle, $etat);
            if ($this->contenuVisible(4, $actuelle, $etat)) {
                $this->contenuSoumission($projet, $erreur);
            }
            $this->afficherFinEtape(4, $actuelle, $etat);

            // Étape 6 : attendre
            $this->afficherDebutEtape(5, $actuelle, $etat);
            if ($this->contenuVisible(5, $actuelle, $etat)) {
                $this->contenuAttente($projet);
            }
            $this->afficherFinEtape(5, $actuelle, $etat);

            // Étape 7 : la décision
            $this->afficherDebutEtape(6, $actuelle, $etat);
            if ($this->contenuVisible(6, $actuelle, $etat)) {
                $this->contenuDecision($projet, $listes['causes'], $erreur);
            }
            $this->afficherFinEtape(6, $actuelle, $etat);
            ?>
        </ol>

        <?php if ($projet['etape_actuelle'] == 'accepte'): ?>
            <?php $this->afficherCarteFin('Projet accepté', 'Félicitations, la décision du programme est enregistrée.', true); ?>
        <?php elseif ($projet['etape_actuelle'] == 'refuse'): ?>
            <?php $this->afficherCarteFin('Projet refusé',
                $this->texteCause('Cause', $details['cause'], $listes['causes'])
                . ' Les avis des évaluateurs peuvent vous aider pour un prochain appel.', false); ?>
        <?php endif; ?>
    </section>
<?php
    }

    // Le haut d'une étape : numéro (ou ✓), titre, explication et état.
    // Le contenu de l'étape est affiché juste après, puis afficherFinEtape() ferme le tout.
    public function afficherDebutEtape($numero, $actuelle, $etat)
    {
        $fait = $numero < $actuelle;
        $ici = $numero == $actuelle;

        $modifiable = $this->etapeModifiable($numero, $actuelle, $etat);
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
                <?php else: ?>
                    <div class="etape-haut">
                <?php endif; ?>
                        <span class="etape-rond" aria-hidden="true"><?= $fait ? '✓' : $numero + 1 ?></span>
                        <span class="etape-textes">
                            <span class="etape-nom"><?= $this->etapes[$numero][0] ?></span>
                            <span class="etape-resume"><?= $this->etapes[$numero][1] ?></span>
                        </span>
                        <span class="etape-mention"><?= $mention ?></span>
                <?php if ($modifiable): ?>
                    </button>
                <?php else: ?>
                    </div>
                <?php endif; ?>

                <?php if ($this->contenuVisible($numero, $actuelle, $etat)): ?>
                    <div class="etape-contenu" id="contenu-<?= $numero ?>" <?php if (!$ouvert): ?>hidden<?php endif; ?>>
                <?php endif; ?>
<?php
    }

    // Ferme une étape ouverte par afficherDebutEtape()
    public function afficherFinEtape($numero, $actuelle, $etat)
    {
        if ($this->contenuVisible($numero, $actuelle, $etat)) {
?>
                    </div>
<?php
        }
?>
            </li>
<?php
    }

    // Les étapes 2 et 3 (dossier, documents) restent modifiables jusqu'à la soumission
    public function etapeModifiable($numero, $actuelle, $etat)
    {
        $fait = $numero < $actuelle;
        return $fait && $etat['modifiable'] && ($numero == 1 || $numero == 2);
    }

    // Le contenu d'une étape existe dans la page si c'est l'étape en cours,
    // ou si c'est une étape faite qu'on peut encore modifier (il est alors caché, et « Modifier » l'ouvre)
    public function contenuVisible($numero, $actuelle, $etat)
    {
        return $numero == $actuelle || $this->etapeModifiable($numero, $actuelle, $etat);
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
    public function contenuDossier($projet, $dossier, $listes, $erreur)
    {
?>
                        <p>Ces informations décrivent votre projet. Vous pourrez les modifier jusqu'à la soumission.
                           Remplissez les 5 champs pour passer à la suite.</p>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" novalidate>
                            <input type="hidden" name="action" value="dossier">
                            <div class="dossier-grille">
                                <?php $this->afficherListe('portee', 'Portée du projet', $listes['portees'], $dossier['portee']); ?>
                                <?php $this->afficherListe('type', 'Type de projet', $listes['types'], $dossier['type']); ?>
                                <?php $this->afficherSaisie('budget', 'Budget demandé (DA)', 'number', $dossier['budget'], 'En dinars, sans espaces'); ?>
                                <?php $this->afficherSaisie('date_debut', 'Date de début prévue', 'date', $dossier['date_debut'], ''); ?>
                                <?php $this->afficherSaisie('date_fin', 'Date de fin prévue', 'date', $dossier['date_fin'], ''); ?>
                            </div>
                            <?php $this->afficherErreur($erreur); ?>
                            <button type="submit" class="bouton-vert">Enregistrer et continuer</button>
                        </form>
<?php
    }

    // Étape 3
    public function contenuDocuments($projet, $documents, $modifiable, $erreur)
    {
?>
                        <p>Ajoutez les pièces de votre dossier. En général :</p>
                        <ul class="conseils">
                            <li>le budget prévisionnel ;</li>
                            <li>les CV de l'équipe ;</li>
                            <li>les lettres d'engagement des partenaires.</li>
                        </ul>

                        <?php if (!empty($documents)): ?>
                            <ul class="liste-lignes">
                                <?php foreach ($documents as $document): ?>
                                    <?php $this->afficherDocument($projet, $document, $modifiable); ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if ($modifiable): ?>
                            <?php $this->afficherAjoutDocument($projet, $erreur); ?>
                            <?php if (empty($documents)): ?>
                                <p class="note">Ajoutez au moins un document pour passer à l'étape suivante.</p>
                            <?php endif; ?>
                        <?php endif; ?>
<?php
    }

    // Étape 4
    public function contenuPartenaires($projet, $partenaires)
    {
?>
                        <p>Vérifiez que les partenaires choisis lors de l'intention sont toujours les bons.</p>

                        <?php if (empty($partenaires)): ?>
                            <p class="vide-fiche">Aucun partenaire n'a été choisi pour ce projet.</p>
                        <?php else: ?>
                            <ul class="liste-lignes">
                                <?php foreach ($partenaires as $partenaire): ?>
                                    <?php $this->afficherPartenaire($partenaire); ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <p class="note">Il vous manque un partenaire ? Utilisez « Besoin d'aide ? » : le ministère peut vous en proposer.</p>
                        <?php $this->boutonEtape($projet, 'preparation', 'Tout est prêt : passer en Préparation'); ?>
<?php
    }

    // Étape 5
    public function contenuSoumission($projet, $erreur)
    {
?>
                        <ol class="consignes">
                            <li>Déposez votre dossier sur le <strong>portail du programme <?= htmlspecialchars($projet['programme']) ?></strong>,
                                avant le <?= date('d/m/Y', strtotime($projet['date_cloture'])) ?>.</li>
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

    // Étape 6
    public function contenuAttente($projet)
    {
?>
                        <p>Rien à faire pour l'instant. Le projet passera automatiquement en <strong>Évaluation</strong>
                           le lendemain de la clôture de l'appel (<?= date('d/m/Y', strtotime($projet['date_cloture'])) ?>).</p>
<?php
    }

    // Étape 7
    public function contenuDecision($projet, $causes, $erreur)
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
                                <?php $this->afficherChoixCause('Cause du refus', 'Choisir une cause', $causes); ?>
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
    public function afficherJustification($projet, $causes, $erreur)
    {
?>
        <section class="carte carte-justif" aria-labelledby="titre-justif">
            <p class="etape-sur">Action attendue</p>
            <h2 id="titre-justif">Justifier la non-soumission</h2>
            <p>L'appel est clôturé et le projet n'a pas été soumis. Expliquez pourquoi : le projet sera ensuite archivé.</p>
            <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="etape-form">
                <input type="hidden" name="action" value="justifier">
                <?php $this->afficherChoixCause('Raison principale', 'Choisir une raison', $causes); ?>
                <?php $this->afficherPrecisions(); ?>
                <?php $this->afficherErreur($erreur); ?>
                <button type="submit" class="bouton-vert">Enregistrer et archiver le projet</button>
            </form>
        </section>
<?php
    }

    // « Cause : Budget. Précisions… »
    public function texteCause($mot, $cause, $causes)
    {
        if (!$cause) {
            return '';
        }
        $texte = $mot . ' : ' . $causes[$cause['type_cause']] . '.';
        if ($cause['commentaire'] != '') {
            $texte .= ' ' . htmlspecialchars($cause['commentaire']);
        }
        return $texte;
    }

    // ==================== Petits morceaux de formulaire ====================

    // Une liste déroulante (portée, type)
    public function afficherListe($id, $etiquette, $options, $valeur)
    {
?>
                                <div class="champ-fiche">
                                    <label for="<?= $id ?>"><?= $etiquette ?></label>
                                    <select id="<?= $id ?>" name="<?= $id ?>">
                                        <option value="">Non renseigné</option>
                                        <?php foreach ($options as $cle => $nom): ?>
                                            <option value="<?= $cle ?>" <?php if ($cle == $valeur): ?>selected<?php endif; ?>><?= $nom ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
<?php
    }

    // Une zone de saisie (budget, dates), avec une petite aide facultative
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

    // La liste déroulante des causes (refus et non-soumission)
    public function afficherChoixCause($etiquette, $invite, $causes)
    {
?>
                <label for="type_cause"><?= $etiquette ?></label>
                <select id="type_cause" name="type_cause">
                    <option value=""><?= $invite ?></option>
                    <?php foreach ($causes as $cle => $nom): ?>
                        <option value="<?= $cle ?>"><?= $nom ?></option>
                    <?php endforeach; ?>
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

    // Une ligne de document : nom, taille, télécharger (et supprimer si modifiable)
    public function afficherDocument($projet, $document, $modifiable)
    {
        $lien = 'index.php?page=projet&id=' . $projet['id_projet'] . '&telecharger=' . $document['id_document'];
?>
                                <li>
                                    <span class="ligne-titre"><?= htmlspecialchars($document['nom_fichier']) ?></span>
                                    <span class="ligne-detail"><?= $this->tailleLisible($document['taille']) ?></span>
                                    <span class="ligne-actions">
                                        <a href="<?= $lien ?>" class="bouton-petit">Télécharger</a>
                                        <?php if ($modifiable): ?>
                                            <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>">
                                                <input type="hidden" name="action" value="supprimer_document">
                                                <input type="hidden" name="id_document" value="<?= $document['id_document'] ?>">
                                                <button type="submit" class="bouton-petit bouton-retirer">Supprimer</button>
                                            </form>
                                        <?php endif; ?>
                                    </span>
                                </li>
<?php
    }

    // La zone d'envoi d'un fichier
    // enctype="multipart/form-data" est obligatoire pour envoyer un fichier
    public function afficherAjoutDocument($projet, $erreur)
    {
?>
                        <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>"
                              enctype="multipart/form-data" class="ajout-document">
                            <input type="hidden" name="action" value="document">
                            <div class="ajout-texte">
                                <label for="fichier">Ajouter un document</label>
                                <span>PDF, Word, Excel, PNG ou JPG · 5 Mo au maximum</span>
                                <input type="file" id="fichier" name="fichier" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                            </div>
                            <button type="submit" class="bouton-clair">Envoyer le fichier</button>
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

    // Une ligne de partenaire
    public function afficherPartenaire($partenaire)
    {
?>
                                <li>
                                    <span class="ligne-titre"><?= htmlspecialchars($partenaire['nom']) ?></span>
                                    <span class="ligne-detail"><?= htmlspecialchars($partenaire['ville']) ?>, <?= htmlspecialchars($partenaire['pays']) ?></span>
                                    <?php if ($partenaire['verifie'] == 0): ?>
                                        <span class="badge badge-attente">À vérifier par le ministère</span>
                                    <?php endif; ?>
                                </li>
<?php
    }

    // ==================== Colonne de droite ====================

    // « Besoin d'aide ? » : toujours visible, à toutes les étapes
    public function afficherAide($projet, $demandes, $besoins, $erreur)
    {
?>
        <section class="carte cote-carte aide" aria-labelledby="titre-aide">
            <h2 id="titre-aide">Besoin d'aide ?</h2>
            <p>Le ministère peut vous aider pour le budget, les partenaires ou la rédaction.</p>

            <?php if ($projet['archive'] == 0): ?>
                <!-- <details> s'ouvre et se ferme tout seul au clic, sans JavaScript -->
                <details class="aide-details" <?php if ($erreur != ''): ?>open<?php endif; ?>>
                    <summary class="bouton-clair">Demander de l'aide</summary>
                    <?php $this->afficherNouvelleDemande($projet, $besoins, $erreur); ?>
                </details>
            <?php endif; ?>

            <?php foreach ($demandes as $demande): ?>
                <?php $this->afficherDemande($demande, $besoins); ?>
            <?php endforeach; ?>
        </section>
<?php
    }

    // Le formulaire d'une nouvelle demande
    public function afficherNouvelleDemande($projet, $besoins, $erreur)
    {
?>
                    <form method="post" action="index.php?page=projet&id=<?= $projet['id_projet'] ?>" class="nouvelle-demande">
                        <input type="hidden" name="action" value="besoin">
                        <div class="champ-fiche">
                            <label for="type_besoin">Type d'aide</label>
                            <select id="type_besoin" name="type_besoin">
                                <option value="">Choisir</option>
                                <?php foreach ($besoins as $cle => $nom): ?>
                                    <option value="<?= $cle ?>"><?= $nom ?></option>
                                <?php endforeach; ?>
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
    public function afficherDemande($demande, $besoins)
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
                    <span class="ligne-titre"><?= $besoins[$demande['type_besoin']] ?></span>
                    <span class="badge <?= $statut[1] ?>"><?= $statut[0] ?></span>
                </div>
                <span class="ligne-detail">Demandé le <?= date('d/m/Y', strtotime($demande['date_demande'])) ?></span>
                <?php if ($demande['reponse'] != ''): ?>
                    <p class="encadre"><strong>Réponse :</strong> <?= nl2br(htmlspecialchars($demande['reponse'])) ?></p>
                <?php endif; ?>
            </div>
<?php
    }

    // Les avis des évaluateurs (la carte n'apparaît que s'il y en a)
    public function afficherAvis($avis)
    {
        if (empty($avis)) {
            return;
        }
        $categories = [
            'eligibilite' => 'Éligibilité', 'partenaires' => 'Partenaires', 'delais' => 'Délais',
            'budget' => 'Budget', 'qualite_scientifique' => 'Qualité scientifique',
            'criteres_evaluation' => 'Critères d\'évaluation', 'autre' => 'Autre'
        ];
?>
        <section class="carte cote-carte" aria-labelledby="titre-avis">
            <h2 id="titre-avis">Avis des évaluateurs</h2>
            <?php foreach ($avis as $unAvis): ?>
                <?php $this->afficherUnAvis($unAvis, $categories); ?>
            <?php endforeach; ?>
        </section>
<?php
    }

    // Un avis : catégorie, date, texte et recommandation
    public function afficherUnAvis($avis, $categories)
    {
?>
            <div class="demande">
                <div class="demande-haut">
                    <span class="badge badge-cours"><?= $categories[$avis['categorie']] ?></span>
                    <span class="ligne-detail"><?= date('d/m/Y', strtotime($avis['date_commentaire'])) ?></span>
                </div>
                <p><?= nl2br(htmlspecialchars($avis['texte'])) ?></p>
                <?php if ($avis['recommandation'] != ''): ?>
                    <p class="encadre"><strong>Recommandation :</strong> <?= nl2br(htmlspecialchars($avis['recommandation'])) ?></p>
                <?php endif; ?>
            </div>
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