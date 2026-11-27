<?php
// db.php - Connessione al database con MySQLi
require_once __DIR__ . '/config.php';

// gli errori di MySQLi diventano eccezioni da gestire con try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli
{
    static $connessione = null;
    if ($connessione === null) {
        // variabili d'ambiente (Docker) oppure config.php (server del corso)
        $host = getenv('DB_HOST') ?: DB_HOST;
        $nome = getenv('DB_NAME') ?: DB_NAME;
        $utente = getenv('DB_USER') ?: DB_USER;
        $password = getenv('DB_PASS') ?: DB_PASS;

        try {
            $connessione = mysqli_init();
            // i numeri arrivano come numeri e non come stringhe
            $connessione->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
            $connessione->real_connect($host, $utente, $password, $nome);
            $connessione->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $ex) {
            // i dettagli vanno solo nel log
            error_log($ex->getMessage());
            require __DIR__ . '/../500.php';
            exit;
        }
    }
    return $connessione;
}
