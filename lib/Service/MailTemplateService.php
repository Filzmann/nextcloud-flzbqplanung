<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DomainException;
use OCA\FlzBqPlanning\Contract\TeachingStore;

/**
 * Z63: Mail-Template-Rendering für Dozentinnen-Anfragen —
 * Platzhalter {dozentin} {dozentinEmail} {bq} {termine} {kontakt} {verantwortlichePfk}
 * werden serverseitig substituiert; {termine} listet ALLE angefragten Modul-Termine
 * (de-DE: „Pflege 1 — 12.03.2027, 08:00–13:00“) zeilenweise auf (Mehrfachmodul-Anfrage).
 */
final class MailTemplateService {
    public const DEFAULT_TEMPLATE = 'Hallo {dozentin},' . "\n\n" . 'für den Durchlauf {bq} ({termine}) bitten wir um Rückmeldung.' . "\n\n" . 'Kontakt: {kontakt}';

    /**
     * @param list<int> $moduleIds
     * @return array{subject:string,body:string,termine:list<string>}
     */
    public function buildPreview(TeachingStore $store, int $lecturerId, array $moduleIds, ?string $template): array {
        $lecturer = $store->lecturer($lecturerId);
        $moduleIds = array_values(array_unique(array_map('intval', $moduleIds)));
        if ($moduleIds === []) {
            throw new DomainException('Es wurden keine Module für die Anfrage ausgewählt.');
        }
        $termine = [];
        $bqLabel = '';
        $leadLabel = '';
        foreach ($moduleIds as $moduleId) {
            $module = $store->module($moduleId);
            $run = $store->run((int)$module['runId']);
            $bqLabel = $bqLabel !== '' ? $bqLabel : (string)($run['label'] ?? '');
            $leadId = (int)($run['leadLecturerId'] ?? 0);
            if ($leadLabel === '' && $leadId > 0) {
                try {
                    $lead = $store->lecturer($leadId);
                    $leadLabel = (string)($lead['nextcloudUid'] ?? '') !== '' ? (string)$lead['nextcloudUid'] : (string)($lead['displayName'] ?? '');
                } catch (\Throwable) {
                    $leadLabel = '';
                }
            }
            $termine[] = $this->formatModuleTermin($module);
        }
        $dozentin = (string)($lecturer['displayName'] ?? '') !== '' ? (string)$lecturer['displayName'] : (string)($lecturer['nextcloudUid'] ?? '');
        $email = (string)($lecturer['email'] ?? '');
        $template = $template === null || trim($template) === '' ? self::DEFAULT_TEMPLATE : $template;
        $body = $this->render($template, [
            'dozentin' => $dozentin,
            'dozentinEmail' => $email,
            'bq' => $bqLabel,
            'termine' => implode("\n", $termine),
            'kontakt' => $leadLabel,
            'verantwortlichePfk' => $leadLabel,
        ]);
        $subject = 'Anfrage ' . $bqLabel;
        return ['subject' => $subject, 'body' => $body, 'termine' => $termine];
    }

    /** @param array<string,string> $vars */
    public function render(string $template, array $vars): string {
        $out = $template;
        foreach ($vars as $key => $value) {
            $out = str_replace('{' . $key . '}', $value, $out);
        }
        return $out;
    }

    /** @param array<string,mixed> $module */
    private function formatModuleTermin(array $module): string {
        $title = (string)($module['title'] ?? '');
        $date = $this->formatDateDe((string)($module['date'] ?? ''));
        $start = substr((string)($module['startsAt'] ?? ''), 0, 5);
        $end = substr((string)($module['endsAt'] ?? ''), 0, 5);
        return trim($title . ' — ' . $date . ', ' . $start . '–' . $end);
    }

    private function formatDateDe(string $isoDate): string {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($isoDate, 0, 10));
        return $dt === false ? $isoDate : $dt->format('d.m.Y');
    }
}
