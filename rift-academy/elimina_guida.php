<?php
// elimina_guida.php - Eliminazione di una guida (autore o admin) (solo POST)
require_once 'includes/auth.php';
require_once 'includes/db.php';

require_login();
require_post();

$guide_id = (int) post_str('guide_id');

$stmt = db()->prepare('SELECT id, user_id FROM guides WHERE id = ?');
$stmt->execute([$guide_id]);
$guide = $stmt->get_result()->fetch_assoc();

if (!$guide) {
    flash_set('Guida non trovata.');
    redirect('profilo.php');
}

if (!is_owner_or_admin((int) $guide['user_id'])) {
    http_response_code(403);
    exit('Accesso negato.');
}

$stmt = db()->prepare('DELETE FROM guides WHERE id = ?');
$stmt->execute([$guide_id]);

flash_set('Guida eliminata.');
redirect('profilo.php');
