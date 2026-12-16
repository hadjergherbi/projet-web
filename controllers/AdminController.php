<?php
require_once 'views/AdminView.php';

class AdminController
{
    public function index()
    {
        $role = $_SESSION['role'] ?? '';

        // AdminController.php
if ($role != 'admin' && $role != 'super_admin') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $vue = new AdminView();
        $vue->afficher();
    }
}