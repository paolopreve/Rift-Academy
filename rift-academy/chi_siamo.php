<?php
// chi_siamo.php - Pagina di presentazione del sito (pubblica)
require_once 'includes/auth.php';

render_page('templates/chi_siamo.html', [
    'title'       => 'Chi siamo - Rift Academy',
    'description' => 'Cos\'è Rift Academy, chi scrive le guide e come funziona il sito.',
    'keywords'    => 'Rift Academy, chi siamo, guide, League of Legends, community',
]);
