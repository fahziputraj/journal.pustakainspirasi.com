<?php
/**
 * Journal menu and issue breadcrumb use the same section. An issue without a cover falls back to
 * the journal's own homepage image.
 * Usage: php tools/qa/issue-nav.php
 */
$root = dirname(__DIR__, 2);
require $root . '/lib/pkp/lib/vendor/smarty/smarty/libs/Smarty.class.php';

class IssueNavEnvironment
{
    public static $request;
    public static $current;

    public static function get() { return new self(); }
    public function getRequest() { return self::$request; }
    public static function issue() { return new self(); }
    public function getCurrent($contextId, $published) { return self::$current; }
}
class IssueNavThemeBase {}
class IssueNavRouter { public const ROUTE_PAGE = 1; }
class_alias(IssueNavEnvironment::class, 'APP\core\Application');
class_alias(IssueNavEnvironment::class, 'APP\facades\Repo');
class_alias(IssueNavThemeBase::class, 'PKP\plugins\ThemePlugin');
require $root . '/plugins/themes/pustakaMinang/PustakaMinangThemePlugin.php';

$fail = function ($m) { fwrite(STDERR, "FAIL $m\n"); exit(1); };
$snippet = function ($file, $name) use ($root, $fail) {
    $src = file_get_contents($root . '/plugins/themes/pustakaMinang/templates/frontend/' . $file);
    if (!preg_match('/\{\* ' . $name . ':start.*?\{\* ' . $name . ':end \*\}/s', $src, $m)) $fail("$name markers not found in $file");
    return $m[0];
};
$render = function ($src, array $vars) {
    $dir = sys_get_temp_dir() . '/pim-theme-qa';
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $s = new Smarty();
    $s->setCompileDir($dir);
    $s->registerPlugin('function', 'url', fn ($p) => '/mbj/' . ($p['page'] ?? '') . '/' . ($p['op'] ?? ''));
    $s->registerPlugin('function', 'translate', fn ($p) => [
        'common.homepageNavigationLabel' => 'Home',
        'journal.currentIssue' => 'Current Issue',
        'navigation.archives' => 'Archives',
    ][$p['key']] ?? $p['key']);
    $s->registerClass('PKP\core\PKPApplication', IssueNavRouter::class);
    $s->assign($vars);
    return $s->fetch('string:' . $src);
};
$issue = fn ($id) => new class($id) { public function __construct(private int $id) {} public function getId() { return $this->id; } };
$nav = $snippet('components/header.tpl', 'pim-issue-nav');
$breadcrumb = file_get_contents($root . '/plugins/themes/pustakaMinang/templates/frontend/components/breadcrumbs_issue.tpl');
$theme = new APP\plugins\themes\pustakaMinang\PustakaMinangThemePlugin();
$active = function ($html) { preg_match_all('/class="is-active"><i class="fas fa-[\w-]+"><\/i> ([\w ]+)</', $html, $m); return $m[1]; };
$cases = [
    'redirected current issue' => ['issue', 'view', $issue(13), $issue(13), ['Current Issue'], '<span>Current Issue</span>'],
    'older issue' => ['issue', 'view', $issue(9), $issue(13), ['Archives'], 'href="/mbj/issue/archive"'],
    'issue without a designated current issue' => ['issue', 'view', $issue(9), null, ['Archives'], 'href="/mbj/issue/archive"'],
    'archive page' => ['issue', 'archive', null, $issue(13), ['Archives'], null],
    'no current issue' => ['issue', 'current', null, null, ['Current Issue'], '<span>Current Issue</span>'],
    'home page' => ['index', 'index', null, null, [], null],
];
foreach ($cases as $label => [$page, $op, $viewed, $current, $want, $crumb]) {
    IssueNavEnvironment::$request = new class($page, $op) {
        public function __construct(private string $page, private string $op) {}
        public function getRequestedPage() { return $this->page; }
        public function getRequestedOp() { return $this->op; }
        public function getContext() { return new class { public function getId() { return 1; } }; }
    };
    IssueNavEnvironment::$current = $current;
    $template = new Smarty();
    $template->assign('issue', $viewed);
    $theme->prepareIssueNav('TemplateManager::display', [$template]);
    $vars = ['pimIssueNav' => $template->getTemplateVars('pimIssueNav'), 'currentTitle' => 'Volume & Issue'];
    $got = $active($render($nav, $vars));
    if ($got !== $want) $fail("$label: active " . json_encode($got) . ', want ' . json_encode($want));
    if ($crumb) {
        $html = $render($breadcrumb, $vars);
        if (!str_contains($html, $crumb) || !str_contains($html, 'Volume &amp; Issue')) {
            $fail("$label: issue breadcrumb did not match the menu.");
        }
    }
}
$cover = $snippet('pages/indexJournal.tpl', 'pim-fallback-cover') . '{$pimFallbackCover}';
$journal = fn ($img) => new class($img) { public function __construct(private $img) {} public function getLocalizedData($k) { return $k === 'homepageImage' ? $this->img : null; } };
$with = $render($cover, ['currentJournal' => $journal(['uploadName' => 'homepageImage_en.png']), 'publicFilesDir' => '/public/journals/1', 'baseUrl' => 'https://j.test']);
if (trim($with) !== '/public/journals/1/homepageImage_en.png') $fail('fallback uses the journal homepage image, got ' . trim($with));
$without = $render($cover, ['currentJournal' => $journal(null), 'publicFilesDir' => '/public/journals/1', 'baseUrl' => 'https://j.test']);
if (trim($without) !== 'https://j.test/default_journal_issue_cover.png') $fail('no journal image keeps the site default, got ' . trim($without));
echo "PASS: Current Issue and Archives agree between the menu and breadcrumb; covers fall back to the journal image.\n";
