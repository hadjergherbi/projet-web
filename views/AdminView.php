<?php
class AdminView
{
    public function afficher()
    {
        $titre = 'Espace administration';
        require 'views/gabarit/entete_admin.php';
?>

<main class="conteneur admin-page">
    <h1>Bonjour <?= htmlspecialchars($_SESSION['nom']) ?></h1>
    <p>Bienvenue dans l'espace d'administration.</p>
</main>

<?php
        require 'views/gabarit/pied_admin.php';
    }
}