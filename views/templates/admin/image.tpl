{**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="m4p-field m4p-field--wide" data-m4p-field>
  <span class="m4p-label" id="m4p-hb-image-label">{l s='Photo' d='Modules.M4phomebanner.Admin'}</span>
  <div class="m4p-upload{if !$m4p_hb_image.url} m4p-upload--empty{/if}">
    <div class="m4p-upload__thumb m4p-hb-image__thumb">{if $m4p_hb_image.url}<img src="{$m4p_hb_image.url|escape:'html':'UTF-8'}" alt="" loading="lazy">{else}<svg class="m4p-icon m4p-icon--lg" aria-hidden="true" focusable="false"><use href="#m4pi-image"/></svg>{/if}</div>
    <div class="m4p-upload__meta">
      <span class="m4p-upload__name">{if $m4p_hb_image.url}{l s='Current photo' d='Modules.M4phomebanner.Admin'}{else}{l s='No photo' d='Modules.M4phomebanner.Admin'}{/if}</span>
      <span class="m4p-upload__info">{if !$m4p_hb_image.url}{l s='The banner shows on a plain background.' d='Modules.M4phomebanner.Admin'}{/if}</span>
    </div>
    <div class="m4p-upload__actions">
      <label class="m4p-btn m4p-btn--sm"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-upload"/></svg> {if $m4p_hb_image.url}{l s='Change' d='Modules.M4phomebanner.Admin'}{else}{l s='Choose a file' d='Modules.M4phomebanner.Admin'}{/if}<input class="m4p-sr" type="file" name="M4P_HB_IMAGE" accept="image/jpeg,image/png,image/webp" aria-labelledby="m4p-hb-image-label" aria-describedby="m4p-hb-image-help"></label>
    </div>
  </div>
  <p class="m4p-help" id="m4p-hb-image-help">{l s='JPG, PNG or WEBP up to 8 MB, landscape 21:9 or wider. Keep the subject on the right – the text sits on the left part.' d='Modules.M4phomebanner.Admin'}</p>
</div>
