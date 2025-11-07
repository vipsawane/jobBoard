<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Accès refusé : vous devez être connecté."
    ]);
    exit;
}

// Exemple de tableau d'offres (simule BDD)
$jobs = [
    1 => [
        'titre' => 'Développeur Web',
        'organisation' => 'Entreprise XYZ',
        'adresse' => 'Paris',
        'type' => 'CDI',
        'description' => 'Vous participerez au développement et à la maintenance d’applications web modernes.'
    ],
    2 => [
        'titre' => 'Designer UI/UX',
        'organisation' => 'Creative Studio',
        'adresse' => 'Lyon',
        'type' => 'CDD',
        'description' => 'Vous concevrez des interfaces attrayantes et ergonomiques pour nos clients.'
    ]
];

// Récupérer l'ID de l'offre via GET
$id = $_GET['id'] ?? null;

if ($id && isset($jobs[$id])) {
    $job = $jobs[$id];
    echo json_encode([
        "success" => true,
        "job" => $job
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Offre non trouvée."
    ]);
}

