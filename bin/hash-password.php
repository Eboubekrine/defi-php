<?php
declare(strict_types=1);

/*
 * Génère l'empreinte à placer dans ADMIN_PASSWORD_HASH. Le mot de passe est lu sans écho
 * et n'apparaît ni dans l'historique du shell ni dans un fichier.
 * Usage : php bin/hash-password.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

fwrite(STDOUT, 'Mot de passe administrateur (12 caractères minimum) : ');
$tty = stream_isatty(STDIN);
if ($tty) {
    shell_exec('stty -echo');
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if ($tty) {
    shell_exec('stty echo');
    fwrite(STDOUT, PHP_EOL);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Mot de passe trop court." . PHP_EOL);
    exit(1);
}
$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
echo password_hash($password, $algo) . PHP_EOL;
