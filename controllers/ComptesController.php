<?php
require_once 'controllers/GererController.php';
require_once 'models/ComptesModel.php';
require_once 'models/EtablissementModel.php';
require_once 'views/ComptesView.php';

// Deux pages presque pareilles : « Gestionnaires » (ministère) et « Administrateurs » (super admin)
class ComptesController extends GererController
{
    public $role;   // le rôle des comptes de la page

    public function gestionnaires()
    {
        $this->exigerMinistere();
        $this->page = 'gestionnaires';
        $this->role = 'gestionnaire';
        $this->champs = ['prenom', 'nom', 'id_etablissement', 'email'];

        $modele = new EtablissementModel();
        $etablissements = array_column($modele->getEtablissements(), 'nom', 'id_etablissement');
        $this->ouvrir(['etablissement' => $etablissements, 'manque' => $modele->getSansGestionnaire()]);
    }

    public function administrateurs()
    {
        $this->exigerRole(['super_admin']);
        $this->page = 'administrateurs';
        $this->role = 'admin';
        $this->champs = ['prenom', 'nom', 'email'];
        $this->ouvrir([]);
    }

    public function ouvrir($listes)
    {
        $this->modele = new ComptesModel($this->role);
        $this->vue = new ComptesView($this->role);
        if (($_POST['action'] ?? '') == 'lien') {
            $this->envoyerLien((int) ($_POST['id'] ?? 0));
        }
        $this->gerer(['statut' => ['valide' => 'Actif', 'invite' => 'Invité', 'desactive' => 'Désactivé']], $listes);
    }

    // &etablissement=3 dans l'adresse : l'établissement est déjà choisi
    public function lireDepart($id)
    {
        $depart = parent::lireDepart($id);
        if ($id == 0 && isset($depart['id_etablissement'])) {
            $depart['id_etablissement'] = (int) ($_GET['etablissement'] ?? 0);
        }
        return $depart;
    }

    public function verifier($s, $id)
    {
        if ($s['prenom'] == '' || $s['nom'] == '' || mb_strlen($s['prenom']) > 100 || mb_strlen($s['nom']) > 100) {
            return 'Écrivez le prénom et le nom (100 caractères au maximum).';
        }
        if (!filter_var($s['email'], FILTER_VALIDATE_EMAIL) || strlen($s['email']) > 150) {
            return 'Écrivez une adresse e-mail complète.';
        }
        if ($this->role == 'gestionnaire') {
            $modele = new EtablissementModel();
            $etablissement = $modele->trouver($s['id_etablissement']);
            if (!$etablissement) {
                return 'Choisissez un établissement dans la liste.';
            }
            $domaine = $etablissement['domaine_email'];
            if ($domaine != '' && !str_ends_with(strtolower($s['email']), '@' . strtolower($domaine))) {
                return 'L\'adresse doit se terminer par @' . $domaine . '.';
            }
        }
        $utilisateurs = new UtilisateurModel();
        if ($utilisateurs->emailExiste($s['email'], $id)) {
            return 'Cette adresse a déjà un compte.';
        }
        return '';
    }

    public function enregistrer($s, $id)
    {
        $s['email'] = strtolower($s['email']);
        $nomComplet = $s['prenom'] . ' ' . $s['nom'];

        if ($id > 0) {
            $this->modele->modifier($s, $id);
            $this->noter('modification', $id, 'utilisateur', $nomComplet);
            $this->reussite('Compte modifié : ' . $nomComplet . '.', $this->page);
        }

        $utilisateurs = new UtilisateurModel();
        $s = $utilisateurs->preparerLogin($s);
        $nouvelId = $utilisateurs->creerValide($s, $this->role, $s['id_etablissement'] ?? null, $_SESSION['id_utilisateur']);
        $this->noter('creation_compte', $nouvelId, 'utilisateur', $nomComplet);
        $this->preparerLien($nouvelId);
        $this->reussite('Compte créé pour ' . $nomComplet . '. Il choisira lui-même son mot de passe.', $this->page);
    }

    // Invitation à renvoyer, ou mot de passe oublié : dans les deux cas, un nouveau lien
    public function envoyerLien($id)
    {
        $compte = $this->modele->trouver($id);
        if (!$compte || $compte['statut'] != 'valide') {
            $this->aller($this->page);
        }
        $nom = $compte['prenom'] . ' ' . $compte['nom'];
        $this->preparerLien($id);
        $this->noter('lien_mot_de_passe', $id, 'utilisateur', $nom);
        $this->reussite('Nouveau lien créé pour ' . $nom . '.', $this->page);
    }

    // Pour un compte, « supprimer » veut dire désactiver. Un compte désactivé peut être réactivé.
    public function supprimer($id)
    {
        $compte = $this->modele->trouver($id);
        if (!$compte) {
            $this->aller($this->page);
        }
        $actif = $compte['statut'] == 'valide';
        $this->modele->changerStatut($id, $actif ? 'desactive' : 'valide');
        $nom = $compte['prenom'] . ' ' . $compte['nom'];
        $this->noter($actif ? 'desactivation' : 'reactivation', $id, 'utilisateur', $nom);
        $this->reussite(($actif ? 'Compte désactivé : ' : 'Compte réactivé : ') . $nom . '.', $this->page);
    }
}
