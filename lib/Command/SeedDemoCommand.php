<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Command;

use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Stellt den synthetischen BQ-Demo-Pack (zwei Demo-Durchläufe, ein Demokonto) für automatisierte Staging-Setups bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private DemoContentPackInterface $demoPack, private ?IL10N $l10n = null) {
        parent::__construct();
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void {
        $this->setName('flzbqplanung:demo:seed')
            ->setDescription($this->t('Erzeugt zwei synthetische Demo-BQ-Durchläufe mit dem Demokonto flz-demo-bq-planung.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln('<info>' . count($result['runs']) . ' ' . $this->t('Demo-Durchläufe mit') . ' ' . (string)$result['modules'] . ' ' . $this->t('Modulen wurden angelegt.') . '</info>');
        return self::SUCCESS;
    }
}
