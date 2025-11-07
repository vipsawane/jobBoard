<?php
// Endpoint simple pour les stats admin
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$confPath = __DIR__ . '/../../config/connexion.php';
if (!file_exists($confPath)) {
    echo json_encode(['success' => false, 'message' => 'Config introuvable']);
    exit;
}
require_once $confPath;
if (!isset($con_db)) { echo json_encode(['success'=>false,'message'=>'DB non initialisée']); exit; }

// Vérifier admin
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role'] ?? '') !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Accès refusé: admin uniquement']);
    exit;
}

try {
    $u = $con_db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $a = $con_db->query('SELECT COUNT(*) FROM annonce')->fetchColumn();
    $c = $con_db->query('SELECT COUNT(*) FROM candidature')->fetchColumn();
    echo json_encode(['success'=>true,'counts'=>['users'=>intval($u),'annonces'=>intval($a),'candidatures'=>intval($c)]]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
