<?php
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../controllers/TourneeController.php';
require_once __DIR__ . '/../controllers/PanneController.php';
require_once __DIR__ . '/../controllers/ParamController.php';

Flight::route('GET /', function() {
    Flight::redirect('/rapport/journalier');
});

// Init DB
Flight::route('GET /init-db', function() {
    $db = Flight::db();
    $engine = Flight::get('db_engine');
    if ($engine === 'mysql') {
        $sql = file_get_contents(__DIR__ . '/../../create_tables.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            if ($stmt !== '') $db->exec($stmt);
        }
        $seed = file_get_contents(__DIR__ . '/../../insert_data.sql');
        foreach (array_filter(array_map('trim', explode(';', $seed))) as $stmt) {
            if ($stmt !== '') $db->exec($stmt);
        }
    } else {
        $sql = file_get_contents(__DIR__ . '/../../data/schema.sql');
        $db->exec($sql);
    }
    echo "Base initialisee. <a href='/'>Retour</a>";
});

// Rapports
Flight::route('GET /rapport/journalier', ['ReportController', 'journalier']);
Flight::route('GET /rapport/benefice-moto', ['ReportController', 'beneficeMoto']);
Flight::route('GET /rapport/benefice-jour', ['ReportController', 'beneficeJour']);
Flight::route('GET /rapport/rentables', ['ReportController', 'rentables']);
Flight::route('GET /rapport/disponibles', ['ReportController', 'disponibles']);
Flight::route('GET /rapport/pannes', ['ReportController', 'pannes']);
Flight::route('GET /rapport/salaires', ['ReportController', 'salaires']);

// Saisie tournee
Flight::route('GET /tournees', ['TourneeController', 'index']);
Flight::route('GET /tournees/new', ['TourneeController', 'create']);
Flight::route('POST /tournees', ['TourneeController', 'store']);

// Pannes
Flight::route('GET /pannes', ['PanneController', 'index']);
Flight::route('GET /pannes/new', ['PanneController', 'create']);
Flight::route('POST /pannes', ['PanneController', 'store']);

// Parametres salaire
Flight::route('GET /parametres', ['ParamController', 'index']);
Flight::route('POST /parametres', ['ParamController', 'store']);
Flight::route('POST /parametres/moto-min', ['ParamController', 'updateMin']);
