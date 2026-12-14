<?php
class PanneController {
    public static function index() {
        $db = Flight::db();
        $rows = $db->query("SELECT p.id, m.immatriculation, m.marque, p.date_debut, p.date_fin, p.motif
            FROM panne p JOIN moto m ON m.id=p.moto_id ORDER BY p.date_debut DESC, p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $content = '<p><a class="btn" href="/pannes/new">+ Saisir une panne</a></p>';
        $content .= ReportController_renderTable($rows, ['id','immatriculation','marque','date_debut','date_fin','motif']);
        Flight::render('layout', ['title' => 'Pannes', 'content' => $content]);
    }

    public static function create($error = '') {
        $db = Flight::db();
        $motos = $db->query("SELECT id, immatriculation, marque FROM moto ORDER BY immatriculation")->fetchAll(PDO::FETCH_ASSOC);
        ob_start();
        include __DIR__ . '/../views/panne_form.php';
        $content = ob_get_clean();
        Flight::render('layout', ['title' => 'Saisir une panne', 'content' => $content]);
    }

    public static function store() {
        $r = Flight::request()->data;
        $date_debut = $r['date_debut'] ?? '';
        $date_fin = trim((string)($r['date_fin'] ?? ''));
        $moto_id = $r['moto_id'] ?? '';
        $motif = trim((string)($r['motif'] ?? ''));
        if ($date_debut === '' || $moto_id === '') {
            self::create('Date de début et moto obligatoires.');
            return;
        }
        if ($date_fin !== '' && $date_fin < $date_debut) {
            self::create('La date de fin doit être >= à la date de début.');
            return;
        }
        $db = Flight::db();
        $stmt = $db->prepare("INSERT INTO panne (moto_id, date_debut, date_fin, motif) VALUES (:m,:dd,:df,:motif)");
        $stmt->execute([
            ':m' => $moto_id,
            ':dd' => $date_debut,
            ':df' => ($date_fin === '' ? null : $date_fin),
            ':motif' => $motif,
        ]);
        Flight::redirect('/pannes');
    }
}
