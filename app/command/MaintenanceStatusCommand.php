<?php

declare(strict_types=1);

namespace app\command;

use app\support\Maintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:status', description: 'Show whether maintenance mode is active')]
final class MaintenanceStatusCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!Maintenance::active()) {
            $output->writeln('<info>Mode pemeliharaan tidak aktif.</info>');

            return Command::SUCCESS;
        }

        $output->writeln('<comment>Mode pemeliharaan AKTIF.</comment>');
        $output->writeln('Sumber: ' . (Maintenance::reason() ?? 'tidak diketahui'));
        $output->writeln('Berkas flag: ' . Maintenance::flagPath());

        return Command::SUCCESS;
    }
}
