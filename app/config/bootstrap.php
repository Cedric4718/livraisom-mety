<?php
require __DIR__ . '/../../flight/autoload.php';
date_default_timezone_set('Indian/Antananarivo');

$engine = getenv('DB_ENGINE') ?: 'sqlite'; // sqlite | mysql

if ($engine === 'mysql') {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'livraison_moto';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
    $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";
    Flight::register('db', 'PDO', array($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]));
    Flight::set('db_engine', 'mysql');
} else {
    require __DIR__ . '/DB.php';
    $dbPath = __DIR__ . '/../../data/livraison.db';
    Flight::register('db', 'DB', array($dbPath));
    Flight::set('db_engine', 'sqlite');
}
Flight::set('flight.views.path', __DIR__ . '/../views');
