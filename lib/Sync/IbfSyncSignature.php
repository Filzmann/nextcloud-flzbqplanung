<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Sync;

/**
 * HMAC-Signatur für den IBF-WP-Sync (Vertrag ibf-wp-sync-v1, §3).
 *
 * Kanonische Quelle: docs/ibf-wp-sync-v1.md
 * HMAC-SHA256 über "{timestamp}.{body}", Replay-Fenster 300 s,
 * Vergleich in konstanter Zeit.
 */
final class IbfSyncSignature {
    public const HEADER_TIMESTAMP = 'X-FLZ-Sync-Timestamp';
    public const HEADER_SIGNATURE = 'X-FLZ-Sync-Signature';
    public const REPLAY_WINDOW = 300;
    public const PREFIX = 'sha256=';

    public static function canonical(int $timestamp, string $body): string {
        return $timestamp . '.' . $body;
    }

    public static function sign(string $secret, int $timestamp, string $body): string {
        return self::PREFIX . hash_hmac('sha256', self::canonical($timestamp, $body), $secret);
    }

    /**
     * Signatur prüfen inkl. Replay-Fenster.
     */
    public static function verify(string $secret, string $timestampHeader, string $signatureHeader, string $body, ?int $now = null): bool {
        if ($secret === '') {
            return false;
        }
        if (!preg_match('/^\d{1,15}$/', $timestampHeader)) {
            return false;
        }
        $timestamp = (int)$timestampHeader;
        $now ??= time();
        if (abs($now - $timestamp) > self::REPLAY_WINDOW) {
            return false;
        }
        if (!str_starts_with($signatureHeader, self::PREFIX)) {
            return false;
        }
        return hash_equals(self::sign($secret, $timestamp, $body), $signatureHeader);
    }

    /**
     * Fehlercode für abgelehnte Signaturen (Vertrag §8).
     */
    public static function errorCode(string $timestampHeader, ?int $now = null): string {
        $now ??= time();
        if (preg_match('/^\d{1,15}$/', $timestampHeader) && abs($now - (int)$timestampHeader) > self::REPLAY_WINDOW) {
            return 'signature_expired';
        }
        return 'invalid_signature';
    }

    /**
     * Signierte Header für einen Body erzeugen (beide Richtungen).
     *
     * @return array<string, string>
     */
    public static function signedHeaders(string $secret, string $body, ?int $timestamp = null): array {
        $timestamp ??= time();
        return [
            'Content-Type' => 'application/json',
            self::HEADER_TIMESTAMP => (string)$timestamp,
            self::HEADER_SIGNATURE => self::sign($secret, $timestamp, $body),
        ];
    }
}
