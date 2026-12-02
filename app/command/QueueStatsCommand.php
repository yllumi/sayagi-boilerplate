<?php

declare(strict_types=1);

namespace app\command;

use app\support\Queue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use Webman\RedisQueue\Redis as RedisQueue;

#[AsCommand(name: 'queue:stats', description: 'Show waiting/delayed/failed Redis queue counters')]
final class QueueStatsCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('queue', InputArgument::OPTIONAL, 'Nama queue', Queue::DEMO);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $queue = (string) $input->getArgument('queue');

        try {
            $connection = RedisQueue::connection();
            $waiting = (int) $connection->lLen('{redis-queue}-waiting' . $queue);
            $delayed = (int) $connection->zCard('{redis-queue}-delayed');
            $failed = (int) $connection->lLen('{redis-queue}-failed');
        } catch (Throwable $exception) {
            $output->writeln('<error>Gagal membaca Redis queue: ' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln('Queue      : ' . $queue);
        $output->writeln('Waiting    : ' . $waiting);
        $output->writeln('Delayed    : ' . $delayed . ' (global)');
        $output->writeln('Failed     : ' . $failed . ' (global)');

        if ($failed > 0) {
            $output->writeln('<comment>Ada job gagal. Periksa runtime/logs/redis-queue/queue.log dan pertimbangkan re-queue.</comment>');
        }

        return Command::SUCCESS;
    }
}
