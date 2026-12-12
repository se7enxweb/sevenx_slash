<?php
/**
 * Template operators of sevenx_slash.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

$eZTemplateOperatorArray = array();
$eZTemplateOperatorArray[] = array( 'script' => 'extension/sevenx_slash/autoloads/slashtemplateoperators.php',
                                    'class' => 'SlashTemplateOperators',
                                    'operator_names' => array( 'slash_digg_counts', 'slash_vote_state', 'slash_i18n' ) );
