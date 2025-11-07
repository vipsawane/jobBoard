<?php

// Détecter si la requête attend du JSON (AJAX) ou non
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (stripos($acceptHeader, 'application/json') !== false);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "jobBoard_db";

// Crée le dossier uploads si nécessaire
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

try {
    $con_db = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $con_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Erreur de connexion BDD: " . $e->getMessage()]);
    exit;
}

if (isset($_POST['ok'])) {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $motDePasse = $_POST['motDePasse'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $apropos = trim($_POST['apropos'] ?? '');
    $role = trim($_POST['role'] ?? 'utilisateur');
    $cv = $_FILES['cv'] ?? null;

    // Traitement du fichier CV si envoyé
    $cvFilename = null;
    if (!empty($cv) && $cv['error'] === UPLOAD_ERR_OK) {
        $tmpName = $cv['tmp_name'];
        $origName = basename($cv['name']);
        // Générer un nom de fichier unique
        $cvFilename = uniqid('cv_') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
        $target = $uploadDir . '/' . $cvFilename;
        if (!move_uploaded_file($tmpName, $target)) {
            // on ignore l'upload mais on continue
            $cvFilename = null;
        }
    }

    // Hasher le mot de passe
    if ($motDePasse !== '') {
        $hashed = password_hash($motDePasse, PASSWORD_DEFAULT);
    } else {
        $hashed = '';
    }

    // Requête d'insertion (spécifier les colonnes explicitement)
    $sql = "INSERT INTO users (prenom, nom, motDePasse, phone, email, apropos, role, cv) VALUES (:prenom, :nom, :motDePasse, :phone, :email, :apropos, :role, :cv)";
    $req = $con_db->prepare($sql);
    try {
        $req->execute([
            ':prenom' => $prenom,
            ':nom' => $nom,
            ':motDePasse' => $hashed,
            ':phone' => $phone,
            ':email' => $email,
            ':apropos' => $apropos,
            ':role' => $role,
            ':cv' => $cvFilename
        ]);
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(["success" => true, "message" => "Inscription reussie"]);
        } else {
            // Redirection vers la page d'accueil front-end après inscription réussie
            header('Location: /front_end/index.html');
        }
    } catch (Exception $e) {
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Erreur insertion: " . $e->getMessage()]);
        } else {
            http_response_code(500);
            echo "Erreur insertion: " . htmlspecialchars($e->getMessage());
        }
    }
    exit;
} else {
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "veuillez saisir vos données de connexion"]);
    } else {
        http_response_code(400);
        echo "veuillez saisir vos données de connexion";
    }
}