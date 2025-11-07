<?php

class Users {
    protected $id;
    protected $prenom;
    protected $nom;
    protected $motDePasse;
    protected $phone; 
    protected $email;
    protected $apropos;
    protected $role;   
    protected $cv;

    public function __construct($id, $nom, $email, $motDePasse, $phone, $apropos, $role, $cv) {
        $this->id = $id;
        $this->nom = $nom;
        $this->email = $email;
        $this->motDePasse = $motDePasse;
        $this->phone = $phone;
        $this->apropos = $apropos;
        $this->role = $role;
        $this->cv = $cv;
    }

    // Getters
    public function getId() { return $this->id; }
    public function getPrenom() { return $this->prenom; }
    public function getNom() { return $this->nom; }
    public function getEmail() { return $this->email; }
    public function getRole() { return $this->role; }
    public function getCv() { return $this->cv; }
}
