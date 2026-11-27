<?php
// auth.php - Sessione, login e controllo dei permessi.
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Utente connesso (id, username, role) oppure null
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $row): void
{
    $_SESSION['user'] = [
        'id'       => (int) $row['id'],
        'username' => $row['username'],
        'role'     => $row['role'],
    ];
}

function logout_user(): void
{
    session_unset();
    session_destroy();
}

// Pagine riservate agli utenti registrati
function require_login(): void
{
    if (current_user() === null) {
        redirect('login.php');
    }
}

// Pagine riservate agli amministratori
function require_admin(): void
{
    $u = current_user();
    if ($u === null) {
        redirect('login.php');
    }
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Accesso negato.');
    }
}

// L'utente connesso è l'autore del contenuto oppure un amministratore?
// Il controllo va fatto sempre in PHP: nascondere un pulsante non basta.
function is_owner_or_admin(int $ownerId): bool
{
    $u = current_user();
    return $u !== null && ($u['role'] === 'admin' || $u['id'] === $ownerId);
}
