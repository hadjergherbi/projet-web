<?php
require_once 'models/ProjetModel.php';
require_once 'models/DocumentModel.php';
require_once 'models/AccompagnementModel.php';
require_once 'views/ProjetView.php';

class ProjetController
{
    // Les valeurs possibles des listes déroulantes, avec leur nom lisible
    public $portees = ['national' => 'Nationale', 'international' => 'Internationale'];

    public $types = [
        'recherche' => 'Recherche', 'cooperation' => 'Coopération',
        'mobilite' => 'Mobilité', 'formation' => 'Formation'
    ];

    public $besoins = [
        'montage_budget' => 'Montage du budget',
        'recherche_partenaires' => 'Recherche de partenaires',
        'redaction' => 'Rédaction du dossier',
        'formation_plateforme' => 'Formation à la plateforme',
        'administratif' => 'Démarche administrative',
        'autre' => 'Autre besoin'
    ];

    public $causes = [
        'eligibilite' => 'Éligibilité',
        'manque_partenaires' => 'Manque de partenaires',
        'delais' => 'Délais',
        'budget' => 'Budget',
        'qualite_scientifique' => 'Qualité scientifique',
        'criteres_evaluation' => 'Critères d\'évaluation',
        'autre' => 'Autre'
    ];

    // Types de fichiers acceptés pour les documents
    public $extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];

    public function index()
    {
        // Seul un porteur connecté peut voir sa fiche projet
        if (($_SESSION['role'] ?? '') != 'porteur') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idProjet = $_GET['id'] ?? 0;
        $modele = new ProjetModel();
        $modeleDocument = new DocumentModel();
        $modeleAccompagnement = new AccompagnementModel();

        // Les projets soumis dont l'appel est clôturé passent à l'évaluation
        $modele->mettreAJourEvaluations($_SESSION['id_utilisateur']);

        // Le projet doit exister ET appartenir à ce chercheur
        $projet = $modele->getUnDuPorteur($idProjet, $_SESSION['id_utilisateur']);
        if (!$projet) {
            header('Location: index.php?page=mes-projets');
            exit;
        }

        // Téléchargement d'un document : index.php?page=projet&id=5&telecharger=12
        if (isset($_GET['telecharger'])) {
            $this->telecharger($modeleDocument, $_GET['telecharger'], $idProjet);
        }

        $etapesModifiables = ['intention', 'draft', 'preparation'];
        $nomsEtapes = ['intention' => 'Intention', 'draft' => 'Draft', 'preparation' => 'Préparation'];

        // L'appel est-il clôturé ?
        $clotureePassee = $projet['date_cloture'] < date('Y-m-d');
        $avantSoumission = in_array($projet['etape_actuelle'], $etapesModifiables) && $projet['archive'] == 0;

        // Modifiable : avant la soumission ET appel encore ouvert
        $modifiable = $avantSoumission && !$clotureePassee;
        // Non concrétisé : pas soumis alors que l'appel est clôturé
        $nonConcretise = $avantSoumission && $clotureePassee;
        // En évaluation : on attend la décision
        $enEvaluation = $projet['etape_actuelle'] == 'evaluation';

        // Erreur du bloc d'action (étape, soumission, décision, justification)
        $erreur = '';
        // Erreurs des nouveaux blocs : 'dossier', 'document', 'besoin'
        $erreurs = [];

        // Les valeurs du dossier à afficher (celles de la base, ou celles tapées s'il y a une erreur)
        $dossier = [
            'portee' => $projet['portee'] ?? '',
            'type' => $projet['type'] ?? '',
            // Le budget est rangé avec deux décimales (4800000.00) : on l'affiche sans
            'budget' => $projet['budget'] === null ? '' : (string) round($projet['budget']),
            'date_debut' => $projet['date_debut'] ?? '',
            'date_fin' => $projet['date_fin'] ?? ''
        ];

        $action = $_POST['action'] ?? '';
        $retour = 'Location: index.php?page=projet&id=' . $idProjet;


        if ($_SERVER['REQUEST_METHOD'] == 'POST') {

            if ($modifiable && $action == 'aller') {
                // Aller à une autre étape (avant ou arrière)
                $etape = $_POST['etape'] ?? '';
                if (in_array($etape, $etapesModifiables) && $etape != $projet['etape_actuelle']) {
                    $modele->changerEtape($idProjet, $etape, $_SESSION['id_utilisateur']);
                    $_SESSION['message'] = 'Le projet est maintenant à l\'étape « ' . $nomsEtapes[$etape] . ' ».';
                    header($retour);
                    exit;
                }
            }

            if ($modifiable && $action == 'soumettre') {
                // Déclarer la soumission avec la date de dépôt
                $date = $_POST['date_soumission'] ?? '';
                if ($date == '' || strtotime($date) === false) {
                    $erreur = 'Indiquez la date de dépôt sur le portail du programme.';
                } elseif ($date > date('Y-m-d')) {
                    $erreur = 'La date de dépôt ne peut pas être dans le futur.';
                } else {
                    $modele->soumettre($idProjet, $date, $_SESSION['id_utilisateur']);
                    $_SESSION['message'] = 'Soumission déclarée. Le projet est verrouillé.';
                    header($retour);
                    exit;
                }
            }

            if ($enEvaluation && $action == 'decider') {
                // Enregistrer la décision du programme
                $decision = $_POST['decision'] ?? '';
                $typeCause = $_POST['type_cause'] ?? '';
                $commentaire = trim($_POST['commentaire'] ?? '');

                if ($decision != 'accepte' && $decision != 'refuse') {
                    $erreur = 'Choisissez Accepté ou Refusé.';
                } elseif ($decision == 'refuse' && !isset($this->causes[$typeCause])) {
                    $erreur = 'Choisissez la cause du refus.';
                } else {
                    $modele->decider($idProjet, $decision, $_SESSION['id_utilisateur'], $typeCause, $commentaire);
                    $_SESSION['message'] = 'Décision enregistrée.';
                    header($retour);
                    exit;
                }
            }

            if ($nonConcretise && $action == 'justifier') {
                // Justifier la non-soumission, puis archiver
                $typeCause = $_POST['type_cause'] ?? '';
                $commentaire = trim($_POST['commentaire'] ?? '');

                if (!isset($this->causes[$typeCause])) {
                    $erreur = 'Choisissez la raison de la non-soumission.';
                } else {
                    $modele->justifierNonSoumission($idProjet, $_SESSION['id_utilisateur'], $typeCause, $commentaire);
                    $_SESSION['message'] = 'Justification enregistrée. Le projet est archivé.';
                    header($retour);
                    exit;
                }
            }

            if ($modifiable && $action == 'dossier') {
                // Enregistrer le dossier : portée, type, budget, dates
                $dossier = [
                    'portee' => $_POST['portee'] ?? '',
                    'type' => $_POST['type'] ?? '',
                    'budget' => trim($_POST['budget'] ?? ''),
                    'date_debut' => $_POST['date_debut'] ?? '',
                    'date_fin' => $_POST['date_fin'] ?? ''
                ];
                $erreurs['dossier'] = $this->verifierDossier($dossier);

                if ($erreurs['dossier'] == '') {
                    $modele->modifierDossier($idProjet, $dossier['portee'], $dossier['type'], $dossier['budget'],
                                             $dossier['date_debut'], $dossier['date_fin']);

                    // On dit au chercheur s'il peut passer à la suite
                    $manquants = 0;
                    foreach ($dossier as $valeur) {
                        if ($valeur == '') {
                            $manquants++;
                        }
                    }
                    if ($manquants == 0) {
                        $_SESSION['message'] = 'Dossier complet. Étape suivante : ajouter les documents.';
                    } else {
                        $_SESSION['message'] = 'Dossier enregistré. Il manque encore ' . $manquants . ' champ(s) pour passer à la suite.';
                    }
                    header($retour);
                    exit;
                }
            }

            if ($modifiable && $action == 'document') {
                // Ajouter un document (le fichier est rangé dans la base)
                $erreurs['document'] = $this->verifierFichier($_FILES['fichier'] ?? null);

                if ($erreurs['document'] == '') {
                    $fichier = $_FILES['fichier'];
                    $contenu = file_get_contents($fichier['tmp_name']);
                    $modeleDocument->ajouter($idProjet, $fichier['name'], $fichier['type'], $contenu);
                    $_SESSION['message'] = 'Le document « ' . $fichier['name'] . ' » est ajouté.';
                    header($retour);
                    exit;
                }
            }

            if ($modifiable && $action == 'supprimer_document') {
                $modeleDocument->supprimer($_POST['id_document'] ?? 0, $idProjet);
                $_SESSION['message'] = 'Le document est supprimé.';
                header($retour);
                exit;
            }

            if ($projet['archive'] == 0 && $action == 'besoin') {
                // Demander un accompagnement au ministère
                $typeBesoin = $_POST['type_besoin'] ?? '';
                $description = trim($_POST['description'] ?? '');

                if (!isset($this->besoins[$typeBesoin])) {
                    $erreurs['besoin'] = 'Choisissez le type d\'aide dont vous avez besoin.';
                } elseif ($description == '') {
                    $erreurs['besoin'] = 'Décrivez votre besoin en quelques mots.';
                } elseif (mb_strlen($description) > 1000) {
                    $erreurs['besoin'] = 'La description est trop longue (1000 caractères au maximum).';
                } else {
                    $modeleAccompagnement->ajouter($idProjet, $typeBesoin, $description);
                    $_SESSION['message'] = 'Votre demande est envoyée au ministère.';
                    header($retour);
                    exit;
                }
            }
        }

        // S'il y a une erreur dans une étape déjà faite, on la rouvre (1 = dossier, 2 = documents)
        $ouvrir = -1;
        if (($erreurs['dossier'] ?? '') != '') {
            $ouvrir = 1;
        }
        if (($erreurs['document'] ?? '') != '') {
            $ouvrir = 2;
        }

        // Le message est affiché une seule fois
        $message = $_SESSION['message'] ?? '';
        unset($_SESSION['message']);

        // Tout ce que la page affiche en plus du projet
        $details = [
            'historique' => $modele->getHistorique($idProjet),
            'cause' => $modele->getCause($idProjet),
            'partenaires' => $modele->getPartenaires($idProjet),
            'documents' => $modeleDocument->getDuProjet($idProjet),
            'demandes' => $modeleAccompagnement->getDuProjet($idProjet),
            'avis' => $modele->getAvis($idProjet)
        ];

        $etat = [
            'modifiable' => $modifiable, 'nonConcretise' => $nonConcretise,
            'enEvaluation' => $enEvaluation, 'ouvrir' => $ouvrir
        ];

        // Les noms lisibles des listes, pour la vue
        $listes = [
            'portees' => $this->portees, 'types' => $this->types,
            'besoins' => $this->besoins, 'causes' => $this->causes
        ];

        $vue = new ProjetView();
        $vue->afficher($projet, $details, $dossier, $etat, $listes, $erreur, $erreurs, $message);
    }

    // Vérifie le dossier. Renvoie le message d'erreur, ou '' si tout va bien.
    // Tous les champs sont facultatifs : on vérifie seulement ceux qui sont remplis.
    public function verifierDossier($dossier)
    {
        if ($dossier['portee'] != '' && !isset($this->portees[$dossier['portee']])) {
            return 'Choisissez une portée dans la liste.';
        }
        if ($dossier['type'] != '' && !isset($this->types[$dossier['type']])) {
            return 'Choisissez un type dans la liste.';
        }
        if ($dossier['budget'] != '' && (!is_numeric($dossier['budget']) || $dossier['budget'] < 0)) {
            return 'Le budget doit être un nombre positif, sans espaces (ex. : 4800000).';
        }
        if ($dossier['budget'] != '' && $dossier['budget'] > 9999999999) {
            return 'Le budget est trop grand.';
        }
        if ($dossier['date_debut'] != '' && strtotime($dossier['date_debut']) === false) {
            return 'La date de début n\'est pas valide.';
        }
        if ($dossier['date_fin'] != '' && strtotime($dossier['date_fin']) === false) {
            return 'La date de fin n\'est pas valide.';
        }
        if ($dossier['date_debut'] != '' && $dossier['date_fin'] != '' && $dossier['date_fin'] < $dossier['date_debut']) {
            return 'La date de fin doit être après la date de début.';
        }
        return '';
    }

    // Vérifie le fichier envoyé. Renvoie le message d'erreur, ou '' si tout va bien.
    public function verifierFichier($fichier)
    {
        if ($fichier == null || $fichier['error'] == UPLOAD_ERR_NO_FILE) {
            return 'Choisissez un fichier.';
        }
        if ($fichier['error'] == UPLOAD_ERR_INI_SIZE || $fichier['error'] == UPLOAD_ERR_FORM_SIZE) {
            return 'Le fichier est trop lourd (5 Mo au maximum).';
        }
        if ($fichier['error'] != UPLOAD_ERR_OK) {
            return 'Le fichier n\'a pas pu être envoyé. Réessayez.';
        }
        if ($fichier['size'] > 5 * 1024 * 1024) {
            return 'Le fichier est trop lourd (5 Mo au maximum).';
        }

        // pathinfo donne l'extension du nom du fichier (ex. « pdf »)
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->extensions)) {
            return 'Ce type de fichier n\'est pas accepté. Formats acceptés : PDF, Word, Excel, PNG, JPG.';
        }
        if (mb_strlen($fichier['name']) > 255) {
            return 'Le nom du fichier est trop long.';
        }
        return '';
    }

    // Envoie le fichier au navigateur, puis arrête le script
    public function telecharger($modeleDocument, $idDocument, $idProjet)
    {
        $document = $modeleDocument->getUn($idDocument, $idProjet);
        if (!$document) {
            header('Location: index.php?page=projet&id=' . $idProjet);
            exit;
        }

        // Ces en-têtes disent au navigateur : « voici un fichier à enregistrer, avec ce nom »
        header('Content-Type: ' . $document['type_fichier']);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $document['nom_fichier']) . '"');
        header('Content-Length: ' . strlen($document['fichier']));
        echo $document['fichier'];
        exit;
    }
}