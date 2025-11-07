<?php
// Controller pour gérer les candidatures (POST = créer, GET?annonce_id=.. = vérifier si déjà candidate)
// Exige une session pour créer ou vérifier l'état de candidature
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$confPath = __DIR__ . '/../../config/connexion.php';
if (!file_exists($confPath)) {
	echo json_encode(['success' => false, 'message' => 'Fichier de configuration introuvable']);
	exit;
}
require_once $confPath;

if (!isset($con_db)) {
	echo json_encode(['success' => false, 'message' => 'Connexion DB non initialisée']);
	exit;
}

// Vérifier session
if (!isset($_SESSION['current_user_id']) && !isset($_SESSION['user'])) {
	echo json_encode(['success' => false, 'message' => 'Vous devez être connecté.']);
	exit;
}

$currentUserId = $_SESSION['current_user_id'] ?? ($_SESSION['user']['id'] ?? null);
if (!$currentUserId) {
	echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable en session']);
	exit;
}

// GET ?annonce_id=... -> retourne si l'utilisateur a déjà candidaté
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
	// Two modes:
	// - ?annonce_id=... -> check if current user already applied to that annonce
	// - ?list=all and admin -> return all candidatures with user and annonce info
	$annonceId = isset($_GET['annonce_id']) ? intval($_GET['annonce_id']) : 0;
	$isAdmin = (isset($_SESSION['user']['role']) && strtolower($_SESSION['user']['role']) === 'admin');

	if (isset($_GET['list']) && $_GET['list'] === 'all') {
		if (!$isAdmin) { echo json_encode(['success' => false, 'message' => 'Accès refusé']); exit; }
		try {
			$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
			$per_page = isset($_GET['per_page']) ? max(1,intval($_GET['per_page'])) : 10;
			$offset = ($page-1)*$per_page;
			$total = intval($con_db->query('SELECT COUNT(*) FROM candidature')->fetchColumn());
			$stmt = $con_db->prepare('SELECT c.idCandidature, c.annonce_id, c.user_id, c.statut, c.date_candidature, u.prenom, u.nom, u.email, a.titre AS annonce_titre FROM candidature c LEFT JOIN users u ON c.user_id = u.id LEFT JOIN annonce a ON c.annonce_id = a.annonce_id ORDER BY c.date_candidature DESC LIMIT :lim OFFSET :off');
			$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
			$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
			$stmt->execute();
			$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
			echo json_encode(['success' => true, 'data' => $rows, 'meta'=>['total'=>$total,'page'=>$page,'per_page'=>$per_page]]);
		} catch (Exception $e) {
			echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
		}
		exit;
	}

	// GET ?mine=1 -> candidatures du user connecté
	if (isset($_GET['mine']) && $_GET['mine'] === '1') {
		try {
			$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
			$per_page = isset($_GET['per_page']) ? max(1,intval($_GET['per_page'])) : 10;
			$offset = ($page-1)*$per_page;
			// total for this user
			$tstmt = $con_db->prepare('SELECT COUNT(*) FROM candidature WHERE user_id = :uid');
			$tstmt->execute(['uid'=>$currentUserId]);
			$total = intval($tstmt->fetchColumn());
			// try to select message if available, otherwise fallback without it
			$sqlWithMsg = 'SELECT c.idCandidature, c.annonce_id, c.user_id, c.statut, c.date_candidature, c.message, a.titre AS annonce_titre FROM candidature c LEFT JOIN annonce a ON c.annonce_id = a.annonce_id WHERE c.user_id = :uid ORDER BY c.date_candidature DESC LIMIT :lim OFFSET :off';
			$sqlNoMsg = 'SELECT c.idCandidature, c.annonce_id, c.user_id, c.statut, c.date_candidature, a.titre AS annonce_titre FROM candidature c LEFT JOIN annonce a ON c.annonce_id = a.annonce_id WHERE c.user_id = :uid ORDER BY c.date_candidature DESC LIMIT :lim OFFSET :off';
			try {
				$stmt = $con_db->prepare($sqlWithMsg);
				$stmt->bindValue(':uid', $currentUserId, PDO::PARAM_INT);
				$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
				$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
				$stmt->execute();
				$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
			} catch (PDOException $e) {
				// If column 'message' doesn't exist, retry without it
				if (strpos($e->getMessage(), 'Unknown column') !== false || $e->getCode() === '42S22') {
					$stmt = $con_db->prepare($sqlNoMsg);
					$stmt->bindValue(':uid', $currentUserId, PDO::PARAM_INT);
					$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
					$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
					$stmt->execute();
					$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
				} else {
					throw $e;
				}
			}
			echo json_encode(['success' => true, 'data' => $rows, 'meta'=>['total'=>$total,'page'=>$page,'per_page'=>$per_page]]);
		} catch (Exception $e) {
			echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
		}
		exit;
	}

	// GET ?for_owner=1 -> candidatures pour les annonces créées par l'utilisateur (organisation)
	if (isset($_GET['for_owner']) && $_GET['for_owner'] === '1') {
		$role = isset($_SESSION['user']['role']) ? strtolower($_SESSION['user']['role']) : '';
		if (!in_array($role, ['organisation','admin'])) { echo json_encode(['success'=>false,'message'=>'Accès refusé']); exit; }
		try {
			$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
			$per_page = isset($_GET['per_page']) ? max(1,intval($_GET['per_page'])) : 10;
			$offset = ($page-1)*$per_page;
			$tstmt = $con_db->prepare('SELECT COUNT(*) FROM candidature c JOIN annonce a ON c.annonce_id = a.annonce_id WHERE a.user_id = :uid');
			$tstmt->execute(['uid'=>$currentUserId]);
			$total = intval($tstmt->fetchColumn());
			$sqlWithMsg = 'SELECT c.idCandidature, c.annonce_id, c.user_id, c.statut, c.date_candidature, c.message, u.prenom, u.nom, u.email, a.titre AS annonce_titre FROM candidature c JOIN annonce a ON c.annonce_id = a.annonce_id LEFT JOIN users u ON c.user_id = u.id WHERE a.user_id = :uid ORDER BY c.date_candidature DESC LIMIT :lim OFFSET :off';
			$sqlNoMsg = 'SELECT c.idCandidature, c.annonce_id, c.user_id, c.statut, c.date_candidature, u.prenom, u.nom, u.email, a.titre AS annonce_titre FROM candidature c JOIN annonce a ON c.annonce_id = a.annonce_id LEFT JOIN users u ON c.user_id = u.id WHERE a.user_id = :uid ORDER BY c.date_candidature DESC LIMIT :lim OFFSET :off';
			try {
				$stmt = $con_db->prepare($sqlWithMsg);
				$stmt->bindValue(':uid', $currentUserId, PDO::PARAM_INT);
				$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
				$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
				$stmt->execute();
				$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
			} catch (PDOException $e) {
				if (strpos($e->getMessage(), 'Unknown column') !== false || $e->getCode() === '42S22') {
					$stmt = $con_db->prepare($sqlNoMsg);
					$stmt->bindValue(':uid', $currentUserId, PDO::PARAM_INT);
					$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
					$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
					$stmt->execute();
					$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
				} else {
					throw $e;
				}
			}
			echo json_encode(['success' => true, 'data' => $rows, 'meta'=>['total'=>$total,'page'=>$page,'per_page'=>$per_page]]);
		} catch (Exception $e) {
			echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
		}
		exit;
	}

	if ($annonceId <= 0) {
		echo json_encode(['success' => false, 'message' => 'annonce_id manquant']);
		exit;
	}
	try {
		$stmt = $con_db->prepare('SELECT COUNT(*) AS c FROM candidature WHERE user_id = :uid AND annonce_id = :aid');
		$stmt->execute(['uid' => $currentUserId, 'aid' => $annonceId]);
		$r = $stmt->fetch(PDO::FETCH_ASSOC);
		$applied = ($r && $r['c'] > 0) ? true : false;
		echo json_encode(['success' => true, 'applied' => $applied]);
	} catch (Exception $e) {
		echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
	}
	exit;
}

