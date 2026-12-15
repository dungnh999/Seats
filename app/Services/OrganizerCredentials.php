<?php
namespace App\Services;

class OrganizerCredentials
{
    public function read(): ?array
    {
        $path = (string) config('organizer.credentials_file');
        if (!is_file($path) || !is_readable($path)) { return null; }
        try {
            $credentials = json_decode(file_get_contents($path, false, null, 0, 4096), true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) { return null; }
        if (!is_array($credentials) || !is_string($credentials['username'] ?? null) ||
            $credentials['username'] === '' || !is_string($credentials['password_hash'] ?? null) ||
            !in_array(password_get_info($credentials['password_hash'])['algoName'], ['bcrypt', 'argon2i', 'argon2id'], true)) {
            return null;
        }
        return ['username' => $credentials['username'], 'password_hash' => $credentials['password_hash']];
    }

    public function fingerprint(array $credentials): string
    {
        return hash_hmac('sha256', $credentials['username']."\0".$credentials['password_hash'], (string) config('app.key'));
    }
}
