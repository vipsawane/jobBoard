<?php
// Connexion BDD
$db = new PDO("mysql:host=localhost;dbname=jobBoard_db;charset=utf8", "root", "1234");

// Inclure le contrôleur
require_once "controllers/annonceController.php";

// Récupérer l'URI demandée
$uri = $_SERVER["REQUEST_URI"];

if (strpos($uri, "/api/annonces") !== false) {
    $controller = new AnnonceController($db);
    $controller->index();
    exit;
}
