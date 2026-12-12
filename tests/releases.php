<?php
/**
 * DB-less and network-less tests of expSlashReleases: version order, Packagist's minified format, release notes.
 * Run: php extension/sevenx_slash/tests/releases.php   Exit 0 when every test passes.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */
require_once __DIR__ . '/../classes/expslashreleases.php';

$failed = 0;
$count = 0;
function exp_slash_test( $name, $ok )
{
    global $failed, $count;
    $count++;
    if ( !$ok )
        $failed++;
    echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . "\n";
}

exp_slash_test( '0.0.1.10 follows 0.0.1.9', expSlashReleases::compare( '0.0.1.10', '0.0.1.9' ) === 1 );
exp_slash_test( '1.0 equals 1.0.0', expSlashReleases::compare( '1.0', '1.0.0' ) === 0 );
exp_slash_test( '2.0.9 precedes 2.0.10', expSlashReleases::compare( '2.0.9', '2.0.10' ) === -1 );

$versions = array(
    array( 'version' => 'v0.0.1.9', 'version_normalized' => '0.0.1.9', 'time' => '2026-12-01T00:00:00+00:00', 'type' => 'project' ),
    array( 'version' => 'v0.0.1.10', 'version_normalized' => '0.0.1.10', 'time' => '2026-12-02T00:00:00+00:00' ),
    array( 'version' => 'v0.0.2.0-beta1', 'version_normalized' => '0.0.2.0-beta1' ),
    array( 'version' => 'dev-main', 'version_normalized' => 'dev-main' ),
    array( 'version' => 'v0.0.1.8', 'version_normalized' => '0.0.1.8' ),
);
$latest = expSlashReleases::latestStable( $versions );
exp_slash_test( 'the newest stable version wins by position, not by name', $latest && $latest['version'] === 'v0.0.1.10' );
exp_slash_test( 'no stable version gives false', expSlashReleases::latestStable( array( array( 'version' => 'dev-main', 'version_normalized' => 'dev-main' ) ) ) === false );

$expanded = expSlashReleases::expand( array(
    array( 'version' => 'v2.0.9', 'type' => 'exponential-extension', 'description' => 'd', 'homepage' => 'h' ),
    array( 'version' => 'v2.0.8', 'homepage' => '__unset' ),
) );
exp_slash_test( 'minified versions inherit the fields before them', $expanded[1]['type'] === 'exponential-extension' && $expanded[1]['description'] === 'd' );
exp_slash_test( '__unset removes a field', !isset( $expanded[1]['homepage'] ) && $expanded[0]['homepage'] === 'h' );

$notes = "The first release of slash, the website behind\n[slashnews.earth](https://slashnews.earth/), as a Composer project: `composer create-project se7enxweb/slash`.\n\n"
       . "- Added: The slash distribution with sevenx_slash (`~0.0.1.1`),\n  the engine extension.\n"
       . "- Updated: Short addresses are **URL wildcards**.\n- Removed: One.\n- Fixed: Two.\n";
$parsed = expSlashReleases::parseNotes( $notes, 3 );
exp_slash_test( 'the summary is the first paragraph as plain text',
                $parsed['summary'] === 'The first release of slash, the website behind slashnews.earth, as a Composer project: composer create-project se7enxweb/slash.' );
exp_slash_test( 'items keep their continuation lines', $parsed['items'][0]['text'] === 'The slash distribution with sevenx_slash (~0.0.1.1), the engine extension.' );
exp_slash_test( 'the change type is split off', $parsed['items'][0]['kind'] === 'Added' && $parsed['items'][1]['kind'] === 'Updated' );
exp_slash_test( 'emphasis is removed', $parsed['items'][1]['text'] === 'Short addresses are URL wildcards.' );
exp_slash_test( 'items are cut at the limit and the rest is counted', count( $parsed['items'] ) === 3 && $parsed['more'] === 1 );
exp_slash_test( 'empty notes give nothing', expSlashReleases::parseNotes( '' ) === array( 'summary' => '', 'items' => array(), 'more' => 0 ) );

echo "\n" . ( $count - $failed ) . " of $count tests passed\n";
exit( $failed ? 1 : 0 );
