<?php
require_once 'views/Composants.php';
require_once 'controllers/GestionController.php';
require_once 'controllers/FicheController.php';
require_once 'controllers/AvisController.php';
require_once 'models/GestionProjetsModel.php';
require_once 'models/NationalModel.php';
require_once 'models/UtilisateurModel.php';
require_once 'views/GestionProjetsView.php';
require_once 'views/GestionAjoutView.php';
require_once 'views/FicheNationaleView.php';

// Les projets de l'établissement : la liste, le résultat, l'export, la fiche et l'ajout.
// « extends GestionController » : on récupère verifierGestionnaire().
class GestionProjetsController extends GestionController
{
    // ==================== La liste des projets ====================

    public function liste()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];

        // Les projets soumis dont l'appel est clos passent en évaluation
        $modeleProjet = new ProjetModel();
        $modeleProjet->mettreAJourEvaluations();

        if ($this->formulaireEnvoye()) {
            $this->enregistrerResultat($idEtab);
        }

        // Les filtres viennent de l'adresse ; un filtre absent vaut ''
        $filtres = $this->lireChamps($_GET, ['recherche', 'etape', 'programme', 'surveiller']);

        $modele = new GestionProjetsModel();
        $projets = $modele->getProjets($idEtab, $filtres);

        // On ajoute à chaque projet : faut-il le surveiller ?
        foreach ($projets as $i => $projet) {
            $projets[$i]['a_surveiller'] = $this->estASurveiller($projet);
        }
        $nbSurveiller = count(array_filter(array_column($projets, 'a_surveiller')));

        // La case « Seulement les projets à surveiller »
        if ($filtres['surveiller'] == '1') {
            $projets = array_filter($projets, fn($projet) => $projet['a_surveiller']);
        }

        // L'export contient exactement les projets affichés
        if (isset($_GET['export'])) {
            $this->exporter($projets);
        }

        $programmes = [];
        foreach ($modele->getProgrammesUtilises($idEtab) as $programme) {
            $programmes[$programme['id_programme']] = $programme['nom'] . ' ' . $programme['annee'];
        }

        // Gardé pour revenir ici, avec les mêmes filtres
        $_SESSION['retour_gestion'] = 'gestion-projets&' . http_build_query($filtres);

        $vue = new GestionProjetsView();
        $vue->afficher([
            'etablissement' => $etablissement,
            'filtres' => $filtres,
            'listes' => ['etape' => Listes::ETAPES, 'programme' => $programmes],
            'projets' => $projets,
            'nbSurveiller' => $nbSurveiller,
            'message' => $this->lireMessage('message'),
            'lien' => $this->lireMessage('lien'),
            'erreur' => $this->lireMessage('erreur')
        ]);
    }

    // À surveiller : pas encore soumis, et (bloqué depuis plus de 30 jours, ou pas prêt à 15 jours de la clôture)
    public function estASurveiller($projet)
    {
        if ($projet['archive'] == 1 || !in_array($projet['etape_actuelle'], Listes::AVANT_SOUMISSION)) {
            return false;
        }
        $bloque = $projet['jours_etape'] > 30;
        $pasPret = $projet['etape_actuelle'] != 'preparation'
                   && $projet['jours_restants'] >= 0 && $projet['jours_restants'] <= 15;
        return $bloque || $pasPret;
    }

    // ---------- Le résultat ----------

    public function enregistrerResultat($idEtab)
    {
        $idProjet = $_POST['id'] ?? 0;
        $decision = $_POST['decision'] ?? '';
        $cause = $_POST['cause'] ?? '';
        $commentaire = mb_substr(trim($_POST['commentaire'] ?? ''), 0, 1000);
        $modele = new GestionProjetsModel();

        if (!$modele->attendResultat($idProjet, $idEtab)) {
            $_SESSION['erreur'] = 'Ce projet n\'attend pas de résultat.';
        } elseif ($decision != 'accepte' && $decision != 'refuse') {
            $_SESSION['erreur'] = 'Choisissez « Accepté » ou « Refusé ».';
        } elseif ($decision == 'refuse' && !isset(Listes::CAUSES[$cause])) {
            $_SESSION['erreur'] = 'Choisissez la cause du refus.';
        } else {
            // La même méthode que pour le chercheur : étape + historique + cause
            $modeleProjet = new ProjetModel();
            $modeleProjet->decider($idProjet, $decision, $_SESSION['id_utilisateur'], $cause, $commentaire);
            $this->noter('saisie_resultat', $idProjet, 'projet', Listes::ETAPES[$decision]);
            $_SESSION['message'] = 'Résultat enregistré. Le chercheur le verra sur sa fiche.';
        }

        $this->aller($_SESSION['retour_gestion'] ?? 'gestion-projets');
    }

    // ---------- L'export pour Excel ----------

    public function exporter($projets)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="projets-etablissement-' . date('Y-m-d') . '.csv"');

        // php://output : on écrit dans la réponse au lieu d'un vrai fichier
        $fichier = fopen('php://output', 'w');
        // Ces 3 octets (BOM) disent à Excel que le fichier est en UTF-8 : les accents s'affichent bien
        fwrite($fichier, "\xEF\xBB\xBF");

        fputcsv($fichier, ['Titre', 'Porteur', 'E-mail', 'Programme', 'Année', 'Clôture', 'Étape', 'Soumis le', 'Cause'], ';', '"', '');
        foreach ($projets as $projet) {
            $ligne = [
                $projet['titre'],
                $projet['prenom'] . ' ' . $projet['nom'],
                $projet['email'],
                $projet['programme'],
                $projet['annee'],
                Composants::date($projet['date_cloture']),
                Listes::ETAPES[$projet['etape_actuelle']],
                $projet['date_soumission'] ? Composants::date($projet['date_soumission']) : '',
                $projet['type_cause'] ? Listes::CAUSES[$projet['type_cause']] : ''
            ];
            fputcsv($fichier, array_map([$this, 'protegerCellule'], $ligne), ';', '"', '');
        }
        fclose($fichier);
        exit;
    }

    // Excel exécute une cellule qui commence par = + - ou @ : une apostrophe devant l'en empêche
    public function protegerCellule($texte)
    {
        if ($texte != '' && in_array(((string) $texte)[0], ['=', '+', '-', '@'])) {
            return "'" . $texte;
        }
        return $texte;
    }

    // ==================== La fiche (lecture seule) ====================

    public function fiche()
    {
        $etablissement = $this->verifierGestionnaire();
        $idProjet = $_GET['id'] ?? 0;
        $retour = 'index.php?page=' . ($_SESSION['retour_gestion'] ?? 'gestion-projets');

        $modele = new NationalModel();
        $projet = $modele->getProjet($idProjet);

        // Le gestionnaire voit seulement les projets de SON établissement
        if (!$projet || $projet['id_etablissement'] != $etablissement['id_etablissement']) {
            $this->aller('gestion-projets');
        }

        // Le téléchargement et les détails sont écrits dans FicheController
        $fiche = new FicheController();
        $fiche->telecharger($idProjet, 'gestion-projet');

        // La même vue que le ministère, avec un autre lien de retour
        $vue = new FicheNationaleView();
        $vue->pageFiche = 'gestion-projet';
        $vue->texteRetour = 'Retour aux projets de l\'établissement';
        $vue->message = $this->lireMessage('message');
        // Les commentaires s'ajoutent après la décision
        $vue->peutEcrireAvis = in_array($projet['etape_actuelle'], ['accepte', 'refuse']);
        $vue->saisieAvis = AvisController::lireSaisie();
        $vue->afficherFiche($projet, $fiche->lireDetails($idProjet), $retour);
    }

    // ==================== Ajouter un projet ====================

    public function ajout()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];
        $modele = new GestionProjetsModel();

        $chercheurs = $this->enListe($modele->getChercheurs($idEtab));
        $appels = $modele->getAppelsPossibles();
        $partenaires = $modele->getPartenairesParPays();

        // Les valeurs du formulaire (vides au premier affichage)
        $d = [
            'porteur' => 'compte', 'id_porteur' => '', 'prenom' => '', 'nom' => '', 'email' => '',
            'programme' => '', 'titre' => '', 'etape' => 'intention', 'date_soumission' => '', 'partenaires' => []
        ];
        $erreurs = [];

        if ($this->formulaireEnvoye()) {
            $d = $this->lireFormulaire($d);
            $erreurs = $this->verifierPorteur($d, $chercheurs, $etablissement['domaine_email'])
                     + $this->verifierProjet($d, $appels, $partenaires);

            if (count($erreurs) == 0) {
                $message = 'Projet enregistré. Il apparaît dans l\'espace du chercheur.';

                if ($d['porteur'] == 'sans') {
                    $utilisateurs = new UtilisateurModel();
                    $d = $utilisateurs->preparerLogin($d);
                    $message = 'Projet enregistré et compte créé. Le chercheur choisira lui-même son mot de passe.';
                }

                $idPorteur = $modele->ajouterProjet($d, $idEtab, $_SESSION['id_utilisateur']);
                if ($d['porteur'] == 'sans') {
                    $this->preparerLien($idPorteur);
                }
                $this->reussite($message, 'gestion-projets');
            }
        }

        $vue = new GestionAjoutView();
        $vue->afficher($d, $erreurs, $chercheurs, $appels, $partenaires, $etablissement);
    }

    // Remplace chaque valeur par celle du formulaire envoyé
    public function lireFormulaire($d)
    {
        $d = $this->lireChamps($_POST, array_keys($d));
        $d['email'] = strtolower($d['email']);
        $coches = $_POST['partenaires'] ?? [];
        $d['partenaires'] = is_array($coches) ? array_unique($coches) : [];
        return $d;
    }

    // Bloc 1 : le porteur. Renvoie les erreurs, par exemple ['nom' => 'Saisissez le nom.']
    public function verifierPorteur($d, $chercheurs, $domaine)
    {
        $erreurs = [];

        if ($d['porteur'] == 'compte') {
            if (!isset($chercheurs[$d['id_porteur']])) {
                $erreurs['id_porteur'] = 'Choisissez un chercheur dans la liste.';
            }
            return $erreurs;
        }
        if ($d['porteur'] != 'sans') {
            return ['id_porteur' => 'Indiquez si le chercheur a déjà un compte.'];
        }

        if ($d['prenom'] == '' || mb_strlen($d['prenom']) > 100) {
            $erreurs['prenom'] = 'Saisissez le prénom (100 caractères au maximum).';
        }
        if ($d['nom'] == '' || mb_strlen($d['nom']) > 100) {
            $erreurs['nom'] = 'Saisissez le nom (100 caractères au maximum).';
        }

        $utilisateurs = new UtilisateurModel();
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $erreurs['email'] = 'Saisissez une adresse e-mail complète.';
        } elseif ($domaine != '' && !str_ends_with($d['email'], '@' . strtolower($domaine))) {
            $erreurs['email'] = 'L\'adresse doit se terminer par @' . $domaine . '.';
        } elseif ($utilisateurs->emailExiste($d['email'])) {
            $erreurs['email'] = 'Cette adresse a déjà un compte : choisissez « Il a déjà un compte ».';
        }
        return $erreurs;
    }

    // Blocs 2 et 3 : le projet et son étape
    public function verifierProjet($d, $appels, $partenaires)
    {
        $erreurs = [];

        // On cherche l'appel choisi dans la liste proposée
        $appel = null;
        foreach ($appels as $a) {
            if ($a['id_programme'] == $d['programme']) {
                $appel = $a;
            }
        }
        if (!$appel) {
            $erreurs['programme'] = 'Choisissez un programme.';
        }

        if ($d['titre'] == '' || mb_strlen($d['titre']) > 255) {
            $erreurs['titre'] = 'Saisissez le titre du projet (255 caractères au maximum).';
        }

        // Chaque partenaire coché doit exister
        // (... met bout à bout les listes de chaque pays)
        $tous = array_merge(...array_values($partenaires));
        if (array_diff($d['partenaires'], array_column($tous, 'id_partenaire'))) {
            $erreurs['partenaires'] = 'Un des partenaires cochés n\'existe plus.';
        }

        if (!in_array($d['etape'], ['intention', 'draft', 'preparation', 'soumission'])) {
            $erreurs['etape'] = 'Choisissez l\'étape du projet.';
        } elseif ($appel && !$appel['ouvert'] && $d['etape'] != 'soumission') {
            $erreurs['etape'] = 'Cet appel est clos : seul un projet déjà soumis peut être ajouté.';
        }

        if ($d['etape'] == 'soumission') {
            $date = $d['date_soumission'];
            if (!$this->estUneDate($date)) {
                $erreurs['date_soumission'] = 'Indiquez la date de dépôt.';
            } elseif ($date > date('Y-m-d')) {
                $erreurs['date_soumission'] = 'La date de dépôt ne peut pas être dans le futur.';
            } elseif ($appel && ($date < $appel['date_ouverture'] || $date > $appel['date_cloture'])) {
                $erreurs['date_soumission'] = 'L\'appel était ouvert du ' . Composants::date($appel['date_ouverture'])
                                            . ' au ' . Composants::date($appel['date_cloture']) . '.';
            }
        }
        return $erreurs;
    }
}
