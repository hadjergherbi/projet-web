<?php
require_once 'controllers/Controleur.php';
require_once 'models/PartenaireModel.php';
require_once 'views/GestionTableauView.php';
require_once 'views/GestionComptesView.php';

// L'espace du gestionnaire d'établissement
class GestionController extends Controleur
{
    // Les motifs possibles d'un refus d'inscription
    public $motifs = [
        'hors_etablissement' => 'Ne fait pas partie de l\'établissement',
        'email_non_institutionnel' => 'Adresse e-mail non institutionnelle',
        'doublon' => 'Compte en double',
        'autre' => 'Autre'
    ];

    // Vérifie que c'est bien un gestionnaire, et renvoie son établissement.
    // Toutes les pages de l'espace commenceront par cette vérification.
    public function verifierGestionnaire()
    {
        $this->exigerRole(['gestionnaire']);

        $modele = new GestionModel();
        $etablissement = $modele->getEtablissement($_SESSION['id_utilisateur']);

        // Un gestionnaire sans établissement ne peut rien voir
        if (!$etablissement) {
            $this->aller('accueil');
        }
        return $etablissement;
    }

    //  Le tableau de bord 
    public function tableau()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];
        $modele = new GestionModel();

        // La période choisie : cette année, l'année dernière, ou « tout » (= 0)
        $anneeCourante = (int) date('Y');
        $periode = $_GET['periode'] ?? '';
        // Sans choix : cette année, ou l'année dernière si rien n'est encore déclaré (début janvier)
        if ($periode == '') {
            $declares = $modele->getChiffres($idEtab, $anneeCourante)['declares'];
            $periode = ($declares > 0) ? $anneeCourante : $anneeCourante - 1;
        }
        if ($periode == 'tout') {
            $annee = 0;
        } elseif ($periode == $anneeCourante - 1) {
            $annee = $anneeCourante - 1;
        } else {
            $annee = $anneeCourante;
        }

        // Les chiffres de la période, et ceux de l'année d'avant pour les flèches ▲ ▼
        $chiffres = $modele->getChiffres($idEtab, $annee);
        $avant = null;
        if ($annee != 0) {
            $avant = $modele->getChiffres($idEtab, $annee - 1);
        }

        // Le graphique par mois montre toujours une année précise
        $anneeGraphique = ($annee == 0) ? $anneeCourante : $annee;

        $modelePartenaire = new PartenaireModel();

        $donnees = [
            'partenaires' => $modelePartenaire->compterPartenaires($idEtab),
            'etablissement' => $etablissement,
            'annee' => $annee,
            'anneeCourante' => $anneeCourante,
            'anneeGraphique' => $anneeGraphique,
            'chiffres' => $chiffres,
            'avant' => $avant,
            'chercheurs' => $modele->compterChercheurs($idEtab),
            'tauxNational' => $modele->getTauxNational(),
            'enAttente' => $modele->compterInscriptionsEnAttente($idEtab),
            'pasPrets' => $modele->compterPasPrets($idEtab),
            'bloques' => $modele->compterBloques($idEtab),
            'mois' => $modele->getSoumisParMois($idEtab, $anneeGraphique),
            'causes' => $modele->getCauses($idEtab, $annee),
            'appels' => $modele->getAppelsOuverts($idEtab),
            'echeances' => $this->preparerEcheances($modele->getAppelsOuverts($idEtab), $modele->getResultatsAVenir($idEtab)),
            'chercheursActifs' => $modele->getChercheursActifs($idEtab)
        ];

        $vue = new GestionTableauView();
        $vue->afficher($donnees);
    }

    // Les échéances : les clôtures d'appels et les dates de résultats, triées par date
    public function preparerEcheances($appels, $resultats)
    {
        $echeances = [];

        foreach ($appels as $appel) {
            $pasPrets = $appel['nb_projets'] - $appel['nb_preparation'] - $appel['nb_soumis'];
            $echeances[] = [
                'date' => $appel['date_cloture'],
                'type' => 'cloture',
                'titre' => 'Clôture ' . $appel['nom'] . ' ' . $appel['annee'],
                'texte' => $appel['nb_projets'] . ' projet(s), dont ' . $pasPrets . ' pas encore prêt(s)'
            ];
        }

        foreach ($resultats as $resultat) {
            $echeances[] = [
                'date' => $resultat['date_resultats'],
                'type' => 'resultats',
                'titre' => 'Résultats ' . $resultat['nom'] . ' ' . $resultat['annee'],
                'texte' => $resultat['nb_evaluation'] . ' projet(s) en évaluation'
            ];
        }

        // usort trie le tableau ; la fonction compare deux échéances par leur date
        usort($echeances, fn($a, $b) => strcmp($a['date'], $b['date']));

        // On garde les 4 premières
        return array_slice($echeances, 0, 4);
    }

    //  Les comptes des chercheurs 
    public function comptes()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];
        $modele = new GestionModel();

        if ($this->formulaireEnvoye()) {
            $this->traiterComptes($modele, $idEtab);
        }

        // L'onglet ouvert : attente (par défaut), valides, refuses ou desactives
        $onglets = ['attente' => 'en_attente', 'valides' => 'valide', 'refuses' => 'refuse', 'desactives' => 'desactive'];
        $onglet = $_GET['onglet'] ?? 'attente';
        if (!isset($onglets[$onglet])) {
            $onglet = 'attente';
        }

        $donnees = [
            'etablissement' => $etablissement,
            'onglet' => $onglet,
            'compteurs' => $modele->compterComptes($idEtab),
            'comptes' => $modele->getComptes($idEtab, $onglets[$onglet]),
            'motifs' => $this->motifs,
            'message' => $this->lireMessage(),
            'lien' => $this->lireMessage('lien')
        ];

        $vue = new GestionComptesView();
        $vue->afficher($donnees);
    }

    // Enregistre le choix du gestionnaire, puis revient à la liste avec un message
    public function traiterComptes($modele, $idEtab)
    {
        $action = $_POST['action'] ?? '';
        $idGestionnaire = $_SESSION['id_utilisateur'];
        $message = '';

        if ($action == 'valider') {
            $message = $modele->validerCompte($_POST['id'] ?? 0, $idEtab, $idGestionnaire)
                ? 'Compte validé. Le chercheur peut maintenant se connecter.'
                : 'Ce compte ne peut pas être validé (e-mail non confirmé ou déjà traité).';
        }

        // Tous les comptes cochés : (array) évite une erreur si rien n'est coché
        if ($action == 'valider_selection') {
            $nombre = 0;
            foreach ((array) ($_POST['ids'] ?? []) as $id) {
                if ($modele->validerCompte($id, $idEtab, $idGestionnaire)) {
                    $nombre++;
                }
            }
            $message = $nombre . ' compte(s) validé(s).';
        }

        if ($action == 'refuser') {
            $message = $this->refuserCompte($modele, $idEtab, $idGestionnaire);
        }
        if ($action == 'desactiver' || $action == 'reactiver') {
            $message = $this->changerAcces($modele, $idEtab, $action == 'desactiver');
        }

        // Mot de passe oublié : un lien pour en choisir un nouveau
        if ($action == 'lien') {
            $chercheur = $modele->getChercheur($_POST['id'] ?? 0, $idEtab);
            if ($chercheur) {
                $this->preparerLien($chercheur['id_utilisateur']);
                $this->noter('lien_mot_de_passe', $chercheur['id_utilisateur'], 'utilisateur', $chercheur['nom']);
                $message = 'Nouveau lien créé pour ' . $chercheur['nom'] . '.';
            }
        }

        // On revient sur l'onglet où était le gestionnaire
        $onglets = ['desactiver' => 'valides', 'lien' => 'valides', 'reactiver' => 'desactives'];
        $this->reussite($message, 'gestion-comptes&onglet=' . ($onglets[$action] ?? 'attente'));
    }

    // Désactive un chercheur, ou le réactive. Ses projets ne changent pas.
    public function changerAcces($modele, $idEtab, $desactiver)
    {
        $id = $_POST['id'] ?? 0;
        $fait = $desactiver
            ? $modele->changerStatut($id, $idEtab, 'valide', 'desactive')
            : $modele->changerStatut($id, $idEtab, 'desactive', 'valide');
        if (!$fait) {
            return 'Ce compte a déjà été traité.';
        }
        $this->noter($desactiver ? 'desactivation' : 'reactivation', $id, 'utilisateur');
        return $desactiver ? 'Compte désactivé. Ses projets sont gardés.' : 'Compte réactivé. Le chercheur peut de nouveau se connecter.';
    }

    // Refuse un compte avec un motif. Renvoie le message à afficher.
    public function refuserCompte($modele, $idEtab, $idGestionnaire)
    {
        $champs = $this->lireChamps($_POST, ['id', 'motif', 'precision']);
        if (!isset($this->motifs[$champs['motif']])) {
            return 'Choisissez le motif du refus.';
        }

        // Ce texte est rangé dans journal.details
        $details = $this->motifs[$champs['motif']];
        if ($champs['precision'] != '') {
            $details .= ' — ' . mb_substr($champs['precision'], 0, 500);
        }
        $fait = $modele->refuserCompte($champs['id'], $idEtab, $idGestionnaire, $details);
        return $fait ? 'Inscription refusée.' : 'Ce compte a déjà été traité.';
    }
}
