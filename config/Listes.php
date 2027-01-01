<?php
// Les listes de choix de tout le site, écrites une seule fois.
// À gauche la valeur de la base, à droite le texte affiché. Exemple : Listes::CAUSES['delais']
class Listes
{
    const TYPES = [
        'recherche' => 'Recherche', 'cooperation' => 'Coopération',
        'mobilite' => 'Mobilité', 'formation' => 'Formation'
    ];

    const PORTEES = ['national' => 'National', 'international' => 'International'];

    const ETAPES = [
        'intention' => 'Intention', 'draft' => 'Draft', 'preparation' => 'Préparation',
        'soumission' => 'Soumission', 'evaluation' => 'Évaluation',
        'accepte' => 'Accepté', 'refuse' => 'Refusé'
    ];

    // Un projet archivé sans avoir été soumis
    const ARCHIVAGES = ['abandon' => 'Projet abandonné', 'non_soumission' => 'Non-soumission justifiée'];

    // Les étapes où le projet n'est pas encore soumis, et celles où il l'est
    const AVANT_SOUMISSION = ['intention', 'draft', 'preparation'];
    const APRES_SOUMISSION = ['soumission', 'evaluation', 'accepte', 'refuse'];

    const CAUSES = [
        'eligibilite' => 'Éligibilité', 'manque_partenaires' => 'Manque de partenaires',
        'delais' => 'Délais', 'budget' => 'Budget', 'qualite_scientifique' => 'Qualité scientifique',
        'criteres_evaluation' => 'Critères d\'évaluation', 'autre' => 'Autre'
    ];

    const BESOINS = [
        'montage_budget' => 'Montage du budget', 'recherche_partenaires' => 'Recherche de partenaires',
        'redaction' => 'Rédaction du dossier', 'formation_plateforme' => 'Formation à la plateforme',
        'administratif' => 'Démarche administrative', 'autre' => 'Autre besoin'
    ];

    // Les actions du journal, et le texte affiché
    const ACTIONS = [
        'validation_compte' => 'Compte validé', 'refus_compte' => 'Inscription refusée',
        'creation_compte' => 'Compte créé', 'lien_mot_de_passe' => 'Lien de mot de passe créé',
        'desactivation' => 'Compte désactivé', 'reactivation' => 'Compte réactivé',
        'saisie_resultat' => 'Résultat saisi',
        'correction_decision' => 'Décision à corriger', 'reprise' => 'Projet abandonné repris', 'ajout_avis' => 'Avis d\'évaluateur ajouté',
        'retrait_avis' => 'Avis d\'évaluateur retiré', 'aide_en_cours' => 'Demande d\'aide prise en charge',
        'reponse_aide' => 'Réponse à une demande d\'aide', 'partenaire_verifie' => 'Partenaire vérifié',
        'partenaire_remplace' => 'Partenaire remplacé', 'ajout' => 'Ajout', 'modification' => 'Modification',
        'suppression' => 'Suppression', 'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive'
    ];

    // La base écrit les continents sans accent
    const CONTINENTS = [
        'Afrique' => 'Afrique', 'Amerique' => 'Amérique', 'Asie' => 'Asie',
        'Europe' => 'Europe', 'Oceanie' => 'Océanie'
    ];
}
