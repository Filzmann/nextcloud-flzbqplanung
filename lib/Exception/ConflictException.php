<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Exception;

use RuntimeException;

/**
 * Fachlicher Konfliktzustand (HTTP 409): z. B. fuer einen Monat existiert
 * bereits ein BQ-Durchlauf, sodass kein weiterer Vorschlag uebernommen werden
 * darf. Traegt bewusst keinen lokalisierten UI-Text — die Controller-Meldung
 * wird ueber IL10N erzeugt.
 */
final class ConflictException extends RuntimeException {
}
