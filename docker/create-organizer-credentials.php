<?php
// CLI only. Read from stdin, never arguments/env; stdout must be redirected to a protected file.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
$username = rtrim((string) fgets(STDIN), "\r\n");
$password = rtrim((string) fgets(STDIN), "\r\n");
if (!preg_match('/\A[a-zA-Z0-9._-]{1,64}\z/', $username) || strlen($password) < 16 || strlen($password) > 72) {
    fwrite(STDERR, "Use an ASCII username and a password of16..72bytes.\n");
    exit(1);
}
echo json_encode(['username' => $username, 'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])], JSON_THROW_ON_ERROR)."\n";
