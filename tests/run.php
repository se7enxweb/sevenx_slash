<?php
/**
 * DB-less tests of sevenx_slash: the vote-state markers (SlashVoteState::apply, markedObjectIDs, objectIDs).
 * Run: php extension/sevenx_slash/tests/run.php   Exit 0 when every test passes.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */
require_once __DIR__ . '/../classes/slashvotestate.php';

$failed = 0;
$count = 0;
function slash_test( $name, $ok )
{
    global $failed, $count;
    $count++;
    if ( !$ok )
        $failed++;
    echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . "\n";
}

$widget = function ( $id )
{
    return "<form id=\"digg$id\"><!--sdg:$id:up--><a class=\"article-up\">up</a><!--/sdg--><a>comments</a>"
         . "<!--sdg:$id:dn--><a class=\"article-down\">down</a><!--/sdg--></form>";
};
$page = '<main>' . $widget( 11 ) . $widget( 22 ) . $widget( 11 ) . '</main>';

slash_test( 'markedObjectIDs finds each widget once', SlashVoteState::markedObjectIDs( $page ) === array( 11, 22 ) );
slash_test( 'markedObjectIDs of a page without widgets', SlashVoteState::markedObjectIDs( '<p>x</p>' ) === array() );

$none = SlashVoteState::apply( $page, array() );
slash_test( 'no votes: every widget votes up', substr_count( $none, 'article-up' ) === 3 && strpos( $none, 'article-down' ) === false );
slash_test( 'no markers are left', strpos( $none, '<!--sdg' ) === false && strpos( $none, '<!--/sdg' ) === false );
slash_test( 'the rest of the widget stays', substr_count( $none, '<a>comments</a>' ) === 3 );

$one = SlashVoteState::apply( $page, array( 22 ) );
slash_test( 'dugg story 22 shows undigg, the others vote up',
            substr_count( $one, 'article-up' ) === 2 && substr_count( $one, 'article-down' ) === 1
            && strpos( $one, '<form id="digg22"><a>comments</a><a class="article-down">' ) !== false );

$all = SlashVoteState::apply( $page, array( '11', 22 ) );
slash_test( 'ids as strings count', substr_count( $all, 'article-down' ) === 3 && strpos( $all, 'article-up' ) === false );

slash_test( 'markup without markers is returned unchanged', SlashVoteState::apply( '<p>plain</p>', array( 1 ) ) === '<p>plain</p>' );
slash_test( 'a non-string passes through', SlashVoteState::apply( null, array() ) === null );

slash_test( 'objectIDs: ids, pairs and junk', SlashVoteState::objectIDs( array( 5, '7', 0, -3, 'x', array( 4, 9 ), 5 ) ) === array( 5, 7 ) );

// whose votes a page shows (2026-12-13: an anonymous voter saw the vote-up arrow again after a reload)
slash_test( 'reader: a member by their object id', SlashVoteState::reader( true, 14, 'abcdef0123456789abcd' ) === array( 'user', 14 ) );
slash_test( 'reader: an anonymous reader with a session by the session id',
            SlashVoteState::reader( false, 10, 'b020294ca7e7323505b670ed80fbcaec' ) === array( 'session', 'b020294ca7e7323505b670ed80fbcaec' ) );
slash_test( 'reader: an anonymous reader without a session has no own votes', SlashVoteState::reader( false, 10, '' ) === null );
slash_test( 'reader: a session id that is not one is ignored', SlashVoteState::reader( false, 10, "x' OR 1=1 --" ) === null
            && SlashVoteState::reader( false, 10, 'short' ) === null );
slash_test( 'sessionDuggIDs: no session, no query', SlashVoteState::sessionDuggIDs( '', array( 11 ) ) === array() );
slash_test( 'an anonymous voter who dugg 22 gets its undigg form', SlashVoteState::apply( $page, array( 22 ) ) === str_replace(
    array( '<!--sdg:11:up-->', '<!--sdg:22:up--><a class="article-up">up</a><!--/sdg-->', '<!--sdg:22:dn-->', '<!--sdg:11:dn--><a class="article-down">down</a><!--/sdg-->', '<!--/sdg-->' ),
    array( '', '', '', '', '' ), $page ) );

echo "$count tests, $failed failed\n";
exit( $failed ? 1 : 0 );
