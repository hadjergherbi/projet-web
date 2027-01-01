<?php
require_once 'controllers/GestionController.php';
require_once 'models/NationalModel.php';
require_once 'views/PartenairesView.php';
require_once 'views/PartenaireView.php';

// La page « Partenaires » : la carte du monde et les partenaires les plus actifs.
// Et la fiche d'un partenaire, avec sa vérification par le ministère.
// « extends GestionController » : on récupère verifierGestionnaire().
// Elles servent au ministère (tous les établissements) et au gestionnaire (seulement le sien).
class PartenairesController extends GestionController
{
    // Est-ce le ministère ? (les deux rôles admin)
    public function estMinistere()
    {
        return in_array($_SESSION['role'] ?? '', ['admin', 'super_admin']);
    }

    // Vérifie le rôle. Renvoie '' pour le ministère, ou l'établissement du gestionnaire.
    public function verifierAcces()
    {
        if ($this->estMinistere()) {
            return '';
        }
        return $this->verifierGestionnaire()['id_etablissement'];
    }

    // ==================== La page « Partenaires » ====================

    public function index()
    {
        $idEtablissement = $this->verifierAcces();
        $ministere = $this->estMinistere();
        $filtres = $this->lireChamps($_GET, ['pays', 'programme', 'etablissement', 'annee']);

        // Le gestionnaire ne choisit pas l'établissement : on impose le sien,
        // même s'il écrit un autre numéro dans l'adresse
        if (!$ministere) {
            $filtres['etablissement'] = $idEtablissement;
        }

        $modele = new PartenaireModel();
        $modeleNational = new NationalModel();

        // Les choix des listes déroulantes
        $listes = [
            'pays' => $this->enListe($modele->getPaysPartenaires($idEtablissement)),
            'programme' => $this->enListe($modeleNational->getProgrammes()),
            'etablissement' => $this->enListe($modeleNational->getEtablissements()),
            'annee' => $this->dernieresAnnees()
        ];

        $vue = new PartenairesView();
        $vue->afficher([
            'ministere' => $ministere,
            'message' => $this->lireMessage(),
            'aVerifier' => $ministere ? $modele->getAVerifier() : [],
            'filtres' => $filtres,
            'listes' => $listes,
            'collaborations' => $modele->getCollaborations($filtres),
            'actifs' => $modele->getPlusActifs($filtres)
        ]);
    }

    // ==================== La fiche d'un partenaire ====================

    public function fiche()
    {
        $idEtablissement = $this->verifierAcces();
        $ministere = $this->estMinistere();
        $modele = new PartenaireModel();

        $id = (int) ($_GET['id'] ?? 0);
        $partenaire = $modele->getPartenaire($id);
        $projets = $modele->getProjetsCommuns($id, $idEtablissement);

        // Le partenaire n'existe pas, ou il ne travaille pas avec l'établissement du gestionnaire
        if (!$partenaire || (!$ministere && count($projets) == 0)) {
            $this->aller('partenaires');
        }

        // Ce que les formulaires affichent au départ : les valeurs de la base
        $saisie = ['nom' => $partenaire['nom'], 'ville' => $partenaire['ville'],
                   'id_pays' => $partenaire['id_pays'], 'id_bon' => ''];
        $erreur = '';
        $ouvert = '';   // le formulaire à garder ouvert quand il y a une erreur

        // Seul le ministère peut modifier un partenaire
        if ($ministere && $this->formulaireEnvoye()) {
            $ouvert = (($_POST['action'] ?? '') == 'remplacer') ? 'remplacer' : 'enregistrer';
            $saisie = $this->lireChamps($_POST, ['nom', 'ville', 'id_pays', 'id_bon']);
            if ($ouvert == 'remplacer') {
                $erreur = $this->remplacer($partenaire, $saisie['id_bon']);
            } else {
                $erreur = $this->enregistrer($partenaire, $saisie);
            }
        }

        $vue = new PartenaireView();
        $vue->afficherPartenaire([
            'ministere' => $ministere,
            'partenaire' => $partenaire,
            'projets' => $projets,
            'pays' => $ministere ? array_column($modele->getPays(), 'nom', 'id_pays') : [],
            'verifies' => $ministere ? $this->enListe($modele->getVerifies($id, $partenaire['id_pays'])) : [],
            'saisie' => $saisie,
            'erreur' => $erreur,
            'ouvert' => $ouvert,
            'message' => $this->lireMessage()
        ]);
    }

    // « Valider » ou « Corriger » : mêmes champs, même enregistrement.
    // Renvoie le texte de l'erreur, ou redirige si tout va bien.
    public function enregistrer($partenaire, $saisie)
    {
        $modele = new PartenaireModel();
        $id = $partenaire['id_partenaire'];

        if ($saisie['nom'] == '' || $saisie['ville'] == '') {
            return 'Écrivez le nom et la ville du partenaire.';
        }
        if (mb_strlen($saisie['nom']) > 200 || mb_strlen($saisie['ville']) > 100) {
            return 'Le nom (200 caractères) ou la ville (100 caractères) est trop long.';
        }
        // array_column prend seulement les identifiants des pays
        if (!in_array($saisie['id_pays'], array_column($modele->getPays(), 'id_pays'))) {
            return 'Choisissez un pays dans la liste.';
        }
        if ($modele->nomDejaPris($id, $saisie['nom'], $saisie['id_pays'])) {
            return 'Un autre partenaire a déjà ce nom dans ce pays.';
        }

        $modele->enregistrerVerifie($id, $saisie['nom'], $saisie['ville'], $saisie['id_pays']);
        $this->noter('partenaire_verifie', $id, 'partenaire', 'Avant : ' . $partenaire['nom'] . ', ' . $partenaire['ville']);

        $this->reussite($partenaire['verifie'] ? 'Le partenaire est corrigé.' : 'Le partenaire est validé.', 'partenaire&id=' . $id);
    }

    // « Non, il existe déjà » : on garde le bon partenaire à la place de celui-ci
    public function remplacer($partenaire, $idBon)
    {
        $modele = new PartenaireModel();
        $id = $partenaire['id_partenaire'];
        $bon = $modele->getPartenaire((int) $idBon);

        if ($partenaire['verifie']) {
            return 'Ce partenaire est déjà vérifié.';
        }
        if (!$bon || !$bon['verifie']) {
            return 'Choisissez le bon partenaire dans la liste.';
        }

        $modele->remplacer($id, $bon['id_partenaire']);
        $this->noter('partenaire_remplace', $id, 'partenaire', $partenaire['nom'] . ' remplacé par ' . $bon['nom']);

        $this->reussite('« ' . $partenaire['nom'] . ' » est remplacé par « ' . $bon['nom'] . ' ».',
                        'partenaire&id=' . $bon['id_partenaire']);
    }
}
