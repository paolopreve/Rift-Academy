<?php
// functions.php - Funzioni comuni: escape, parametri, messaggi, composizione delle pagine.

// Escape di ogni dato da stampare (contro XSS)
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Parole inglesi del gioco (quelle di più parole stanno prima)
const PAROLE_INGLESI = [
    'League of Legends', 'Riot Games', 'Rift Academy', 'Home', 'late game', 'early game', 'team fight',
    'Top', 'Jungle', 'jungler', 'Mid', 'Bot', 'Support', 'ADC', 'build', 'patch',
    'community', 'rank', 'matchup', 'wave', 'combo', 'gank', 'ward', 'buff',
    'burst', 'carry', 'tank', 'roam', 'kite', 'Flash', 'Ultimate', 'password', 'email',
    'minion', 'Trinity Force',
];

// Mette <span lang="en"> intorno alle parole inglesi (per lo screen reader).
// Da usare su testo già passato da e(), es. en(e($titolo))
function en(string $escapedText): string
{
    $alternative = array_map(function ($parola) {
        return preg_quote($parola, '/');
    }, PAROLE_INGLESI);
    $pattern = '/\b(' . implode('|', $alternative) . ')s?\b/iu';
    return preg_replace($pattern, '<span lang="en">$0</span>', $escapedText);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php');
    }
}

function get_string(string $key): string
{
    return isset($_GET[$key]) ? trim($_GET[$key]) : '';
}

function post_str(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

function post_arr(string $key): array
{
 return isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
}

function get_int(string $key): int
{
    return isset($_GET[$key]) ? (int) $_GET[$key] : 0;
}

function flash_set(string $message): void
{
    $_SESSION['flash'] = $message;
}

function flash_html(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="flash" role="status"><p>' . en(e($msg)) . '</p></div>';
}

function errors_html(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $items = '';
    foreach ($errors as $err) {
        $items .= '<li>' . en(e($err)) . '</li>';
    }
    return '<div class="form-errors" role="alert"><p>Controlla i dati inseriti:</p><ul>' . $items . '</ul></div>';
}

function nav_user_html(): string
{
    $u = current_user();
    if ($u === null) {
        return '<ul class="user-nav"><li><a href="login.php">Accedi</a></li><li><a class="btn" href="registrazione.php">Registrati</a></li></ul>';
    }
    $html = '<ul class="user-nav"><li><a href="profilo.php">Profilo</a></li>';
    if ($u['role'] === 'admin') {
        $html .= '<li><a href="amministrazione.php">Amministrazione</a></li>';
    }
    $html .= '<li><a class="btn" href="nuova_guida.php">Nuova guida</a></li>';
    $html .= '<li><form action="logout.php" method="post">' . '<button type="submit">Esci</button></form></li></ul>';
    return $html;
}

// Versione ridotta dell'immagine (ahri.jpg -> ahri-small.webp), se esiste
function img_small(string $path): string
{
    $small = preg_replace('/\.(jpe?g|png)$/i', '-small.webp', $path);
    if ($small !== null && $small !== $path && is_file(__DIR__ . '/../' . $small)) {
        return $small;
    }
    return $path;
}

// Data in formato breve italiano, es. "9 nov 2026" (da una data MySQL).
function data_breve(string $mysqlDate): string
{
    $mesi = ['gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'];
    $ts = strtotime($mysqlDate);
    if ($ts === false) {
        return $mysqlDate;
    }
    return date('j', $ts) . ' ' . $mesi[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

// Compone header + pagina + footer e sostituisce i segnaposto {{nome}}.
// I valori di $vars devono essere già passati da e().
function render_page(string $template, array $meta, array $vars = []): void
{
    $base = __DIR__ . '/../';
    $header = file_get_contents($base . 'templates/header.html');
    $footer = file_get_contents($base . 'templates/footer.html');
    $page = file_get_contents($base . $template);

    $header = strtr($header, [
        '{{title}}'       => e($meta['title'] ?? 'Rift Academy'),
        '{{description}}' => e(!empty($meta['description']) ? $meta['description'] : 'Rift Academy: guide, build e rune per League of Legends scritte dalla community.'),
        '{{keywords}}'    => e(!empty($meta['keywords']) ? $meta['keywords'] : 'League of Legends, guide, build, rune, campioni, Top, Jungle, Mid, Bot, Support'),
        '{{nav_user}}'    => nav_user_html(),
        '{{flash}}'       => flash_html(),
        '{{script}}'      => !empty($meta['script']) ? '<script src="js/' . e($meta['script']) . '" defer="defer"></script>' : '',
        '{{breadcrumb}}'  => breadcrumb_html($meta['percorso'] ?? percorso_predefinito($meta['title'] ?? '')),
    ]);

    // niente link circolari nel menu e nel piè di pagina
    $header = togli_link_circolari($header);
    $footer = togli_link_circolari($footer);

    $repl = [];
    foreach ($vars as $key => $html) {
        $repl['{{' . $key . '}}'] = $html;
    }
    $page = strtr($page, $repl);

    // toglie i segnaposto rimasti vuoti
    $out = preg_replace('/\{\{[a-z_]+\}\}/', '', $header . $page . $footer);

    header('Content-Type: text/html; charset=utf-8');
    echo $out;
}

// Breadcrumb predefinito: Home > nome della pagina (preso dal titolo)
function percorso_predefinito(string $titolo): array
{
    if (basename($_SERVER['SCRIPT_NAME']) === 'index.php') {
        return [['Home', '']];
    }
    $nome = preg_replace('/ - Rift Academy$/', '', $titolo);
    return [['Home', 'index.php'], [$nome, '']];
}

// Breadcrumb "Ti trovi in:": l'ultima voce è la pagina corrente, senza link
function breadcrumb_html(array $percorso): string
{
    $voci = [];
    $ultima = count($percorso) - 1;
    foreach ($percorso as $i => $voce) {
        $testo = en(e($voce[0]));
        if ($i === $ultima) {
            $voci[] = '<span aria-current="page">' . $testo . '</span>';
        } else {
            $voci[] = '<a href="' . e($voce[1]) . '">' . $testo . '</a>';
        }
    }
    return '<nav class="breadcrumb" aria-label="Percorso di navigazione"><p>Ti trovi in: '
        . implode(' &gt; ', $voci) . '</p></nav>';
}

// Il link alla pagina in cui ci si trova (query string compresa) diventa uno span
function togli_link_circolari(string $html): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $percorso = (string) parse_url($uri, PHP_URL_PATH);
    $pagina = (substr($percorso, -1) === '/') ? 'index.php' : basename($percorso);
    $query = parse_url($uri, PHP_URL_QUERY);
    if (is_string($query) && $query !== '') {
        $pagina .= '?' . $query;
    }
    $href = preg_quote(e($pagina), '/');
    return preg_replace_callback('/<a ([^>]*)href="' . $href . '"([^>]*)>(.*?)<\/a>/s', function ($m) {
        if (strpos($m[1] . $m[2], 'brand') !== false) {
            return '<span class="brand">' . $m[3] . '</span>';
        }
        return '<span class="corrente" aria-current="page">' . $m[3] . '</span>';
    }, $html);
}
