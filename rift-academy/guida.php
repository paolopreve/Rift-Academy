<?php
// guida.php - Dettaglio guida: build, rune, strategia, commenti, voti (pubblica)
require_once 'includes/auth.php';
require_once 'includes/db.php';

$guide_id = get_int('id');

$stmt = db()->prepare('SELECT g.id, g.user_id, g.title, g.early_game, g.mid_game, g.teamfights, g.mistakes, g.patch, g.created_at, g.updated_at,
                              c.name AS champion_name, r.name AS role_name, u.username AS author_name
                       FROM guides g
                       JOIN champions c ON g.champion_id = c.id
                       JOIN roles r ON g.role_id = r.id
                       JOIN users u ON g.user_id = u.id
                       WHERE g.id = ?');
$stmt->execute([$guide_id]);
$guide = $stmt->get_result()->fetch_assoc();

if (!$guide) {
    require '404.php';
    exit;
}

$user = current_user();
$isOwner = ($user !== null && (int) $guide['user_id'] === $user['id']);
$gid = e($guide['id']);

$stmt = db()->prepare('SELECT AVG(value) AS avg_value, COUNT(*) AS n FROM ratings WHERE guide_id = ?');
$stmt->execute([$guide_id]);
$ratingRow = $stmt->get_result()->fetch_assoc();

$myRating = 0;
if ($user !== null) {
    $stmt = db()->prepare('SELECT value FROM ratings WHERE guide_id = ? AND user_id = ?');
    $stmt->execute([$guide_id, $user['id']]);
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $myRating = (int) $row['value'];
    }
}

$isFavorite = false;
if ($user !== null) {
    $stmt = db()->prepare('SELECT guide_id FROM favorites WHERE user_id = ? AND guide_id = ?');
    $stmt->execute([$user['id'], $guide_id]);
    $isFavorite = (bool) $stmt->get_result()->fetch_assoc();
}

