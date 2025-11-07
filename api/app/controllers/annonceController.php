<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

// ⚡ Affichage des erreurs pour debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Autoriser les requêtes GET publiquement (affichage des annonces)
// Pour les actions autres que GET, exiger une session
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    if (!isset($_SESSION['current_user_id'])) {
        echo json_encode([
            "success" => false,
            "message" => "Accès refusé : vous devez être connecté."
        ]);
        exit;
    }
}

// Connexion DB
$confPath = __DIR__ . '/../../config/connexion.php';
if (!file_exists($confPath)) {
    echo json_encode([
        "success" => false,
        "message" => "Fichier de configuration introuvable : " . $confPath
    ]);
    exit;
}
require_once $confPath;
if (!isset($con_db)) {
    echo json_encode([
        "success" => false,
        "message" => "Connexion à la base non définie."
    ]);
    exit;
}

// Classe Annonce
class Annonce {
    private $annonce_id, $titre, $description, $date_debut, $date_fin, $user_id, $user_nom, $user_prenom;

    public function __construct($id, $titre, $desc, $debut, $fin, $user, $user_nom = '', $user_prenom = '') {
        $this->annonce_id = $id;
        $this->titre = $titre;
        $this->description = $desc;
        $this->date_debut = $debut;
        $this->date_fin = $fin;
        $this->user_id = $user;
        $this->user_nom = $user_nom;
        $this->user_prenom = $user_prenom;
    }

    public function toArray() {
        // entreprise = nom si présent, sinon prenom, sinon chaîne vide
        $entreprise = $this->user_nom ?: $this->user_prenom ?: '';
        return [
            "annonce_id" => $this->annonce_id,
            "titre" => $this->titre,
            "description" => $this->description,
            "date_debut" => $this->date_debut,
            "date_fin" => $this->date_fin,
            "user_id" => $this->user_id,
            "entreprise" => $this->user_nom
        ];
    }

    public static function getAll($db) {
        // Récupérer annonces avec info utilisateur (nom)
    $stmt = $db->query("SELECT a.*, u.nom AS user_nom, u.prenom AS user_prenom FROM annonce a LEFT JOIN users u ON a.user_id = u.id");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $annonces = [];
        foreach ($rows as $r) {
            $annonces[] = new Annonce(
                $r['annonce_id'],
                $r['titre'],
                $r['description'],
                $r['date_debut'] ?? '',
                $r['date_fin'] ?? '',
                $r['user_id'] ?? 0,
                $r['user_nom'] ?? '',
                $r['user_prenom'] ?? ''
            );
        }
        return $annonces;
    }
}

// Récupération annonces (ne répondre que pour les requêtes GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // support pagination params
        $page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
        $per_page = isset($_GET['per_page']) ? max(1,intval($_GET['per_page'])) : 10;

        // fetch with limit/offset
        $offset = ($page - 1) * $per_page;
        $stmtAll = $con_db->query("SELECT COUNT(*) FROM annonce");
        $total = intval($stmtAll->fetchColumn());

        $stmt = $con_db->prepare("SELECT a.*, u.nom AS user_nom, u.prenom AS user_prenom FROM annonce a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.annonce_id DESC LIMIT :lim OFFSET :off");
        $stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $annonces = [];
        foreach ($rows as $r) {
            $annonces[] = new Annonce(
                $r['annonce_id'], $r['titre'], $r['description'],
                (isset($r['date_debut']) && stripos($r['date_debut'], 'urrent_timestamp') === false) ? $r['date_debut'] : '',
                $r['date_fin'] ?? '', $r['user_id'], $r['user_nom'] ?? '', $r['user_prenom'] ?? ''
            );
        }
        $out = array_map(fn($a) => $a->toArray(), $annonces);

        // Si un utilisateur est connecté, enrichir chaque annonce avec 'applied' bool
        $currentUser = $_SESSION['current_user_id'] ?? ($_SESSION['user']['id'] ?? null);
        if ($currentUser) {
            // préparer une query pour récupérer toutes les candidatures de l'utilisateur pour ces annonces
            $ids = array_filter(array_map(fn($x) => $x['annonce_id'], $out));
            if (count($ids) > 0) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $con_db->prepare("SELECT annonce_id FROM candidature WHERE user_id = ? AND annonce_id IN ($placeholders)");
                $params = array_merge([$currentUser], $ids);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
                $appliedSet = array_flip($rows ?: []);
                foreach ($out as &$item) {
                    $item['applied'] = isset($appliedSet[$item['annonce_id']]);
                }
                unset($item);
            } else {
                foreach ($out as &$item) {
                    $item['applied'] = false;
                }
                unset($item);
            }
        } else {
            foreach ($out as &$item) {
                $item['applied'] = false;
            }
            unset($item);
        }

        echo json_encode([
            "success" => true,
            "data" => $out,
            "meta" => ["total" => $total, "page" => $page, "per_page" => $per_page]
        ]);
    } catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "message" => "Erreur serveur : " . $e->getMessage()
        ]);
    }
    // Important: ne pas poursuivre le script pour les requêtes GET
    exit;
}

