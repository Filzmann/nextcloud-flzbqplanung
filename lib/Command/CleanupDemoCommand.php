<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Command;

use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den synthetischen BQ-Demo-Pack vollständig wieder auf (app-eigene Demo-Durchläufe und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private DemoContentPackInterface $demoPack, private ?IL10N $l10n = null) {
        parent::__construct();
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void {
        $this->setName('flzbqplanung:demo:cleanup')
            ->setDescription($this->t('Entfernt die synthetischen Demo-BQ-Durchläufe samt Demokonto vollständig wieder.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln('<info>' . (string)$result['deletedRuns'] . ' ' . $this->t('Demo-Durchläufe wurden entfernt.') . '</info>');
        $output->writeln((string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen entfernt.'));
        return self::SUCCESS;
    }
}