// POST -> créer candidature
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// attend annonce_id
	$annonceId = isset($_POST['annonce_id']) ? intval($_POST['annonce_id']) : 0;

	if ($annonceId <= 0) {
		echo json_encode(['success' => false, 'message' => 'annonce_id manquant']);
		exit;
	}

	// empêcher les organisations de candidater
	$role = isset($_SESSION['user']['role']) ? strtolower($_SESSION['user']['role']) : '';
	if ($role === 'organisation') {
		echo json_encode(['success' => false, 'message' => 'Les organisations ne peuvent pas postuler']);
		exit;
	}

	try {
		// vérifier doublon et gérer candidature 'supprimée' permettant ré-application
		$chk = $con_db->prepare('SELECT idCandidature, statut FROM candidature WHERE user_id = :uid AND annonce_id = :aid');
		$chk->execute(['uid' => $currentUserId, 'aid' => $annonceId]);
		$row = $chk->fetch(PDO::FETCH_ASSOC);
		if ($row) {
			$stat = strtolower(trim($row['statut'] ?? ''));
			// normaliser 'supprimée' variants
			if (strpos($stat, 'supprim') !== false) {
				// réactiver la candidature existante
				$u = $con_db->prepare('UPDATE candidature SET statut = :statut, date_candidature = NOW() WHERE idCandidature = :id');
				$u->execute(['statut' => 'envoyée', 'id' => $row['idCandidature']]);
				echo json_encode(['success' => true, 'message' => 'Candidature réactivée', 'id' => $row['idCandidature']]);
				exit;
			}
			// sinon, candidature active existante -> informer
			echo json_encode(['success' => true, 'message' => 'Vous avez déjà postulé', 'already' => true]);
			exit;
		}

		// collect optional message from POST (from FormData field 'message')
		$message = '';
		if (isset($_POST['message'])) {
			$message = trim((string)$_POST['message']);
		} elseif (isset($_REQUEST['message'])) {
			$message = trim((string)$_REQUEST['message']);
		}

		// Détecter si la colonne `message` existe dans la table candidature
		$hasMessageColumn = false;
		try {
			$colStmt = $con_db->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidature' AND COLUMN_NAME = 'message'");
			$colStmt->execute();
			$hasMessageColumn = intval($colStmt->fetchColumn()) > 0;
		} catch (Exception $e) {
			// en cas d'erreur, on suppose que la colonne n'existe pas
			$hasMessageColumn = false;
		}

		if ($hasMessageColumn) {
			// Insérer avec la colonne message
			$ins = $con_db->prepare('INSERT INTO candidature (annonce_id, user_id, date_candidature, statut, message) VALUES (:aid, :uid, NOW(), :statut, :message)');
			$ins->execute([
				'aid' => $annonceId,
				'uid' => $currentUserId,
				'statut' => 'envoyée',
				'message' => $message
			]);
		} else {
			// Insérer sans la colonne message (schéma ancien)
			$ins = $con_db->prepare('INSERT INTO candidature (annonce_id, user_id, date_candidature, statut) VALUES (:aid, :uid, NOW(), :statut)');
			$ins->execute([
				'aid' => $annonceId,
				'uid' => $currentUserId,
				'statut' => 'envoyée'
			]);
		}
		$newId = $con_db->lastInsertId();
		echo json_encode(['success' => true, 'message' => 'Candidature enregistrée', 'id' => $newId]);
	} catch (Exception $e) {
		echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
	}
	exit;
}

