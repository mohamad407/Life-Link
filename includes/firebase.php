<?php
declare(strict_types=1);

// Firebase web settings come from config/.env. They identify the project and are not secrets.
function firebase_config(): array
{
    return [
        'apiKey'     => env('FIREBASE_API_KEY', ''),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN', ''),
        'projectId'  => env('FIREBASE_PROJECT_ID', ''),
        'appId'      => env('FIREBASE_APP_ID', ''),
    ];
}

function firebase_ready(): bool
{
    return !in_array('', firebase_config(), true);
}

// The CSP blocks inline scripts, so settings are handed to JavaScript as data attributes
function firebase_config_tag(): string
{
    $c = firebase_config();
    return '<div id="fbConfig" hidden data-api-key="' . e($c['apiKey']) . '" data-auth-domain="' . e($c['authDomain'])
        . '" data-project-id="' . e($c['projectId']) . '" data-app-id="' . e($c['appId']) . '"></div>';
}

function b64url_decode(string $data): string
{
    return (string) base64_decode(strtr($data, '-_', '+/'));
}

// Google's public signing certificates, cached for one hour
function firebase_certs(bool $refresh = false): array
{
    $cache = LOG_DIR . '/firebase_certs.json';
    if (!$refresh && is_readable($cache) && time() - (int) filemtime($cache) < 3600) {
        $certs = json_decode((string) file_get_contents($cache), true);
        if (is_array($certs)) {
            return $certs;
        }
    }
    $json = @file_get_contents(
        'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com',
        false,
        stream_context_create(['http' => ['timeout' => 5]])
    );
    $certs = $json ? json_decode($json, true) : null;
    if (!is_array($certs)) {
        throw new RuntimeException('Could not download Firebase certificates.');
    }
    @file_put_contents($cache, $json, LOCK_EX);
    return $certs;
}

// Returns the token's claims if the signature and all fields are valid, otherwise null.
// Never trust a name or email sent by the browser: only what is inside a verified token.
function firebase_verify_token(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    $header = json_decode(b64url_decode($parts[0]), true);
    $claims = json_decode(b64url_decode($parts[1]), true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256') {
        return null;
    }
    $kid = (string) ($header['kid'] ?? '');
    $certs = firebase_certs();
    if (!isset($certs[$kid])) {
        $certs = firebase_certs(true); // Google rotates keys
    }
    if (!isset($certs[$kid])) {
        return null;
    }
    if (openssl_verify($parts[0] . '.' . $parts[1], b64url_decode($parts[2]), $certs[$kid], OPENSSL_ALGO_SHA256) !== 1) {
        return null;
    }
    $project = firebase_config()['projectId'];
    $now = time();
    $valid = $project !== ''
        && ($claims['aud'] ?? '') === $project
        && ($claims['iss'] ?? '') === 'https://securetoken.google.com/' . $project
        && is_string($claims['sub'] ?? null) && $claims['sub'] !== '' && strlen($claims['sub']) <= 128
        && (int) ($claims['exp'] ?? 0) > $now
        && (int) ($claims['iat'] ?? 0) <= $now + 60
        && (int) ($claims['auth_time'] ?? 0) <= $now + 60;
    return $valid ? $claims : null;
}
