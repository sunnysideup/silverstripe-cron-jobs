<?php

namespace Sunnysideup\CronJobs\Control;

use SilverStripe\Control\HTTPResponse;
use Override;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ArrayData;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\Requirements;
use Sunnysideup\CronJobs\Admin\SiteUpdatesAdmin;
use Sunnysideup\CronJobs\Analysis\AnalysisBaseClass;
use Sunnysideup\CronJobs\Api\WorkOutWhatToRunNext;
use Sunnysideup\CronJobs\Model\Logs\Custom\SiteUpdateRunNext;
use Sunnysideup\CronJobs\Model\Logs\SiteUpdate;
use Sunnysideup\CronJobs\Model\Logs\SiteUpdateStep;
use Sunnysideup\CronJobs\Model\SiteUpdateConfig;
use Sunnysideup\CronJobs\Recipes\SiteUpdateRecipeBaseClass;
use Sunnysideup\CronJobs\RecipeSteps\SiteUpdateRecipeStepBaseClass;

class SiteUpdateController extends Controller
{
    protected $content = '';

    private static $url_segment = 'admin/site-update-review';

    private static $allowed_actions = [
        'index' => 'ADMIN',
        'runanalysis' => 'ADMIN',
        'runstep' => 'ADMIN',
        'runrecipe' => 'ADMIN',
        'startsiteupdates' => 'ADMIN',
        'stopsiteupdates' => 'ADMIN',
    ];

    private static $emergency_array = [
        [
            'Title' => 'Reset Updates (start again)',
            'Link' => '/dev/tasks/site-update-reset',
            'Description' => 'Mark as completed any updates that are currently running so that new ones can run.',
        ],
        [
            'Title' => 'Clear Cache: flush cache and check database',
            'Link' => '/?flush=1',
            'Description' => 'Flush any caches to update what the website shows (e.g. images).',
        ],
        [
            'Title' => 'Do now allow site updates',
            'Link' => 'stopsiteupdates',
            'Description' => 'Stop any updates from starting to run.',
        ],
        [
            'Title' => 'Allow site updates',
            'Link' => 'startsiteupdates',
            'Description' => 'Allow updates to run.',
        ],

    ];

    public function getContent()
    {
        return $this->content;
    }

    public function HasContent(): bool
    {
        return (bool) trim((string) $this->content);
    }

    public function runanalysis($request)
    {
        $this->content = $this->runClassFromRequest($request);

        return [];
    }

    public function runstep($request)
    {
        if ($failure = $this->checkSecurityToken($request)) {
            return $failure;
        }

        $this->runClassFromRequest($request);
        $link = Injector::inst()->get(SiteUpdatesAdmin::class)->getLinkForModelClass(SiteUpdateRunNext::class);
        return $this->redirect($link);
    }

    public function runrecipe($request)
    {
        if ($failure = $this->checkSecurityToken($request)) {
            return $failure;
        }

        $this->content = $this->runClassFromRequest($request);
        $link = Injector::inst()->get(SiteUpdatesAdmin::class)->getLinkForModelClass(SiteUpdateRunNext::class);
        return $this->redirect($link);
    }

    public function stopsiteupdates($request)
    {
        if ($failure = $this->checkSecurityToken($request)) {
            return $failure;
        }

        $this->setUpdatesOnOrOff(true);

        return [];
    }

    public function startsiteupdates($request)
    {
        if ($failure = $this->checkSecurityToken($request)) {
            return $failure;
        }

        $this->setUpdatesOnOrOff(false);

        return [];
    }


    /**
     * These actions change things and are triggered by a link: they need to carry a valid security token (CSRF).
     *
     * @return null|HTTPResponse null if all is fine
     */
    protected function checkSecurityToken(HTTPRequest $request)
    {
        if (Director::is_cli() || SecurityToken::inst()->checkRequest($request)) {
            return null;
        }

        return $this->httpError(400, 'Invalid or missing security token. Please go back and use the link on the review page.');
    }

    public function EmergencyLinks()
    {
        $array = $this->config()->get('emergency_array');
        $doSet = ArrayList::create();
        foreach ($array as $key => $item) {
            $link = $item['Link'];
            if (in_array($link, ['startsiteupdates', 'stopsiteupdates'], true)) {
                $link = SecurityToken::inst()->addToUrl($link);
            }

            $doSet->push(
                ArrayData::create([
                    'Title' => $item['Title'],
                    'Link' => $link,
                    'Description' => $item['Description'] ?? '',
                ])
            );
        }

        return $doSet;
    }

    public function AnalysisLinks()
    {
        return AnalysisBaseClass::my_child_links()->sort(['Title' => 'ASC']);
    }

    public function RecipeLinks()
    {
        return SiteUpdateRecipeBaseClass::my_child_links()->sort(['Title' => 'ASC']);
    }

    public function StepLinks()
    {
        return SiteUpdateRecipeStepBaseClass::my_child_links();
    }


    public function CurrentWebsite()
    {
        return Director::protocolAndHost();
    }

    public static function currently_running()
    {
        $al = ArrayList::create();
        foreach ([SiteUpdate::class, SiteUpdateStep::class] as $className) {
            $items = $className::get()->filter(['Stopped' => false]);
            foreach ($items as $item) {
                $al->push($item);
            }
        }

        return $al;
    }

    public static function running_next(): string
    {
        $recipe = WorkOutWhatToRunNext::get_next_recipe_to_run(false);
        if ($recipe) {
            return $recipe::inst()->getTitle();
        }

        return '';
    }

    public static function custom_running_next(): string
    {
        $runNowObj = SiteUpdateRunNext::get()
            ->sort(['ID' => 'DESC'])->first();
        if ($runNowObj) {
            return $runNowObj->getTitle();
        }

        return '';
    }

    public function CurrentlyRunning(): ArrayList
    {
        return self::currently_running();
    }

    public function RunningNext(): string
    {
        return self::running_next();
    }

    public function CustomRunNext(): string
    {
        return self::custom_running_next();
    }


    protected function getClassFromRequest(HTTPRequest $request): string
    {
        $escapedClass = $request->param('ID');
        $className = str_replace('-', '\\', $escapedClass);

        return class_exists($className) ? $className : '';
    }

    protected function runClassFromRequest($request)
    {
        $className = $this->getClassFromRequest($request);
        if ($className !== '' && $className !== '0') {
            return $className::run_me($request);
        }

        return $this->httpError(404, 'Could not find class ' . $request->param('ID'));
    }

    public function AllowSiteUpdatesRightNow(): bool
    {
        return ! (bool) SiteUpdateConfig::inst()->StopSiteUpdates;
    }

    protected function setUpdatesOnOrOff(?bool $on = true)
    {
        SiteUpdateConfig::inst()->StopSiteUpdates = $on;
        SiteUpdateConfig::inst()->write();
    }


    #[Override]
    protected function init()
    {
        if (! Permission::check('ADMIN')) {
            Security::permissionFailure($this);
        }

        Environment::increaseTimeLimitTo(1200);
        Environment::increaseMemoryLimitTo();
        parent::init();

        Requirements::clear();
    }

    #[Override]
    public function Link($action = null)
    {
        return Controller::join_links(
            Director::baseURL(),
            $this->config()->get('url_segment'),
            $action
        );
    }

    public static function my_link($action = null)
    {
        return self::singleton()->Link($action);
    }
}
