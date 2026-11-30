{if !empty($journalPartnerships)}
{literal}
<style>
.journal-partnerships {
  margin-block: clamp(1.75rem, 4vw, 3rem);
}
.journal-partnerships__title {
  margin: 0 0 0.875rem;
  font: 700 clamp(1.25rem, 2vw, 1.65rem)/1.25 var(--pim2-font, system-ui);
}
.journal-partnerships .journal-partnerships__list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr));
  gap: 0.75rem;
  margin: 0;
  padding: 0;
  list-style: none;
}
.journal-partnerships__item {
  display: flex;
  align-items: center;
  gap: 0.875rem;
  min-width: 0;
  padding: 0.875rem 1rem;
  border: 1px solid var(--pim2-line, #e3e7ed);
  border-radius: var(--pim2-radius, 8px);
  background: var(--pim2-bg, #fff);
}
.journal-partnerships__logo {
  flex: 0 0 3rem;
  width: 3rem;
  height: 3rem;
  object-fit: contain;
}
.journal-partnerships__item > div {
  min-width: 0;
  overflow-wrap: anywhere;
}
.journal-partnerships .journal-partnerships__name {
  margin: 0;
  font-size: 1rem;
  line-height: 1.5;
}
.journal-partnerships a {
  display: inline-block;
  padding-block: 0.125rem;
  color: var(--pim2-accent, #a91d22);
  text-decoration: underline;
  text-underline-offset: 0.2em;
}
.journal-partnerships .journal-partnerships__journal {
  color: var(--pim2-muted, #5b6575);
  font-size: 0.875rem;
  line-height: 1.5;
}
</style>
{/literal}
<section class="journal-partnerships{if !empty($partnershipContainer)} {$partnershipContainer|escape}{/if}" aria-labelledby="journal-partnerships-title">
  <h2 class="journal-partnerships__title" id="journal-partnerships-title">Institutional Partners</h2>
  <ul class="journal-partnerships__list">
    {foreach from=$journalPartnerships item=partner}
      <li class="journal-partnerships__item">
        {if $partner.logoUrl}
          <img class="journal-partnerships__logo" src="{$partner.logoUrl|escape}" alt="" width="48" height="48" loading="lazy" decoding="async">
        {/if}
        <div>
          <h3 class="journal-partnerships__name">
            {if $partner.url}
              <a href="{$partner.url|escape}">{$partner.name|escape}</a>
            {else}
              {$partner.name|escape}
            {/if}
          </h3>
          {if !empty($showPartnerJournal)}
            <a class="journal-partnerships__journal" href="{url journal=$partner.journalPath page="index"}">{$partner.journalName|escape}</a>
          {/if}
        </div>
      </li>
    {/foreach}
  </ul>
</section>
{/if}
