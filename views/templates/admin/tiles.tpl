{**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{assign var=kit_dir value="`$smarty.current_dir`/m4p-admin"}
<div class="m4p-hb-tiles" data-m4p-hb-tiles data-max="{$m4p_hb_tiles.max|intval}" data-lang="{$m4p_page.lang_id|intval}"
  data-i18n-untitled="{$m4p_hb_tiles.i18n.untitled|escape:'html':'UTF-8'}"
  data-i18n-tile="{$m4p_hb_tiles.i18n.tile|escape:'html':'UTF-8'}"
  data-i18n-count="{$m4p_hb_tiles.i18n.count|escape:'html':'UTF-8'}">
  <ol class="m4p-hb-tiles__list">
    {foreach $m4p_hb_tiles.tiles as $tile}
      <li class="m4p-hb-tiles__item" data-m4p-hb-tile="{$tile.id|intval}"{if !$tile.used} hidden{/if}>
        <fieldset class="m4p-hb-tiles__set"{if !$tile.used} disabled{/if} aria-labelledby="m4p-hb-tile-{$tile.id|intval}-label">
          <div class="m4p-hb-tiles__head">
            <button type="button" class="m4p-hb-tiles__toggle" aria-expanded="false" aria-controls="m4p-hb-tile-{$tile.id|intval}-body" data-m4p-hb-toggle>
              <svg class="m4p-icon m4p-hb-tiles__chevron" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
              <span class="m4p-hb-tiles__label" id="m4p-hb-tile-{$tile.id|intval}-label" data-m4p-hb-label>{$tile.label|escape:'html':'UTF-8'}</span>
              <span class="m4p-hb-tiles__name{if $tile.name == ''} is-empty{/if}" data-m4p-hb-name>{if $tile.name != ''}{$tile.name|escape:'html':'UTF-8'}{else}{$m4p_hb_tiles.i18n.untitled|escape:'html':'UTF-8'}{/if}</span>
              <span class="m4p-hb-tiles__who" data-m4p-hb-who>{$tile.who|escape:'html':'UTF-8'}</span>
              <span class="m4p-hb-tiles__changed" data-m4p-changes-of="m4p-hb-tile-{$tile.id|intval}-body" hidden>{$m4p_hb_tiles.i18n.changed|escape:'html':'UTF-8'}</span>
            </button>
            <div class="m4p-hb-tiles__actions">
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-hb-move="up" aria-label="{$m4p_hb_tiles.i18n.up|escape:'html':'UTF-8'}" title="{$m4p_hb_tiles.i18n.up|escape:'html':'UTF-8'}"><svg class="m4p-icon m4p-hb-tiles__up" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-hb-move="down" aria-label="{$m4p_hb_tiles.i18n.down|escape:'html':'UTF-8'}" title="{$m4p_hb_tiles.i18n.down|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
              <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon m4p-btn--danger" data-m4p-hb-remove aria-label="{$m4p_hb_tiles.i18n.remove|escape:'html':'UTF-8'}" title="{$m4p_hb_tiles.i18n.remove|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-x"/></svg></button>
            </div>
          </div>
          <div class="m4p-hb-tiles__fields" id="m4p-hb-tile-{$tile.id|intval}-body" data-m4p-hb-body hidden>
            {foreach $tile.fields as $field}
              {include file="`$kit_dir`/field.tpl" field=$field page=$m4p_page layout='fields'}
            {/foreach}
          </div>
        </fieldset>
      </li>
    {/foreach}
  </ol>
  <div class="m4p-hb-tiles__foot">
    <button type="button" class="m4p-btn" data-m4p-hb-add><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-plus"/></svg> {$m4p_hb_tiles.i18n.add|escape:'html':'UTF-8'}</button>
    <span class="m4p-hb-tiles__count" data-m4p-hb-count aria-live="polite"></span>
  </div>
  <div data-m4p-field hidden><input type="text" name="{$m4p_hb_tiles.order_name|escape:'html':'UTF-8'}" value="{$m4p_hb_tiles.order|escape:'html':'UTF-8'}" data-m4p-hb-order tabindex="-1" aria-hidden="true"></div>
</div>
