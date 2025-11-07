<?php
// Démarrer la session uniquement si elle n'est pas déjà active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header("Content-Type: application/json; charset=UTF-8");

// ⚡ Affichage des erreurs pour debug (à retirer en prod)
ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "jobBoard_db";

try {
    $con_db = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $con_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur de connexion à la base : " . $e->getMessage()
    ]);
    exit();
}

// Only execute the login handling when this file is requested directly by the browser
$shouldHandleLogin = (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME']));
if ($shouldHandleLogin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        echo json_encode(["success" => false, "message" => "Champs vides"]);
        exit();
    }

    try {
        $stmt = $con_db->prepare("SELECT id, motDePasse, prenom, nom, role FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $dbHash = $user['motDePasse'];

            $passwordMatches = false;

            // Temporary debug logging (do not log plaintext passwords)
            function _login_debug($data) {
                $path = '/tmp/login_debug.log';
                $entry = array_merge(['ts' => date('c')], $data);
                file_put_contents($path, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
            }

            // If password stored with password_hash()
            if (!empty($dbHash) && (strpos($dbHash, '$2y$') === 0 || strpos($dbHash, '$2a$') === 0 || strpos($dbHash, '$argon2') !== false)) {
                $passwordMatches = password_verify($password, $dbHash);
            } else {
                // Legacy MD5 check
                if (md5($password) === $dbHash) {
                    $passwordMatches = true;
                    // Rehash with password_hash and update DB
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    try {
                        $upd = $con_db->prepare("UPDATE users SET motDePasse = :hash WHERE id = :id");
                        $upd->execute(['hash' => $newHash, 'id' => $user['id']]);
                    } catch (Exception $e) {
                        // ignore update errors silently
                    }
                }
            }

            if ($passwordMatches) {
                // log successful match type
                _login_debug(['email' => $email, 'match' => 'ok']);
                // Regénérer l'ID de session pour éviter fixation
                session_regenerate_id(true);

                // Stocker un objet utilisateur minimal dans la session
                $_SESSION['current_user_id'] = $user['id'];
                $_SESSION['current_email'] = $email;
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'email' => $email,
                    'prenom' => $user['prenom'] ?? '',
                    'nom' => $user['nom'] ?? '',
                    'role' => $user['role'] ?? ''
                ];

                // Choisir la redirection selon le rôle
                $redirect = "../front_end/index.html";
                if (!empty($user['role']) && strtolower($user['role']) === 'admin') {
                    $redirect = "../front_end/adminDashboard.html";
                }

                echo json_encode([
                    "success" => true,
                    "redirect" => $redirect
                ]);
            } else {
                // Log failed attempt details (do not include submitted password)
                $isHashFormat = (!empty($dbHash) && (strpos($dbHash, '$2y$') === 0 || strpos($dbHash, '$2a$') === 0 || strpos($dbHash, '$argon2') !== false));
                $dbHashShort = substr($dbHash, 0, 10) . '...' ;
                _login_debug(['email' => $email, 'match' => 'failed', 'hash_format' => $isHashFormat ? 'password_hash' : 'legacy', 'dbHashSample' => $dbHashShort]);
                echo json_encode(["success" => false, "message" => "Email ou mot de passe incorrect"]);
            }
        } else {
            echo json_encode(["success" => false, "message" => "Email ou mot de passe incorrect"]);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Erreur serveur : " . $e->getMessage()]);
    }
    exit();
}




    