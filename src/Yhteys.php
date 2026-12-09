<?php
try {
    $pdo = new PDO(
        "mysql:host=db;dbname=tilausjarjestelma;charset=utf8mb4",
        "kuvakartta",
        "testisalasana",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Tietokantayhteys epäonnistui.");
}
