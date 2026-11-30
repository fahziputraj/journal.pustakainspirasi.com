{**
 * Copyright (c) 2014-2021 Simon Fraser University
 * Copyright (c) 2003-2021 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * Issue breadcrumb for the Pustaka Minang theme.
 *}
<nav class="cmp_breadcrumbs" role="navigation" aria-label="{translate key="navigation.breadcrumbLabel"}">
	<ol>
		<li>
			<a href="{url page="index" router=PKP\core\PKPApplication::ROUTE_PAGE}">
				{translate key="common.homepageNavigationLabel"}
			</a>
			<span class="separator">{translate key="navigation.breadcrumbSeparator"}</span>
		</li>
		<li>
			{if $pimIssueNav|default:'' == 'current'}
				<span>{translate key="journal.currentIssue"}</span>
			{else}
				<a href="{url router=PKP\core\PKPApplication::ROUTE_PAGE page="issue" op="archive"}">
					{translate key="navigation.archives"}
				</a>
			{/if}
			<span class="separator">{translate key="navigation.breadcrumbSeparator"}</span>
		</li>
		<li class="current" aria-current="page">
			<span>
				{if $currentTitleKey|default:''}
					{translate key=$currentTitleKey}
				{else}
					{$currentTitle|escape}
				{/if}
			</span>
		</li>
	</ol>
</nav>
