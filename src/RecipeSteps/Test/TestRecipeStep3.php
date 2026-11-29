<?php

declare(strict_types=1);

namespace Sunnysideup\CronJobs\RecipeSteps\Test;

use RuntimeException;
use Sunnysideup\CronJobs\RecipeSteps\SiteUpdateRecipeStepBaseClass;

class TestRecipeStep3 extends SiteUpdateRecipeStepBaseClass
{
    public function getDescription(): string
    {
        return 'Test Step 3';
    }

    public function run(): int
    {
        $this->logAnything('Test Step 3');
        $this->logAnything($this->log->ID . '_'. (string) $this->log->ClassName);
        $this->logAnything('Attempts: '.$this->log->Attempts);
        if ((int) $this->log->Attempts === (int) 1) {
            throw new RuntimeException('This is an error');
            die('This is a die. If you run it again, it should bypass this on attempt 2.');
        }
        return 0;
    }


}
