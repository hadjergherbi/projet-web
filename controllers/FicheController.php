<?php
require_once 'controllers/Controleur.php';
require_once 'models/ProjetModel.php';
require_once 'models/DocumentModel.php';
require_once 'models/AccompagnementModel.php';

// Ce que les trois fiches projet ont en commun (chercheur, gestionnaire, ministère)
class FicheController extends Controleur
{
    // Tout ce qu'une fiche affiche en plus du projet
    public function lireDetails($idProjet)
    {
        $modele = new ProjetModel();
        $modeleDocument = new DocumentModel();
        $modeleAccompagnement = new AccompagnementModel();

        return [
            'historique' => $modele->getHistorique($idProjet),
            'cause' => $modele->getCause($idProjet),
            'partenaires' => $modele->getPartenaires($idProjet),
            'documents' => $modeleDocument->getDuProjet($idProjet),
            'demandes' => $modeleAccompagnement->getDuProjet($idProjet),
            'avis' => $modele->getAvis($idProjet)
        ];
    }

    // Avec &telecharger=12 dans l'adresse, envoie le document 12 au navigateur.
    // $page est la fiche où revenir si le document n'existe pas.
    public function telecharger($idProjet, $page)
    {
        if (!isset($_GET['telecharger'])) {
            return;
        }
        $modele = new DocumentModel();
        $document = $modele->getUn($_GET['telecharger'], $idProjet);
        if (!$document) {
            $this->aller($page . '&id=' . $idProjet);
        }

        // Ces en-têtes disent au navigateur : « voici un fichier à enregistrer, avec ce nom »
        header('Content-Type: ' . $document['type_fichier']);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $document['nom_fichier']) . '"');
        header('Content-Length: ' . strlen($document['fichier']));
        print $document['fichier'];   // le contenu brut du fichier, pas du HTML
        exit;
    }
}
