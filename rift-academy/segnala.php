<?php
// segnala.php - Segnalazione di una guida o di un commento (solo POST)
require_once 'includes/auth.php';
require_once 'includes/db.php';

require_login();
require_post();

$guide_id = (int) post_str('guide_id');
$comment_id = (int) post_str('comment_id');
$reason = post_str('reason');

// Deve essere valorizzato esattamente uno tra guide_id e comment_id
if (($guide_id > 0) === ($comment_id > 0)) {
    flash_set('Segnalazione non valida.');
    redirect('index.php');
}

if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
    flash_set('Il motivo della segnalazione deve avere da 5 a 255 caratteri.');
}

// Pagina di provenienza e verifica che il contenuto esista
$back_guide_id = $guide_id;
if ($comment_id > 0) {
    $stmt = db()->prepare('SELECT guide_id FROM comments WHERE id = ?');
    $stmt->execute([$comment_id]);
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        flash_set('Commento non trovato.');
        redirect('index.php');
    }
    $back_guide_id = (int) $row['guide_id'];
} else {
    $stmt = db()->prepare('SELECT id FROM guides WHERE id = ?');
    $stmt->execute([$guide_id]);
    if (!$stmt->get_result()->fetch_assoc()) {
        flash_set('Guida non trovata.');
        redirect('index.php');
    }
}

if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
    redirect('guida.php?id=' . $back_guide_id);
}

$stmt = db()->prepare('INSERT INTO reports (reporter_id, guide_id, comment_id, reason, status) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([
    current_user()['id'],
    $guide_id > 0 ? $guide_id : null,
    $comment_id > 0 ? $comment_id : null,
    $reason,
    'open',
]);

flash_set('Segnalazione inviata.');
redirect('guida.php?id=' . $back_guide_id);
