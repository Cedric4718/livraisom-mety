<?php
class ReportModel {
    public static function journalier() {
        $db = Flight::db();
        $sql = "SELECT mj.date_jour, m.immatriculation, m.marque, l.nom AS livreur,
                       COALESCE(SUM(z.distance_km * 2), 0) AS km,
                       COALESCE(SUM(t.recette), 0) AS recette,
                       COALESCE(SUM(t.carburant), 0) AS carburant
                FROM moto_jour mj
                JOIN moto m ON m.id = mj.moto_id
                JOIN livreur l ON l.id = mj.livreur_id
                LEFT JOIN tournee t ON t.moto_jour_id = mj.id
                LEFT JOIN zone z ON z.id = t.zone_id
                GROUP BY mj.id, mj.date_jour, m.immatriculation, m.marque, l.nom
                ORDER BY mj.date_jour, m.immatriculation";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function beneficeMoto() {
        $db = Flight::db();
        $sql = "SELECT m.immatriculation, m.marque,
                       COALESCE(SUM(t.recette),0) AS recette,
                       COALESCE(SUM(t.carburant),0) AS carburant,
                       COALESCE(SUM(t.recette - t.carburant),0) AS benefice
                FROM moto m
                LEFT JOIN moto_jour mj ON mj.moto_id = m.id
                LEFT JOIN tournee t ON t.moto_jour_id = mj.id
                GROUP BY m.id, m.immatriculation, m.marque
                ORDER BY benefice DESC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function beneficeJour() {
        $db = Flight::db();
        $sql = "SELECT mj.date_jour,
                       COALESCE(SUM(t.recette),0) AS recette,
                       COALESCE(SUM(t.carburant),0) AS carburant,
                       COALESCE(SUM(t.recette - t.carburant),0) AS benefice
                FROM moto_jour mj
                LEFT JOIN tournee t ON t.moto_jour_id = mj.id
                GROUP BY mj.date_jour
                ORDER BY mj.date_jour";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function rentables() {
        $db = Flight::db();
        $sql = "SELECT mj.date_jour, m.immatriculation, l.nom AS livreur, z.nom AS zone,
                       t.debut, t.fin, t.recette, t.carburant,
                       (t.recette - t.carburant) AS benefice,
                       (z.distance_km * 2) AS km
                FROM tournee t
                JOIN moto_jour mj ON mj.id = t.moto_jour_id
                JOIN moto m ON m.id = mj.moto_id
                JOIN livreur l ON l.id = mj.livreur_id
                JOIN zone z ON z.id = t.zone_id
                WHERE (t.recette - t.carburant) = (
                    SELECT MAX(t2.recette - t2.carburant)
                    FROM tournee t2
                    JOIN moto_jour mj2 ON mj2.id = t2.moto_jour_id
                    WHERE mj2.date_jour = mj.date_jour
                )
                ORDER BY mj.date_jour";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function motosDisponibles($date) {
        $db = Flight::db();
        $stmt = $db->prepare("SELECT m.id, m.immatriculation, m.marque
                FROM moto m
                WHERE m.id NOT IN (
                    SELECT p.moto_id FROM panne p
                    WHERE p.date_debut <= :d AND (p.date_fin IS NULL OR p.date_fin >= :d2)
                )
                ORDER BY m.immatriculation");
        $stmt->execute([':d' => $date, ':d2' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function tauxPannes($mois) {
        // $mois format YYYY-MM
        $db = Flight::db();
        $debutMois = $mois . '-01';
        $finMois = date('Y-m-t', strtotime($debutMois));
        $base = 25.0;
        $engine = Flight::get('db_engine');
        if ($engine === 'mysql') {
            $stmt = $db->prepare("SELECT m.id, m.immatriculation, m.marque,
                    COALESCE(SUM(
                        DATEDIFF(LEAST(IFNULL(p.date_fin, :fin1), :fin2), GREATEST(p.date_debut, :deb1)) + 1
                    ), 0) AS jours_panne
                FROM moto m
                LEFT JOIN panne p ON p.moto_id = m.id
                    AND p.date_debut <= :fin3
                    AND (p.date_fin IS NULL OR p.date_fin >= :deb2)
                GROUP BY m.id, m.immatriculation, m.marque
                ORDER BY m.immatriculation");
            $stmt->execute([':fin1'=>$finMois, ':fin2'=>$finMois, ':deb1'=>$debutMois, ':fin3'=>$finMois, ':deb2'=>$debutMois]);
        } else {
            $stmt = $db->prepare("SELECT m.id, m.immatriculation, m.marque,
                    COALESCE(SUM(
                        julianday(MIN(IFNULL(p.date_fin, :fin1), :fin2)) - julianday(MAX(p.date_debut, :deb1)) + 1
                    ), 0) AS jours_panne
                FROM moto m
                LEFT JOIN panne p ON p.moto_id = m.id
                    AND p.date_debut <= :fin3
                    AND (p.date_fin IS NULL OR p.date_fin >= :deb2)
                GROUP BY m.id, m.immatriculation, m.marque
                ORDER BY m.immatriculation");
            $stmt->execute([':fin1'=>$finMois, ':fin2'=>$finMois, ':deb1'=>$debutMois, ':fin3'=>$finMois, ':deb2'=>$debutMois]);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $jp = max(0, (float)$r['jours_panne']);
            $r['jours_panne'] = $jp;
            $r['taux'] = round(($jp / $base) * 100, 2);
        }
        return $rows;
    }

    public static function salairesJournalier() {
        $db = Flight::db();
        $sql = "SELECT x.date_jour, x.livreur, x.immatriculation, x.versement_min, x.versement,
                       ps.pct_min, ps.pct_normal,
                       CASE WHEN x.versement >= x.versement_min THEN ps.pct_normal ELSE ps.pct_min END AS pct_applique,
                       ROUND(x.versement * (CASE WHEN x.versement >= x.versement_min THEN ps.pct_normal ELSE ps.pct_min END) / 100.0, 2) AS salaire
                FROM (
                    SELECT mj.date_jour, l.nom AS livreur, m.immatriculation, m.versement_min,
                           COALESCE(SUM(t.recette),0) AS versement
                    FROM moto_jour mj
                    JOIN moto m ON m.id = mj.moto_id
                    JOIN livreur l ON l.id = mj.livreur_id
                    LEFT JOIN tournee t ON t.moto_jour_id = mj.id
                    GROUP BY mj.id, mj.date_jour, l.nom, m.immatriculation, m.versement_min
                ) x
                JOIN param_salaire ps ON ps.id = (
                    SELECT p2.id FROM param_salaire p2
                    WHERE p2.date_effet <= x.date_jour
                    ORDER BY p2.date_effet DESC, p2.id DESC
                    LIMIT 1
                )
                ORDER BY x.date_jour, x.livreur";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
