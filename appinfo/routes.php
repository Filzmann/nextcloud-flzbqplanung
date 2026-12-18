<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'run#list', 'url' => '/api/runs', 'verb' => 'GET'],
        ['name' => 'run#create', 'url' => '/api/runs', 'verb' => 'POST'],
        ['name' => 'run#update', 'url' => '/api/runs/{id}', 'verb' => 'PUT'],
        // Z50: Durchlauf löschen (DELETE, CSRF aktiv; historisch = Archiv, Zukunft = total)
        ['name' => 'run#delete', 'url' => '/api/runs/{id}', 'verb' => 'DELETE'],
        ['name' => 'run#addModule', 'url' => '/api/runs/{id}/modules', 'verb' => 'POST'],
        ['name' => 'run#updateModule', 'url' => '/api/runs/{id}/modules/{moduleId}', 'verb' => 'PUT'],
        ['name' => 'run#moveModule', 'url' => '/api/runs/{id}/modules/reorder', 'verb' => 'POST'],
        ['name' => 'run#placeModule', 'url' => '/api/runs/{id}/modules/{moduleId}/place', 'verb' => 'PUT'],
        // Z43: Template-Picker — Vorlage zuweisen bzw. „Leere Vorlage“; Run-Modul löschen
        ['name' => 'run#assignTemplate', 'url' => '/api/runs/{id}/template', 'verb' => 'POST'],
        ['name' => 'run#deleteModule', 'url' => '/api/runs/{id}/modules/{moduleId}', 'verb' => 'DELETE'],
        ['name' => 'run#publish', 'url' => '/api/runs/{id}/publish', 'verb' => 'POST'],
        ['name' => 'run#settings', 'url' => '/api/settings', 'verb' => 'GET'],
        ['name' => 'run#updateSettings', 'url' => '/api/settings', 'verb' => 'PUT'],
        ['name' => 'run#updateMailTemplate', 'url' => '/api/settings/mail-template', 'verb' => 'PUT'],
        ['name' => 'curriculumTemplate#current', 'url' => '/api/curriculum-template', 'verb' => 'GET'],
        ['name' => 'curriculumTemplate#save', 'url' => '/api/curriculum-template', 'verb' => 'PUT'],
        // Vorlagen-Planer (Wochenplaner): CSRF-geschützt, Planungs-Capability serverseitig.
        ['name' => 'curriculumTemplate#addModule', 'url' => '/api/curriculum-template/modules', 'verb' => 'POST'],
        ['name' => 'curriculumTemplate#moveModule', 'url' => '/api/curriculum-template/modules/{moduleId}/move', 'verb' => 'POST'],
        ['name' => 'curriculumTemplate#updateModule', 'url' => '/api/curriculum-template/modules/{moduleId}', 'verb' => 'PUT'],
        ['name' => 'curriculumTemplate#pool', 'url' => '/api/curriculum-template/pool', 'verb' => 'GET'],
        ['name' => 'curriculumTemplate#deleteModule', 'url' => '/api/curriculum-template/modules/{moduleId}', 'verb' => 'DELETE'],
        ['name' => 'curriculumTemplate#saveDayTimes', 'url' => '/api/curriculum-template/day-times', 'verb' => 'PUT'],
        ['name' => 'curriculumTemplate#create', 'url' => '/api/curriculum-template/create', 'verb' => 'POST'],
        ['name' => 'curriculumTemplate#delete', 'url' => '/api/curriculum-template/{key}', 'verb' => 'DELETE'],
        ['name' => 'roleSettings#current', 'url' => '/api/role-settings', 'verb' => 'GET'],
        ['name' => 'roleSettings#update', 'url' => '/api/role-settings', 'verb' => 'PUT'],
        ['name' => 'proposal#suggest', 'url' => '/api/proposals', 'verb' => 'GET'],
        ['name' => 'proposal#suggestYear', 'url' => '/api/proposals/year', 'verb' => 'GET'],
        // CSRF-geschuetzt (kein NoCSRFRequired), Planungs-Capability serverseitig, idempotent.
        ['name' => 'proposal#accept', 'url' => '/api/proposals/{year}/{month}/accept', 'verb' => 'POST'],
        ['name' => 'teaching#lecturers', 'url' => '/api/lecturers', 'verb' => 'GET'],
        ['name' => 'teaching#createLecturer', 'url' => '/api/lecturers', 'verb' => 'POST'],
        ['name' => 'teaching#internalPfkMembers', 'url' => '/api/internal-pfk-members', 'verb' => 'GET'],
        ['name' => 'teaching#updateLecturerStatus', 'url' => '/api/lecturers/{id}/status', 'verb' => 'POST'],
        ['name' => 'teaching#updateLecturer', 'url' => '/api/lecturers/{id}', 'verb' => 'POST'],
        ['name' => 'teaching#requests', 'url' => '/api/teaching-requests', 'verb' => 'GET'],
        ['name' => 'teaching#setLead', 'url' => '/api/runs/{id}/lead-lecturer', 'verb' => 'POST'],
        ['name' => 'teaching#createRequest', 'url' => '/api/modules/{id}/teaching-requests', 'verb' => 'POST'],
        ['name' => 'teaching#transitionRequest', 'url' => '/api/teaching-requests/{id}/transition', 'verb' => 'POST'],
        ['name' => 'teaching#setAssignment', 'url' => '/api/runs/{id}/assignment', 'verb' => 'POST'],
        ['name' => 'teaching#setModuleAssignment', 'url' => '/api/runs/{id}/modules/{moduleId}/assignment', 'verb' => 'POST'],
        ['name' => 'teaching#setModuleAssignments', 'url' => '/api/runs/{id}/modules/assignment', 'verb' => 'POST'],
        ['name' => 'teaching#mailPreview', 'url' => '/api/mail-preview', 'verb' => 'POST'],
        // IBF-WP-Sync (Vertrag ibf-wp-sync-v1): Webhook/Health sind Maschinen-Endpunkte
        // mit HMAC-Signatur statt CSRF (dokumentierte Ausnahme im Controller).
        ['name' => 'ibfWebhook#webhook', 'url' => '/api/ibf-sync/webhook', 'verb' => 'POST'],
        ['name' => 'ibfWebhook#health', 'url' => '/api/ibf-sync/health', 'verb' => 'POST'],
        // IBF-Planungs-API (CSRF-geschützt, Planungs-Berechtigung serverseitig).
        ['name' => 'ibf#fortbildungen', 'url' => '/api/ibf/fortbildungen', 'verb' => 'GET'],
        ['name' => 'ibf#anmeldungen', 'url' => '/api/ibf/anmeldungen', 'verb' => 'GET'],
        ['name' => 'ibf#createFortbildung', 'url' => '/api/ibf/fortbildungen', 'verb' => 'POST'],
        ['name' => 'ibf#updateFortbildung', 'url' => '/api/ibf/fortbildungen/{wpPostId}', 'verb' => 'PUT'],
        ['name' => 'ibf#deleteFortbildung', 'url' => '/api/ibf/fortbildungen/{wpPostId}', 'verb' => 'DELETE'],
        ['name' => 'ibf#updateAnmeldungStatus', 'url' => '/api/ibf/anmeldungen/{wpAnmeldungId}/status', 'verb' => 'POST'],
        ['name' => 'ibf#pullInitial', 'url' => '/api/ibf/sync/pull', 'verb' => 'POST'],
        ['name' => 'temporary_admin_access#status', 'url' => '/api/admin/full-access', 'verb' => 'GET'],
        ['name' => 'temporary_admin_access#activate', 'url' => '/api/admin/full-access', 'verb' => 'POST'],
        ['name' => 'temporary_admin_access#revoke', 'url' => '/api/admin/full-access/{targetUid}', 'verb' => 'DELETE'],
    ],
];
