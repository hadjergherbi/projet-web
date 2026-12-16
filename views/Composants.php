<?php
// Morceaux de page réutilisés par plusieurs vues.
// On les appelle ainsi : Composants::message('erreur', 'Titre', 'Texte');
class Composants
{
    // Nom lisible de chaque étape d'un projet
    private static $nomsEtapes = [
        'intention' => 'Intention', 'draft' => 'Draft', 'preparation' => 'Préparation',
        'soumission' => 'Soumission', 'evaluation' => 'Évaluation',
        'accepte' => 'Accepté', 'refuse' => 'Refusé'
    ];

    // Couleur du point de chaque étape
    private static $couleursEtapes = [
        'intention' => '#64748B', 'draft' => '#94A3B8', 'preparation' => '#0EA5E9',
        'soumission' => '#2563EB', 'evaluation' => '#7C3AED',
        'accepte' => '#059669', 'refuse' => '#DC2626'
    ];

    public static function nomEtape($etape)
    {
        return self::$nomsEtapes[$etape];
    }

    public static function couleurEtape($etape)
    {
        return self::$couleursEtapes[$etape];
    }

    // Petite pastille avec un point de couleur (« Accepté », « Draft »...)
    public static function pastilleEtat($libelle, $couleur)
    {
?>
<span class="pastille-etat">
    <span class="pastille-point" style="background: <?= $couleur ?>"></span>
    <?= $libelle ?>
</span>
<?php
    }

    // Titre de la page + sous-titre, avec un bouton vert facultatif à droite
    public static function enTetePage($titre, $sousTitre, $libelleBouton = '', $lienBouton = '')
    {
?>
<div class="page-haut">
    <div>
        <h1><?= htmlspecialchars($titre) ?></h1>
        <p class="page-sous-titre"><?= $sousTitre ?></p>
    </div>
    <?php if ($libelleBouton != ''): ?>
        <a href="<?= $lienBouton ?>" class="bouton-vert"><?= $libelleBouton ?></a>
    <?php endif; ?>
</div>
<?php
    }

    // La frise des 6 étapes d'un projet
    public static function frise($etapeActuelle)
    {
        $noms = ['Intention', 'Draft', 'Préparation', 'Soumission', 'Évaluation', 'Décision'];
        $positions = [
            'intention' => 0, 'draft' => 1, 'preparation' => 2,
            'soumission' => 3, 'evaluation' => 4, 'accepte' => 6, 'refuse' => 6
        ];
        $position = $positions[$etapeActuelle];
?>
<ol class="frise" aria-label="Étapes du projet">
    <?php foreach ($noms as $i => $nom): ?>
        <?php
        if ($i < $position) {
            $etat = 'fait';
            $texte = 'Terminée';
        } elseif ($i == $position) {
            $etat = 'en-cours';
            $texte = 'En cours';
        } else {
            $etat = 'avenir';
            $texte = 'À venir';
        }
        // La dernière case affiche la décision quand elle existe
        if ($i == 5 && $etapeActuelle == 'accepte') {
            $nom = 'Accepté';
        }
        if ($i == 5 && $etapeActuelle == 'refuse') {
            $nom = 'Refusé';
        }
        ?>
        <li class="frise-etape frise-<?= $etat ?>">
            <span class="frise-etat"><?= $texte ?></span>
            <span class="frise-nom"><?= $nom ?></span>
        </li>
    <?php endforeach; ?>
</ol>
<?php
    }

    // Un message coloré : type = 'erreur' ou 'info'
    public static function message($type, $titre, $texte)
    {
?>
<div class="message message-<?= $type ?>" role="alert">
    <strong><?= $titre ?></strong>
    <p><?= $texte ?></p>
</div>
<?php
    }

    // Un champ de formulaire : étiquette + zone de saisie + aide + erreur
    public static function champ($id, $etiquette, $valeur, $erreur = '', $type = 'text', $autocomplete = '', $aide = '', $idAide = '')
    {
?>
<div class="champ">
    <label for="<?= $id ?>"><?= $etiquette ?></label>
    <input type="<?= $type ?>" id="<?= $id ?>" name="<?= $id ?>"
           <?php if ($type != 'password'): ?>value="<?= htmlspecialchars($valeur) ?>"<?php endif; ?>
           <?php if ($autocomplete != ''): ?>autocomplete="<?= $autocomplete ?>"<?php endif; ?> required>
    <?php if ($aide != '' || $idAide != ''): ?>
        <p class="aide" <?php if ($idAide != ''): ?>id="<?= $idAide ?>"<?php endif; ?>><?= $aide ?></p>
    <?php endif; ?>
    <?php if ($erreur != ''): ?>
        <p class="erreur-champ"><?= $erreur ?></p>
    <?php endif; ?>
</div>
<?php
    }

    // Le panneau de gauche « où en est votre compte » (connexion, inscription, confirmation)
    // $etats : pour chaque étape, 'fait', 'ici', 'refus' ou ''
    public static function suivi($titre, $intro, $noms, $textes, $etats, $badge = '')
    {
?>
<aside class="suivi">
    <h2><?= $titre ?></h2>
    <p><?= $intro ?></p>

    <ol class="suivi-liste">
        <?php foreach ($noms as $i => $nom): ?>
            <li class="suivi-etape suivi-<?= $etats[$i] ?>">
                <span class="suivi-marqueur">
                    <?php if ($etats[$i] == 'fait'): ?>✓<?php elseif ($etats[$i] == 'refus'): ?>×<?php else: ?><?= $i + 1 ?><?php endif; ?>
                </span>
                <div>
                    <p class="suivi-nom">
                        <?= $nom ?>
                        <?php if ($badge != '' && ($etats[$i] == 'ici' || $etats[$i] == 'refus')): ?>
                            <span class="suivi-badge"><?= $badge ?></span>
                        <?php endif; ?>
                    </p>
                    <p class="suivi-texte"><?= $textes[$i] ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</aside>
<?php
    }
}
