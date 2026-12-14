-- 1. Liste par jour des motos et du livreur correspondant + km, recette, carburant
SELECT mj.date_jour,
       m.immatriculation,
       m.marque,
       l.nom AS livreur,
       COALESCE(SUM(z.distance_km * 2), 0) AS km_effectues,
       COALESCE(SUM(t.recette), 0) AS montant_recette,
       COALESCE(SUM(t.carburant), 0) AS montant_carburant
FROM moto_jour mj
JOIN moto m ON m.id = mj.moto_id
JOIN livreur l ON l.id = mj.livreur_id
LEFT JOIN tournee t ON t.moto_jour_id = mj.id
LEFT JOIN zone z ON z.id = t.zone_id
GROUP BY mj.id, mj.date_jour, m.immatriculation, m.marque, l.nom
ORDER BY mj.date_jour, m.immatriculation;

-- 2. Total du montant benefice par moto (benefice = recette - carburant)
SELECT m.immatriculation,
       m.marque,
       COALESCE(SUM(t.recette), 0) AS recette,
       COALESCE(SUM(t.carburant), 0) AS carburant,
       COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
FROM moto m
LEFT JOIN moto_jour mj ON mj.moto_id = m.id
LEFT JOIN tournee t ON t.moto_jour_id = mj.id
GROUP BY m.id, m.immatriculation, m.marque
ORDER BY benefice DESC;

-- 3. Total du montant benefice par jour
SELECT mj.date_jour,
       COALESCE(SUM(t.recette), 0) AS recette,
       COALESCE(SUM(t.carburant), 0) AS carburant,
       COALESCE(SUM(t.recette - t.carburant), 0) AS benefice
FROM moto_jour mj
LEFT JOIN tournee t ON t.moto_jour_id = mj.id
GROUP BY mj.date_jour
ORDER BY mj.date_jour;

-- 4. Tournees les plus rentables par jour
SELECT mj.date_jour,
       m.immatriculation,
       l.nom AS livreur,
       z.nom AS zone,
       t.debut, t.fin,
       (z.distance_km * 2) AS km,
       t.recette, t.carburant,
       (t.recette - t.carburant) AS benefice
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
ORDER BY mj.date_jour;

-- 5. Motos disponibles a une date donnee (:date)
-- Remplacer '2026-12-03' par la date voulue
SELECT m.id, m.immatriculation, m.marque
FROM moto m
WHERE m.id NOT IN (
    SELECT p.moto_id FROM panne p
    WHERE p.date_debut <= '2026-12-03'
      AND (p.date_fin IS NULL OR p.date_fin >= '2026-12-03')
)
ORDER BY m.immatriculation;

-- 6. Taux de pannes par mois et par moto (%) base 25 jours
-- Remplacer '2026-11-01'/'2026-11-30' par le mois voulu
SELECT m.immatriculation, m.marque,
       COALESCE(SUM(
           DATEDIFF(LEAST(IFNULL(p.date_fin,'2026-11-30'),'2026-11-30'),
                    GREATEST(p.date_debut,'2026-11-01')) + 1
       ), 0) AS jours_panne,
       ROUND(COALESCE(SUM(
           DATEDIFF(LEAST(IFNULL(p.date_fin,'2026-11-30'),'2026-11-30'),
                    GREATEST(p.date_debut,'2026-11-01')) + 1
       ), 0) / 25 * 100, 2) AS taux_pct
FROM moto m
LEFT JOIN panne p ON p.moto_id = m.id
    AND p.date_debut <= '2026-11-30'
    AND (p.date_fin IS NULL OR p.date_fin >= '2026-11-01')
GROUP BY m.id, m.immatriculation, m.marque
ORDER BY m.immatriculation;

-- 7. Salaire journalier des livreurs (parametres historises)
SELECT x.date_jour, x.livreur, x.immatriculation, x.versement_min, x.versement,
       CASE WHEN x.versement >= x.versement_min THEN ps.pct_normal ELSE ps.pct_min END AS pct_applique,
       ROUND(x.versement * (CASE WHEN x.versement >= x.versement_min THEN ps.pct_normal ELSE ps.pct_min END) / 100, 2) AS salaire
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
ORDER BY x.date_jour, x.livreur;
