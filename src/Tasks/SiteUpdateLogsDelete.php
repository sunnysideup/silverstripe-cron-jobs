<?php

namespace Sunnysideup\CronJobs\Tasks;

use Symfony\Component\Console\Input\InputInterface;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DB;
use Sunnysideup\CronJobs\Model\Logs\SiteUpdate;

class SiteUpdateLogsDelete extends BuildTask
{
    protected string $title = 'Delete All Site Update Logs';

    protected static string $description = 'Delete all the Site Update Logs to start afresh';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $this->truncateTable('SiteUpdate');
        $this->truncateTable('SiteUpdateNote');
        $this->truncateTable('SiteUpdateStep');
        $this->truncateTable('SiteUpdateStepNote');
        $this->truncateTable('SiteUpdateRunNext');
        // delete all log files
        Injector::inst()->get(SiteUpdate::class)->deleteAllFilesInFolder();
        DB::alteration_message('DONE, make sure to run a dev/build');
        return Command::SUCCESS;
    }

    public function truncateTable(string $tableName)
    {
        DB::get_conn()->clearTable($tableName);
    }
}
