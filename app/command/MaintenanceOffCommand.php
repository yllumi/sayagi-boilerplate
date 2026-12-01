<?php

declare(strict_types=1);

namespace app\command;

use app\support\Maintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:off', description: 'Disable maintenance mode (removes runtime/maintenance.json)')]
final class MaintenanceOffCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Maintenance::disable();
        $output->writeln('<info>Mode pemeliharaan dimatikan.</info>');

        if (\support\Env::bool('MAINTENANCE_MODE', false)) {
            $output->writeln('<comment>MAINTENANCE_MODE masih aktif di environment. Set MAINTENANCE_MODE=false lalu restart/reload.</comment>');
        }

        return Command::SUCCESS;
    }
}
