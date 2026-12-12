<?php
/**
 * File containing the expSlashFunctionCollection class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

if ( !class_exists( 'expSlashReleases' ) )
    require_once __DIR__ . '/../../classes/expslashreleases.php';

/**
 * The fetch functions of the slash module (see function_definition.php and expSlashReleases).
 */
class expSlashFunctionCollection
{
    public function fetchReleases( $packages = false )
    {
        return array( 'result' => expSlashReleases::fetch( is_array( $packages ) ? $packages : false ) );
    }

    public function fetchRelease( $package )
    {
        return array( 'result' => expSlashReleases::release( $package ) );
    }
}
