<?php

declare(strict_types=1);

namespace app\command;

use app\support\Maintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:on', description: 'Enable maintenance mode using runtime/maintenance.json')]
final class MaintenanceOnCommand extends Command
{
    protected function configure(): void
    {
        $this->addOption('note', null, InputOption::VALUE_REQUIRED, 'Reason shown to the operator');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Maintenance::enable($input->getOption('note') !== null ? (string) $input->getOption('note') : null);

        $output->writeln('<info>Mode pemeliharaan aktif.</info>');
        $output->writeln('Kesehatan tetap tersedia: GET /health, GET /health/ready, GET /status.');
        $output->writeln('Matikan dengan: php webman maintenance:off');

        if (\support\Env::bool('MAINTENANCE_MODE', false)) {
            $output->writeln('<comment>Catatan: MAINTENANCE_MODE juga aktif di environment; ubah .env untuk mematikannya.</comment>');
        }

        return Command::SUCCESS;
    }
}
