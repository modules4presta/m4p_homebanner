{**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<section class="m4p-hb"{if $m4p_hb.section_title} aria-labelledby="m4p-hb-title"{/if}>
  {if $m4p_hb.section_title}
    <h2 class="m4p-hb__heading" id="m4p-hb-title">{$m4p_hb.section_title|escape:'html':'UTF-8'}</h2>
  {/if}
  <div class="m4p-hb__grid">
    {if $m4p_hb.title}
      <a class="m4p-hb__big" href="{$m4p_hb.cta_url|escape:'html':'UTF-8'}">
        <span class="m4p-hb__media">
          {if $m4p_hb.image}
            <picture>
              {if isset($m4p_hb.image.avif)}<source srcset="{$m4p_hb.image.avif|escape:'html':'UTF-8'}" type="image/avif">{/if}
              {if isset($m4p_hb.image.webp)}<source srcset="{$m4p_hb.image.webp|escape:'html':'UTF-8'}" type="image/webp">{/if}
              <img src="{$m4p_hb.image.src|escape:'html':'UTF-8'}" width="2048" height="878" alt="" loading="lazy">
            </picture>
          {/if}
        </span>
        <span class="m4p-hb__caption">
          {if $m4p_hb.kicker}<span class="m4p-hb__kicker">{$m4p_hb.kicker|escape:'html':'UTF-8'}</span>{/if}
          <span class="m4p-hb__title">{$m4p_hb.title|escape:'html':'UTF-8'}</span>
          {if $m4p_hb.text}<span class="m4p-hb__text">{$m4p_hb.text|escape:'html':'UTF-8'}</span>{/if}
          {if $m4p_hb.cta_text}
            <span class="m4p-hb__cta btn btn-lg">
              {$m4p_hb.cta_text|escape:'html':'UTF-8'}
              <svg class="m4p-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </span>
          {/if}
        </span>
      </a>
    {/if}
    {foreach from=$m4p_hb.tiles item=tile}
      <a class="m4p-hb__tile{if $tile.dark} m4p-hb__tile--dark{/if}{if $tile.layout} {$tile.layout|escape:'html':'UTF-8'}{/if}" href="{$tile.link_url|escape:'html':'UTF-8'}"{if $tile.placement} data-cta-placement="{$tile.placement|escape:'html':'UTF-8'}" data-cta-kind="banner" data-cta-trigger="static"{/if}>
        <span class="m4p-hb__tile-body">
          <span class="m4p-hb__tile-title">{$tile.title|escape:'html':'UTF-8'}</span>
          {if $tile.text}<span class="m4p-hb__tile-text">{$tile.text|escape:'html':'UTF-8'}</span>{/if}
        </span>
        <span class="m4p-hb__tile-link">
          {if $tile.link_text}<span>{$tile.link_text|escape:'html':'UTF-8'}</span>{/if}
          <svg class="m4p-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </span>
      </a>
    {/foreach}
  </div>
</section>
