PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS tournee;
DROP TABLE IF EXISTS panne;
DROP TABLE IF EXISTS moto_jour;
DROP TABLE IF EXISTS param_salaire;
DROP TABLE IF EXISTS moto;
DROP TABLE IF EXISTS livreur;
DROP TABLE IF EXISTS zone;
DROP TABLE IF EXISTS depot;

CREATE TABLE depot (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL
);

CREATE TABLE zone (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    depot_id INTEGER NOT NULL,
    distance_km REAL NOT NULL, -- distance aller simple (km). une tournee = aller+retour
    FOREIGN KEY (depot_id) REFERENCES depot(id)
);

CREATE TABLE moto (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE,
    marque TEXT NOT NULL,
    versement_min REAL NOT NULL DEFAULT 0
);

CREATE TABLE livreur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL
);

-- affectation journaliere : un livreur peut changer de moto d'un jour a l'autre
CREATE TABLE moto_jour (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_jour DATE NOT NULL,
    moto_id INTEGER NOT NULL,
    livreur_id INTEGER NOT NULL,
    UNIQUE(date_jour, moto_id),
    UNIQUE(date_jour, livreur_id),
    FOREIGN KEY (moto_id) REFERENCES moto(id),
    FOREIGN KEY (livreur_id) REFERENCES livreur(id)
);

-- tournee : ALLER (depot->zone) + RETOUR (zone->depot)
CREATE TABLE tournee (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    moto_jour_id INTEGER NOT NULL,
    zone_id INTEGER NOT NULL,
    debut DATETIME NOT NULL,
    fin DATETIME NOT NULL,
    recette REAL NOT NULL DEFAULT 0,
    carburant REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (moto_jour_id) REFERENCES moto_jour(id),
    FOREIGN KEY (zone_id) REFERENCES zone(id)
);

CREATE TABLE panne (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    moto_id INTEGER NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE, -- NULL si encore en panne
    motif TEXT,
    FOREIGN KEY (moto_id) REFERENCES moto(id)
);

-- historique des pourcentages de salaire (pour garder les anciens calculs corrects)
CREATE TABLE param_salaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_effet DATE NOT NULL,
    pct_min REAL NOT NULL,   -- ex 8
    pct_normal REAL NOT NULL -- ex 25
);

-- Donnees de test
INSERT INTO depot (id, nom) VALUES (1, 'Depot Ankorondrano'), (2, 'Depot Andrefan Ambohijanahary');

INSERT INTO zone (nom, depot_id, distance_km) VALUES
('Analakely', 1, 5),
('Ivandry', 1, 3),
('Andavamamba', 1, 6),
('67Ha', 1, 8),
('Anosy', 2, 4),
('Isoraka', 2, 2);

INSERT INTO moto (immatriculation, marque, versement_min) VALUES
('1234-TAA', 'Honda', 50000),
('5678-TAB', 'Yamaha', 40000),
('9012-TAC', 'TVS', 35000),
('3456-TAD', 'Suzuki', 45000);

INSERT INTO livreur (nom) VALUES
('Rakoto'),
('Rabe'),
('Hery'),
('Lova');

-- Affectations journalieres (un livreur change de moto d'un jour a l'autre)
INSERT INTO moto_jour (date_jour, moto_id, livreur_id) VALUES
-- Novembre 2026 (mois 1)
('2026-11-28', 1, 1),
('2026-11-28', 2, 2),
('2026-11-28', 3, 3),
('2026-11-28', 4, 4),
('2026-11-29', 1, 2), -- livreur change de moto
('2026-11-29', 2, 1),
('2026-11-29', 3, 4),
('2026-11-29', 4, 3),
-- Decembre 2026 (mois 2), plusieurs tournees/jour
('2026-12-01', 1, 1),
('2026-12-01', 2, 2),
('2026-12-01', 3, 3),
('2026-12-01', 4, 4),
('2026-12-02', 1, 2), -- Rakoto/Rabe changent de moto
('2026-12-02', 2, 1),
('2026-12-02', 3, 3),
('2026-12-02', 4, 4),
('2026-12-03', 1, 1),
('2026-12-03', 2, 3),
('2026-12-03', 3, 2),
('2026-12-03', 4, 4);

-- Tournees (distance aller-retour = distance_km*2)
-- 2026-11-28
INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant) VALUES
(1, 1, '2026-11-28 08:00', '2026-11-28 09:00', 30000, 5000),
(1, 2, '2026-11-28 10:00', '2026-11-28 10:40', 20000, 3000),
(2, 3, '2026-11-28 08:30', '2026-11-28 09:45', 25000, 6000),
(3, 4, '2026-11-28 09:00', '2026-11-28 10:30', 40000, 8000),
(4, 5, '2026-11-28 08:15', '2026-11-28 09:00', 22000, 3500);
-- 2026-11-29
INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant) VALUES
(5, 2, '2026-11-29 08:00', '2026-11-29 08:40', 28000, 3000),
(6, 1, '2026-11-29 09:00', '2026-11-29 10:00', 32000, 5000),
(7, 6, '2026-11-29 08:30', '2026-11-29 09:10', 18000, 2000),
(8, 3, '2026-11-29 10:00', '2026-11-29 11:10', 26000, 6000);
-- 2026-12-01
INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant) VALUES
(9, 1, '2026-12-01 08:00', '2026-12-01 09:00', 30000, 5000),
(9, 2, '2026-12-01 10:00', '2026-12-01 10:45', 25000, 3000),
(10, 3, '2026-12-01 08:30', '2026-12-01 09:45', 20000, 6000),
(10, 1, '2026-12-01 11:00', '2026-12-01 12:00', 15000, 4000),
(11, 4, '2026-12-01 09:00', '2026-12-01 10:30', 40000, 8000),
(12, 5, '2026-12-01 08:20', '2026-12-01 09:10', 27000, 3500);
-- 2026-12-02
INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant) VALUES
(13, 2, '2026-12-02 08:00', '2026-12-02 08:40', 35000, 3000),
(13, 4, '2026-12-02 09:30', '2026-12-02 11:00', 30000, 7000),
(14, 1, '2026-12-02 08:15', '2026-12-02 09:15', 20000, 5000),
(15, 3, '2026-12-02 08:00', '2026-12-02 09:10', 45000, 6000),
(16, 6, '2026-12-02 09:00', '2026-12-02 09:40', 18000, 2000);
-- 2026-12-03
INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant) VALUES
(17, 4, '2026-12-03 08:00', '2026-12-03 09:30', 50000, 8000),
(18, 1, '2026-12-03 08:30', '2026-12-03 09:30', 38000, 5000),
(19, 2, '2026-12-03 09:00', '2026-12-03 09:45', 15000, 3000),
(20, 5, '2026-12-03 08:10', '2026-12-03 09:00', 26000, 3500);

-- Pannes (dont une a cheval sur deux mois)
INSERT INTO panne (moto_id, date_debut, date_fin, motif) VALUES
(3, '2026-11-10', '2026-11-12', 'Pneu creve'),
(2, '2026-11-20', '2026-11-20', 'Frein'),
(4, '2026-11-29', '2026-12-02', 'Chaine cassee'), -- a cheval sur nov/dec
(3, '2026-12-04', NULL, 'Moteur'); -- en panne

-- Parametres salaire (historise). changement au 2026-12-02 pour montrer la conservation
INSERT INTO param_salaire (date_effet, pct_min, pct_normal) VALUES
('2026-01-01', 8, 25),
('2026-12-02', 10, 30);
