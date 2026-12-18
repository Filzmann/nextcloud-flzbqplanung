<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;

/**
 * Z48: Loest die serverseitige Vorlagen-Wahl beim Anlegen eines Durchlaufs auf.
 * null/'' = "Leere Vorlage" (templateAssigned=1 ohne Module), gueltiger key =
 * Vorlage (Snapshot via RunService::assignTemplate), ungueltiger key = DomainException.
 */
final class TemplateChoiceResolver {
    /**
     * @return array{0: ?array<string,mixed>, 1: bool} [template, empty]
     */
    public static function resolve(?CurriculumTemplateStore $store, ?string $templateKey): array {
        if ($templateKey === null) {
            // Param nicht mitgeschickt (Legacy-Aufruf): keine Zuweisung —
            // der Z43-Picker beim Bearbeiten bleibt Fallback.
            return [null, false];
        }
        $key = trim($templateKey);
        if ($key === '') {
            // Explizit "Leere Vorlage" (value="" im Dropdown) — braucht keinen Store.
            return [null, true];
        }
        if ($store === null) {
            throw new DomainException('Curriculum-Vorlagen sind nicht verfügbar.');
        }
        $template = $store->findByKey($key);
        if ($template === null) {
            throw new DomainException('Die gewählte Curriculum-Vorlage wurde nicht gefunden.');
        }
        return [$template, false];
    }
}
