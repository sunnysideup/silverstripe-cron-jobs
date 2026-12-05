# Cron Jobs

[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-cron-jobs.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-cron-jobs)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-cron-jobs/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-cron-jobs/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-cron-jobs/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-cron-jobs?branch=master)

[![Latest Stable Version](https://poser.pugx.org/jq/version)](https://packagist.org/packages/jq)
[![License](https://poser.pugx.org/jq/license)](https://packagist.org/packages/jq)
[![Monthly Downloads](https://poser.pugx.org/jq/d/monthly)](https://packagist.org/packages/jq)

## TL;DR

Here is the quick intro to this module.

### why use this module?

This module is designed to help you run regular updates on your website when you want to run certain tasks with certain intervals as certain times.

For example, a nightly update of your website, or a weekly update of your website.

But you may also have an update that runs every 10 minutes, or every 60 minutes.

This module ensures they do not run at the same time.

### How to set this up?

### set up your recipe(s)

```php

use Sunnysideup\CronJobs\Recipes\SiteUpdateRecipeBaseClass;

class MySiteUpdateRecipe extends SiteUpdateRecipeBaseClass
{

    public const STEPS = [
        MyFirstSUpdateStep::class,
        MySecondUpdateStep::class,
    ];

    public function getType(): string
    {
        return 'MySiteUpdateRecipe';
    }

    public function getDescription(): string
    {
        return 'Does something really cool';
    }

    public function canRun(): bool
    {
        return true;
    }

    public function canRunHoursOfTheDay(): array 
    {
        return [0, 1, 2, 3];
        // OR
        // return []; // to always run
    }
    
    public function minIntervalInMinutesBetweenRuns(): int
    {
        return 10;
    }

    public function maxIntervalInMinutesBetweenRuns(): int 
    {
        return 60;
    }

    public function runEvenIfUpdatesAreStopped(): bool
    {
        return false;
    }
}


```

you can set up as many recipes as you like.

#### set up your steps

```php
use Sunnysideup\CronJobs\RecipeSteps\SiteUpdateRecipeStepBaseClass;

class MyFirstUpdateStep extends SiteUpdateRecipeStepBaseClass
{
    public function getType(): string
    {
        return 'First Step'
    }

    public function getDescription(): string
    {
        return 'Does a first step for something really cool.';
    }

    /**
     * when can this step run?
     */
    public function canRun(): bool
    {
        return Director::isLive();
    }

    /**
     * return the number of errors encountered. 
     */
    public function run(): int
    {
        $errors = 0;
        // do something
        return $errors;
    }

    /**
     * allows you to stop the process altogether if something went wrong.
     */
    public function allowNextStepToRun(): int
    {
        return true;
    }
}

```

#### set up the cron job to run it

```shell
* * * * * vendor/bin/sake dev/tasks/site-update-run > /dev/null 2>&1
```

### Outstanding issues (Silverstripe 6 review)

- src/Control/SiteUpdateController.php: runanalysis action has no CSRF token and class from URL is not restricted to runner subclasses (ADMIN only) - minor

## Requirements

See [composer.json](composer.json) for details.

### Suggested modules

See [composer.json](composer.json) for details.

## Installation

```shell
composer require jq
```

### Configuration

In the `_config` folder you will find the `cron-jobs.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

1. copy these `cron-jobs.yml.example` files into your
   `app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
2. remove the .example extension,
3. delete the lines you do not care about, and
4. adjust the configurations that you would like to use.

## Contributing

We welcome any contributions.
See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance

You can pay us to create an improved / adapted version of this module for your own projects.
Please contact us if you like to find out more: [www.sunnysideup.co.nz](https://www.sunnysideup.co.nz).
For example, we can write tests for this module.

## Author

Sunny Side Up Ltd.

## Looking for Silverstripe Modules?

To find other modules, please visit [ssmods.com](https://ssmods.com/).
