<?php
// 500.php - Pagina di errore del server (database non raggiungibile)
require_once __DIR__ . '/includes/auth.php';

http_response_code(500);

render_page('templates/500.html', [
    'title'       => 'Errore del server - Rift Academy',
    'description' => 'Il sito non riesce a rispondere in questo momento.',
]);
