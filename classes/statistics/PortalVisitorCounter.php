<?php

namespace APP\statistics;

/**
 * Maintain a portal-wide aggregate. The browser marker carries no identifier.
 * Store the total beside OJS's managed files so a code deploy or cache clear does not reset it.
 */
final class PortalVisitorCounter
{
    private const COOKIE = 'ojs_portal_visitor_seen';

    public static function respond(string $filesDir, string $baseUrl): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        if ($method !== 'GET' && $method !== 'POST') {
            header('Allow: GET, POST');
            http_response_code(405);
            echo '{}';
            return;
        }

        $url = parse_url($baseUrl);
        $secure = ($url['scheme'] ?? '') === 'https';
        $scheme = $secure ? 'https' : 'http';
        $port = $url['port'] ?? ($secure ? 443 : 80);
        $origin = $scheme . '://' . strtolower($url['host'] ?? '')
            . (($port === ($secure ? 443 : 80)) ? '' : ':' . $port);
        if ($method === 'POST' && (empty($url['host'])
            || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin
            || ($_SERVER['HTTP_X_OJS_PORTAL_VISIT'] ?? '') !== '1')) {
            http_response_code(403);
            echo '{}';
            return;
        }

        $directory = $filesDir !== '' ? realpath($filesDir) : false;
        $register = $method === 'POST' && ($_COOKIE[self::COOKIE] ?? null) !== '1';
        $state = null;
        if ($directory !== false && is_dir($directory)) {
            $path = $directory . '/portal-visitors.json';
            $state = $register ? self::record($path) : self::read($path);
        }

        if ($state === null) {
            http_response_code(503);
            echo '{}';
            return;
        }

        if ($register) {
            setcookie(self::COOKIE, '1', [
                'expires' => time() + 365 * 86400,
                'path' => ($url['path'] ?? '') ?: '/',
                'secure' => $secure,
                'samesite' => 'Lax',
            ]);
        }
        echo json_encode($state);
    }

    private static function read(string $path): ?array
    {
        clearstatcache(true, $path);
        if (!file_exists($path)) {
            return ['total' => 0, 'since' => null];
        }
        $raw = @file_get_contents($path);
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !is_int($data['total'] ?? null) || $data['total'] < 0
            || !is_string($data['since'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data['since'])) {
            return null;
        }
        return ['total' => $data['total'], 'since' => $data['since']];
    }

    private static function record(string $path): ?array
    {
        $lock = @fopen($path . '.lock', 'c');
        if ($lock === false) {
            return null;
        }

        $temp = null;
        try {
            if (!flock($lock, LOCK_EX)) {
                return null;
            }
            $state = self::read($path);
            if ($state === null || $state['total'] === PHP_INT_MAX) {
                return null;
            }

            $state['total']++;
            $state['since'] ??= (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
            $encoded = json_encode($state);
            $directory = dirname($path);
            $temp = @tempnam($directory, '.portal-visit-');
            if ($temp === false || dirname($temp) !== $directory
                || @file_put_contents($temp, $encoded) !== strlen($encoded) || !@rename($temp, $path)) {
                return null;
            }
            return $state;
        } finally {
            if ($temp && is_file($temp)) {
                @unlink($temp);
            }
            fclose($lock);
        }
    }
}
