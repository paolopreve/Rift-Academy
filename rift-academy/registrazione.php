<?php
// registrazione.php - Registrazione nuovo utente (pubblica)
require_once 'includes/auth.php';
require_once 'includes/db.php';

if (current_user() !== null) {
    redirect('profilo.php');
}

$errors = [];
$username = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_str('username');
    $email = post_str('email');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $password2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Il nome utente deve avere da 3 a 30 caratteri: lettere, numeri o trattino basso.';
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Inserisci un indirizzo email valido (massimo 100 caratteri).';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'La password deve avere almeno 8 caratteri.';
    }
    if ($password !== $password2) {
        $errors[] = 'Le due password non coincidono.';
    }

    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);

        if ($stmt->get_result()->fetch_assoc()) {
            $errors[] = 'Nome utente o email già in uso: scegline un altro.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare('INSERT INTO users (username, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$username, $email, $hash, 'user', 'active']);

                // Login automatico: serve il ruolo per la sessione
                $stmt = db()->prepare('SELECT id, username, role FROM users WHERE id = ?');
                $stmt->execute([db()->insert_id]);
                login_user($stmt->get_result()->fetch_assoc());
                flash_set('Registrazione completata. Benvenuto su Rift Academy!');
                redirect('profilo.php');
            } catch (mysqli_sql_exception $ex) {
                error_log($ex->getMessage());
                $errors[] = 'Errore durante la registrazione. Riprova più tardi.';
            }
        }
    }
}

render_page('templates/registrazione.html', [
    'script'      => 'registrazione.js',
    'title'       => 'Registrati - Rift Academy',
    'description' => 'Crea un account Rift Academy per pubblicare guide e commentare.',
], [
    'errors' => errors_html($errors),
    // in caso di errore nome ed email restano compilati (la password no)
    'username_value' => e($username),
    'email_value'    => e($email),
]);
