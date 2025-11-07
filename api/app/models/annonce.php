<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['current_user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Accès refusé : vous devez être connecté."
    ]);
    exit;
}

// Inclure la connexion
$confPath = __DIR__ . '/../../config/connexion.php';
if (!file_exists($confPath)) {
    echo json_encode([
        "success" => false,
        "message" => "Fichier de configuration introuvable : " . $confPath
    ]);
    exit;
}
require_once $confPath; // retourne $con_db
$db = $con_db;

class Annonce {
    private $annonce_id;
    private $titre;
    private $description;
    private $date_debut;
    private $date_fin;
    private $user_id;        

    public function __construct($annonce_id, $titre, $description, $date_debut, $date_fin, $user_id) {
        $this->annonce_id = $annonce_id;
        $this->titre = $titre;
        $this->description = $description;
        $this->date_debut = $date_debut;
        $this->date_fin = $date_fin;
        $this->user_id = $user_id;
    }

    public function toArray() {
        return [
            "annonce_id" => $this->annonce_id,
            "titre" => $this->titre,
            "description" => $this->description,
            "date_debut" => $this->date_debut,
            "date_fin" => $this->date_fin,
            "user_id" => $this->user_id
        ];
    }

    public static function getAll($db) {
        $stmt = $db->query("SELECT * FROM annonce");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $annonces = [];
        foreach ($rows as $row) {
            $annonces[] = new Annonce(
                $row['annonce_id'],
                $row['titre'],
                $row['description'],
                    // Normaliser date_debut malformée (ex: 'urrent_timestamp(') en chaîne vide
                    (isset($row['date_debut']) && stripos($row['date_debut'], 'urrent_timestamp') === false) ? $row['date_debut'] : '',
                $row['date_fin'] ?? '',
                $row['user_id']
            );
        }
        return $annonces;
    }
}

// Exemple de sortie JSON pour fetch
$annonces = Annonce::getAll($db);
echo json_encode([
    "success" => true,
    "data" => array_map(fn($a) => $a->toArray(), $annonces)
]);

