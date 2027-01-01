<?php
require_once 'config/Listes.php';

// Morceaux de page réutilisés par plusieurs vues.
// On les appelle ainsi : Composants::message('erreur', 'Titre', 'Texte');
class Composants
{
    // Couleur du point de chaque étape
    public static $couleursEtapes = [
        'intention' => '#64748B', 'draft' => '#94A3B8', 'preparation' => '#0EA5E9',
        'soumission' => '#2563EB', 'evaluation' => '#7C3AED',
        'accepte' => '#059669', 'refuse' => '#DC2626'
    ];

    public static function nomEtape($etape)
    {
        return Listes::ETAPES[$etape] ?? Listes::ARCHIVAGES[$etape];
    }

    public static function couleurEtape($etape)
    {
        return self::$couleursEtapes[$etape];
    }

    // ---------- Petits calculs pour l'affichage ----------

    // '2026-12-31' devient '31/12/2026' (et une date vide reste vide)
    public static function date($date)
    {
        return $date ? date('d/m/Y', strtotime($date)) : null;
    }

    // Nombre de jours entre aujourd'hui et une date (négatif si la date est passée)
    public static function joursRestants($date)
    {
        return (int) round((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    }

    // On ne divise jamais par zéro : « — » s'il n'y a rien à calculer
    public static function pourcent($partie, $total)
    {
        return ($total == 0) ? '—' : round($partie * 100 / $total) . ' %';
    }

    // « Karim Meziane » donne « KM »
    public static function initiales($nom)
    {
        $mots = explode(' ', $nom);
        return mb_strtoupper(mb_substr($mots[0], 0, 1) . mb_substr(end($mots), 0, 1));
    }

    // ---------- Petits morceaux de page ----------

    // Le message vert après une action réussie (rien s'il est vide)
    public static function reussite($message)
    {
        if ($message != '') {
?>
<p class="message-ok" role="status"><?= htmlspecialchars($message) ?></p>
<?php
        }
    }

    // Les choix d'une liste déroulante. $options : [valeur => texte affiché]
    // $choixVide est le premier choix (« Tous »...) ; '' pour ne pas en mettre.
    public static function options($options, $valeur = '', $choixVide = '')
    {
?>
<?php if ($choixVide != ''): ?>
    <option value=""><?= $choixVide ?></option>
<?php endif; ?>
<?php foreach ($options as $cle => $texte): ?>
    <option value="<?= $cle ?>" <?php if ($cle == $valeur): ?>selected<?php endif; ?>><?= htmlspecialchars($texte) ?></option>
<?php endforeach; ?>
<?php
    }

    // La première ligne d'un tableau. $colonnes : les titres, de gauche à droite
    public static function enTetes($colonnes)
    {
?>
<thead>
    <tr>
        <?php foreach ($colonnes as $colonne): ?>
            <th scope="col"><?= $colonne ?></th>
        <?php endforeach; ?>
    </tr>
</thead>
<?php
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

    // Le texte et la couleur du statut d'un projet.
    // Un projet jamais soumis alors que l'appel est clos (ou archivé) est « non concrétisé »
    public static function statutProjet($projet)
    {
        $clos = $projet['date_cloture'] < date('Y-m-d');
        if (in_array($projet['etape_actuelle'], Listes::AVANT_SOUMISSION) && ($projet['archive'] == 1 || $clos)) {
            return ['Non concrétisé', '#B45309'];
        }
        return [self::nomEtape($projet['etape_actuelle']), self::couleurEtape($projet['etape_actuelle'])];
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

    // Le lien à copier pour que quelqu'un choisisse son mot de passe ('' : rien n'est affiché)
    public static function lien($lien)
    {
        if ($lien == '') {
            return;
        }
?>
<div class="lien-acces">
    <p><strong>Transmettez-lui ce lien.</strong> Il marche une seule fois, pendant 7 jours.</p>
    <p><a href="<?= htmlspecialchars($lien) ?>"><?= htmlspecialchars($lien) ?></a></p>
</div>
<?php
    }

    // Un bouton qui envoie une action pour une ligne (petit formulaire POST)
    public static function bouton($page, $id, $action, $texte, $classe = 'bouton-clair')
    {
?>
<form method="post" action="index.php?page=<?= $page ?>">
    <input type="hidden" name="action" value="<?= $action ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit" class="<?= $classe ?>"><?= $texte ?></button>
</form>
<?php
    }

    // Un bouton qui demande une confirmation : <details> s'ouvre et se ferme sans JavaScript
    public static function confirmation($page, $id, $action, $texte, $question, $type = '')
    {
?>
<details class="m-confirmer">
    <summary class="bouton-clair"><?= $texte ?></summary>
    <form method="post" action="index.php?page=<?= $page ?>">
        <input type="hidden" name="action" value="<?= $action ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php if ($type != ''): ?><input type="hidden" name="type" value="<?= $type ?>"><?php endif; ?>
        <p class="n-petit"><?= $question ?></p>
        <button type="submit" class="m-rouge">Confirmer</button>
    </form>
</details>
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

    // ---------- Le menu de gauche ----------

    // Une icône : $dessin contient les traits du dessin SVG
    public static function icone($dessin)
    {
?>
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><?= $dessin ?></svg>
<?php
    }

    // Un lien du menu. $lien : [page, texte, icône, autres pages qui allument ce lien, nombre à afficher (facultatif)]
    public static function lienMenu($lien, $icones, $pageActuelle)
    {
        $actif = ($pageActuelle === $lien[0] || in_array($pageActuelle, $lien[3]));
?>
<a href="index.php?page=<?= $lien[0] ?>" <?php if ($actif): ?>aria-current="page"<?php endif; ?>>
    <?php self::icone($icones[$lien[2]]); ?>
    <span><?= $lien[1] ?></span>
    <?php if (($lien[4] ?? 0) > 0): ?><span class="menu-nombre"><?= $lien[4] ?></span><?php endif; ?>
</a>
<?php
    }
}