// PUT/PATCH -> modifier une candidature (statut ou message)
if (in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'PATCH'])) {
	// lire le corps (attend application/json ou form-encoded)
	$input = file_get_contents('php://input');
	$data = [];
	$ct = $_SERVER['CONTENT_TYPE'] ?? '';
	if (stripos($ct, 'application/json') !== false) {
		$data = json_decode($input, true) ?: [];
	} else {
		parse_str($input, $data);
	}

	$candidatureId = isset($data['id']) ? intval($data['id']) : 0;
	if ($candidatureId <= 0) {
		echo json_encode(['success' => false, 'message' => 'id candidature manquant']);
		exit;
	}

	try {
		// récupérer la candidature pour vérifier propriétaire et annonce
		$stmt = $con_db->prepare('SELECT idCandidature, user_id, annonce_id, statut FROM candidature WHERE idCandidature = :id');
		$stmt->execute(['id' => $candidatureId]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$row) {
			echo json_encode(['success' => false, 'message' => 'Candidature non trouvée']);
			exit;
		}

		$isOwner = intval($row['user_id']) === intval($currentUserId);
		$isAdmin = (isset($_SESSION['user']['role']) && strtolower($_SESSION['user']['role']) === 'admin');

		// récupérer propriétaire de l'annonce
		$stmt2 = $con_db->prepare('SELECT user_id FROM annonce WHERE annonce_id = :aid');
		$stmt2->execute(['aid' => $row['annonce_id']]);
		$ann = $stmt2->fetch(PDO::FETCH_ASSOC);
		$isAnnonceOwner = $ann && intval($ann['user_id']) === intval($currentUserId);

		$fields = [];
		$params = ['id' => $candidatureId];

		if (isset($data['statut'])) {
			// normaliser la valeur demandée
			$raw = strtolower(trim($data['statut']));
			$norm = $raw;
			// translit pour gérer accents
			$trans = iconv('UTF-8', 'ASCII//TRANSLIT', $raw);
			if (strpos($trans, 'envoy') !== false) $norm = 'envoyée';
			elseif (strpos($trans, 'accep') !== false) $norm = 'acceptée';
			elseif (strpos($trans, 'refus') !== false) $norm = 'refusée';
			elseif (strpos($trans, 'supprim') !== false) $norm = 'supprimée';
			else $norm = $data['statut'];

			// règles d'autorisation selon statut cible
			if (in_array($norm, ['acceptée', 'refusée'])) {
				if (!($isAdmin || $isAnnonceOwner)) {
					echo json_encode(['success' => false, 'message' => 'Seul le créateur de l\'annonce ou l\'admin peut accepter/refuser']);
					exit;
				}
			} elseif ($norm === 'supprimée') {
				if (!($isOwner || $isAdmin)) {
					echo json_encode(['success' => false, 'message' => 'Seul le candidat ou l\'admin peut supprimer']);
					exit;
				}
			} else {
				// statut 'envoyée' ou autres : n'autoriser que l'admin
				if (!$isAdmin) {
					echo json_encode(['success' => false, 'message' => 'Permission refusée pour ce statut']);
					exit;
				}
			}

			$fields[] = 'statut = :statut';
			$params['statut'] = $norm;
		}

		if (isset($data['message'])) {
			$fields[] = 'message = :message';
			$params['message'] = $data['message'];
		}

		if (count($fields) === 0) {
			echo json_encode(['success' => false, 'message' => 'Aucun champ à mettre à jour']);
			exit;
		}

		$sql = 'UPDATE candidature SET ' . implode(',', $fields) . ' WHERE idCandidature = :id';
		$u = $con_db->prepare($sql);
		$u->execute($params);
		echo json_encode(['success' => true, 'message' => 'Candidature mise à jour']);
	} catch (Exception $e) {
		echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
	}
	exit;
}

