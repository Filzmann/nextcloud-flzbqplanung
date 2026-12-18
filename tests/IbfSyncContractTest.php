<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IDBConnection::class)) {
        interface IDBConnection { public function getQueryBuilder(); }
    }
}

namespace OCP\DB\QueryBuilder {
    if (!interface_exists(IQueryBuilder::class)) {
        interface IQueryBuilder {
            public const PARAM_INT = 1;
            public const PARAM_STR = 2;
            public const PARAM_NULL = 3;
            public const PARAM_DATETIME_IMMUTABLE = 4;
            public const PARAM_STR_ARRAY = 101;
            public const PARAM_INT_ARRAY = 102;
        }
    }
}

namespace OCP\AppFramework\Utility {
    if (!interface_exists(ITimeFactory::class)) {
        interface ITimeFactory {}
    }
}

namespace OCP\Http\Client {
    if (!interface_exists(IClientService::class)) {
        interface IClientService { public function newClient(): IClient; }
    }
    if (!interface_exists(IClient::class)) {
        interface IClient {
            public function post(string $url, array $options = []): IResponse;
            public function get(string $url, array $options = []): IResponse;
        }
    }
    if (!interface_exists(IResponse::class)) {
        interface IResponse {
            public function getStatusCode(): int;
            public function getBody(): string;
        }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    if (!class_exists(NoAdminRequired::class)) {
        #[\Attribute(\Attribute::TARGET_METHOD)]
        class NoAdminRequired {
        }
    }
}

namespace FlzBqPlanning\Tests {
    use DateTimeImmutable;
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Controller\IbfWebhookController;
    use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
    use OCA\FlzBqPlanning\Service\IbfInitialSyncService;
    use OCA\FlzBqPlanning\Service\IbfOutboundSyncService;
    use OCA\FlzBqPlanning\Service\IbfSyncService;
    use OCA\FlzBqPlanning\Sync\IbfSyncConfig;
    use OCA\FlzBqPlanning\Sync\IbfSyncSignature;
    use OCP\AppFramework\Utility\ITimeFactory;
    use OCP\Http\Client\IClient;
    use OCP\Http\Client\IClientService;
    use OCP\Http\Client\IResponse;
    use OCP\IAppConfig;
    use OCP\IRequest;
    use Psr\Log\LoggerInterface;

    final class IbfTestClock implements ITimeFactory {
        public function getTime(): int { return 1786200000; }
        public function now(): DateTimeImmutable { return new DateTimeImmutable('@' . $this->getTime()); }
    }

    final class IbfTestConfig implements IAppConfig {
        /** @var array<string, int|string> */
        public array $values = [];
        public function getValueInt(string $appId, string $key, int $default): int { return (int)($this->values[$key] ?? $default); }
        public function getValueString(string $appId, string $key, string $default): string { return (string)($this->values[$key] ?? $default); }
        public function setValueInt(string $appId, string $key, int $value): void { $this->values[$key] = $value; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    }

    final class IbfTestLogger implements LoggerInterface {
        /** @var list<string> */
        public array $warnings = [];
        public function warning(string $message, array $context = []): void { $this->warnings[] = $message; }
        public function error(string $message, array $context = []): void { $this->warnings[] = $message; }
    }

    final class IbfFakeResponse implements IResponse {
        public function __construct(private int $code, private string $body) {}
        public function getStatusCode(): int { return $this->code; }
        public function getBody(): string { return $this->body; }
    }

    final class IbfFakeClient implements IClient {
        /** @var list<array{method: string, url: string, options: array}> */
        public array $requests = [];
        /** @var list<IResponse> */
        public array $queue = [];
        public function post(string $url, array $options = []): IResponse {
            $this->requests[] = ['method' => 'POST', 'url' => $url, 'options' => $options];
            return array_shift($this->queue) ?? new IbfFakeResponse(200, '{"ok":true}');
        }
        public function get(string $url, array $options = []): IResponse {
            $this->requests[] = ['method' => 'GET', 'url' => $url, 'options' => $options];
            return array_shift($this->queue) ?? new IbfFakeResponse(200, '{"ok":true}');
        }
    }

