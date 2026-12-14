<?php
class TourneeController {
    public static function index() {
        $db = Flight::db();
        $sql = "SELECT t.id, mj.date_jour, m.immatriculation, l.nom AS livreur, z.nom AS zone,
                       t.debut, t.fin, t.recette, t.carburant, (z.distance_km*2) AS km
                FROM tournee t
                JOIN moto_jour mj ON mj.id = t.moto_jour_id
                JOIN moto m ON m.id = mj.moto_id
                JOIN livreur l ON l.id = mj.livreur_id
                JOIN zone z ON z.id = t.zone_id
                ORDER BY t.debut DESC";
        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $content = '<p><a class="btn" href="/tournees/new">+ Nouvelle tournée</a></p>';
        $content .= ReportController_renderTable($rows, ['id','date_jour','immatriculation','livreur','zone','debut','fin','km','recette','carburant']);
        Flight::render('layout', ['title' => 'Tournées', 'content' => $content]);
    }

    public static function create($error = '', $old = []) {
        $db = Flight::db();
        $motoJours = $db->query("SELECT mj.id, mj.date_jour, m.immatriculation, l.nom AS livreur
            FROM moto_jour mj JOIN moto m ON m.id=mj.moto_id JOIN livreur l ON l.id=mj.livreur_id
            ORDER BY mj.date_jour DESC, m.immatriculation")->fetchAll(PDO::FETCH_ASSOC);
        $zones = $db->query("SELECT z.id, z.nom, z.distance_km, d.nom AS depot FROM zone z JOIN depot d ON d.id=z.depot_id ORDER BY z.nom")->fetchAll(PDO::FETCH_ASSOC);
        ob_start();
        include __DIR__ . '/../views/tournee_form.php';
        $content = ob_get_clean();
        Flight::render('layout', ['title' => 'Nouvelle tournée', 'content' => $content]);
    }

    public static function store() {
        $r = Flight::request()->data;
        $db = Flight::db();
        $mj = $r['moto_jour_id'] ?? '';
        $zone = $r['zone_id'] ?? '';
        $debut = $r['debut'] ?? '';
        $fin = $r['fin'] ?? '';
        $recette = $r['recette'] ?? 0;
        $carburant = $r['carburant'] ?? 0;
        $old = ['moto_jour_id'=>$mj,'zone_id'=>$zone,'debut'=>$debut,'fin'=>$fin,'recette'=>$recette,'carburant'=>$carburant];

        if ($mj === '' || $zone === '' || $debut === '' || $fin === '') {
            self::create('Tous les champs sont obligatoires.', $old); return;
        }
        if (strtotime($fin) <= strtotime($debut)) {
            self::create('La fin doit être postérieure au début.', $old); return;
        }

        // récupérer l'affectation choisie
        $stmt = $db->prepare("SELECT mj.id, mj.date_jour, mj.moto_id, mj.livreur_id, m.immatriculation, l.nom AS livreur
            FROM moto_jour mj JOIN moto m ON m.id=mj.moto_id JOIN livreur l ON l.id=mj.livreur_id WHERE mj.id = :id");
        $stmt->execute([':id'=>$mj]);
        $aff = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$aff) { self::create("Affectation introuvable.", $old); return; }

        $jourDebut = date('Y-m-d', strtotime($debut));
        $jourFin = date('Y-m-d', strtotime($fin));
        if ($jourDebut !== $aff['date_jour'] || $jourFin !== $aff['date_jour']) {
            self::create("La tournée doit se faire le jour de l'affectation (".$aff['date_jour'].").", $old); return;
        }

        // Contrôle: le livreur ne change pas de moto en cours de tournée (et pas de chevauchement)
        // -> on interdit tout chevauchement pour ce livreur ce jour-là, quelle que soit la moto
        $stmt = $db->prepare("SELECT t.id, m.immatriculation FROM tournee t
            JOIN moto_jour mj ON mj.id=t.moto_jour_id JOIN moto m ON m.id=mj.moto_id
            WHERE mj.livreur_id = :l AND mj.date_jour = :d
              AND NOT (t.fin <= :debut OR t.debut >= :fin)
            LIMIT 1");
        $stmt->execute([':l'=>$aff['livreur_id'], ':d'=>$aff['date_jour'], ':debut'=>$debut, ':fin'=>$fin]);
        $confLiv = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($confLiv) {
            self::create("Conflit: ce livreur est déjà en tournée sur ".$confLiv['immatriculation']." sur ce créneau (changement de moto interdit en cours de tournée).", $old); return;
        }

        // Contrôle: la moto ne doit pas être en double tournée sur le même créneau
        $stmt = $db->prepare("SELECT t.id FROM tournee t
            JOIN moto_jour mj ON mj.id=t.moto_jour_id
            WHERE mj.moto_id = :m AND mj.date_jour = :d
              AND NOT (t.fin <= :debut OR t.debut >= :fin)
            LIMIT 1");
        $stmt->execute([':m'=>$aff['moto_id'], ':d'=>$aff['date_jour'], ':debut'=>$debut, ':fin'=>$fin]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            self::create("Conflit: cette moto est déjà en tournée sur ce créneau.", $old); return;
        }

        $stmt = $db->prepare("INSERT INTO tournee (moto_jour_id, zone_id, debut, fin, recette, carburant)
                              VALUES (:mj, :z, :debut, :fin, :recette, :carburant)");
        $stmt->execute([
            ':mj' => $mj,
            ':z' => $zone,
            ':debut' => $debut,
            ':fin' => $fin,
            ':recette' => $recette ?: 0,
            ':carburant' => $carburant ?: 0,
        ]);
        Flight::redirect('/tournees');
    }
}

function ReportController_renderTable($rows, $cols) {
    if (!$rows) return '<p>Aucune donnée.</p>';
    $h = '<table><thead><tr>';
    foreach ($cols as $c) $h .= '<th>'.htmlspecialchars($c).'</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr>';
        foreach ($cols as $c) $h .= '<td>'.htmlspecialchars((string)($r[$c] ?? '')).'</td>';
        $h .= '</tr>';
    }
    $h .= '</tbody></table>';
    return $h;
}
