<?php
/* First-admin setup. Requires an explicit local-only enable flag. */
define('DOKU_INC', __DIR__ . '/../');
$usersFile = DOKU_INC . 'conf/users.auth.php';

$ip       = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = in_array($ip, ['127.0.0.1', '::1'], true)
    && empty($_SERVER['HTTP_X_FORWARDED_FOR'])
    && empty($_SERVER['HTTP_X_REAL_IP'])
    && empty($_SERVER['HTTP_CF_CONNECTING_IP']);
$setupEnabled = getenv('PLAINSELF_ALLOW_FIRST_ADMIN_SETUP') === '1'
    || (PHP_SAPI === 'cli-server' && $isLocal);

if (!$setupEnabled) {
    http_response_code(404);
    exit('Not found.');
}

/** true if some account in users.auth.php is in the admin group */
function setup_admin_exists($file)
{
    if (!is_file($file)) return false;
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        $parts  = explode(':', $line);
        $groups = array_map('trim', explode(',', end($parts)));
        if (in_array('admin', $groups, true)) return true;
    }
    return false;
}

/** remove characters that would break the users file format */
function setup_clean($s)
{
    return trim(str_replace([':', "\r", "\n"], ' ', (string) $s));
}

$hasAdmin = setup_admin_exists($usersFile);
$error    = '';
$done     = false;
$csrfToken = '';

if ($isLocal && !$hasAdmin) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Strict',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    if (!session_start()) {
        http_response_code(500);
        exit('Could not start a setup session.');
    }
    if (!isset($_SESSION['plainself_setup_token']) || !is_string($_SESSION['plainself_setup_token'])) {
        $_SESSION['plainself_setup_token'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['plainself_setup_token'];
}

if ($isLocal && !$hasAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    $user  = strtolower(trim((string) ($_POST['username'] ?? '')));
    $name  = setup_clean($_POST['name'] ?? '');
    $mail  = setup_clean($_POST['email'] ?? '');
    $pw    = (string) ($_POST['password'] ?? '');
    $pw2   = (string) ($_POST['password2'] ?? '');

    if (!hash_equals($csrfToken, $submittedToken)) {
        $error = 'This setup form expired. Reload the page and try again.';
    } elseif (!preg_match('/^[a-z0-9_.-]{2,32}$/', $user)) {
        $error = 'Username: 2 to 32 characters, a-z, 0-9, dot, dash, underscore.';
    } elseif (strlen($pw) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pw !== $pw2) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($pw, PASSWORD_BCRYPT);
        if ($hash === false) {
            $error = 'Could not secure the password.';
        } else {
            $existing = is_file($usersFile) ? rtrim((string) file_get_contents($usersFile)) : '';
            $line = $user . ':' . $hash . ':' . ($name !== '' ? $name : $user) . ':' . $mail . ':admin';
            $written = file_put_contents($usersFile, ($existing !== '' ? $existing . "\n" : '') . $line . "\n", LOCK_EX);
            if ($written === false) {
                $error = 'Could not save the admin account.';
            } else {
                unset($_SESSION['plainself_setup_token']);
                session_regenerate_id(true);
                $done = true;
                $hasAdmin = true;
            }
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>First admin setup</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="../lib/exe/css.php?t=dokuwiki" />
</head>
<body>
<div class="dokuwiki"><div class="page group" style="max-width:40em;margin:2em auto;padding:0 1em">
<h1>First admin setup</h1>

<?php if (!$isLocal) : ?>
    <p>This setup is only available from the computer the wiki runs on.</p>

<?php elseif ($done) : ?>
    <p>Admin account created. <a href="../doku.php?do=login">Log in</a>, then open <a href="../wikiadmin/">the admin panel</a>.</p>

<?php elseif ($hasAdmin) : ?>
    <p>An admin account already exists. <a href="../doku.php?do=login">Log in</a>.</p>

<?php else : ?>
    <?php if ($error) : ?><div class="error"><?php echo htmlspecialchars($error) ?></div><?php endif ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
        <p><label>Username<br /><input type="text" name="username" required /></label></p>
        <p><label>Display name<br /><input type="text" name="name" /></label></p>
        <p><label>Email<br /><input type="email" name="email" /></label></p>
        <p><label>Password (min. 8 characters)<br /><input type="password" name="password" required /></label></p>
        <p><label>Repeat password<br /><input type="password" name="password2" required /></label></p>
        <p><button type="submit">Create admin account</button></p>
    </form>
<?php endif ?>

</div></div>
</body>
</html>
