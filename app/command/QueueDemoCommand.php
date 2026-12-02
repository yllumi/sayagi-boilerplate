<?php

declare(strict_types=1);

namespace app\command;

use app\support\Queue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'queue:demo', description: 'Push a demo job to the Redis queue')]
final class QueueDemoCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addArgument('message', InputArgument::OPTIONAL, 'Pesan yang dikirim ke job', 'Halo dari Redis queue')
            ->addOption('delay', 'd', InputOption::VALUE_REQUIRED, 'Delay dalam detik', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $message = (string) $input->getArgument('message');
        $delay = max(0, (int) $input->getOption('delay'));

        if (!Queue::push(Queue::DEMO, ['message' => $message], $delay)) {
            $output->writeln('<error>Gagal mengirim job. Pastikan Redis berjalan dan REDIS_QUEUE_* benar.</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>Job dikirim ke queue "' . Queue::DEMO . '".</info>');
        $output->writeln('Delay: ' . $delay . ' detik.');
        $output->writeln('Consumer berjalan bersama `php start.php start` atau `composer dev`.');

        return Command::SUCCESS;
    }
}
