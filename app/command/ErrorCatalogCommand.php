<?php

declare(strict_types=1);

namespace app\command;

use app\support\ErrorCatalog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'error:catalog',
    description: 'Generate docs/ERROR_CODES.md and the frontend error catalog from ErrorCode',
)]
final class ErrorCatalogCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Fail when generated files are out of date')
            ->addOption('stdout', null, InputOption::VALUE_NONE, 'Print the markdown catalog to stdout');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $basePath = base_path();

        if ($input->getOption('stdout')) {
            $output->write(ErrorCatalog::markdown());

            return Command::SUCCESS;
        }

        if ($input->getOption('check')) {
            $stale = ErrorCatalog::stale($basePath);

            if ($stale !== []) {
                $output->writeln('<error>Katalog error tidak sinkron dengan app/support/ErrorCode.php:</error>');

                foreach ($stale as $path) {
                    $output->writeln('  - ' . $path);
                }

                $output->writeln('Jalankan `php webman error:catalog` lalu commit hasilnya.');

                return Command::FAILURE;
            }

            $output->writeln('<info>Katalog error sinkron.</info>');

            return Command::SUCCESS;
        }

        ErrorCatalog::write($basePath);
        $output->writeln('<info>Ditulis:</info> ' . ErrorCatalog::MARKDOWN_PATH);
        $output->writeln('<info>Ditulis:</info> ' . ErrorCatalog::TYPESCRIPT_PATH);

        return Command::SUCCESS;
    }
}
