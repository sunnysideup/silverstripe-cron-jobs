<?php

namespace Sunnysideup\CronJobs\Api;

use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use Sunnysideup\CronJobs\Model\Logs\SiteUpdate;
use Sunnysideup\CronJobs\Model\Logs\SiteUpdateStep;
use Sunnysideup\CronJobs\Recipes\Entries\CustomRecipe;
use Sunnysideup\CronJobs\Recipes\SiteUpdateRecipeBaseClass;
use Sunnysideup\CronJobs\RecipeSteps\SiteUpdateRecipeStepBaseClass;

class WorkOutWhatToRunNext
{
    public static function get_recipes(?bool $includeCustom = false): array
    {
        $classes = ClassInfo::subClassesFor(SiteUpdateRecipeBaseClass::class, false);
        $array = [];
        foreach ($classes as $class) {
            if ($class !== CustomRecipe::class || $includeCustom) {
                $obj = $class::inst();
                if ($obj->canRun()) {
                    $array[$class] = $obj;
                }
            }
        }

        return $array;
    }
    public static function get_recipe_from_code(string $type, ?bool $includeCustom = false): string
    {
        $classes = ClassInfo::subClassesFor(SiteUpdateRecipeBaseClass::class, false);
        $array = [];
        foreach ($classes as $class) {
            if ($class !== CustomRecipe::class || $includeCustom) {
                $obj = $class::inst();
                if (strtolower($obj->getType()) === strtolower($type)) {
                    return $class;
                }
            }
        }

        return '';
    }


    public static function get_recipe_steps(): array
    {
        $classes = ClassInfo::subClassesFor(SiteUpdateRecipeStepBaseClass::class, false);
        $array = [];
        foreach ($classes as $class) {
            $obj = $class::inst();
            $array[$class] = $obj;
        }

        return $array;
    }

    public static function get_next_recipe_to_run(?bool $verbose = false): ?string
    {
        $classes = self::get_recipes();
        $candidates = [];

        foreach ($classes as $class => $obj) {
            if ($obj->canRunCalculated($verbose)) {
                $candidates[$class] = $obj->overTimeSinceLastRun();
            }
        }
        // if any of them are over then return task that is over by the most
        // else return the last candidate.
        if (! empty($candidates)) {
            asort($candidates);
            $candidateKeys = array_keys($candidates);
            return array_pop($candidateKeys);
        }
        if ($verbose) {
            echo 'No recipes to run';
        }
        return null;
    }


    public static function clean_up_old_recipes_and_tasks_still_running(?bool $clearAll = false): array
    {
        $messages = ['Cleaning up really old recipes and tasks still running'];
        $array = [
            SiteUpdate::class => Config::inst()->get(SiteUpdateRecipeBaseClass::class, 'max_execution_minutes_recipes'),
            SiteUpdateStep::class => Config::inst()->get(SiteUpdateRecipeBaseClass::class, 'max_execution_minutes_steps'),
        ];
        foreach ($array as $className => $minutes) {
            if ($clearAll) {
                $filter = [
                    'Stopped' => false,
                ];
            } else {
                $mustBeCreatedBeforeDate = date(
                    'Y-m-d H:i:s',
                    strtotime('-' . $minutes . ' minutes')
                );
                $filter = [
                    'Stopped' => false,
                    'Created:LessThan' => $mustBeCreatedBeforeDate,
                ];
            }

            $logs = $className::get()->filter($filter);
            foreach ($logs as $log) {
                $messages[] = 'Found: -- ' . $log->getTitle() . ' with ID ' . $log->ID . '  -- ... marking as NotCompleted as it has taken too long!.';
                $log->Status = 'NotCompleted';
                $log->Stopped = true;
                $log->HasErrors = true;
                $log->write();
            }
        }
        return $messages;
    }


}
