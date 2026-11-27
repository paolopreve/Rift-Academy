<?php
// logout.php - Chiusura della sessione (solo POST)
require_once 'includes/auth.php';

require_post();
logout_user();

// nuova sessione solo per il messaggio nella home
session_start();
flash_set('Hai effettuato il logout.');
redirect('index.php');
