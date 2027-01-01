<?php
require_once 'controllers/Controleur.php';
require_once 'models/ProgrammeModel.php';
require_once 'models/ProjetModel.php';
require_once 'models/PartenaireModel.php';
require_once 'views/IntentionView.php';

class IntentionController extends Controleur
{
    public function index()
    {
        $this->exigerRole(['porteur']);

        $modeleProgramme = new ProgrammeModel();
        $programmes = $modeleProgramme->getAppelsEnCours();

        // Tous les pays et tous les partenaires
        $modelePartenaire = new PartenaireModel();
        $pays = $modelePartenaire->getPays();
        $partenaires = $modelePartenaire->getTous();

        $titre = '';
        $idProgramme = '';
        $partenairesChoisis = [];
        $nouveaux = [];
        $erreurs = [];

        // Le formulaire a été envoyé
        if ($this->formulaireEnvoye()) {
            $titre = trim($_POST['titre'] ?? '');
            $idProgramme = $_POST['programme'] ?? '';

            // Le programme choisi doit être dans la liste des appels ouverts
            if (!in_array($idProgramme, array_column($programmes, 'id_programme'))) {
                $erreurs['programme'] = 'Choisissez un programme ouvert.';
            }

            if ($titre == '') {
                $erreurs['titre'] = 'Saisissez le titre du projet.';
            } elseif (mb_strlen($titre) > 255) {
                $erreurs['titre'] = 'Le titre est trop long (255 caractères au maximum).';
            }

            // Les partenaires cochés : on garde seulement ceux qui existent vraiment
            // (array_intersect garde les valeurs présentes dans les deux tableaux)
            $envoyes = $_POST['partenaires'] ?? [];
            if (is_array($envoyes)) {
                $partenairesChoisis = array_intersect(array_column($partenaires, 'id_partenaire'), $envoyes);
            }

            // Les partenaires ajoutés par le chercheur
            $nouveaux = $this->lireNouveaux($pays);
            foreach ($nouveaux as $nouveau) {
                if ($nouveau['erreur'] != '') {
                    $erreurs['partenaire'] = $nouveau['erreur'];
                }
            }

            // Aucune erreur : on enregistre puis on retourne à la liste
            if (count($erreurs) == 0) {
                // Chaque nouveau partenaire est créé (ou retrouvé s'il existe déjà)
                foreach ($nouveaux as $nouveau) {
                    $partenairesChoisis[] = $modelePartenaire->trouverOuCreer($nouveau['nom'], $nouveau['ville'], $nouveau['id_pays']);
                }
                // Si le même partenaire est coché deux fois, on ne le garde qu'une fois
                $partenairesChoisis = array_unique($partenairesChoisis);

                $modeleProjet = new ProjetModel();
                $modeleProjet->creerIntention($_SESSION['id_utilisateur'], $idProgramme, $titre, $partenairesChoisis);
                $this->aller('mes-projets');
            }
        }

        $vue = new IntentionView();
        $vue->afficher($programmes, $titre, $idProgramme, $erreurs, $pays, $partenaires, $partenairesChoisis, $nouveaux);
    }

    // Lit les partenaires ajoutés (trois listes envoyées par le formulaire)
    // et vérifie chacun. Renvoie un tableau : nom, ville, id_pays, erreur.
    public function lireNouveaux($pays)
    {
        $noms = $_POST['nouveaux_noms'] ?? [];
        $villes = $_POST['nouveaux_villes'] ?? [];
        $listePays = $_POST['nouveaux_pays'] ?? [];

        if (!is_array($noms) || !is_array($villes) || !is_array($listePays)) {
            return [];
        }

        $idsPays = array_column($pays, 'id_pays');

        $nouveaux = [];
        foreach ($noms as $i => $nom) {
            $nom = trim($nom);
            $ville = trim($villes[$i] ?? '');
            $idPays = $listePays[$i] ?? '';

            $erreur = '';
            if ($nom == '' || $ville == '') {
                $erreur = 'Chaque partenaire ajouté doit avoir un nom et une ville.';
            } elseif (mb_strlen($nom) > 200 || mb_strlen($ville) > 100) {
                $erreur = 'Le nom (200 caractères) ou la ville (100 caractères) d\'un partenaire est trop long.';
            } elseif (!in_array($idPays, $idsPays)) {
                $erreur = 'Le pays d\'un partenaire ajouté n\'est pas valide.';
            }

            $nouveaux[] = ['nom' => $nom, 'ville' => $ville, 'id_pays' => $idPays, 'erreur' => $erreur];
        }

        return $nouveaux;
    }
}
