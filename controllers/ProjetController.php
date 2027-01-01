<?php
require_once 'controllers/FicheController.php';
require_once 'controllers/AvisController.php';
require_once 'models/PartenaireModel.php';
require_once 'views/ProjetView.php';

// La fiche où l'on remplit un projet : le chercheur pour ses projets,
// le gestionnaire pour les projets qu'il a ajoutés.
// Chaque formulaire de la page envoie une « action » : elle a sa propre méthode plus bas.
// Une méthode redirige si tout va bien ; sinon elle range l'erreur dans $this->erreurs.
class ProjetController extends FicheController
{
    // Types de fichiers acceptés pour les documents
    public $extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];

    public $modele;          // ProjetModel
    public $projet;          // le projet affiché
    public $idProjet;
    public $retour;          // la page où revenir après un formulaire
    public $dossier;         // le titre et les 5 champs du dossier
    public $erreurs = [];    // une erreur par formulaire : etape, dossier, partenaire, document, abandon, besoin
    public $partenaireSaisi = ['id_pays' => '', 'id_partenaire' => '', 'nom' => '', 'ville' => ''];

    public function index()
    {
        $this->exigerRole(['porteur', 'gestionnaire']);
        $gestionnaire = ($_SESSION['role'] == 'gestionnaire');
        $this->modele = new ProjetModel();
        $this->modele->mettreAJourEvaluations();

        // Le projet doit exister ET cette personne doit avoir le droit de le remplir
        $this->projet = $this->modele->getAccessible($_GET['id'] ?? 0, $_SESSION['id_utilisateur'], $_SESSION['role']);
        if (!$this->projet) {
            $this->aller($gestionnaire ? 'gestion-projets' : 'mes-projets');
        }
        $this->idProjet = $this->projet['id_projet'];
        $this->retour = 'projet&id=' . $this->idProjet;
        $this->telecharger($this->idProjet, 'projet');

        // Dans quelle situation est le projet ?
        $cloture = $this->projet['date_cloture'] < date('Y-m-d');
        $avantSoumission = in_array($this->projet['etape_actuelle'], Listes::AVANT_SOUMISSION) && $this->projet['archive'] == 0;
        $cause = $this->modele->getCause($this->idProjet);
        $etat = [
            'gestionnaire' => $gestionnaire,
            'modifiable' => $avantSoumission && !$cloture,
            'nonConcretise' => $avantSoumission && $cloture,
            'enEvaluation' => $this->projet['etape_actuelle'] == 'evaluation',
            'decide' => in_array($this->projet['etape_actuelle'], ['accepte', 'refuse']),
            // Un projet abandonné peut être repris tant que l'appel est ouvert
            'reprenable' => $this->projet['archive'] == 1 && $cause && $cause['nature'] == 'abandon' && !$cloture
        ];

        $this->dossier = $this->lireDossier();
        if ($this->formulaireEnvoye()) {
            $this->traiter($_POST['action'] ?? '', $etat);
        }

        // L'étape déjà faite à rouvrir : 1 = dossier, 2 = partenaires et documents
        $etat['ouvrir'] = $_GET['ouvrir'] ?? -1;
        if (isset($this->erreurs['dossier'])) {
            $etat['ouvrir'] = 1;
        }
        if (isset($this->erreurs['partenaire']) || isset($this->erreurs['document'])) {
            $etat['ouvrir'] = 2;
        }

        $details = $this->lireDetails($this->idProjet);
        $details['saisieAvis'] = AvisController::lireSaisie();

        // Pour les deux listes « Pays » et « Partenaire »
        $modelePartenaire = new PartenaireModel();
        $details['pays'] = $modelePartenaire->getPays();
        $details['tousPartenaires'] = $modelePartenaire->getTous();
        $details['partenaireSaisi'] = $this->partenaireSaisi;

        $vue = new ProjetView();
        $vue->afficher($this->projet, $details, $this->dossier, $etat, $this->erreurs, $this->lireMessage());
    }

    // Appelle la bonne méthode, seulement si l'action est permise dans cet état du projet
    public function traiter($action, $etat)
    {
        $permises = [
            'aller' => $etat['modifiable'],
            'soumettre' => $etat['modifiable'],
            'dossier' => $etat['modifiable'],
            'partenaire' => $etat['modifiable'],
            'retirer_partenaire' => $etat['modifiable'],
            'document' => $etat['modifiable'],
            'supprimer_document' => $etat['modifiable'],
            'abandonner' => $etat['modifiable'],
            'decider' => $etat['enEvaluation'],
            'justifier' => $etat['nonConcretise'],
            'corriger' => $etat['decide'],
            'reprendre' => $etat['reprenable'],
            'besoin' => $this->projet['archive'] == 0 && !$etat['gestionnaire']
        ];
        if (empty($permises[$action])) {
            return;
        }

        switch ($action) {
            case 'aller': $this->changerEtape(); break;
            case 'soumettre': $this->soumettre(); break;
            case 'dossier': $this->enregistrerDossier(); break;
            case 'partenaire': $this->ajouterPartenaire(); break;
            case 'retirer_partenaire': $this->retirerPartenaire(); break;
            case 'document': $this->ajouterDocument(); break;
            case 'supprimer_document': $this->supprimerDocument(); break;
            case 'decider': $this->decider(); break;
            case 'abandonner': $this->archiver('abandon', 'abandon', 'Le projet est abandonné et archivé.'); break;
            case 'justifier': $this->archiver('non_soumission', 'etape', 'Justification enregistrée. Le projet est archivé.'); break;
            case 'corriger': $this->corriger(); break;
            case 'reprendre': $this->reprendre(); break;
            case 'besoin': $this->demanderAide(); break;
        }
    }

    // ---------- Les étapes ----------

    // Aller à une autre étape (avant ou arrière)
    public function changerEtape()
    {
        $etape = $_POST['etape'] ?? '';
        if (in_array($etape, Listes::AVANT_SOUMISSION) && $etape != $this->projet['etape_actuelle']) {
            $this->modele->changerEtape($this->idProjet, $etape, $_SESSION['id_utilisateur']);
            $this->reussite('Le projet est maintenant à l\'étape « ' . Listes::ETAPES[$etape] . ' ».', $this->retour);
        }
    }

    // Déclarer la soumission avec la date de dépôt
    public function soumettre()
    {
        $date = $_POST['date_soumission'] ?? '';
        if (!$this->estUneDate($date)) {
            $this->erreurs['etape'] = 'Indiquez la date de dépôt sur le portail du programme.';
        } elseif ($date > date('Y-m-d')) {
            $this->erreurs['etape'] = 'La date de dépôt ne peut pas être dans le futur.';
        } else {
            $this->modele->soumettre($this->idProjet, $date, $_SESSION['id_utilisateur']);
            $this->reussite('Soumission déclarée. Le projet est verrouillé.', $this->retour);
        }
    }

    // Enregistrer la décision du programme
    public function decider()
    {
        $c = $this->lireChamps($_POST, ['decision', 'type_cause', 'commentaire']);
        if ($c['decision'] != 'accepte' && $c['decision'] != 'refuse') {
            $this->erreurs['etape'] = 'Choisissez Accepté ou Refusé.';
        } elseif ($c['decision'] == 'refuse' && !isset(Listes::CAUSES[$c['type_cause']])) {
            $this->erreurs['etape'] = 'Choisissez la cause du refus.';
        } else {
            $this->modele->decider($this->idProjet, $c['decision'], $_SESSION['id_utilisateur'], $c['type_cause'], $c['commentaire']);
            $this->reussite('Décision enregistrée.', $this->retour);
        }
    }

    // La décision enregistrée était fausse : on pourra en choisir une autre
    public function corriger()
    {
        $avant = Listes::ETAPES[$this->projet['etape_actuelle']];
        $this->modele->corrigerDecision($this->idProjet, $_SESSION['id_utilisateur']);
        $this->noter('correction_decision', $this->idProjet, 'projet', 'Avant : ' . $avant);
        $this->reussite('Choisissez la bonne décision. L\'ancienne reste dans l\'historique.', $this->retour);
    }

    public function reprendre()
    {
        $this->modele->reprendre($this->idProjet, $this->projet['etape_actuelle'], $_SESSION['id_utilisateur']);
        $this->noter('reprise', $this->idProjet, 'projet');
        $this->reussite('Le projet est repris à l\'étape où il était.', $this->retour);
    }

    // Abandon (avant la clôture) ou non-soumission (après) : une raison, puis le projet est archivé.
    // $zone est l'endroit où afficher l'erreur
    public function archiver($nature, $zone, $message)
    {
        $c = $this->lireChamps($_POST, ['type_cause', 'commentaire']);
        if (!isset(Listes::CAUSES[$c['type_cause']])) {
            $this->erreurs[$zone] = 'Choisissez une raison dans la liste.';
        } else {
            $this->modele->archiver($nature, $this->idProjet, $_SESSION['id_utilisateur'], $c['type_cause'], $c['commentaire']);
            $this->reussite($message, $this->retour);
        }
    }

    // ---------- Le dossier ----------

    // Les champs, lus dans la base
    public function lireDossier()
    {
        $p = $this->projet;
        return [
            'titre' => $p['titre'],
            'portee' => $p['portee'] ?? '',
            'type' => $p['type'] ?? '',
            // Le budget est rangé avec deux décimales (4800000.00) : on l'affiche sans
            'budget' => $p['budget'] === null ? '' : (string) round($p['budget']),
            'date_debut' => $p['date_debut'] ?? '',
            'date_fin' => $p['date_fin'] ?? ''
        ];
    }

    public function enregistrerDossier()
    {
        $this->dossier = $this->lireChamps($_POST, array_keys($this->dossier));
        $erreur = $this->verifierDossier($this->dossier);
        if ($erreur != '') {
            $this->erreurs['dossier'] = $erreur;
            return;
        }

        $this->modele->modifierDossier($this->idProjet, $this->dossier);

        // On dit au chercheur s'il peut passer à la suite (array_keys trouve ici les champs vides)
        $manquants = count(array_keys($this->dossier, ''));
        if ($manquants == 0) {
            $this->reussite('Dossier complet. Étape suivante : les partenaires et les documents.', $this->retour);
        }
        $this->reussite('Dossier enregistré. Il manque encore ' . $manquants . ' champ(s) pour passer à la suite.', $this->retour);
    }

    // Renvoie le message d'erreur, ou '' si tout va bien.
    // Seul le titre est obligatoire : les autres champs sont vérifiés s'ils sont remplis.
    public function verifierDossier($d)
    {
        if ($d['titre'] == '' || mb_strlen($d['titre']) > 255) {
            return 'Le titre est obligatoire (255 caractères au maximum).';
        }
        if ($d['portee'] != '' && !isset(Listes::PORTEES[$d['portee']])) {
            return 'Choisissez une portée dans la liste.';
        }
        if ($d['type'] != '' && !isset(Listes::TYPES[$d['type']])) {
            return 'Choisissez un type dans la liste.';
        }
        if ($d['budget'] != '' && (!is_numeric($d['budget']) || $d['budget'] < 0)) {
            return 'Le budget doit être un nombre positif, sans espaces (ex. : 4800000).';
        }
        if ($d['budget'] != '' && $d['budget'] > 9999999999) {
            return 'Le budget est trop grand.';
        }
        if ($d['date_debut'] != '' && !$this->estUneDate($d['date_debut'])) {
            return 'La date de début n\'est pas valide.';
        }
        if ($d['date_fin'] != '' && !$this->estUneDate($d['date_fin'])) {
            return 'La date de fin n\'est pas valide.';
        }
        if ($d['date_debut'] != '' && $d['date_fin'] != '' && $d['date_fin'] < $d['date_debut']) {
            return 'La date de fin doit être après la date de début.';
        }
        return '';
    }

    // ---------- Les partenaires ----------

    public function ajouterPartenaire()
    {
        $s = $this->lireChamps($_POST, array_keys($this->partenaireSaisi));
        $this->partenaireSaisi = $s;   // pour réafficher ce qui a été tapé s'il y a une erreur

        $modelePartenaire = new PartenaireModel();
        $erreur = $this->verifierPartenaire($s, $modelePartenaire);
        if ($erreur != '') {
            $this->erreurs['partenaire'] = $erreur;
            return;
        }

        // Un nouveau partenaire est créé seulement s'il n'existe pas encore
        $id = $s['id_partenaire'];
        if ($id == 'nouveau') {
            $id = $modelePartenaire->trouverOuCreer($s['nom'], $s['ville'], $s['id_pays']);
        }

        if (in_array($id, array_column($this->modele->getPartenaires($this->idProjet), 'id_partenaire'))) {
            $this->erreurs['partenaire'] = 'Ce partenaire est déjà dans le projet.';
            return;
        }
        $this->modele->ajouterPartenaires($this->idProjet, [$id]);
        $this->reussite('Le partenaire est ajouté au projet.', $this->retour . '&ouvrir=2');
    }

    // Renvoie le message d'erreur, ou '' si tout va bien
    public function verifierPartenaire($s, $modelePartenaire)
    {
        if (!in_array($s['id_pays'], array_column($modelePartenaire->getPays(), 'id_pays'))) {
            return 'Choisissez un pays, puis un partenaire.';
        }
        if ($s['id_partenaire'] == 'nouveau') {
            $valide = $s['nom'] != '' && $s['ville'] != '' && mb_strlen($s['nom']) <= 200 && mb_strlen($s['ville']) <= 100;
            return $valide ? '' : 'Donnez le nom (200 caractères) et la ville (100 caractères) du partenaire.';
        }
        $existe = in_array($s['id_partenaire'], array_column($modelePartenaire->getTous(), 'id_partenaire'));
        return $existe ? '' : 'Choisissez un partenaire dans la liste.';
    }

    public function retirerPartenaire()
    {
        $this->modele->retirerPartenaire($this->idProjet, $_POST['id_partenaire'] ?? 0);
        $this->reussite('Le partenaire est retiré du projet.', $this->retour . '&ouvrir=2');
    }

    // ---------- Les documents ----------

    // Le fichier est rangé dans la base
    public function ajouterDocument()
    {
        $fichier = $_FILES['fichier'] ?? null;
        $erreur = $this->verifierFichier($fichier);
        if ($erreur != '') {
            $this->erreurs['document'] = $erreur;
            return;
        }
        $modele = new DocumentModel();
        $modele->ajouter($this->idProjet, $fichier['name'], $fichier['type'], file_get_contents($fichier['tmp_name']));
        $this->reussite('Le document « ' . $fichier['name'] . ' » est ajouté.', $this->retour . '&ouvrir=2');
    }

    public function supprimerDocument()
    {
        $modele = new DocumentModel();
        $modele->supprimer($_POST['id_document'] ?? 0, $this->idProjet);
        $this->reussite('Le document est supprimé.', $this->retour . '&ouvrir=2');
    }

    // Renvoie le message d'erreur, ou '' si tout va bien
    public function verifierFichier($fichier)
    {
        if ($fichier == null || $fichier['error'] == UPLOAD_ERR_NO_FILE) {
            return 'Choisissez un fichier.';
        }
        if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE]) || $fichier['size'] > 5 * 1024 * 1024) {
            return 'Le fichier est trop lourd (5 Mo au maximum).';
        }
        if ($fichier['error'] != UPLOAD_ERR_OK) {
            return 'Le fichier n\'a pas pu être envoyé. Réessayez.';
        }
        // pathinfo donne l'extension du nom du fichier (ex. « pdf »)
        if (!in_array(strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION)), $this->extensions)) {
            return 'Ce type de fichier n\'est pas accepté. Formats acceptés : PDF, Word, Excel, PNG, JPG.';
        }
        if (mb_strlen($fichier['name']) > 255) {
            return 'Le nom du fichier est trop long.';
        }
        return '';
    }

    // ---------- L'aide du ministère ----------

    public function demanderAide()
    {
        $c = $this->lireChamps($_POST, ['type_besoin', 'description']);
        if (!isset(Listes::BESOINS[$c['type_besoin']])) {
            $this->erreurs['besoin'] = 'Choisissez le type d\'aide dont vous avez besoin.';
        } elseif ($c['description'] == '') {
            $this->erreurs['besoin'] = 'Décrivez votre besoin en quelques mots.';
        } elseif (mb_strlen($c['description']) > 1000) {
            $this->erreurs['besoin'] = 'La description est trop longue (1000 caractères au maximum).';
        } else {
            $modele = new AccompagnementModel();
            $modele->ajouter($this->idProjet, $c['type_besoin'], $c['description']);
            $this->reussite('Votre demande est envoyée au ministère.', $this->retour);
        }
    }
}
