<?php

/**
 * @file pages/index/IndexHandler.php
 *
 * Copyright (c) 2014-2021 Simon Fraser University
 * Copyright (c) 2003-2021 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class IndexHandler
 *
 * @ingroup pages_index
 *
 * @brief Handle site index requests.
 */

namespace APP\pages\index;

use APP\core\Application;
use APP\facades\Repo;
use APP\journal\JournalDAO;
use APP\observers\events\UsageEvent;
use APP\pages\issue\IssueHandler;
use APP\statistics\PortalVisitorCounter;
use APP\template\TemplateManager;
use PKP\config\Config;
use PKP\db\DAORegistry;
use PKP\pages\index\PKPIndexHandler;
use PKP\security\Validation;

class IndexHandler extends PKPIndexHandler
{
    //
    // Public handler operations
    //
    /**
     * If no journal is selected, display list of journals.
     * Otherwise, display the index page for the selected journal.
     *
     * @param array $args
     * @param \APP\core\Request $request
     */
    public function index($args, $request)
    {
        $this->validate(null, $request);
        $journal = $request->getJournal();

        if (!$journal) {
            $hasNoContexts = null; // Avoid scrutinizer warnings
            $journal = $this->getTargetContext($request, $hasNoContexts);
            if ($journal) {
                // There's a target context but no journal in the current request. Redirect.
                $request->redirect($journal->getPath());
            }
            if ($hasNoContexts && Validation::isSiteAdmin()) {
                // No contexts created, and this is the admin.
                $request->redirect(null, 'admin', 'contexts');
            }
        }

        $this->setupTemplate($request);
        $router = $request->getRouter();
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign([
            'highlights' => $this->getHighlights($journal),
        ]);

        $this->_setupAnnouncements($journal ?? $request->getSite(), $templateMgr);
        if ($journal) {
            // Assign header and content for home page
            $templateMgr->assign([
                'journalPartnerships' => $this->getJournalPartnerships([$journal], $request->getBaseUrl()),
                'additionalHomeContent' => $journal->getLocalizedData('additionalHomeContent'),
                'homepageImage' => $journal->getLocalizedData('homepageImage'),
                'homepageImageAltText' => $journal->getLocalizedData('homepageImageAltText'),
                'journalDescription' => $journal->getLocalizedData('description'),
            ]);

            $issue = Repo::issue()->getCurrent($journal->getId(), true);
            if (isset($issue) && $journal->getData('publishingMode') != \APP\journal\Journal::PUBLISHING_MODE_NONE) {
                // The current issue TOC/cover page should be displayed below the custom home page.
                IssueHandler::_setupIssueTemplate($request, $issue);
            }

            $templateMgr->display('frontend/pages/indexJournal.tpl');
            event(new UsageEvent(Application::ASSOC_TYPE_JOURNAL, $journal));
            return;
        } else {
            $journalDao = DAORegistry::getDAO('JournalDAO'); /** @var JournalDAO $journalDao */
            $site = $request->getSite();

            if ($site->getRedirect() && ($journal = $journalDao->getById($site->getRedirect())) != null) {
                $request->redirect($journal->getPath());
            }

            $journals = $journalDao->getAll(true)->toArray();
            $templateMgr->assign([
                'pageTitleTranslated' => $site->getLocalizedTitle(),
                'portalHome' => true,
                'about' => $site->getLocalizedAbout(),
                'journalFilesPath' => $request->getBaseUrl() . '/' . Config::getVar('files', 'public_files_dir') . '/journals/',
                'journals' => $journals,
                'journalPartnerships' => $this->getJournalPartnerships($journals, $request->getBaseUrl()),
                'site' => $site,
            ]);
            $templateMgr->setCacheability(TemplateManager::CACHEABILITY_PUBLIC);
            $templateMgr->display('frontend/pages/indexSite.tpl');
        }
    }

    public function portalVisitors($args, $request): void
    {
        if ($request->getJournal()) {
            http_response_code(404);
            return;
        }
        PortalVisitorCounter::respond((string) Config::getVar('files', 'files_dir'), $request->getBaseUrl());
    }

    /**
     * Return public partners for the journals on this page.
     * The data file lives with OJS uploads so it survives code deployments.
     */
    private function getJournalPartnerships($journals, $baseUrl): array
    {
        $filesDir = Config::getVar('files', 'files_dir');
        if (!$filesDir) {
            return [];
        }

        $file = rtrim($filesDir, '/\\') . '/journal-partnerships.json';
        $json = is_file($file) && is_readable($file) ? @file_get_contents($file) : false;
        $byJournal = $json === false ? null : json_decode($json, true);
        if (!is_array($byJournal)) {
            return [];
        }

        $logoDir = rtrim(Config::getVar('files', 'public_files_dir', 'public'), '/\\') . '/partnerships/';
        $partnerships = [];
        foreach ($journals as $journal) {
            $path = $journal->getPath();
            $entries = $byJournal[$path] ?? null;
            if (!is_array($entries)) {
                continue;
            }

            foreach ($entries as $entry) {
                $name = $entry['name'] ?? null;
                if (!is_string($name) || trim($name) === '') {
                    continue;
                }

                $url = $entry['url'] ?? null;
                $hasUrl = is_string($url) && stripos($url, 'https://') === 0 && filter_var($url, FILTER_VALIDATE_URL);
                $logo = $entry['logo'] ?? null;
                $hasLogo = is_string($logo)
                    && preg_match('/\A[a-z0-9][a-z0-9._-]*\.(?:avif|webp|png|jpe?g)\z/i', $logo)
                    && is_file($logoDir . $logo);

                $partnerships[] = [
                    'name' => trim($name),
                    'url' => $hasUrl ? $url : null,
                    'logoUrl' => $hasLogo ? $baseUrl . '/' . ltrim($logoDir, '/') . $logo : null,
                    'journalPath' => $path,
                    'journalName' => $journal->getLocalizedName(),
                ];
            }
        }

        return $partnerships;
    }
}
