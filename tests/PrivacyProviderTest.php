<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use InvalidArgumentException;
use OCA\FlzBqPlanning\Privacy\BqPersonalDataProvider;
use OCA\FlzBqPlanning\Privacy\BqPrivacyProviderListener;
use OCA\FlzBqPlanning\Privacy\BqPrivacySource;
use OCA\FlzDataProtection\PublicApi\V1\DataSubjectRef;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;

TestRunner::test('internal BQ lecturer privacy excludes external identities and foreign teaching data', static function (): void {
    assertTrue(class_exists(BqPersonalDataProvider::class), 'BQ privacy provider is missing');
    $source = new class implements BqPrivacySource {
        public function forRegistration(string $email, int $limit): array { return []; }
        public function forSubject(string $uid, int $limit): array {
            return array_slice([
                ['kind'=>'admin_access','id'=>5,'subject_uid'=>$uid,'target_uid'=>'other-admin','granted_by'=>$uid,'starts_at'=>'2026-08-04 10:00:00','ends_at'=>'2026-08-04 14:00:00','revoked_at'=>'2026-08-04 12:00:00','revoked_by'=>$uid],
                ['kind'=>'profile','id'=>1,'active'=>true,'created_at'=>'2026-08-01','updated_at'=>'2026-08-02','display_name'=>'Externe Person','email'=>'external@example.invalid'],
                ['kind'=>'lead','id'=>2,'run_id'=>10,'label'=>'BQ Herbst','starts_on'=>'2026-09-04','ends_on'=>'2026-09-14','status'=>'published','other_lecturer_uid'=>'other-person'],
                ['kind'=>'module','id'=>3,'run_id'=>10,'title'=>'Datenschutz','module_date'=>'2026-09-08','starts_at'=>'09:00','ends_at'=>'12:00','external_name'=>'Externe Person'],
                ['kind'=>'activity','id'=>4,'activity'=>'run_updated','occurred_at'=>'2026-08-03','affected_lecturer_email'=>'external@example.invalid'],
                ['kind'=>'activity','id'=>6,'activity'=>'curriculum_template_updated','occurred_at'=>'2026-08-03','affected_lecturer_email'=>'external@example.invalid'],
            ], 0, $limit);
        }
    };
    $provider = new BqPersonalDataProvider($source);
    $descriptor = $provider->descriptor();
    assertSame('flzbqplanung', $descriptor->appId());
    assertSame('1.0', $descriptor->contractVersion());
    assertTrue($descriptor->supportsSubjectType('nextcloud-user'));

    $subject = new DataSubjectRef('nextcloud-user', 'self');
    $page = $provider->collect(new PersonalDataRequest($subject, 'de', 'access-report', 50, []));
    assertSame('complete', $page->status());
    assertSame(6, count($page->entries()));
    $json = json_encode(array_map(static fn($entry): array => [
        'category'=>$entry->categoryId(), 'reference'=>$entry->reference(), 'summary'=>$entry->summary(), 'source'=>$entry->source(), 'recipientCategories'=>$entry->recipientCategories(), 'attributes'=>$entry->attributes(),
    ], $page->entries()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    foreach (['Admin-Vollzugriff','Freigebendes Mitglied von Datenschutzbeauftragte','Widerrufendes Mitglied von Datenschutzbeauftragte','Freigabesteuerung in der BQ-Fachoberfläche','Internes Dozentinnenprofil','BQ Herbst','04.09.2026','Datenschutz','08.09.2026','Durchlauf bearbeitet','Curriculum-Vorlage bearbeitet'] as $expected) {
        assertTrue(str_contains($json, $expected), "BQ-Metadatum fehlt: {$expected}");
    }
    foreach (['Externe Person','external@example.invalid','other-person','other-admin'] as $forbidden) {
        assertTrue(!str_contains($json, $forbidden), "BQ-Auskunft verrät ausgeschlossene Identität: {$forbidden}");
    }

    $limited = $provider->collect(new PersonalDataRequest($subject, 'de', 'access-report', 1, []));
    assertSame('partial', $limited->status());
    assertSame(1, count($limited->entries()));
    $unsupported = $provider->collect(new PersonalDataRequest(new DataSubjectRef('external-lecturer', 'ext:1'), 'de', 'access-report', 50, []));
    assertSame('not_applicable', $unsupported->status());
    assertSame([], $unsupported->entries());
    assertThrows(static fn() => $provider->collect((new PersonalDataRequest($subject, 'de', 'access-report', 50, ['flzbqplanung'=>'opaque']))->forProvider('flzbqplanung', 50)), InvalidArgumentException::class);

    $listener = new BqPrivacyProviderListener($provider);
    $event = new RegisterPersonalDataProvidersEvent();
    $listener->handle($event);
    assertSame(['flzbqplanung'], array_keys($event->providers()));
    $application = (string)file_get_contents(dirname(__DIR__) . '/lib/AppInfo/Application.php');
    assertTrue(str_contains($application, 'registerEventListener(RegisterPersonalDataProvidersEvent::class, BqPrivacyProviderListener::class)'));
});

TestRunner::test('IBF-Anmeldungen (Art. 15): Provider liefert eigene Anmeldedaten, fremde bleiben ausgeschlossen', static function (): void {
        $source = new class implements BqPrivacySource {
            public function forSubject(string $uid, int $limit): array { return []; }
            public function forRegistration(string $email, int $limit): array {
                assertSame('erika@example.invalid', $email, 'Subject-Kennung ist die normalisierte E-Mail');
                return array_slice([
                    ['kind' => 'ibf_anmeldung', 'id' => 1, 'wp_anmeldung_id' => 456, 'wp_post_id' => 123, 'title' => 'Umgang mit Demenz', 'status' => 'bestaetigt', 'notiz' => 'interner Vermerk', 'felder' => '{"rollstuhl":true}', 'source_created_at' => '2026-12-17 10:00:00', 'source_updated_at' => '2026-12-17 12:00:00'],
                    ['kind' => 'ibf_anmeldung', 'id' => 2, 'wp_anmeldung_id' => 789, 'wp_post_id' => 123, 'title' => 'Umgang mit Demenz', 'status' => 'angemeldet', 'notiz' => '', 'felder' => '{}', 'source_created_at' => '2026-12-18 09:00:00', 'source_updated_at' => '2026-12-18 09:00:00'],
                ], 0, $limit);
            }
        };
        $provider = new BqPersonalDataProvider($source);
        assertTrue($provider->descriptor()->supportsSubjectType('ibf-anmeldung'));

        $subject = new DataSubjectRef('ibf-anmeldung', 'Erika@Example.invalid');
        $page = $provider->collect(new PersonalDataRequest($subject, 'de', 'access-report', 50, []));
        assertSame('complete', $page->status());
        assertSame(2, count($page->entries()));
        $json = json_encode(array_map(static fn($e): array => [
            'category' => $e->categoryId(), 'label' => $e->categoryLabel(), 'reference' => $e->reference(), 'summary' => $e->summary(),
            'attributes' => $e->attributes(), 'source' => $e->source(),
        ], $page->entries()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        foreach (['IBF-Fortbildungsanmeldung', 'Umgang mit Demenz', 'bestaetigt', 'erika@example.invalid', 'rollstuhl', '456'] as $expected) {
            assertTrue(str_contains($json, $expected), "IBF-Auskunft fehlt: {$expected}");
        }
        // Negativ: keine fremden Personen, keine anderen Subject-Typen vermischt.
        foreach (['other@example.invalid', 'Fremde Person'] as $forbidden) {
            assertTrue(!str_contains($json, $forbidden), "IBF-Auskunft verrät fremde Daten: {$forbidden}");
        }
        // Unbekannter Subject-Typ -> not_applicable.
        assertSame('not_applicable', $provider->collect(new PersonalDataRequest(new DataSubjectRef('other-type', 'x'), 'de', 'access-report', 50, []))->status());
        // Ungültige E-Mail als Kennung -> not_applicable (kein Fehler, keine Daten).
        assertSame('not_applicable', $provider->collect(new PersonalDataRequest(new DataSubjectRef('ibf-anmeldung', 'keine-email'), 'de', 'access-report', 50, []))->status());
        // Paging-Limit.
        $limited = $provider->collect(new PersonalDataRequest($subject, 'de', 'access-report', 1, []));
        assertSame('partial', $limited->status());
        assertSame(1, count($limited->entries()));
    });
