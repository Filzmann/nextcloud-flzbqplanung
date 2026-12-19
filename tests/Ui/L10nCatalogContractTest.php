<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$catalogs = [];
foreach (['en', 'en_GB', 'de', 'de_DE'] as $locale) {
    $file = "{$root}/l10n/{$locale}.json";
    if (!is_file($file)) {
        throw new RuntimeException("L10N-Katalog fehlt: l10n/{$locale}.json");
    }
    $decoded = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $catalogs[$locale] = $decoded['translations'] ?? [];
}

$keys = [];
$collect = static function (string $source, string $file, string $pattern) use (&$keys): void {
    if (preg_match_all($pattern, $source, $matches) === false) {
        throw new RuntimeException("L10N-Quelltexte konnten nicht gelesen werden: {$file}");
    }
    foreach ($matches[1] as $key) {
        $keys[$key] = $file;
    }
};

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/lib", FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->getExtension() !== 'php') continue;
    $source = (string)file_get_contents($file->getPathname());
    $collect($source, $file->getPathname(), '/->t\(\'([^\']+)\'/');
    $collect($source, $file->getPathname(), '/(?:InvalidArgumentException|DomainException|RuntimeException)\(\'([^\']+)\'/');
}
foreach (glob("{$root}/templates/*.php") ?: [] as $file) {
    $collect((string)file_get_contents($file), $file, '/\$l->t\(\'([^\']+)\'/');
}
$jsIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/js", FilesystemIterator::SKIP_DOTS));
foreach ($jsIterator as $jsFile) {
    if ($jsFile->getExtension() !== 'js') continue;
    $file = $jsFile->getPathname();
    if (basename($file) === 'l10n.js') continue;
    $source = (string)file_get_contents($file);
    $collect($source, $file, '/translate\(\'' . 'flzbqplanung' . '\',\s*\'([^\']+)\'/');
    $collect($source, $file, '/\bl10n\.t\(\'([^\']+)\'/');
}
$info = (string)file_get_contents("{$root}/appinfo/info.xml");
foreach (['name', 'summary', 'description'] as $tag) {
    if (preg_match('/<' . $tag . '>([^<]+)<\/' . $tag . '>/', $info, $m) === 1) {
        $keys[$m[1]] = 'appinfo/info.xml';
    }
}

if ($keys === []) {
    throw new RuntimeException('Keine L10N-Quelltexte gefunden — die t()-Markierung fehlt vollständig.');
}
foreach ($catalogs as $locale => $translations) {
    foreach ($keys as $key => $file) {
        $found = array_key_exists($key, $translations);
        if (!$found) {
            foreach ($translations as $catalogKey => $_) {
                if ($catalogKey !== '' && str_starts_with($key, $catalogKey)) { $found = true; break; }
            }
        }
        if (!$found) {
            throw new RuntimeException("L10N-Schlüssel fehlt in {$locale} ({$file}): {$key}");
        }
    }
}


// ---------------------------------------------------------------------------
// Rohtext-Gate: sichtbare deutsche Texte duerfen nicht ohne l10n-Markierung
// in Templates (Textknoten, aria-label/title/placeholder/alt, PHP-Strings)
// oder JS-Stringliteralen stehen. Kommentare, l10n-Aufrufe (t()/translate())
// und dynamische PHP-Knoten werden vor dem Scan maskiert.
// ---------------------------------------------------------------------------
$umlautPattern = '[äöüÄÖÜß]';
$germanWordList = 'der|die|das|den|dem|und|mit|für|von|ein|eine|kein|keine|keiner|nicht|ist|sind|werden|wird|bitte|alle|aller|alles|immer|nie|über|Änderung|Änderungen|ändern|Termin|Termine|Modul|Dozentin|Dozentinnen|Platz|Plätze|Status|Datum|Titel|Ort|Liste|offen|ausgewählt|auswählbar|aktiv|inaktiv|Veröffentlicht|veröffentlicht|Bestätigt|bestätigt|Übersicht|Ansicht|Teilnehmer|Teilnehmerverwaltung|Freigabe|Freigaben|Admin|Zugriff|Zeitraum|Protokoll|hinzufügen|speichern|gespeichert|löschen|Löschen|Schließen|schließen|bearbeiten|Bearbeiten|prüfen|Prüfen|veröffentlichen|anlegen|Anlegen|abbrechen|Abbrechen|Zurück|zurück|Ja|Nein|Fehler|fehlt|Fehlt|ungültig|maximal|Maximal|Monat|Monate|Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember|Blau|Grün|Gelb|Orange|Rot|Lila|Braun|Grau|vollständig|veraltet|verfügbar|inkompatibel|Curriculum|Durchlauf|Durchläufe|Kurs|Kurse|Anmeldung|Anmeldungen|Kapazität|Brückentage|Wochentag|Tagesbeginn|Tagesende|Kurstag|Kurstage|Vorlage|Vorlagen|entfernen|Entfernen|neu|Neu|erfolgreich|Erfolgreich|gefunden|Gruppe|übrig|Übrige|geprüft|noch keine|Noch keine|angelegt|laden|Laden|öffnen|Öffnen|Auswahl|auswählen|wählen|Hilfe|Editor|Rest|frei|belegt|Minute|Minuten|Warteliste|angemeldet|abgemeldet|krank|Entwurf|Laufend|Abgeschlossen|Abgesagt|Angefragt|Zugesagt|Abgelehnt|Montag|Dienstag|Mittwoch|Donnerstag|Freitag|Samstag|Sonntag';
$germanPattern = '(?:' . $umlautPattern . '|\b(?:' . $germanWordList . ')\b)';

