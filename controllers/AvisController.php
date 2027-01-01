<?php
require_once 'controllers/Controleur.php';
require_once 'models/AvisModel.php';
require_once 'views/AvisView.php';

// Reçoit le formulaire des commentaires des évaluateurs.
// Cette page n'affiche rien : elle enregistre, puis elle revient à la fiche du projet.
class AvisController extends Controleur
{
    public function index()
    {
        $this->exigerRole(['porteur', 'gestionnaire']);
        $role = $_SESSION['role'];
        if (!$this->formulaireEnvoye()) {
            $this->aller('connexion');
        }

        // (int) : on garde seulement un nombre, car il sert dans l'adresse de retour
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $modele = new AvisModel();

        // Chaque rôle a sa fiche projet
        $pageFiche = ($role == 'porteur') ? 'projet' : 'gestion-projet';
        $retour = '' . $pageFiche . '&id=' . $idProjet;

        if (!$modele->peutEcrire($idProjet, $_SESSION['id_utilisateur'], $role)) {
            $this->aller($retour);
        }

        if (($_POST['action'] ?? '') == 'retirer') {
            $idCommentaire = (int) ($_POST['id_commentaire'] ?? 0);
            if ($modele->retirer($idCommentaire, $idProjet)) {
                $this->noter('retrait_avis', $idCommentaire, 'commentaire_evaluateur');
                $this->reussite('Le commentaire est retiré.', $retour);
            }
            $this->aller($retour);
        }

        // Ajouter un commentaire
        $saisi = $this->lireChamps($_POST, ['categorie', 'texte', 'recommandation', 'date']);

        $erreur = $this->verifier($saisi);
        if ($erreur != '') {
            // On garde l'erreur et le texte tapé : la fiche va les réafficher
            $_SESSION['avis'] = ['erreur' => $erreur, 'saisi' => $saisi];
            // #avis : le navigateur descend directement au formulaire
            $this->aller($retour . '#avis');
        }

        $id = $modele->ajouter($idProjet, $saisi['categorie'], $saisi['texte'], $saisi['recommandation'], $saisi['date']);
        $this->noter('ajout_avis', $id, 'commentaire_evaluateur');
        $this->reussite('Le commentaire de l\'évaluateur est ajouté.', $retour);
    }

    // Renvoie le message d'erreur, ou '' si tout va bien
    public function verifier($saisi)
    {
        $vue = new AvisView();
        if (!isset($vue->categories[$saisi['categorie']])) {
            return 'Choisissez le sujet du commentaire.';
        }
        if ($saisi['texte'] == '') {
            return 'Écrivez le commentaire de l\'évaluateur.';
        }
        if (mb_strlen($saisi['texte']) > 3000 || mb_strlen($saisi['recommandation']) > 3000) {
            return 'Le texte est trop long (3000 caractères au maximum).';
        }
        if (!$this->estUneDate($saisi['date'])) {
            return 'Indiquez la date du commentaire.';
        }
        if ($saisi['date'] > date('Y-m-d')) {
            return 'La date ne peut pas être dans le futur.';
        }
        return '';
    }

    // Lit l'erreur et le texte gardés en session, puis les efface (utilisé par les deux fiches)
    public static function lireSaisie()
    {
        $avis = $_SESSION['avis'] ?? null;
        unset($_SESSION['avis']);

        if ($avis) {
            return $avis;
        }
        return ['erreur' => '', 'saisi' => ['categorie' => '', 'texte' => '', 'recommandation' => '', 'date' => date('Y-m-d')]];
    }
}
