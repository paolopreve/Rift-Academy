<?php
// nuova_guida.php - Creazione di una nuova guida (utente registrato)
require_once 'includes/auth.php';
require_once 'includes/db.php';

require_login();

$errors = [];

// Dati per i campi di selezione (letti sempre, servono anche per validare)
$champions = db()->query('SELECT id, name FROM champions ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$roles = db()->query('SELECT id, name FROM roles ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$items = db()->query('SELECT id, name FROM items ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$runes = db()->query('SELECT id, name FROM runes ORDER BY name')->fetch_all(MYSQLI_ASSOC);

// Valori del form (vuoti alla prima visita, ripopolati dopo un errore)
$title = '';
$early = '';
$mid = '';
$fights = '';
$mistakes = '';
$patch = '';
$champion_id = 0;
$role_id = 0;
$item_ids = [];
$rune_ids = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = post_str('title');
    $early = post_str('early_game');
    $mid = post_str('mid_game');
    $fights = post_str('teamfights');
    $mistakes = post_str('mistakes');
    $patch = post_str('patch');
    $champion_id = (int) post_str('champion_id');
    $role_id = (int) post_str('role_id');
    $item_ids = array_values(array_unique(array_map('intval', array_filter(post_arr('items'), 'is_numeric'))));
    $rune_ids = array_values(array_unique(array_map('intval', array_filter(post_arr('runes'), 'is_numeric'))));

    $validChampions = array_map('intval', array_column($champions, 'id'));
    $validRoles = array_map('intval', array_column($roles, 'id'));
    $validItems = array_map('intval', array_column($items, 'id'));
    $validRunes = array_map('intval', array_column($runes, 'id'));

    if (mb_strlen($title) < 5 || mb_strlen($title) > 120) {
        $errors[] = 'Il titolo deve avere tra 5 e 120 caratteri.';
    }
    // le quattro parti della strategia: tutte obbligatorie, almeno 10 caratteri
    $parti = ['Fase iniziale' => $early, 'Metà partita' => $mid, 'Scontri di squadra' => $fights, 'Errori da evitare' => $mistakes];
    foreach ($parti as $nome => $testo) {
        if (mb_strlen($testo) < 10 || mb_strlen($testo) > 5000) {
            $errors[] = 'La parte "' . $nome . '" deve avere almeno 10 caratteri.';
        }
    }
    // patch nel formato numero.numero, come 14.10
    if (!preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $patch)) {
        $errors[] = 'La patch deve essere nel formato 14.10.';
    }
    if (!in_array($champion_id, $validChampions, true)) {
        $errors[] = 'Seleziona un campione dall\'elenco.';
    }
    if (!in_array($role_id, $validRoles, true)) {
        $errors[] = 'Seleziona un ruolo dall\'elenco.';
    }
    // Ogni oggetto scelto deve esistere nel database
	foreach ($item_ids as $item_id) {
    if (!in_array($item_id, $validItems, true)) {
        $errors[] = 'Uno degli oggetti scelti non è valido.';
        break;
    }
	}

	// Ogni runa scelta deve esistere nel database
foreach ($rune_ids as $rune_id) {
    if (!in_array($rune_id, $validRunes, true)) {
        $errors[] = 'Una delle rune scelte non è valida.';
        break;
    	}
	}

    if (empty($errors)) {
        $conn = db();
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare('INSERT INTO guides (user_id, champion_id, role_id, title, early_game, mid_game, teamfights, mistakes, patch) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([current_user()['id'], $champion_id, $role_id, $title, $early, $mid, $fights, $mistakes, $patch]);
            $guide_id = $conn->insert_id;

            $stmt = $conn->prepare('INSERT INTO guide_items (guide_id, item_id, position) VALUES (?, ?, ?)');
            foreach ($item_ids as $pos => $item_id) {
                $stmt->execute([$guide_id, $item_id, $pos + 1]);
            }

            $stmt = $conn->prepare('INSERT INTO guide_runes (guide_id, rune_id, position) VALUES (?, ?, ?)');
            foreach ($rune_ids as $pos => $rune_id) {
                $stmt->execute([$guide_id, $rune_id, $pos + 1]);
            }

            $conn->commit();
        } catch (Exception $ex) {
            $conn->rollback();
            error_log($ex->getMessage());
            $errors[] = 'Errore durante la creazione della guida. Riprova più tardi.';
        }

        if (empty($errors)) {
            flash_set('Guida creata con successo.');
            redirect('guida.php?id=' . $guide_id);
        }
    }
}

// Menu dei campioni: la prima voce è vuota, poi un'opzione per ogni campione.
// Se l'utente aveva già scelto un campione, quell'opzione resta selezionata.
// (nel caso l'utente avesse inserito opzioni non valide)

$champion_options = '<option value="">Seleziona un campione</option>';
foreach ($champions as $champion) {
    if ((int) $champion['id'] === $champion_id) {
        $selezionato = ' selected="selected"';
    } else {
        $selezionato = '';
    }
    $champion_options .= '<option value="' . e($champion['id']) . '"' . $selezionato . '>'
        . e($champion['name']) . '</option>';
}

// Menu dei ruoli, come quello dei campioni (i nomi dei ruoli sono in inglese)
$role_options = '<option value="">Seleziona un ruolo</option>';
foreach ($roles as $role) {
    if ((int) $role['id'] === $role_id) {
        $selezionato = ' selected="selected"';
    } else {
        $selezionato = '';
    }
    $role_options .= '<option value="' . e($role['id']) . '" lang="en"' . $selezionato . '>'
        . e($role['name']) . '</option>';
}

// Caselle degli oggetti: quelle già scelte dall'utente restano spuntate
$item_checkboxes = '';
foreach ($items as $item) {
    if (in_array((int) $item['id'], $item_ids, true)) {
        $spuntato = ' checked="checked"';
    } else {
        $spuntato = '';
    }
    $idCasella = 'item_' . e($item['id']);
    $item_checkboxes .= '<p>'
        . '<input id="' . $idCasella . '" type="checkbox" name="items[]" value="' . e($item['id']) . '"' . $spuntato . ' /> '
        . '<label class="inline-label" for="' . $idCasella . '" lang="en">' . e($item['name']) . '</label>'
        . '</p>';
}

// Caselle delle rune, come quelle degli oggetti
$rune_checkboxes = '';
foreach ($runes as $rune) {
    if (in_array((int) $rune['id'], $rune_ids, true)) {
        $spuntato = ' checked="checked"';
    } else {
        $spuntato = '';
    }
    $idCasella = 'rune_' . e($rune['id']);
    $rune_checkboxes .= '<p>'
        . '<input id="' . $idCasella . '" type="checkbox" name="runes[]" value="' . e($rune['id']) . '"' . $spuntato . ' /> '
        . '<label class="inline-label" for="' . $idCasella . '" lang="en">' . e($rune['name']) . '</label>'
        . '</p>';
}

// Monto la pagina: template, dati per l'header e valori per i segnaposto {{...}}
render_page('templates/nuova_guida.html', [
    'script'      => 'form_guida.js',
    'title'       => 'Nuova guida - Rift Academy',
    'description' => 'Pubblica una nuova guida o build.',
], [
    'errors'           => errors_html($errors),
    'title_value'      => e($title),
    'patch_value'      => e($patch),
    'early_value'      => e($early),
    'mid_value'        => e($mid),
    'fights_value'     => e($fights),
    'mistakes_value'   => e($mistakes),
    'champion_options' => $champion_options,
    'role_options'     => $role_options,
    'item_checkboxes'  => $item_checkboxes,
    'rune_checkboxes'  => $rune_checkboxes,
]);