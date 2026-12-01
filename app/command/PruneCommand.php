<?php

declare(strict_types=1);

namespace app\command;

use support\Db;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Retention job: prune expired JWT sessions and old audit rows.
 * Schedule daily from cron / systemd timer in production.
 */
#[AsCommand(name: 'app:prune', description: 'Prune expired JWT sessions and old audit logs')]
final class PruneCommand extends Command
{
    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count rows without deleting');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool) $input->getOption('dry-run');
        $auditDays = max(1, (int) config('ops.audit_retention_days', 180));
        $sessionDays = max(1, (int) config('ops.jwt_session_retention_days', 30));

        $auditCutoff = date('Y-m-d H:i:s', strtotime('-' . $auditDays . ' days'));
        $sessionCutoff = date('Y-m-d H:i:s', strtotime('-' . $sessionDays . ' days'));

        try {
            $auditQuery = Db::table('audit_logs')->where('created_at', '<', $auditCutoff);
            $sessionQuery = Db::table('jwt_sessions')->where('expires_at', '<', $sessionCutoff);

            $auditCount = (clone $auditQuery)->count();
            $sessionCount = (clone $sessionQuery)->count();

            if (!$dryRun) {
                $auditQuery->delete();
                $sessionQuery->delete();
            }
        } catch (Throwable $exception) {
            $output->writeln('<error>Prune gagal: ' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $prefix = $dryRun ? '[dry-run] Akan menghapus' : 'Menghapus';
        $output->writeln($prefix . ' ' . $auditCount . ' audit_logs lebih lama dari ' . $auditDays . ' hari.');
        $output->writeln($prefix . ' ' . $sessionCount . ' jwt_sessions kedaluwarsa lebih dari ' . $sessionDays . ' hari.');

        return Command::SUCCESS;
    }
}
