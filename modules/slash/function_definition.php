<?php
/**
 * Fetch functions of the slash module.
 *
 *     fetch( 'slash', 'releases', hash() )                                  every package in expslash.ini
 *     fetch( 'slash', 'releases', hash( 'packages', array( 'se7enxweb/slash', 'se7enxweb/sevenx_slash' ) ) )
 *     fetch( 'slash', 'release', hash( 'package', 'se7enxweb/slash' ) )      one package, false when not found
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

// the extension can be active for some siteaccesses only, where the autoload array may not list its classes
if ( !class_exists( 'expSlashFunctionCollection' ) )
    require_once __DIR__ . '/expslashfunctioncollection.php';

$FunctionList = array();

$FunctionList['releases'] = array( 'name' => 'releases',
                                   'operation_types' => array( 'read' ),
                                   'call_method' => array( 'class' => 'expSlashFunctionCollection',
                                                           'method' => 'fetchReleases' ),
                                   'parameter_type' => 'standard',
                                   'parameters' => array( array( 'name' => 'packages',
                                                                 'type' => 'array',
                                                                 'required' => false,
                                                                 'default' => false ) ) );

$FunctionList['release'] = array( 'name' => 'release',
                                  'operation_types' => array( 'read' ),
                                  'call_method' => array( 'class' => 'expSlashFunctionCollection',
                                                          'method' => 'fetchRelease' ),
                                  'parameter_type' => 'standard',
                                  'parameters' => array( array( 'name' => 'package',
                                                                'type' => 'string',
                                                                'required' => true,
                                                                'default' => '' ) ) );
