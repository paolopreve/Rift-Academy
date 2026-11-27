<?php
// login.php - Accesso utente (pubblica)
require_once 'includes/auth.php';
require_once 'includes/db.php';

if (current_user() !== null) {
    redirect('profilo.php');
}

$errors = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_str('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $errors[] = 'Compila nome utente e password.';
    }

    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id, username, password_hash, role, status FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->get_result()->fetch_assoc();

        // Messaggio unico per credenziali errate o utente sospeso
        if ($row && password_verify($password, $row['password_hash']) && $row['status'] === 'active') {
            login_user($row);
            flash_set('Accesso eseguito.');
            redirect('profilo.php');
        } else {
            $errors[] = 'Nome utente o password non validi, oppure account non attivo.';
        }
    }
}

render_page('templates/login.html', [
    'script'      => 'login.js',
    'title'       => 'Accedi - Rift Academy',
    'description' => 'Accedi al tuo account Rift Academy.',
], [
    'errors' => errors_html($errors),
    'username_value' => e($username),
]);
