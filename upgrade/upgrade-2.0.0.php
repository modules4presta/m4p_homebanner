<?php

/**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

/**
 * Moves the settings of a 1.x installation to the current section layout and registers the stylesheet
 * hook; settings the section no longer uses are deleted.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_0_0($module): bool
{
    $title = (string) Configuration::get('M4P_HB_TITLE');
    if ($title !== '' && !Configuration::get('M4P_HB_TILE_1_TITLE')) {
        Configuration::updateValue('M4P_HB_TILE_1_TITLE', $title);
        Configuration::updateValue('M4P_HB_TILE_1_TEXT', (string) Configuration::get('M4P_HB_SUB'));
        Configuration::updateValue('M4P_HB_TILE_1_LINK_TEXT', trim((string) Configuration::get('M4P_HB_LINK_TEXT'), ' →'));
        Configuration::updateValue('M4P_HB_TILE_1_LINK_URL', (string) Configuration::get('M4P_HB_LINK_URL'));
        Configuration::updateValue('M4P_HB_TILE_1_AUDIENCE', 'all');
        Configuration::updateValue('M4P_HB_TITLE', '');
    }
    foreach (['ICON', 'SUB', 'LINK_TEXT', 'LINK_URL'] as $field) {
        Configuration::deleteByName('M4P_HB_' . $field);
    }
    $module->registerHook('actionFrontControllerSetMedia');

    return true;
}
