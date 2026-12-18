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
 * The number of tiles becomes a setting (one to eight); a shop from an earlier version keeps its three tiles.
 */
function upgrade_module_2_3_0($module): bool
{
    if (Configuration::hasKey('M4P_HB_TILES')) {
        return true;
    }

    return Configuration::updateValue('M4P_HB_TILES', 3);
}
