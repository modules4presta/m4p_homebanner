<?php

/**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The starting banner of a fresh install: a photo banner leading to the best sellers and two
 * link tiles. A shop that already has a banner title or tiles keeps everything it has.
 */
class M4pHomebannerSeed
{
    /** Texts per language: Polish for a Polish language, English for every other one. */
    private const TEXTS = [
        'pl' => [
            'M4P_HB_SECTION_TITLE' => 'Polecamy',
            'M4P_HB_KICKER' => 'Bestsellery',
            'M4P_HB_TITLE' => 'Produkty, które klienci zamawiają najczęściej',
            'M4P_HB_TEXT' => 'Lista bestsellerów odświeża się sama na podstawie zamówień.',
            'M4P_HB_CTA_TEXT' => 'Zobacz bestsellery',
            'M4P_HB_TILE_1_TITLE' => 'Listy zakupowe',
            'M4P_HB_TILE_1_TEXT' => 'Zapisuj produkty na listach i wracaj do nich przy kolejnych zamówieniach.',
            'M4P_HB_TILE_1_LINK_TEXT' => 'Moje listy',
            'M4P_HB_TILE_2_TITLE' => 'Historia zamówień',
            'M4P_HB_TILE_2_TEXT' => 'Wcześniejsze zamówienie powtórzysz jednym kliknięciem z historii na koncie.',
            'M4P_HB_TILE_2_LINK_TEXT' => 'Moje zamówienia',
            'M4P_HB_TILE_3_TITLE' => 'Pytania o zamówienie',
            'M4P_HB_TILE_3_TEXT' => 'Napisz albo zadzwoń, a pomożemy dobrać produkty i termin dostawy.',
            'M4P_HB_TILE_3_LINK_TEXT' => 'Kontakt',
        ],
        'en' => [
            'M4P_HB_SECTION_TITLE' => 'Recommended',
            'M4P_HB_KICKER' => 'Best sellers',
            'M4P_HB_TITLE' => 'The products customers order most often',
            'M4P_HB_TEXT' => 'The best seller list updates itself from the orders.',
            'M4P_HB_CTA_TEXT' => 'See the best sellers',
            'M4P_HB_TILE_1_TITLE' => 'Shopping lists',
            'M4P_HB_TILE_1_TEXT' => 'Save products to lists and come back to them with every order.',
            'M4P_HB_TILE_1_LINK_TEXT' => 'My lists',
            'M4P_HB_TILE_2_TITLE' => 'Order history',
            'M4P_HB_TILE_2_TEXT' => 'Repeat an earlier order with one click from the history in your account.',
            'M4P_HB_TILE_2_LINK_TEXT' => 'My orders',
            'M4P_HB_TILE_3_TITLE' => 'Questions about an order',
            'M4P_HB_TILE_3_TEXT' => 'Write or call and we will help you choose products and a delivery date.',
            'M4P_HB_TILE_3_LINK_TEXT' => 'Contact',
        ],
    ];

    /** Tile settings that are the same in every language. */
    private const TILE_SETTINGS = [
        1 => ['AUDIENCE' => 'all', 'VIEW' => 'both', 'DARK' => 0],
        2 => ['AUDIENCE' => 'all', 'VIEW' => 'both', 'DARK' => 1],
        3 => ['AUDIENCE' => 'all', 'VIEW' => 'both', 'DARK' => 0],
    ];

    /** @return bool false when a setting could not be saved */
    public static function run(M4p_Homebanner $module): bool
    {
        $idDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        if (
            trim((string) Configuration::get('M4P_HB_TITLE', $idDefault)) !== ''
            || trim((string) Configuration::get('M4P_HB_TILE_1_TITLE', $idDefault)) !== ''
        ) {
            return true;
        }

        $link = Context::getContext()->link;
        $values = [];
        foreach (Language::getLanguages(false) as $language) {
            $idLang = (int) $language['id_lang'];
            foreach (self::TEXTS[$language['iso_code'] === 'pl' ? 'pl' : 'en'] as $key => $text) {
                $values[$key][$idLang] = $text;
            }
            $values['M4P_HB_CTA_URL'][$idLang] = self::path($link->getPageLink('best-sales', true, $idLang));
            $values['M4P_HB_TILE_1_LINK_URL'][$idLang] = self::path(Module::isEnabled('blockwishlist')
                ? $link->getModuleLink('blockwishlist', 'lists', [], true, $idLang)
                : $link->getPageLink('my-account', true, $idLang));
            $values['M4P_HB_TILE_2_LINK_URL'][$idLang] = self::path($link->getPageLink('history', true, $idLang));
            $values['M4P_HB_TILE_3_LINK_URL'][$idLang] = self::path($link->getPageLink('contact', true, $idLang));
        }
        $values['M4P_HB_TILES'] = count(self::TILE_SETTINGS);
        foreach (self::TILE_SETTINGS as $tile => $settings) {
            foreach ($settings as $field => $value) {
                $values["M4P_HB_TILE_{$tile}_{$field}"] = $value;
            }
        }

        foreach ($values as $key => $value) {
            if (!Configuration::updateValue($key, $value)) {
                return false;
            }
        }

        $image = $module->writeImage(__DIR__ . '/../views/img/seed/banner.jpg');

        return $image === '' || Configuration::updateValue('M4P_HB_IMAGE', $image);
    }

    /**
     * The address from the shop root without the domain, e.g. "/en/best-sellers"; the module adds the shop
     * address when it shows the link.
     */
    private static function path(string $url): string
    {
        $parts = parse_url($url);
        $path = (string) ($parts['path'] ?? '/');
        $shop = Context::getContext()->shop;
        $root = rtrim($shop->physical_uri . $shop->virtual_uri, '/');
        if ($root !== '' && strpos($path, $root . '/') === 0) {
            $path = substr($path, strlen($root));
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
