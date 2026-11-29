<?php

namespace Sunnysideup\CronJobs\Tasks;

use Symfony\Component\Console\Input\InputInterface;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\DB;
use Sunnysideup\CronJobs\Api\WorkOutWhatToRunNext;
use Sunnysideup\CronJobs\Model\Logs\Custom\SiteUpdateRunNext;
use Sunnysideup\CronJobs\Recipes\Entries\CleanUpSiteUpdatesRecipe;
use Sunnysideup\CronJobs\Recipes\Entries\CustomRecipe;

class SiteUpdateRun extends BuildTask
{
    protected string $title = 'Run Site Updates';

    protected static string $description = '
        Build Task to communicate with the SiteUpdateRecipeBaseClass classes.
        Runs any SiteUpdateRunNext objects (to be deleted afterwards).
        If none, then runs the item set through the recipe "GET" variable. ';

    protected ?string $recipe = '';

    protected static string $commandName = 'site-update-run';


    public function setRecipe(string $recipe): self
    {
        $this->recipe = $recipe;

        return $this;
    }

    protected $cleanupAttempt = 0;

    /**
     * @param mixed $request
     * @return void
     */
    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        error_reporting(E_ERROR | E_PARSE);
        // allow the database to be around for longer
        DB::query('SET SESSION wait_timeout=1200;');
        // clear out old recipes and tasks still running...
        $messages = WorkOutWhatToRunNext::clean_up_old_recipes_and_tasks_still_running();
        foreach ($messages as $message) {
            echo PHP_EOL . $message . PHP_EOL;
        }
        $forceRun = false;
        // recipe already set ...
        if (! $this->recipe) {
            if ($input->getOption('recipe')) {
                // get variable
                $forceRun = true;
                $this->recipe = (string) $input->getOption('recipe');
            }
        }
        if (!$this->recipe) {
            // check if a run next is listed...
            $runNowObj = SiteUpdateRunNext::get()->first();
            if ($runNowObj) {
                if ($runNowObj->RecipeOrStep === 'Step') {
                    $this->recipe = CustomRecipe::class;
                    $runNowObj = null;
                } else {
                    $this->recipe = $runNowObj->RunnerClassName;
                }
                $outcome = $this->doTheActualRun($request, true);
                if ($outcome && $runNowObj) {
                    $runNowObj->delete();
                }
            } elseif (! $this->recipe) {
                // check out what should run next
                $this->recipe = WorkOutWhatToRunNext::get_next_recipe_to_run(true);
            }
        }
        if ($this->recipe) {
            $outcome = $this->doTheActualRun($request, $forceRun);
        }
        if ($outcome) {
            echo PHP_EOL . 'RAN: ' . $this->recipe . PHP_EOL;
        } else {
            if ($this->cleanupAttempt < 3 && $this->recipe !== CleanUpSiteUpdatesRecipe::class) {
                $this->cleanupAttempt++;
                $this->recipe = CleanUpSiteUpdatesRecipe::class;
                echo PHP_EOL . 'RETRYING WITH: ' . $this->recipe . PHP_EOL;
                $this->doTheActualRun($request, $forceRun);
            } else {
                echo PHP_EOL . 'NOTHING HAS BEEN RUN' .  PHP_EOL;
            }
        }
        return Command::SUCCESS;
    }

    protected function doTheActualRun($request, bool $forceRun = false): bool
    {
        if (!class_exists($this->recipe)) {
            $this->recipe = WorkOutWhatToRunNext::get_recipe_from_code($this->recipe, true);
            if (! class_exists($this->recipe)) {
                DB::alteration_message('Could not find Recipe, using ' . $this->recipe, 'deleted');
                $this->recipe = CustomRecipe::class;
            }
        }
        $className = $this->recipe;
        $obj = $className::inst();
        if ($obj) {
            if ($forceRun) {
                $obj->setIgnoreAll(true);
            }
            return $obj->run($request);
        }
        user_error('Could not inst() class ' . $this->recipe);
        return false;
    }
    public function getOptions(): array
    {
        return [new InputOption('recipe', null, InputOption::VALUE_NONE, 'do something specific')];
    }
}
