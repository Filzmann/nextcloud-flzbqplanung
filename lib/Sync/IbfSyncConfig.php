<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Sync;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Umgebungsneutrale Konfiguration des IBF-WP-Syncs (AppConfig).
 * Secrets liegen ausschließlich in der AppConfig, nie im Repo oder in Logs.
 */
final class IbfSyncConfig {
    public const KEY_SECRET = 'ibf_sync_secret';
    public const KEY_WP_URL = 'ibf_sync_wp_url';
    public const KEY_ENABLED = 'ibf_sync_enabled';

    public function __construct(private IAppConfig $appConfig) {
    }

    public function secret(): string {
        return $this->appConfig->getValueString(Application::APP_ID, self::KEY_SECRET, '');
    }

    public function wpUrl(): string {
        return rtrim($this->appConfig->getValueString(Application::APP_ID, self::KEY_WP_URL, ''), '/');
    }

    public function isEnabled(): bool {
        return $this->appConfig->getValueString(Application::APP_ID, self::KEY_ENABLED, '0') === '1'
            && $this->secret() !== ''
            && $this->wpUrl() !== '';
    }
}
