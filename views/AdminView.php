<?php
class AdminView
{
    public function afficher()
    {
        $titre = 'Espace administration';
        require 'views/gabarit/entete_admin.php';

        $this->afficherBienvenue();

        require 'views/gabarit/pied_admin.php';
    }

    public function afficherBienvenue()
    {
?>

<main class="conteneur admin-page">
    <h1>Bonjour <?= htmlspecialchars($_SESSION['nom']) ?></h1>
    <p>Bienvenue dans l'espace d'administration.</p>
</main>

<?php
    }
}