// Support des méthodes POST (créer), PUT/PATCH (modifier), DELETE (supprimer)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // création d'une annonce
    // champs attendus: titre, description, date_debut (optionnel), date_fin (optionnel)
    $titre = $_POST['titre'] ?? '';
    $description = $_POST['description'] ?? '';
    $date_debut = isset($_POST['date_debut']) ? trim((string)$_POST['date_debut']) : null;
    $date_fin = isset($_POST['date_fin']) ? trim((string)$_POST['date_fin']) : null;

    if (trim($titre) === '' || trim($description) === '') {
        echo json_encode(['success' => false, 'message' => 'Titre et description requis']);
        exit;
    }
    try {
        // Si date_debut n'est pas fournie ou vide, utiliser la date actuelle pour éviter les contraintes NOT NULL
        if ($date_debut === null || $date_debut === '') {
            $date_debut_db = date('Y-m-d H:i:s');
        } else {
            $date_debut_db = $date_debut;
        }
        // Autoriser date_fin vide -> NULL
        $date_fin_db = ($date_fin === null || $date_fin === '') ? null : $date_fin;

        $stmt = $con_db->prepare('INSERT INTO annonce (titre, description, date_debut, date_fin, user_id) VALUES (:titre, :desc, :debut, :fin, :uid)');
        $uid = $_SESSION['current_user_id'] ?? ($_SESSION['user']['id'] ?? null);
        $stmt->execute(['titre' => $titre, 'desc' => $description, 'debut' => $date_debut_db, 'fin' => $date_fin_db, 'uid' => $uid]);
        echo json_encode(['success' => true, 'message' => 'Annonce créée', 'id' => $con_db->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
    }
    exit;
}

if (in_array($_SERVER['REQUEST_METHOD'], ['PUT','PATCH'])) {
    $input = file_get_contents('php://input');
    $data = [];
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $data = json_decode($input, true) ?: [];
    } else {
        parse_str($input, $data);
    }
    $annonceId = isset($data['annonce_id']) ? intval($data['annonce_id']) : 0;
    if ($annonceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'annonce_id manquant']);
        exit;
    }
    try {
        $stmt = $con_db->prepare('SELECT user_id FROM annonce WHERE annonce_id = :id');
        $stmt->execute(['id' => $annonceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { echo json_encode(['success' => false, 'message' => 'Annonce introuvable']); exit; }
        $isOwner = intval($row['user_id']) === intval($_SESSION['current_user_id'] ?? ($_SESSION['user']['id'] ?? 0));
        $isAdmin = (isset($_SESSION['user']['role']) && strtolower($_SESSION['user']['role']) === 'admin');
        if (!($isOwner || $isAdmin)) { echo json_encode(['success' => false, 'message' => 'Permission refusée']); exit; }

        $fields = [];
        $params = ['id' => $annonceId];
        if (isset($data['titre'])) { $fields[] = 'titre = :titre'; $params['titre'] = $data['titre']; }
        if (isset($data['description'])) { $fields[] = 'description = :description'; $params['description'] = $data['description']; }
        if (isset($data['date_debut'])) { $fields[] = 'date_debut = :date_debut'; $params['date_debut'] = $data['date_debut']; }
        if (isset($data['date_fin'])) { $fields[] = 'date_fin = :date_fin'; $params['date_fin'] = $data['date_fin']; }
        if (count($fields) === 0) { echo json_encode(['success' => false, 'message' => 'Rien à mettre à jour']); exit; }
        $sql = 'UPDATE annonce SET '.implode(',', $fields).' WHERE annonce_id = :id';
        $u = $con_db->prepare($sql);
        $u->execute($params);
        echo json_encode(['success' => true, 'message' => 'Annonce mise à jour']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = file_get_contents('php://input');
    $data = [];
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $data = json_decode($input, true) ?: [];
    } else {
        parse_str($input, $data);
    }
    $annonceId = isset($data['annonce_id']) ? intval($data['annonce_id']) : 0;
    if ($annonceId <= 0) { echo json_encode(['success' => false, 'message' => 'annonce_id manquant']); exit; }
    try {
        $stmt = $con_db->prepare('SELECT user_id FROM annonce WHERE annonce_id = :id');
        $stmt->execute(['id' => $annonceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { echo json_encode(['success' => false, 'message' => 'Annonce introuvable']); exit; }
        $isOwner = intval($row['user_id']) === intval($_SESSION['current_user_id'] ?? ($_SESSION['user']['id'] ?? 0));
        $isAdmin = (isset($_SESSION['user']['role']) && strtolower($_SESSION['user']['role']) === 'admin');
        if (!($isOwner || $isAdmin)) { echo json_encode(['success' => false, 'message' => 'Permission refusée']); exit; }
        $del = $con_db->prepare('DELETE FROM annonce WHERE annonce_id = :id');
        $del->execute(['id' => $annonceId]);
        echo json_encode(['success' => true, 'message' => 'Annonce supprimée']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur serveur: '.$e->getMessage()]);
    }
    exit;
}


