<?php
require_once 'app/models/User.php';

class Utilisateur extends User {
    private $cv;
    private $competences;

    public function __construct($id, $nom, $email, $mot_de_passe, $date_creation, $cv, $competences) {
        parent::__construct($id, $nom, $email, $mot_de_passe, "utilisateur", $date_creation);
        $this->cv = $cv;
        $this->competences = $competences;
    }

    public function getCv() { return $this->cv; }
    public function getCompetences() { return $this->competences; }
}