    final class IbfFakeClientService implements IClientService {
        public IbfFakeClient $client;
        public function __construct() { $this->client = new IbfFakeClient(); }
        public function newClient(): IClient { return $this->client; }
    }

    const IBF_SECRET = 'nc-test-secret-ibf-wp-sync-v1';

    function ibfConfig(bool $enabled = true): IbfTestConfig {
        $config = new IbfTestConfig();
        $config->values['ibf_sync_secret'] = IBF_SECRET;
        $config->values['ibf_sync_wp_url'] = 'https://wp-dev.ddev.site';
        $config->values['ibf_sync_enabled'] = $enabled ? '1' : '0';
        return $config;
    }

    function ibfFixture(?IbfTestConfig $config = null): array {
        $db = new InMemoryDatabase();
        $repo = new IbfSyncRepository($db, new IbfTestClock());
        $logger = new IbfTestLogger();
        $service = new IbfSyncService($repo, $logger);
        $config ??= ibfConfig();
        $controller = new IbfWebhookController(new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            }, new IbfSyncConfig($config), $service);
        return [$controller, $service, $repo, $config, $logger];
    }

    function ibfHeaders(string $body, ?int $ts = null, string $secret = IBF_SECRET): array {
        $ts ??= time();
        return [
            'x_flz_sync_timestamp' => (string)$ts,
            'x_flz_sync_signature' => IbfSyncSignature::sign($secret, $ts, $body),
        ];
    }

