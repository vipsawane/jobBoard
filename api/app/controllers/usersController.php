<?php
// Simple controller pour listing & suppression d'utilisateurs (admin)
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$confPath = __DIR__ . '/../../config/connexion.php';
if (!file_exists($confPath)) { echo json_encode(['success'=>false,'message'=>'Config introuvable']); exit; }
require_once $confPath;
if (!isset($con_db)) { echo json_encode(['success'=>false,'message'=>'DB non initialisée']); exit; }

// allow admin or logged-in user for certain actions
if (!isset($_SESSION['user'])) {
	echo json_encode(['success'=>false,'message'=>'Accès refusé: authentification requise']);
	exit;
}

$currentUser = $_SESSION['user'];
$isAdmin = strtolower($currentUser['role'] ?? '') === 'admin';

try {
	if ($_SERVER['REQUEST_METHOD'] === 'GET') {
		// only admin can list all users
		if (!$isAdmin) { echo json_encode(['success'=>false,'message'=>'Accès refusé: admin uniquement']); exit; }
		$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
		$per_page = isset($_GET['per_page']) ? max(1,intval($_GET['per_page'])) : 10;
		$offset = ($page-1)*$per_page;
		$total = intval($con_db->query('SELECT COUNT(*) FROM users')->fetchColumn());
		$stmt = $con_db->prepare('SELECT id, prenom, nom, email, role FROM users ORDER BY id DESC LIMIT :lim OFFSET :off');
		$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
		$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
		$stmt->execute();
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		echo json_encode(['success'=>true,'data'=>$rows,'meta'=>['total'=>$total,'page'=>$page,'per_page'=>$per_page]]);
		exit;
	}
	if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
		// only admin can delete users
		if (!$isAdmin) { echo json_encode(['success'=>false,'message'=>'Accès refusé: admin uniquement']); exit; }
		$input = file_get_contents('php://input');
		$data = [];
		$ct = $_SERVER['CONTENT_TYPE'] ?? '';
		if (stripos($ct, 'application/json') !== false) $data = json_decode($input, true) ?: []; else parse_str($input, $data);
		$id = isset($data['id']) ? intval($data['id']) : 0;
		if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'id manquant']); exit; }
		$del = $con_db->prepare('DELETE FROM users WHERE id = :id');
		$del->execute(['id'=>$id]);
		echo json_encode(['success'=>true,'message'=>'Utilisateur supprimé']);
		exit;
	}
	if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
		$input = file_get_contents('php://input');
		$data = json_decode($input, true) ?: [];
		$id = isset($data['id']) ? intval($data['id']) : 0;
		if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'id manquant']); exit; }

		// If not admin, allow only updating own profile (id must match session user)
		if (!$isAdmin && intval($currentUser['id']) !== $id) {
			echo json_encode(['success'=>false,'message'=>'Accès refusé: vous ne pouvez modifier que votre profil']);
			exit;
		}

		$fields = [];
		$params = ['id'=>$id];
		// allowed fields for non-admin users (admin can still update role)
		if (isset($data['prenom'])) { $fields[]='prenom=:prenom'; $params['prenom']=$data['prenom']; }
		if (isset($data['nom'])) { $fields[]='nom=:nom'; $params['nom']=$data['nom']; }
		if (isset($data['email'])) { $fields[]='email=:email'; $params['email']=$data['email']; }
		if ($isAdmin && isset($data['role'])) { $fields[]='role=:role'; $params['role']=$data['role']; }
		if (isset($data['phone'])) { $fields[]='phone=:phone'; $params['phone']=$data['phone']; }
		if (isset($data['apropos'])) { $fields[]='apropos=:apropos'; $params['apropos']=$data['apropos']; }

		if (count($fields)===0) { echo json_encode(['success'=>false,'message'=>'Aucun champ']); exit; }
		$sql = 'UPDATE users SET '.implode(',', $fields).' WHERE id=:id';
		$u = $con_db->prepare($sql);
		$u->execute($params);

		// if user updated their own profile, refresh session user data from DB
		if (intval($currentUser['id']) === $id) {
			$s = $con_db->prepare('SELECT id, prenom, nom, email, phone, apropos, role FROM users WHERE id = :id');
			$s->execute(['id'=>$id]);
			$fresh = $s->fetch(PDO::FETCH_ASSOC);
			if ($fresh) {
				// update session user
				$_SESSION['user'] = $fresh;
			}
		}

		echo json_encode(['success'=>true,'message'=>'Utilisateur mis à jour']);
		exit;
	}
	echo json_encode(['success'=>false,'message'=>'Méthode non supportée']);
} catch (Exception $e) {
	echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
