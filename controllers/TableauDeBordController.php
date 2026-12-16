<?php
require_once 'models/ProjetModel.php';
require_once 'models/ProgrammeModel.php';
require_once 'views/TableauDeBordView.php';

class TableauDeBordController
{
    public function index()
    {
        // Seul un chercheur connecté peut voir cette page
        if (($_SESSION['role'] ?? '') != 'porteur') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idPorteur = $_SESSION['id_utilisateur'];

        $modele = new ProjetModel();
        // Passe en évaluation les projets dont l'appel est clôturé
        $modele->mettreAJourEvaluations($idPorteur);

        $chiffres = $modele->getChiffresPorteur($idPorteur);
        $projets = $modele->getDuPorteur($idPorteur);
        $reponses = $modele->getReponsesRecentes($idPorteur);

        $modeleProgramme = new ProgrammeModel();
        $appels = $modeleProgramme->getAppelsEnCours();

        // On prépare chaque bloc de la page
        $aFaire = $this->preparerAFaire($projets, $reponses);
        $repartition = $this->compterParEtape($projets);
        $appels = $this->marquerBrouillons($appels, $projets);

        // Le prénom est le premier mot du nom de session
        $mots = explode(' ', $_SESSION['nom']);
        $prenom = $mots[0];

        $vue = new TableauDeBordView();
        $vue->afficher($prenom, $chiffres, $aFaire, $repartition, $appels);
    }

    // Nombre de jours entre aujourd'hui et une date (négatif si la date est passée)
    private function joursRestants($date)
    {
        $secondes = strtotime($date) - strtotime(date('Y-m-d'));
        return (int) round($secondes / 86400);
    }

    // Les actions qui attendent le chercheur, de la plus urgente à la moins urgente
    private function preparerAFaire($projets, $reponses)
    {
        $evaluations = [];
        $justifications = [];
        $aSoumettre = [];

        foreach ($projets as $projet) {
            $lien = 'index.php?page=projet&id=' . $projet['id_projet'];
            $titre = '« ' . htmlspecialchars($projet['titre']) . ' »';
            $pasSoumis = in_array($projet['etape_actuelle'], ['intention', 'draft', 'preparation']);
            $jours = $this->joursRestants($projet['date_cloture']);

            // 1. Projet en évaluation : la décision est à enregistrer
            if ($projet['etape_actuelle'] == 'evaluation') {
                $evaluations[] = [
                    'couleur' => '#FBBF24',
                    'titre' => 'Enregistrer la décision de l\'évaluation',
                    'texte' => $titre . ' attend sa décision.',
                    'bouton' => 'Enregistrer',
                    'lien' => $lien
                ];
            }

            // 2. Appel clôturé, projet pas soumis : il faut justifier
            if ($pasSoumis && $projet['archive'] == 0 && $jours < 0) {
                $justifications[] = [
                    'couleur' => '#F87171',
                    'titre' => 'Justifier la non-soumission',
                    'texte' => $titre . ' : l\'appel ' . htmlspecialchars($projet['programme']) . ' est clôturé.',
                    'bouton' => 'Justifier',
                    'lien' => $lien
                ];
            }

            // 3. Appel encore ouvert, projet pas soumis : il faut le soumettre
            if ($pasSoumis && $projet['archive'] == 0 && $jours >= 0) {
                $aSoumettre[] = [
                    'couleur' => '#FB923C',
                    'titre' => 'Soumettre avant le ' . date('d/m/Y', strtotime($projet['date_cloture'])),
                    'texte' => $titre . ' — ' . htmlspecialchars($projet['programme']) . ' ' . $projet['annee']
                             . ', clôture dans ' . $jours . ' jours.',
                    'bouton' => 'Continuer',
                    'lien' => $lien
                ];
            }
        }

        // 4. Les réponses du ministère à une demande d'accompagnement
        $nomsBesoins = [
            'montage_budget' => 'Montage du budget',
            'recherche_partenaires' => 'Recherche de partenaires',
            'redaction' => 'Rédaction',
            'formation_plateforme' => 'Formation à la plateforme',
            'administratif' => 'Démarche administrative',
            'autre' => 'Autre besoin'
        ];
        $lectures = [];
        foreach ($reponses as $reponse) {
            $lectures[] = [
                'couleur' => '#A7F3D0',
                'titre' => 'Lire la réponse du ministère',
                'texte' => 'Votre demande « ' . $nomsBesoins[$reponse['type_besoin']] . ' » a reçu une réponse le '
                         . date('d/m/Y', strtotime($reponse['date_traitement'])) . '.',
                'bouton' => 'Lire',
                'lien' => 'index.php?page=projet&id=' . $reponse['id_projet']
            ];
        }

        // On met les listes bout à bout, dans l'ordre d'urgence
        return array_merge($evaluations, $justifications, $aSoumettre, $lectures);
    }

    // Combien de projets à chaque étape (les projets archivés sont comptés à part)
    private function compterParEtape($projets)
    {
        $compte = [
            'intention' => 0, 'draft' => 0, 'preparation' => 0, 'soumission' => 0,
            'evaluation' => 0, 'accepte' => 0, 'refuse' => 0, 'archive' => 0
        ];

        foreach ($projets as $projet) {
            if ($projet['archive'] == 1) {
                $compte['archive']++;
            } else {
                $compte[$projet['etape_actuelle']]++;
            }
        }

        return $compte;
    }

    // Pour chaque appel ouvert : le chercheur y a-t-il un projet pas encore soumis ?
    private function marquerBrouillons($appels, $projets)
    {
        foreach ($appels as $i => $appel) {
            $appels[$i]['id_brouillon'] = 0;

            foreach ($projets as $projet) {
                $memeAppel = $projet['id_programme'] == $appel['id_programme'];
                $pasSoumis = in_array($projet['etape_actuelle'], ['intention', 'draft', 'preparation']);

                if ($memeAppel && $pasSoumis && $projet['archive'] == 0) {
                    $appels[$i]['id_brouillon'] = $projet['id_projet'];
                }
            }
        }

        return $appels;
    }
}