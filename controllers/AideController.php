<?php
require_once 'controllers/Controleur.php';
require_once 'models/AccompagnementModel.php';
require_once 'models/NationalModel.php';
require_once 'views/AideView.php';

// La page « Demandes d'aide » : le ministère lit les demandes des chercheurs et y répond
class AideController extends Controleur
{
    public function index()
    {
        $this->exigerMinistere();

        if ($this->formulaireEnvoye()) {
            $this->traiter();
        }

        $modele = new AccompagnementModel();
        $modeleNational = new NationalModel();
        $vue = new AideView();

        $listes = [
            'statut' => $vue->nomsStatuts,
            'type' => Listes::BESOINS,
            'etablissement' => $this->enListe($modeleNational->getEtablissements())
        ];
        $filtres = $this->lireChoix($listes);

        // Après une réponse, on revient ici avec les mêmes filtres
        $_SESSION['retour_aide'] = 'aide&' . http_build_query($filtres);

        // Le message et l'erreur s'affichent une seule fois
        $erreur = $this->lireMessage('erreur_aide') ?: ['id' => 0, 'texte' => ''];

        $vue->afficher([
            'filtres' => $filtres,
            'listes' => $listes,
            'demandes' => $modele->getDemandes($filtres),
            'enAttente' => $modele->compterEnAttente(),
            'parType' => $modele->compterParType(),
            'message' => $this->lireMessage(),
            'erreur' => $erreur
        ]);
    }

    // Enregistre une réponse, ou marque la demande « En cours »
    public function traiter()
    {
        $modele = new AccompagnementModel();
        $id = (int) ($_POST['id'] ?? 0);
        $reponse = trim($_POST['reponse'] ?? '');
        $retour = $_SESSION['retour_aide'] ?? 'aide';

        // Les deux boutons du formulaire ont le même nom, « action », mais pas la même valeur
        if (($_POST['action'] ?? '') == 'en_cours') {
            if ($modele->prendreEnCharge($id, $_SESSION['id_utilisateur'])) {
                $this->noter('aide_en_cours', $id, 'besoin_accompagnement');
                $_SESSION['message'] = 'La demande est marquée « En cours ».';
            }
        } elseif ($reponse == '' || mb_strlen($reponse) > 2000) {
            $_SESSION['erreur_aide'] = [
                'id' => $id,
                'texte' => $reponse == '' ? 'Écrivez votre réponse avant de l\'envoyer.' : 'La réponse est trop longue (2000 caractères au maximum).'
            ];
            $retour .= '#demande-' . $id;
        } elseif ($modele->repondre($id, $reponse, $_SESSION['id_utilisateur'])) {
            $this->noter('reponse_aide', $id, 'besoin_accompagnement');
            $_SESSION['message'] = 'Réponse envoyée. Le chercheur la verra sur la fiche de son projet.';
        } else {
            $_SESSION['message'] = 'Cette demande a déjà reçu une réponse.';
        }

        $this->aller($retour);
    }
}
