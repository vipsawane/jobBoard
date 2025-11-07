<?php
require_once 'app/models/User.php';

class Admin extends User {

    public function __construct($id, $nom, $email, $mot_de_passe, $date_creation) {
        parent::__construct($id, $nom, $email, $mot_de_passe, "admin", $date_creation);
    }

    public function gererUtilisateur(User $user) {
    }

    public function gererAnnonce(Annonce $annonce) {
    }
}
