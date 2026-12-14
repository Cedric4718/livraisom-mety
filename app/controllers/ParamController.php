<?php
class ParamController {
    public static function index() {
        $db = Flight::db();
        $params = $db->query("SELECT id, date_effet, pct_min, pct_normal FROM param_salaire ORDER BY date_effet DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $motos = $db->query("SELECT id, immatriculation, marque, versement_min FROM moto ORDER BY immatriculation")->fetchAll(PDO::FETCH_ASSOC);
        ob_start();
        include __DIR__ . '/../views/param_form.php';
        $content = ob_get_clean();
        Flight::render('layout', ['title' => 'Paramètres salaire', 'content' => $content]);
    }

    public static function store() {
        $r = Flight::request()->data;
        $date_effet = $r['date_effet'] ?? date('Y-m-d');
        $pct_min = $r['pct_min'] ?? '';
        $pct_normal = $r['pct_normal'] ?? '';
        if ($pct_min === '' || $pct_normal === '' || $date_effet === '') {
            Flight::redirect('/parametres?err=1'); return;
        }
        $db = Flight::db();
        $stmt = $db->prepare("INSERT INTO param_salaire (date_effet, pct_min, pct_normal) VALUES (:d,:pmin,:pnorm)");
        $stmt->execute([':d'=>$date_effet, ':pmin'=>$pct_min, ':pnorm'=>$pct_normal]);
        Flight::redirect('/parametres');
    }

    public static function updateMin() {
        $r = Flight::request()->data;
        $moto_id = $r['moto_id'] ?? '';
        $versement_min = $r['versement_min'] ?? '';
        if ($moto_id === '' || $versement_min === '') { Flight::redirect('/parametres?err=1'); return; }
        $db = Flight::db();
        $stmt = $db->prepare("UPDATE moto SET versement_min = :v WHERE id = :id");
        $stmt->execute([':v'=>$versement_min, ':id'=>$moto_id]);
        Flight::redirect('/parametres');
    }
}
