<?php
/**
 * File containing the SlashVoteState class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * Vote counts of a whole story list in one query, and the reader's own vote state applied after the page was built.
 *
 * Why: a story list asked the database twice per story for its vote count (the vote attribute, then the count) and
 * once more for whether the reader had voted, so a signed-in front page ran 500+ queries and could never be cached,
 * because the vote buttons differed per member. Now:
 *
 * - diggCounts() returns the digg count of every story of a list with one query (the same numbers as
 *   fetch( 'contextual', 'collected_digg_info_count_list' )[0], option 0 of the vote attribute);
 * - the vote widget writes both of its forms, each between markers
 *       <!--sdg:<object id>:up--> ... <!--/sdg-->   (the reader has not dugg the story: vote up)
 *       <!--sdg:<object id>:dn--> ... <!--/sdg-->   (the reader dugg it: undigg)
 *   so story lists and lines are the same for every member with the same roles and can be kept in cache-blocks;
 * - the pagelayout passes the module result through apply() (operator slash_vote_state), which keeps the form that
 *   fits the current reader: one query for the stories on the page, nothing cached per member.
 *
 * Anonymous readers always get the vote-up form, as before (their votes are told apart by session).
 */
class SlashVoteState
{
    /** Option 0 of the vote attribute is a digg; an undigg overwrites the member's vote with option 1. */
    const OPTION_DIGG = 0;

    /** The class attribute identifier of the vote (ezdiggboxoption) in the story classes. */
    const ATTRIBUTE_IDENTIFIER = 'diggs';

    const MARKER_PATTERN = '#<!--sdg:(\d+):(up|dn)-->(.*?)<!--/sdg-->#s';

    /**
     * The digg count of each object, 0 for objects without votes.
     *
     * @param array $items content nodes, content objects or object ids
     * @return int[] object id => count
     */
    public static function diggCounts( array $items )
    {
        $ids = self::objectIDs( $items );
        if ( !$ids )
            return array();
        $counts = array_fill_keys( $ids, 0 );
        $db = eZDB::instance();
        $in = implode( ',', $ids );
        $identifier = $db->escapeString( self::ATTRIBUTE_IDENTIFIER );
        $rows = $db->arrayQuery(
            "SELECT c.contentobject_id AS object_id, COUNT( a.id ) AS count
               FROM digginfocollection c, digginfocollection_attribute a
              WHERE a.informationcollection_id = c.id
                AND c.contentobject_id IN ( $in )
                AND a.data_int = " . self::OPTION_DIGG . "
                AND a.contentobject_attribute_id IN (
                      SELECT oa.id FROM ezcontentobject_attribute oa
                       WHERE oa.contentobject_id IN ( $in )
                         AND oa.contentclassattribute_id IN (
                               SELECT ca.id FROM ezcontentclass_attribute ca
                                WHERE ca.identifier = '$identifier' AND ca.version = 0 ) )
              GROUP BY c.contentobject_id" );
        foreach ( (array)$rows as $row )
            $counts[(int)$row['object_id']] = (int)$row['count'];
        return $counts;
    }

    /**
     * The objects among $objectIDs whose vote by this member is a digg.
     *
     * @param int $userID the member's content object id
     * @param int[] $objectIDs
     * @return int[] object ids
     */
    public static function userDuggIDs( $userID, array $objectIDs )
    {
        $ids = self::objectIDs( $objectIDs );
        $userID = (int)$userID;
        if ( !$ids || $userID <= 0 )
            return array();
        $rows = eZDB::instance()->arrayQuery(
            'SELECT DISTINCT c.contentobject_id AS object_id
               FROM digginfocollection c, digginfocollection_attribute a
              WHERE a.informationcollection_id = c.id
                AND c.creator_id = ' . $userID . '
                AND c.contentobject_id IN ( ' . implode( ',', $ids ) . ' )
                AND a.data_int = ' . self::OPTION_DIGG );
        $dugg = array();
        foreach ( (array)$rows as $row )
            $dugg[] = (int)$row['object_id'];
        return $dugg;
    }

    /**
     * The object ids of the vote widgets in a piece of markup.
     *
     * @param string $html
     * @return int[]
     */
    public static function markedObjectIDs( $html )
    {
        if ( !is_string( $html ) || strpos( $html, '<!--sdg:' ) === false )
            return array();
        preg_match_all( '#<!--sdg:(\d+):(?:up|dn)-->#', $html, $m );
        return array_values( array_unique( array_map( 'intval', $m[1] ) ) );
    }

    /**
     * Keeps, for each vote widget, the form that fits a reader who dugg the objects in $duggIDs, and drops the markers.
     * Pure: no database, no session.
     *
     * @param string $html
     * @param int[] $duggIDs
     * @return string
     */
    public static function apply( $html, array $duggIDs )
    {
        if ( !is_string( $html ) || strpos( $html, '<!--sdg:' ) === false )
            return $html;
        $dugg = array_flip( array_map( 'intval', $duggIDs ) );
        $result = preg_replace_callback( self::MARKER_PATTERN, function ( $m ) use ( $dugg )
        {
            $isDugg = isset( $dugg[(int)$m[1]] );
            return ( $m[2] === 'dn' ) === $isDugg ? $m[3] : '';
        }, $html );
        // a failed match (backtrack limit on a huge page) keeps the page rather than losing it
        return $result === null ? $html : $result;
    }

    /**
     * apply() for the current reader: a signed-in member's own votes, anonymous readers none.
     *
     * @param string $html
     * @return string
     */
    public static function applyForCurrentUser( $html )
    {
        $ids = self::markedObjectIDs( $html );
        if ( !$ids )
            return $html;
        $dugg = array();
        $user = eZUser::currentUser();
        if ( $user && $user->isRegistered() )
            $dugg = self::userDuggIDs( $user->attribute( 'contentobject_id' ), $ids );
        return self::apply( $html, $dugg );
    }

    /**
     * @param array $items content nodes, content objects or ids
     * @return int[] unique positive object ids
     */
    public static function objectIDs( array $items )
    {
        $ids = array();
        foreach ( $items as $item )
        {
            if ( is_array( $item ) )
            {
                // story lists keep array( count, node ) pairs
                foreach ( $item as $part )
                    if ( is_object( $part ) )
                        $item = $part;
            }
            if ( $item instanceof eZContentObjectTreeNode )
                $id = $item->attribute( 'contentobject_id' );
            else if ( $item instanceof eZContentObject )
                $id = $item->attribute( 'id' );
            else
                $id = is_scalar( $item ) ? $item : 0;
            $id = (int)$id;
            if ( $id > 0 )
                $ids[$id] = $id;
        }
        return array_values( $ids );
    }
}
