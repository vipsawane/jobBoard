<?php
// Retourne l'état de la session (JSON)
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

$resp = ['logged' => false];
if (isset($_SESSION['user'])) {
    $resp['logged'] = true;
    $resp['user'] = $_SESSION['user'];
}

echo json_encode($resp);