// DELETE -> supprimer une candidature (uniquement owner ou admin)
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
	$input = file_get_contents('php://input');
	$data = [];
	$ct = $_SERVER['CONTENT_TYPE'] ?? '';
	if (stripos($ct, 'application/json') !== false) {
		$data = json_decode($input, true) ?: [];
	} else {
		parse_str($input, $data);
	}
	$candidatureId = isset($data['id']) ? intval($data['id']) : 0;
	if ($candidatureId <= 0) {
		echo json_encode(['success' => false, 'message' => 'id candidature manquant']);
		exit;
	}
	try {
		$stmt = $con_db->prepare('SELECT user_id FROM candidature WHERE idCandidature = :id');
		$stmt->execute(['id' => $candidatureId]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$row) {
			echo json_encode(['success' => false, 'message' => 'Candidature non trouvée']);
			exit;
		}
		$isOwner = intval($row['user_id']) === intval($currentUserId);
		$isAdmin = (isset($_SESSION['user']['role']) && strtolower($_SESSION['user']['role']) === 'admin');
		if (!($isOwner || $isAdmin)) {
			echo json_encode(['success' => false, 'message' => 'Permission refusée']);
			exit;
		}
		$del = $con_db->prepare('DELETE FROM candidature WHERE idCandidature = :id');
		$del->execute(['id' => $candidatureId]);
		echo json_encode(['success' => true, 'message' => 'Candidature supprimée']);
	} catch (Exception $e) {
		echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
	}
	exit;
}

// Méthode non supportée
echo json_encode(['success' => false, 'message' => 'Méthode non supportée']);
exit;

