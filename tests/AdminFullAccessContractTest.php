<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

TestRunner::test('admin full access has a bounded auditable app-local contract', static function (): void {
    $root=dirname(__DIR__);$adminTemplate=(string)file_get_contents($root.'/templates/admin.php');$appTemplate=(string)flz_bq_template_source();$script=is_file($root.'/js/admin-access.js')?(string)file_get_contents($root.'/js/admin-access.js'):'';$bundleOverlay=is_file($root.'/js/shared/overlay.js')?(string)file_get_contents($root.'/js/shared/overlay.js'):'';$routes=(string)file_get_contents($root.'/appinfo/routes.php');$migration=(string)file_get_contents($root.'/lib/Migration/Version000003Date202608250001.php');
    // Das Admin-Access-Overlay wird als shared UI-Element (flz_shared) gerendert;
    // die Overlay-internen Marker werden am gerenderten Partial geprueft.
    if (!isset($l)) {$l=new class { public function t(string $text, array $parameters=[]): string { return $text; } };}
    $_['showMissingAdminGrant']=true;$_['canManageAdminAccess']=true;
    ob_start();require $root.'/templates/partials/frontend/admin-access-overlay.php';$overlayHtml=(string)ob_get_clean();
    foreach(['flz-bq-full-access-form','flz-bq-full-access-enabled','flz-bq-full-access-history','value="1440"'] as $value){assertTrue(str_contains($overlayHtml,$value),'Rollenabhängige Fachapp-Steuerung fehlt: '.$value);assertTrue(!str_contains($adminTemplate,$value),'Freigabesteuerung liegt noch im technischen Adminbereich: '.$value);}
    foreach(['/api/admin/full-access','durationMinutes','targetUid'] as $value)assertTrue(str_contains($script.$routes,$value),'Adminfreigabe-API fehlt: '.$value);
    foreach(['canManageAdminAccess','showMissingAdminGrant','showAdminAccessLink','hasBqAccess'] as $value)assertTrue(str_contains($appTemplate.(string)file_get_contents($root.'/lib/Controller/PageController.php'),$value),'Sichere Rollenprojektion fehlt: '.$value);
    assertTrue(str_contains((string)file_get_contents($root.'/lib/Controller/PageController.php'),'$canManageAdminAccess && $showMissingAdminGrant'),'Direktlink ist nicht auf dasselbe kombinierte Admin- und Datenschutzkonto begrenzt.');
    foreach(['flz_bq_admin_access','target_uid','granted_by','starts_at','ends_at','revoked_at','revoked_by','created_at'] as $value)assertTrue(str_contains($migration,$value),'Adminfreigabe-Migration fehlt: '.$value);
    assertTrue(str_contains((string)file_get_contents($root.'/appinfo/info.xml'),'<admin>OCA\\FlzBqPlanning\\Settings\\Admin</admin>'));
    $overlayId='flz-bq-admin-access-overlay';
    foreach(['id="'.$overlayId.'"','role="dialog"','aria-modal="true"','flz-bq-admin-access-overlay-close','class="flz-shared-overlay"'] as $value)assertTrue(str_contains($overlayHtml,$value),'Overlay-Vertrag fehlt im gerenderten Overlay: '.$value);
    foreach(['id="bq-admin-grant-warning"','aria-haspopup="dialog"','aria-controls="'.$overlayId.'"','aria-expanded'] as $value)assertTrue(str_contains($appTemplate,$value),'Overlay-Vertrag fehlt in der Vorlage: '.$value);
    assertTrue(!str_contains($appTemplate,'<details class="bq-admin-grant-warning"'),'Warn-Icon ist noch als aufklappbares details-Element umgesetzt.');
    assertTrue(!str_contains($appTemplate,'href="#flz-bq-full-access-heading"'),'Veralteter Anchor-Verweis auf die Freigabesteuerung ist noch vorhanden.');
    $overlayPos=strpos($overlayHtml,'id="'.$overlayId.'"');$sectionPos=strpos($overlayHtml,'flz-bq-full-access-form');$warningPos=strpos($overlayHtml,'Kein fachlicher Admin-Vollzugriff.');
    assertTrue($overlayPos!==false&&$sectionPos!==false&&$warningPos!==false&&$overlayPos<$sectionPos&&$overlayPos<$warningPos,'Warnung und Freigabesteuerung liegen nicht innerhalb des Overlays.');
    assertTrue(str_contains($script,$overlayId)&&str_contains($script,'AdminAccessOverlay'),'Overlay-Steuerung fehlt im JS: '.$overlayId);
    foreach(['AdminAccessOverlay','Overlay','Escape','aria-expanded','data-open-admin-access','flz-shared-overlay','flz-shared-warn-trigger','Widerrufen','hidden'] as $value)assertTrue(str_contains($bundleOverlay,$value),'Geteiltes Overlay-Bundle fehlt: '.$value);
    foreach(["script(Application::APP_ID, 'shared/overlay')",'class="flz-shared-warn-trigger"'] as $value)assertTrue(str_contains($appTemplate,$value),'Overlay-Vertrag fehlt in der Vorlage: '.$value);
});
