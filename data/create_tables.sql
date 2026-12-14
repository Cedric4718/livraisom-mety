-- Schema MySQL (compatible logique) - Coopérative livraison moto
DROP TABLE IF EXISTS tournee;
DROP TABLE IF EXISTS panne;
DROP TABLE IF EXISTS moto_jour;
DROP TABLE IF EXISTS param_salaire;
DROP TABLE IF EXISTS moto;
DROP TABLE IF EXISTS livreur;
DROP TABLE IF EXISTS zone;
DROP TABLE IF EXISTS depot;

CREATE TABLE depot (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
);

CREATE TABLE zone (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    depot_id INT NOT NULL,
    distance_km DECIMAL(10,2) NOT NULL, -- aller simple (km), tournee = aller+retour
    FOREIGN KEY (depot_id) REFERENCES depot(id)
);

CREATE TABLE moto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    immatriculation VARCHAR(30) NOT NULL UNIQUE,
    marque VARCHAR(60) NOT NULL,
    versement_min DECIMAL(12,2) NOT NULL DEFAULT 0
);

CREATE TABLE livreur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
);

-- Affectation journaliere : un livreur peut changer de moto d'un jour a l'autre
CREATE TABLE moto_jour (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_jour DATE NOT NULL,
    moto_id INT NOT NULL,
    livreur_id INT NOT NULL,
    UNIQUE(date_jour, moto_id),
    UNIQUE(date_jour, livreur_id),
    FOREIGN KEY (moto_id) REFERENCES moto(id),
    FOREIGN KEY (livreur_id) REFERENCES livreur(id)
);

-- Tournee : aller (depot->zone) + retour (zone->depot)
CREATE TABLE tournee (
    id INT AUTO_INCREMENT PRIMARY KEY,
    moto_jour_id INT NOT NULL,
    zone_id INT NOT NULL,
    debut DATETIME NOT NULL,
    fin DATETIME NOT NULL,
    recette DECIMAL(12,2) NOT NULL DEFAULT 0,
    carburant DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (moto_jour_id) REFERENCES moto_jour(id),
    FOREIGN KEY (zone_id) REFERENCES zone(id)
);

CREATE TABLE panne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    moto_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NULL, -- NULL si encore en panne
    motif VARCHAR(255),
    FOREIGN KEY (moto_id) REFERENCES moto(id)
);

-- Historique des parametres salaire (conserve les anciens calculs)
CREATE TABLE param_salaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_effet DATE NOT NULL,
    pct_min DECIMAL(5,2) NOT NULL,    -- ex 8
    pct_normal DECIMAL(5,2) NOT NULL  -- ex 25
);
