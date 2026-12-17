<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Privacy\BqProcessingMetadataProvider;
use OCA\FlzBqPlanning\Privacy\BqProcessingMetadataProviderListener;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCP\EventDispatcher\Event;

TestRunner::test('BQ processing metadata publishes only the stable app-owned catalog', static function (): void {
    $provider = new BqProcessingMetadataProvider();
    $catalog = $provider->catalog();
    $descriptor = $provider->descriptor();

    assertSame('flzbqplanung', $descriptor->appId());
    assertSame('Filzmann BQ-Planer', $descriptor->displayName());
    assertSame('1.0', $descriptor->contractVersion());
    assertSame('flzbqplanung', $catalog->appId());
    assertSame([
        'bq_run_curriculum_and_schedule_management',
        'lecturer_profile_and_assignment_management',
        'external_lecturer_request_tracking',
        'temporary_admin_full_access',
        'bq_hiring_event_inbox',
        'ibf_registration_sync',
    ], $catalog->processingIds());
    assertTrue(!array_key_exists('personal_runtime_data', $catalog->toArray()));
    $encodedCatalog=json_encode($catalog->toArray(),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    assertTrue(str_contains($encodedCatalog,'Freigabesteuerung in der BQ-Fachoberfläche'));
    assertTrue(str_contains($encodedCatalog,'nur transient für die Suche innerhalb der Organigrammrolle Pflegefachkräfte'));
    assertTrue(str_contains($encodedCatalog,'Keine Durchlaufdaten, externen Profile, E-Mail-Adressen oder Anfragen'));
    assertTrue(str_contains($encodedCatalog,'flz_bq_templates'));
    assertTrue(str_contains($encodedCatalog,'flz_bq_template_modules'));
    assertTrue(!str_contains($encodedCatalog,'Allow-, Deny- und Manipulationsprüfungen stehen aus'));

    $registration = new RegisterProcessingMetadataProvidersEvent();
    $listener = new BqProcessingMetadataProviderListener($provider);
    $listener->handle(new Event());
    assertSame([], $registration->providers());
    $listener->handle($registration);
    assertSame(['flzbqplanung'], array_keys($registration->providers()));

    $application = (string)file_get_contents(dirname(__DIR__) . '/lib/AppInfo/Application.php');
    assertTrue(str_contains($application, 'registerEventListener(RegisterProcessingMetadataProvidersEvent::class, BqProcessingMetadataProviderListener::class)'));
});
