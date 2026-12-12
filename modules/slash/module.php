<?php
/**
 * The slash module: the fetch functions (see function_definition.php) and the view llms, which serves the
 * siteaccess's llms.txt and llms-full.txt (expslash.ini [LlmsTxtSettings], classes/expslashllmstxt.php).
 *
 *     /slash/llms        llms.txt, also at /llms.txt through the URL wildcard llms.txt
 *     /slash/llms/full   llms-full.txt, also at /llms-full.txt
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

$Module = array( 'name' => 'slash' );

$ViewList = array();

// No policy function: llms.txt is public wherever a siteaccess has a profile (site.ini [RoleSettings] PolicyOmitList[])
$ViewList['llms'] = array( 'script' => 'llms.php',
                           'params' => array( 'Variant' ),
                           'unordered_params' => array() );

$FunctionList = array();
