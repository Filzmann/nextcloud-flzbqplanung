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
     * Z65: liefert subject + html (gerendertes Template, Platzhalter escaped) + plain
     * (aus dem HTML abgeleitet: br/p -> Zeilenumbruch, Tags strippen, Entities decodieren)
     * + body als BC-Alias von plain + termine (de-DE, zeilenweise in {termine}).
     *
     * @param list<int> $moduleIds
     * @return array{subject:string,html:string,plain:string,body:string,termine:list<string>}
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
        $vars = [
            'dozentin' => $dozentin,
            'dozentinEmail' => $email,
            'bq' => $bqLabel,
            'termine' => implode("\n", $termine),
            'kontakt' => $leadLabel,
            'verantwortlichePfk' => $leadLabel,
        ];
        // Z65: html-Variante mit escaped Werten (valides HTML fuer den RTE), plain wird daraus abgeleitet
        $html = $this->render($template, $vars, true);
        $plain = $this->htmlToPlain($html);
        $subject = 'Anfrage ' . $bqLabel;
        return ['subject' => $subject, 'html' => $html, 'plain' => $plain, 'body' => $plain, 'termine' => $termine];
    }

    /** @param array<string,string> $vars */
    public function render(string $template, array $vars, bool $escape = false): string {
        $out = $template;
        foreach ($vars as $key => $value) {
            $replacement = $escape ? htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8') : (string)$value;
            $out = str_replace('{' . $key . '}', $replacement, $out);
        }
        return $out;
    }

    /** Z65: HTML -> Plaintext (Fallback): <br>/<p>/<li>/... -> Zeilenumbruch, Tags strippen, Entities decodieren. */
    public function htmlToPlain(string $html): string {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/(p|div|li|ul|ol|h[1-6]|tr|blockquote)\s*>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+\n/', "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        return trim($text);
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