$stmt = db()->prepare('SELECT i.name, i.image_path FROM guide_items gi JOIN items i ON gi.item_id = i.id WHERE gi.guide_id = ? ORDER BY gi.position');
$stmt->execute([$guide_id]);
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = db()->prepare('SELECT r.name, r.tree, r.image_path FROM guide_runes gr JOIN runes r ON gr.rune_id = r.id WHERE gr.guide_id = ? ORDER BY gr.position');
$stmt->execute([$guide_id]);
$runes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = db()->prepare('SELECT cm.id, cm.user_id, cm.body, cm.created_at, u.username
                       FROM comments cm JOIN users u ON cm.user_id = u.id
                       WHERE cm.guide_id = ? ORDER BY cm.created_at ASC, cm.id ASC');
$stmt->execute([$guide_id]);
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$metaText = 'Campione: ' . $guide['champion_name'] . ' | Ruolo: ' . $guide['role_name'] . ' | Patch: ' . $guide['patch']
    . ' | Autore: ' . $guide['author_name'] . ' | Pubblicata il ' . data_breve($guide['created_at']);
if ($guide['updated_at'] !== null) {
    $metaText .= ' | Aggiornata il ' . data_breve($guide['updated_at']);
}

if ((int) $ratingRow['n'] > 0) {
    $ratingHtml = '<p>Voto medio: ' . e(number_format((float) $ratingRow['avg_value'], 1, ',', '')) . ' su 5 (' . e($ratingRow['n']) . ' voti)</p>';
} else {
    $ratingHtml = '<p>Questa guida non ha ancora voti.</p>';
}
if ($user !== null && !$isOwner) {
    $options = '';
    for ($v = 1; $v <= 5; $v++) {
        $options .= '<option value="' . $v . '"' . ($v === $myRating ? ' selected="selected"' : '') . '>' . $v . '</option>';
    }
    $ratingHtml .= '<form action="vota.php" method="post">'
        . '<input type="hidden" name="guide_id" value="' . $gid . '" />'
        . '<p><label for="rating-value">Il tuo voto (da 1 a 5)</label>'
        . '<select id="rating-value" name="value">' . $options . '</select></p>'
        . '<p><button type="submit">Invia voto</button></p></form>';
} elseif ($user === null) {
    $ratingHtml .= '<p><a href="login.php">Accedi</a> per votare questa guida.</p>';
}

// Strategia: quattro parti, ognuna con il suo titolo nel template.
// nl2br() trasforma gli a capo scritti dall'autore in <br />.
$early = nl2br(en(e($guide['early_game'])));
$mid = nl2br(en(e($guide['mid_game'])));
$fights = nl2br(en(e($guide['teamfights'])));
$mistakes = nl2br(en(e($guide['mistakes'])));

$buildHtml = '<h3>Oggetti</h3>';
if (empty($items)) {
    $buildHtml .= '<p>Nessun oggetto indicato.</p>';
} else {
    $buildHtml .= '<ul>';
    foreach ($items as $item) {
        $buildHtml .= '<li><img src="' . e($item['image_path']) . '" alt="" width="32" height="32" /> <span lang="en">' . e($item['name']) . '</span></li>';
    }
    $buildHtml .= '</ul>';
}
$buildHtml .= '<h3>Rune</h3>';
if (empty($runes)) {
    $buildHtml .= '<p>Nessuna runa indicata.</p>';
} else {
    $buildHtml .= '<ul>';
    foreach ($runes as $rune) {
        $buildHtml .= '<li><img src="' . e($rune['image_path']) . '" alt="" width="32" height="32" /> <span><span lang="en">' . e($rune['name']) . '</span> (<span lang="en">' . e($rune['tree']) . '</span>)</span></li>';
    }
    $buildHtml .= '</ul>';
}

// Azioni sulla guida: preferito, segnala, modifica, elimina
$actionsHtml = '';
if ($user !== null) {
    $actionsHtml .= '<form action="preferito.php" method="post">'
        . '<input type="hidden" name="guide_id" value="' . $gid . '" />'
        . '<button type="submit">' . ($isFavorite ? 'Rimuovi dai preferiti' : 'Aggiungi ai preferiti') . '</button></form>';

    // Il modulo di segnalazione resta chiuso in un <details> nativo (accessibile da tastiera)
    $actionsHtml .= '<details class="report"><summary>Segnala questa guida</summary>'
        . '<form action="segnala.php" method="post" class="form-segnala">'
        . '<input type="hidden" name="guide_id" value="' . $gid . '" />'
        . '<p><label for="report-guide-reason">Motivo della segnalazione della guida (obbligatorio, almeno 5 caratteri)</label>'
        . '<input id="report-guide-reason" name="reason" type="text" required="required" maxlength="255" /></p>'
        . '<p><button type="submit">Segnala guida</button></p></form></details>';

    if (is_owner_or_admin((int) $guide['user_id'])) {
        $actionsHtml .= '<p><a href="modifica_guida.php?id=' . $gid . '">Modifica guida</a></p>';
        $actionsHtml .= '<form action="elimina_guida.php" method="post">'
            . '<input type="hidden" name="guide_id" value="' . $gid . '" />'
            . '<button type="submit">Elimina guida</button></form>';
    }
}

// Senza login il riquadro Azioni spiega cosa si può fare dopo l'accesso
if ($actionsHtml === '') {
    $actionsHtml = '<p><a href="login.php">Accedi</a> per salvare la guida tra i preferiti o segnalarla.</p>';
}

if (empty($comments)) {
    $commentsHtml = '<p>Non ci sono ancora commenti.</p>';
} else {
    $commentsHtml = '<ul>';
    foreach ($comments as $comment) {
        $cid = e($comment['id']);
        $commentsHtml .= '<li><p><strong>' . e($comment['username']) . '</strong> - ' . e(data_breve($comment['created_at'])) . '</p>';
        $commentsHtml .= '<p>' . nl2br(en(e($comment['body']))) . '</p>';
        if ($user !== null) {
            if (is_owner_or_admin((int) $comment['user_id'])) {
                $commentsHtml .= '<form action="commento.php" method="post">'
                    . '<input type="hidden" name="action" value="delete" />'
                    . '<input type="hidden" name="comment_id" value="' . $cid . '" />'
                    . '<button type="submit">Elimina commento di ' . e($comment['username']) . '</button></form>';
            }
            $commentsHtml .= '<details class="report"><summary>Segnala il commento di ' . e($comment['username']) . '</summary>'
                . '<form action="segnala.php" method="post" class="form-segnala">'
                . '<input type="hidden" name="comment_id" value="' . $cid . '" />'
                . '<p><label for="report-comment-' . $cid . '">Motivo della segnalazione del commento di ' . e($comment['username']) . ' (almeno 5 caratteri)</label>'
                . '<input id="report-comment-' . $cid . '" name="reason" type="text" required="required" maxlength="255" /></p>'
                . '<p><button type="submit">Segnala commento</button></p></form></details>';
        }
        $commentsHtml .= '</li>';
    }
    $commentsHtml .= '</ul>';
}

if ($user !== null) {
    $commentFormHtml = '<form action="commento.php" method="post" id="form-commento">'
        . '<input type="hidden" name="action" value="create" />'
        . '<input type="hidden" name="guide_id" value="' . $gid . '" />'
        . '<p><label for="body">Il tuo commento (obbligatorio)</label>'
        . '<textarea id="body" name="body" rows="4" cols="60" required="required" maxlength="2000"></textarea></p>'
        . '<p><button type="submit">Pubblica commento</button></p></form>';
} else {
    $commentFormHtml = '<p><a href="login.php">Accedi</a> per commentare.</p>';
}

render_page('templates/guida.html', [
    'script'      => 'commenti.js',
    'title'       => $guide['title'] . ' - Rift Academy',
    'description' => 'Guida di ' . $guide['champion_name'] . ' (' . $guide['role_name'] . ') per League of Legends: build, rune e strategia.',
    'percorso'    => [['Home', 'index.php'], ['Guide', 'guide.php'], [$guide['title'], '']],
    'keywords'    => 'League of Legends, ' . $guide['champion_name'] . ', ' . $guide['role_name'] . ', guida, build, rune, patch ' . $guide['patch'],
], [
    'guide_title'    => en(e($guide['title'])),
    'guide_meta'     => en(e($metaText)),
    'guide_actions'  => $actionsHtml,
    'rating'         => $ratingHtml,
    'early_game'     => $early,
    'mid_game'       => $mid,
    'teamfights'     => $fights,
    'mistakes'       => $mistakes,
    'guide_build'    => $buildHtml,
    'comments'       => $commentsHtml,
    'comment_form'   => $commentFormHtml,
]);
