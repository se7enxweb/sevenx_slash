<?php
/**
 * File containing the SlashTemplateOperators class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * slash_digg_counts: $nodes|slash_digg_counts() gives object id => digg count for a whole story list in one query.
 * slash_vote_state:  $module_result.content|slash_vote_state() keeps the vote form that fits the current reader
 *                    (see SlashVoteState). Used by the pagelayout, outside every cache-block.
 * slash_i18n:        'Text'|slash_i18n( 'sevenx_slash/releases', 'ger-DE', hash( '%version', $v ) ) translates into the
 *                    language given ('' = the siteaccess locale, as i18n does); see SlashI18n.
 */
if ( !class_exists( 'SlashVoteState' ) )
    require_once __DIR__ . '/../classes/slashvotestate.php';
if ( !class_exists( 'SlashI18n' ) )
    require_once __DIR__ . '/../classes/slashi18n.php';

class SlashTemplateOperators
{
    public function operatorList()
    {
        return array( 'slash_digg_counts', 'slash_vote_state', 'slash_i18n' );
    }

    public function namedParameterPerOperator()
    {
        return true;
    }

    public function namedParameterList()
    {
        return array( 'slash_digg_counts' => array(), 'slash_vote_state' => array(),
                      'slash_i18n' => array( 'context' => array( 'type' => 'string', 'required' => true, 'default' => '' ),
                                             'language' => array( 'type' => 'string', 'required' => false, 'default' => '' ),
                                             'arguments' => array( 'type' => 'array', 'required' => false, 'default' => array() ) ) );
    }

    public function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        switch ( $operatorName )
        {
            case 'slash_digg_counts':
                $operatorValue = SlashVoteState::diggCounts( is_array( $operatorValue ) ? $operatorValue : array() );
                break;
            case 'slash_vote_state':
                $operatorValue = SlashVoteState::applyForCurrentUser( $operatorValue );
                break;
            case 'slash_i18n':
                $operatorValue = SlashI18n::tr( $namedParameters['context'], (string)$operatorValue, (string)$namedParameters['language'],
                                                is_array( $namedParameters['arguments'] ) ? $namedParameters['arguments'] : array() );
                break;
        }
    }
}
