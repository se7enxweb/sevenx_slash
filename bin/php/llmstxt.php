#!/usr/bin/env php
<?php
/**
 * Builds, checks and watches the llms.txt and llms-full.txt of a siteaccess (expslash.ini [LlmsTxtSettings]).
 *
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project                 build when the sources changed
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project --force         build now
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project --status        what was built, from what
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project --print=full    write the file to standard output
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project --watch --interval=600 --until=10800 --quiet-for=3600
 *         check every interval, build whenever the sources changed, stop when nothing changed for quiet-for seconds
 *         after the first change seen (or from the start with --quiet-from-start) or after until seconds
 *     php extension/sevenx_slash/bin/php/llmstxt.php -s project --wildcards     create the URL wildcards llms.txt and
 *         llms-full.txt (direct, to slash/llms and slash/llms/full) when they are missing
 *
 * Exit status: 0 PASS, 1 FAIL.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => "Builds the llms.txt and llms-full.txt of a siteaccess.\n",
                                     'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[force][status][print:][watch][interval:][until:][quiet-for:][quiet-from-start][wildcards]', '',
                                array( 'force' => 'Build even when no source changed',
                                       'status' => 'Show what was built and when',
                                       'print' => 'Write llms (or full) to standard output',
                                       'watch' => 'Check again every --interval seconds',
                                       'interval' => 'Seconds between checks (600)',
                                       'until' => 'Seconds to watch at most (10800)',
                                       'quiet-for' => 'Stop watching after this many seconds without a change (3600)',
                                       'quiet-from-start' => 'Count the quiet time from the start, not from the first change',
                                       'wildcards' => 'Create the URL wildcards llms.txt and llms-full.txt' ) );
$script->initialize();

foreach ( array( 'expSlashLlmsTxt' => 'expslashllmstxt.php', 'expSlashLlmsBuilder' => 'expslashllmsbuilder.php',
                 'expSlashLlmsMarkdown' => 'expslashllmsmarkdown.php', 'expSlashReleases' => 'expslashreleases.php' ) as $class => $file )
{
    if ( !class_exists( $class ) )
        require_once __DIR__ . '/../../classes/' . $file;
}

$status = function ( $profile ) use ( $cli )
{
    $meta = expSlashLlmsTxt::meta( $profile );
    if ( !$meta )
    {
        $cli->output( "profile $profile: not built yet" );
        return;
    }
    $cli->output( sprintf( "profile %s: built %s, llms.txt %d bytes, %d words (about %s pages); llms-full.txt %d bytes, %d words (about %s pages)",
                           $profile, date( 'c', $meta['built'] ), $meta['bytes'], $meta['words'],
                           expSlashLlmsTxt::pageEstimate( $meta['words'] ), $meta['bytes_full'], $meta['words_full'],
                           expSlashLlmsTxt::pageEstimate( $meta['words_full'] ) ) );
    $cli->output( 'sections of llms.txt: ' . implode( ' | ', $meta['sections'] ) );
};

if ( $options['wildcards'] )
{
    $ok = true;
    foreach ( array( 'llms.txt' => 'slash/llms', 'llms-full.txt' => 'slash/llms/full' ) as $source => $destination )
    {
        $existing = eZURLWildcard::fetchBySourceURL( $source, false );
        if ( $existing )
        {
            $cli->output( "PASS wildcard $source exists (-> " . $existing['destination_url'] . ')' );
            continue;
        }
        $wildcard = new eZURLWildcard( array( 'source_url' => $source, 'destination_url' => $destination,
                                              'type' => eZURLWildcard::TYPE_DIRECT ) );
        $wildcard->store();
        $cli->output( "PASS wildcard $source -> $destination created (direct)" );
    }
    eZURLWildcard::expireCache();
    $script->shutdown( $ok ? 0 : 1 );
}

$profile = expSlashLlmsTxt::profile();
if ( $profile === '' )
{
    $cli->error( 'FAIL: this siteaccess has no llms.txt profile (expslash.ini [LlmsTxtSettings] Profile)' );
    $script->shutdown( 1 );
}

if ( $options['status'] )
{
    $status( $profile );
    $script->shutdown( 0 );
}

if ( $options['print'] )
{
    $variant = $options['print'] === 'full' ? expSlashLlmsTxt::VARIANT_FULL : expSlashLlmsTxt::VARIANT_INDEX;
    $file = expSlashLlmsTxt::current( $profile, $variant );
    if ( !$file )
    {
        $cli->error( 'FAIL: no file' );
        $script->shutdown( 1 );
    }
    readfile( $file['path'] );
    $script->shutdown( 0 );
}

if ( !$options['watch'] )
{
    $meta = expSlashLlmsTxt::build( $profile, (bool)$options['force'] );
    if ( !$meta )
    {
        $cli->error( 'FAIL: the build did not produce a file' );
        $script->shutdown( 1 );
    }
    $cli->output( 'PASS' );
    $status( $profile );
    $script->shutdown( 0 );
}

$interval = $options['interval'] ? max( 10, (int)$options['interval'] ) : 600;
$until = $options['until'] ? (int)$options['until'] : 10800;
$quietFor = $options['quiet-for'] ? (int)$options['quiet-for'] : 3600;
$start = time();
$lastChange = $options['quiet-from-start'] ? $start : null;
$meta = expSlashLlmsTxt::meta( $profile );
$signature = $meta ? $meta['signature'] : '';
while ( true )
{
    eZINI::resetAllInstances( false );
    $builder = new expSlashLlmsBuilder( expSlashLlmsTxt::config( $profile ) );
    $now = $builder->signature();
    if ( $now !== $signature )
    {
        $meta = expSlashLlmsTxt::build( $profile, true );
        $signature = $meta ? $meta['signature'] : $now;
        $lastChange = time();
        $cli->output( date( 'c' ) . ' sources changed: built' );
        $status( $profile );
    }
    else
        $cli->output( date( 'c' ) . ' no change' );
    if ( time() - $start + $interval > $until )
    {
        $cli->output( 'PASS: watched for ' . round( ( time() - $start ) / 60 ) . ' minutes' );
        break;
    }
    if ( $lastChange !== null && time() - $lastChange >= $quietFor )
    {
        $cli->output( 'PASS: no change for ' . round( ( time() - $lastChange ) / 60 ) . ' minutes' );
        break;
    }
    sleep( $interval );
}
$script->shutdown( 0 );
