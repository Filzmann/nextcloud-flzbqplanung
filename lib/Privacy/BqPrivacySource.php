<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Privacy;

interface BqPrivacySource {
    /** @return list<array<string, mixed>> */
    public function forSubject(string $uid, int $limit): array;

    /**
     * IBF-Anmeldungen (Art. 15) zu einer E-Mail-Adresse (Subject-Typ
     * ibf-anmeldung). Nur eigene Daten der betroffenen Person.
     *
     * @return list<array<string, mixed>>
     */
    public function forRegistration(string $email, int $limit): array;
}
