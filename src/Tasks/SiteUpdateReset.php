<?php

namespace Sunnysideup\CronJobs\Tasks;

use Symfony\Component\Console\Input\InputInterface;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DB;

class SiteUpdateReset extends BuildTask
{
    protected static string $commandName = 'site-update-reset';

    protected string $title = 'Reset all Site Updates';

    protected static string $description = 'Set all the Site Updates steps to STOPPED';

    protected $verbose = true;

    public function setVerbose(?bool $b = true): self
    {
        $this->verbose = $b;

        return $this;
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        DB::query('Update SiteUpdate SET Stopped = 1;');
        DB::query('Update SiteUpdateStep SET Stopped = 1;');
        DB::query('TRUNCATE SiteUpdateRunNext');
        if ($this->verbose) {
            DB::alteration_message('DONE');
        }
        return Command::SUCCESS;
    }
}