    function ibfEnvelope(string $event, array $payload, string $eventId = 'evt-1', string $source = 'wp'): string {
        return (string)json_encode([
            'contract' => 'ibf-wp-sync-v1',
            'event' => $event,
            'event_id' => $eventId,
            'occurred_at' => gmdate('c'),
            'source' => $source,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE);
    }

    function ibfFortbildungPayload(int $wpPostId = 123, string $updatedAt = '2026-12-17T10:00:00+00:00'): array {
        return [
            'wp_post_id' => $wpPostId,
            'title' => 'Umgang mit Demenz',
            'zielgruppe' => 'Pflegefachkräfte',
            'ort' => 'Raum 4',
            'kapazitaet' => 12,
            'anmeldeschluss' => '2026-12-20',
            'sichtbar' => true,
            'felder' => [['key' => 'rollstuhl', 'label' => 'Rollstuhl?', 'type' => 'checkbox']],
            'termine' => [
                ['datum' => '2026-12-21', 'beginn' => '09:00', 'ende' => '16:30'],
                ['datum' => '2026-12-22', 'beginn' => '09:00', 'ende' => '12:30'],
            ],
            'updated_at' => $updatedAt,
        ];
    }

    TestRunner::test('IBF-Sync Signatur: Roundtrip ok, manipuliert/falsch/abgelaufen abgelehnt', static function (): void {
        $body = '{"a":1}';
        $ts = time();
        $sig = IbfSyncSignature::sign(IBF_SECRET, $ts, $body);
        assertTrue(IbfSyncSignature::verify(IBF_SECRET, (string)$ts, $sig, $body, $ts));
        assertTrue(!IbfSyncSignature::verify(IBF_SECRET, (string)$ts, $sig, '{"a":2}', $ts), 'manipulierter Body');
        assertTrue(!IbfSyncSignature::verify('falsch', (string)$ts, $sig, $body, $ts), 'falsches Secret');
        assertTrue(!IbfSyncSignature::verify(IBF_SECRET, (string)($ts - 301), IbfSyncSignature::sign(IBF_SECRET, $ts - 301, $body), $body, $ts), 'Replay abgelaufen');
        assertTrue(!IbfSyncSignature::verify(IBF_SECRET, 'abc', $sig, $body, $ts), 'nicht-numerischer Timestamp');
        assertTrue(!IbfSyncSignature::verify('', (string)$ts, $sig, $body, $ts), 'leeres Secret');
        assertSame('signature_expired', IbfSyncSignature::errorCode((string)($ts - 301), $ts));
        assertSame('invalid_signature', IbfSyncSignature::errorCode('abc', $ts));
    });

    TestRunner::test('IBF-Sync Webhook: Signatur-Negativfälle und fortbildung.created mit Terminblöcken', static function (): void {
        [$controller, $service, $repo] = ibfFixture();

        // Deaktiviert -> 404.
        [$disabled] = ibfFixture(ibfConfig(false));
        $body = ibfEnvelope('fortbildung.created', ibfFortbildungPayload());
        $res = $disabled->process(ibfHeaders($body), $body);
        assertSame(404, $res['status']);

        // Ungültige Signatur -> 401 invalid_signature.
        $res = $controller->process(['x_flz_sync_timestamp' => (string)time(), 'x_flz_sync_signature' => 'sha256=falsch'], $body);
        assertSame(401, $res['status']);
        assertSame('invalid_signature', $res['body']['error']);

        // Abgelaufen -> 401 signature_expired.
        $ts = time() - 600;
        $res = $controller->process(ibfHeaders($body, $ts), $body);
        assertSame(401, $res['status']);
        assertSame('signature_expired', $res['body']['error']);

        // Falscher Vertrag -> 400.
        $bad = str_replace('ibf-wp-sync-v1', 'ibf-wp-sync-v9', $body);
        $res = $controller->process(ibfHeaders($bad), $bad);
        assertSame(400, $res['status']);
        assertSame('invalid_contract', $res['body']['error']);

        // Unbekanntes Event -> 400; Quelle nc -> 422.
        $unknown = ibfEnvelope('sync.unknown', [], 'e-x');
        assertSame('unknown_event', $controller->process(ibfHeaders($unknown), $unknown)['body']['error']);
        $wrongSource = ibfEnvelope('fortbildung.created', ibfFortbildungPayload(), 'e-y', 'nc');
        $res = $controller->process(ibfHeaders($wrongSource), $wrongSource);
        assertSame(422, $res['status']);

        // Gültiges fortbildung.created -> 200, Datensatz + Terminblöcke persistiert.
        $res = $controller->process(ibfHeaders($body), $body);
        assertSame(200, $res['status']);
        assertTrue($res['body']['ok']);
        $fb = $repo->findFortbildungByWpId(123);
        assertTrue($fb !== null, 'Fortbildung fehlt nach created');
        assertSame('Umgang mit Demenz', $fb['title']);
        assertSame(12, $fb['kapazitaet']);
        $termine = $repo->termine((int)$fb['id']);
        assertSame(2, count($termine));
        assertSame('2026-12-21', $termine[0]['datum']);
        assertSame('16:30', $termine[0]['ende']);

        // Doppeltes Event (gleiche event_id) -> idempotent duplicate.
        $res = $controller->process(ibfHeaders($body), $body);
        assertSame(200, $res['status']);
        assertTrue(!empty($res['body']['duplicate']), 'Duplikat muss als duplicate markiert werden');
        assertSame(1, count($repo->fortbildungen()), 'Duplikat legt keinen zweiten Datensatz an');
    });

    TestRunner::test('IBF-Sync: Anmeldung inkl. PB-Daten, Statusmapping, LWW, Fremdschlüssel, Löschung', static function (): void {
        [$controller, $service, $repo] = ibfFixture();
        $controller->process(ibfHeaders($body = ibfEnvelope('fortbildung.created', ibfFortbildungPayload(), 'f1')), $body);

        // Anmeldung anlegen (PB-Daten landen in NC).
        $anPayload = [
            'wp_anmeldung_id' => 456,
            'wp_post_id' => 123,
            'name' => 'Erika Mustermann',
            'email' => 'erika@example.invalid',
            'status' => 'angemeldet',
            'felder' => ['rollstuhl' => true],
            'notiz' => 'interner Vermerk',
            'created_at' => '2026-12-17T10:00:00+00:00',
            'updated_at' => '2026-12-17T10:00:00+00:00',
        ];
        $body = ibfEnvelope('anmeldung.created', $anPayload, 'a1');
        $res = $controller->process(ibfHeaders($body), $body);
        assertSame(200, $res['status']);
        $an = $repo->findAnmeldungByWpId(456);
        assertTrue($an !== null);
        assertSame('Erika Mustermann', $an['name']);
        assertSame('erika@example.invalid', $an['email']);
        assertSame(['rollstuhl' => true], $an['felder']);
        $fb = $repo->findFortbildungByWpId(123);
        assertSame($fb['id'], $an['wpPostId'], 'wp_post_id wird auf die interne Fortbildungs-ID aufgelöst (Fremdschlüssel)');

        // Ungültiger Status -> 422 invalid_status, Datensatz unverändert.
        $bad = ibfEnvelope('anmeldung.updated', ['wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'status' => 'gehackt', 'updated_at' => '2026-12-17T11:00:00+00:00'], 'a2');
        $res = $controller->process(ibfHeaders($bad), $bad);
        assertSame(422, $res['status']);
        assertSame('invalid_status', $res['body']['error']);
        assertSame('angemeldet', $repo->findAnmeldungByWpId(456)['status']);

        // Gültiges neueres Update -> übernommen (Statusmapping 1:1).
        $upd = ibfEnvelope('anmeldung.updated', ['wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'status' => 'bestaetigt', 'notiz' => 'zugesagt', 'updated_at' => '2026-12-17T12:00:00+00:00'], 'a3');
        assertSame(200, $controller->process(ibfHeaders($upd), $upd)['status']);
        assertSame('bestaetigt', $repo->findAnmeldungByWpId(456)['status']);

        // Älteres Event verliert per LWW.
        $old = ibfEnvelope('anmeldung.updated', ['wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'status' => 'warteliste', 'updated_at' => '2026-12-17T09:00:00+00:00'], 'a4');
        $controller->process(ibfHeaders($old), $old);
        assertSame('bestaetigt', $repo->findAnmeldungByWpId(456)['status'], 'LWW: älteres Event darf nicht überschreiben');

        // Unbekannte Referenz -> 404.
        $unknown = ibfEnvelope('anmeldung.updated', ['wp_anmeldung_id' => 999, 'wp_post_id' => 123, 'status' => 'krank', 'updated_at' => '2026-12-17T13:00:00+00:00'], 'a5');
        assertSame(404, $controller->process(ibfHeaders($unknown), $unknown)['status']);

        // Löschung -> Datensatz weg.
        $del = ibfEnvelope('anmeldung.deleted', ['wp_anmeldung_id' => 456], 'a6');
        assertSame(200, $controller->process(ibfHeaders($del), $del)['status']);
        assertTrue($repo->findAnmeldungByWpId(456) === null, 'Anmeldung muss gelöscht sein');
        // Erneute Löschung mit NEUER event_id -> unknown_reference (Duplikat derselben event_id wäre 200 duplicate).
        $del2 = ibfEnvelope('anmeldung.deleted', ['wp_anmeldung_id' => 456], 'a7');
        assertSame(404, $controller->process(ibfHeaders($del2), $del2)['status'], 'erneute Löschung -> unknown_reference');
    });

    TestRunner::test('IBF-Sync: initialer Vollabgleich (sync.initial) ist idempotent', static function (): void {
        [$controller, $service, $repo] = ibfFixture();
        $payload = [
            'fortbildungen' => [ibfFortbildungPayload(123), ibfFortbildungPayload(124, '2026-12-17T10:00:00+00:00') + ['title' => 'Zweite Fortbildung']],
            'anmeldungen' => [
                ['wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'name' => 'Erika Mustermann', 'email' => 'erika@example.invalid', 'status' => 'angemeldet', 'felder' => [], 'notiz' => '', 'created_at' => '2026-12-17T10:00:00+00:00', 'updated_at' => '2026-12-17T10:00:00+00:00'],
            ],
        ];
        $body = ibfEnvelope('sync.initial', $payload, 'init-1');
        assertSame(200, $controller->process(ibfHeaders($body), $body)['status']);
        assertSame(2, count($repo->fortbildungen()));
        assertTrue($repo->findAnmeldungByWpId(456) !== null);

        // Erneuter Vollabgleich ändert nichts (idempotent über Fremdschlüssel).
        $body2 = ibfEnvelope('sync.initial', $payload, 'init-2');
        assertSame(200, $controller->process(ibfHeaders($body2), $body2)['status']);
        assertSame(2, count($repo->fortbildungen()));
        assertSame(1, count($repo->anmeldungen()));
    });

    TestRunner::test('IBF-Sync: Rückkanal NC→WP sendet signierte Events und ACK an WP', static function (): void {
        $clientService = new IbfFakeClientService();
        $config = ibfConfig();
        $outbound = new IbfOutboundSyncService(new IbfSyncConfig($config), $clientService, new IbfTestLogger());

        $res = $outbound->sendEvent('anmeldung.updated', ['wp_anmeldung_id' => 456, 'status' => 'bestaetigt', 'updated_at' => gmdate('c')]);
        assertTrue($res['ok']);
        $req = $clientService->client->requests[0];
        assertSame('https://wp-dev.ddev.site/wp-json/flz-ibf/v1/sync/event', $req['url']);
        $headers = $req['options']['headers'];
        $body = (string)$req['options']['body'];
        assertTrue(IbfSyncSignature::verify(IBF_SECRET, $headers['X-FLZ-Sync-Timestamp'], $headers['X-FLZ-Sync-Signature'], $body), 'Rückkanal-Signatur muss verifizieren');
        $envelope = json_decode($body, true);
        assertSame('nc', $envelope['source']);
        assertSame('anmeldung.updated', $envelope['event']);

        $outbound->sendAck(456);
        $envelope = json_decode((string)$clientService->client->requests[1]['options']['body'], true);
        assertSame('sync.ack', $envelope['event']);
        assertSame(456, $envelope['payload']['wp_anmeldung_id']);

        // Deaktiviert -> kein Versand.
        $off = new IbfOutboundSyncService(new IbfSyncConfig(ibfConfig(false)), new IbfFakeClientService(), new IbfTestLogger());
        assertSame('sync_disabled', $off->sendEvent('anmeldung.updated', [])['code']);
    });

    TestRunner::test('IBF-Sync: initialer Pull von WP (signierter Vollabzug) ist idempotent', static function (): void {
        $clientService = new IbfFakeClientService();
        $db = new InMemoryDatabase();
        $repo = new IbfSyncRepository($db, new IbfTestClock());
        $service = new IbfSyncService($repo, new IbfTestLogger());
        $initial = new IbfInitialSyncService(new IbfSyncConfig(ibfConfig()), $clientService, $service, new IbfTestLogger());

        $full = json_encode([
            'ok' => true,
            'contract' => 'ibf-wp-sync-v1',
            'payload' => [
                'fortbildungen' => [ibfFortbildungPayload(123)],
                'anmeldungen' => [
                    ['wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'name' => 'Erika Mustermann', 'email' => 'erika@example.invalid', 'status' => 'angemeldet', 'felder' => [], 'notiz' => '', 'created_at' => '2026-12-17T10:00:00+00:00', 'updated_at' => '2026-12-17T10:00:00+00:00'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE);
        $clientService->client->queue = [new IbfFakeResponse(200, $full), new IbfFakeResponse(200, $full)];

        $r1 = $initial->pullFromWordPress();
        assertTrue($r1['ok']);
        assertSame(1, $r1['fortbildungen']);
        assertSame(1, $r1['anmeldungen']);
        // Signierter GET an den WP-Vollabzug.
        $req = $clientService->client->requests[0];
        assertSame('GET', $req['method']);
        assertSame('https://wp-dev.ddev.site/wp-json/flz-ibf/v1/sync/full', $req['url']);
        assertTrue(IbfSyncSignature::verify(IBF_SECRET, $req['options']['headers']['X-FLZ-Sync-Timestamp'], $req['options']['headers']['X-FLZ-Sync-Signature'], ''), 'Pull-Signatur (leerer Body)');

        $r2 = $initial->pullFromWordPress();
        assertTrue($r2['ok']);
        assertSame(1, $r2['fortbildungen'], 'erneuter Pull bleibt idempotent');
        assertSame(1, $r2['anmeldungen']);

        // HTTP-Fehler -> nicht ok.
        $clientService->client->queue = [new IbfFakeResponse(401, '{}')];
        $r3 = $initial->pullFromWordPress();
        assertTrue(!$r3['ok']);
        assertSame('http_401', $r3['code']);
    });

    TestRunner::test('IBF-Sync Migration: additive Tabellen mit unique Fremdschlüsseln', static function (): void {
        $migration = dirname(__DIR__) . '/lib/Migration/Version000005Date202612170001.php';
        assertTrue(is_file($migration), 'IBF-Sync-Migration fehlt');
        $source = (string)file_get_contents($migration);
        foreach (['flz_bq_ibf_fortbildungen', 'flz_bq_ibf_termine', 'flz_bq_ibf_anmeldungen', 'flz_bq_ibf_sync_state'] as $table) {
            assertTrue(str_contains($source, "hasTable('{$table}')"), "Tabelle {$table} fehlt");
        }
        assertTrue(str_contains($source, "addUniqueIndex(['wp_post_id']"), 'wp_post_id unique');
        assertTrue(str_contains($source, "addUniqueIndex(['wp_anmeldung_id']"), 'wp_anmeldung_id unique');
        assertTrue(str_contains($source, "addUniqueIndex(['event_id']"), 'event_id unique (Idempotenz)');
        assertTrue(str_contains($source, 'Types::DATE_IMMUTABLE'), 'DATE_IMMUTABLE für Terminblöcke');
        assertTrue(!str_contains($source, 'Types::DATE_MUTABLE') && !str_contains($source, 'Types::DATETIME_MUTABLE'), 'Mutable-Typen sind in NC 34 nicht verfügbar');
        // Vertrag im Repo dokumentiert.
        assertTrue(is_file(dirname(__DIR__) . '/docs/ibf-wp-sync-v1.md'), 'Vertrag docs/ibf-wp-sync-v1.md fehlt');
    });

    TestRunner::test('IBF-Sync Repository: ISO-8601-Quellzeitstempel werden zu DATETIME normalisiert', static function (): void {
        // Live-Smoke- Regression: WP sendet updated_at als ISO-8601 (2026-12-17T10:00:35+00:00),
        // die NC-Spalten sind DATETIME — sonst SQLSTATE 22007.
        assertSame('2026-12-17 10:00:35', IbfSyncRepository::normalizeSourceDateTime('2026-12-17T10:00:35+00:00'));
        assertSame('2026-12-17 09:00:35', IbfSyncRepository::normalizeSourceDateTime('2026-12-17T11:00:35+02:00'), 'Zeitzone wird nach UTC umgerechnet');
        assertSame('2026-12-17 10:00:35', IbfSyncRepository::normalizeSourceDateTime('2026-12-17 10:00:35'));
        assertSame('2027-01-01 00:00:00', IbfSyncRepository::normalizeSourceDateTime('kaputt', '2027-01-01T00:00:00+00:00'), 'Fallback greift bei ungültigem Wert');
        assertTrue((bool)preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', IbfSyncRepository::normalizeSourceDateTime('')), 'Fallback ist valides DATETIME');
    });
}