$stripComments = static function (string $src): string {
    $src = (string)preg_replace('/\/\*[\s\S]*?\*\//', '', $src);
    $src = (string)preg_replace('/(^|\n)\s*\/\/[^\n]*/', '$1', $src);
    return $src;
};
// l10n-Aufrufe samt String-Argument maskieren, damit deren Keys nicht als Rohtext zaehlen
$maskL10nCalls = static function (string $src): string {
    return (string)preg_replace(
        '/(?:->t|\bl10n\.t|\btranslate|\bt)\s*\((?:[^()]|\([^()]*\))*\)/',
        'L10N()',
        $src
    );
};

$rawTextFindings = [];
$flagRaw = static function (string $file, int $line, string $snippet, string $kind) use (&$rawTextFindings): void {
    $rawTextFindings[] = "{$file}:{$line} [{$kind}] " . trim(substr($snippet, 0, 120));
};
$lineOf = static function (string $src, int $pos): int {
    return substr_count($src, "\n", 0, $pos) + 1;
};

foreach (glob("{$root}/templates/*.php") ?: [] as $file) {
    $src = $maskL10nCalls($stripComments((string)file_get_contents($file)));
    // HTML-Textknoten: nur statische Knoten (ohne PHP-Einbettung, ohne =>, ohne $)
    if (preg_match_all('~>([^<]+)<~', $src, $m, PREG_OFFSET_CAPTURE) !== false) {
        foreach ($m[1] as [$text, $pos]) {
            if (trim($text) === '' || preg_match('/[<>=?$]|php/i', $text) === 1) continue;
            if (preg_match('/' . $germanPattern . '/u', $text) === 1) {
                $flagRaw($file, $lineOf($src, $pos), $text, 'text');
            }
        }
    }
    // Relevante Attribute mit statischem Wert
    if (preg_match_all('/(?:aria-label|aria-description|title|placeholder|alt)="([^"]*)"/', $src, $m, PREG_OFFSET_CAPTURE) !== false) {
        foreach ($m[1] as [$text, $pos]) {
            if (preg_match('/[<>=?$]|php/i', $text) === 1) continue;
            if (preg_match('/' . $germanPattern . '/u', $text) === 1) {
                $flagRaw($file, $lineOf($src, $pos), $text, 'attr');
            }
        }
    }
    // Verbleibende PHP-Stringliterale mit Umlaut
    if (preg_match_all("/'([^'\\n]*" . $umlautPattern . "[^'\\n]*)'/u", $src, $m, PREG_OFFSET_CAPTURE) !== false) {
        foreach ($m[1] as [$text, $pos]) {
            $flagRaw($file, $lineOf($src, $pos), $text, 'php-string');
        }
    }
}

$jsDirIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/js", FilesystemIterator::SKIP_DOTS));
foreach ($jsDirIterator as $jsFile) {
    if ($jsFile->getExtension() !== 'js') continue;
    $file = $jsFile->getPathname();
    if (basename($file) === 'l10n.js') continue;
    // js/shared ist das generierte flz_shared-Bundle (Kategorie A): neutrale Paketquelle,
    // wird beim Bundle-Build deterministisch neu erzeugt und ist kein app-eigener Rohtext.
    if (str_starts_with($file, "{$root}/js/shared/")) continue;
    $src = $maskL10nCalls($stripComments((string)file_get_contents($file)));
    if (preg_match_all('/([\'"`])([^\1\n]*' . $germanPattern . '[^\1\n]*)\1/u', $src, $m, PREG_OFFSET_CAPTURE) !== false) {
        foreach ($m[2] as [$text, $pos]) {
            $flagRaw($file, $lineOf($src, $pos), $text, 'js-string');
        }
    }
}

if ($rawTextFindings !== []) {
    throw new RuntimeException(
        'Rohtext-Gate: ' . count($rawTextFindings) . " sichtbare deutsche Texte ohne l10n-Markierung:\n - "
        . implode("\n - ", array_slice($rawTextFindings, 0, 150))
        . (count($rawTextFindings) > 150 ? "\n … (" . (count($rawTextFindings) - 150) . ' weitere)' : '')
    );
}

echo 'L10nCatalogContractTest: OK (' . count($keys) . " keys, Rohtext-Gate sauber)\n";
