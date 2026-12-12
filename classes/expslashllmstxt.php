<?php
/**
 * File containing the expSlashLlmsTxt class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * The llms.txt and llms-full.txt of a siteaccess (https://llmstxt.org/): built from the published pages, the
 * content and the package files by expSlashLlmsBuilder, kept in the cache directory and served by the view
 * slash/llms, which the URL wildcards llms.txt and llms-full.txt lead to.
 *
 * Which file a host serves is a setting of its siteaccess: expslash.ini [LlmsTxtSettings] Profile names a block
 * [LlmsTxt_<profile>]; a siteaccess without a profile has no llms.txt and answers 404.
 *
 * A built file is served as it is. Every CheckTTL seconds one request compares the signature of the sources (the
 * newest modification below the profile's root node, the files it reads, its settings and the package versions)
 * with the one the file was built from, and builds it again when they differ, under a lock: every other request
 * keeps the last good file meanwhile. bin/php/llmstxt.php builds, checks and watches from the command line.
 */
class expSlashLlmsTxt
{
    const VARIANT_INDEX = 'llms';
    const VARIANT_FULL = 'full';

    /**
     * The profile of the current siteaccess, '' for none.
     */
    public static function profile()
    {
        $ini = eZINI::instance( 'expslash.ini' );
        if ( !$ini->hasVariable( 'LlmsTxtSettings', 'Profile' ) )
            return '';
        $profile = trim( (string)$ini->variable( 'LlmsTxtSettings', 'Profile' ) );
        if ( $profile === '' || !preg_match( '/^[A-Za-z0-9_]+$/', $profile ) || !$ini->hasGroup( 'LlmsTxt_' . $profile ) )
            return '';
        return $profile;
    }

    /**
     * The settings block of a profile, with the general settings.
     */
    public static function config( $profile )
    {
        $ini = eZINI::instance( 'expslash.ini' );
        $config = $ini->hasGroup( 'LlmsTxt_' . $profile ) ? $ini->group( 'LlmsTxt_' . $profile ) : array();
        $general = $ini->hasGroup( 'LlmsTxtSettings' ) ? $ini->group( 'LlmsTxtSettings' ) : array();
        $config['_check_ttl'] = isset( $general['CheckTTL'] ) ? max( 0, (int)$general['CheckTTL'] ) : 600;
        $config['_max_age'] = isset( $general['MaxAge'] ) ? max( 0, (int)$general['MaxAge'] ) : 3600;
        $config['_profile'] = $profile;
        return $config;
    }

    public static function cacheDirectory()
    {
        return eZSys::cacheDirectory() . '/expslash/llms';
    }

    public static function filePath( $profile, $variant )
    {
        return self::cacheDirectory() . '/' . $profile . ( $variant === self::VARIANT_FULL ? '-full' : '' ) . '.txt';
    }

    private static function metaPath( $profile )
    {
        return self::cacheDirectory() . '/' . $profile . '.json';
    }

    /**
     * What is known about the built files of a profile, or false before the first build.
     */
    public static function meta( $profile )
    {
        $path = self::metaPath( $profile );
        if ( !is_file( $path ) )
            return false;
        $meta = json_decode( (string)@file_get_contents( $path ), true );
        return is_array( $meta ) ? $meta : false;
    }

    /**
     * The built file of a profile, renewed first when its sources changed (see the class description).
     *
     * @return array|false array( 'path', 'meta' ), false when there is no file and none could be built
     */
    public static function current( $profile, $variant )
    {
        $config = self::config( $profile );
        $meta = self::meta( $profile );
        $path = self::filePath( $profile, $variant );
        $now = time();

        if ( !$meta || !is_file( $path ) )
        {
            $meta = self::build( $profile, false );
            return ( $meta && is_file( $path ) ) ? array( 'path' => $path, 'meta' => $meta ) : false;
        }

        if ( $now - (int)$meta['checked'] >= $config['_check_ttl'] )
        {
            $lock = self::lock( $profile );
            if ( $lock )
            {
                $meta = self::meta( $profile );
                if ( $meta && $now - (int)$meta['checked'] >= $config['_check_ttl'] )
                {
                    $builder = new expSlashLlmsBuilder( $config );
                    if ( $builder->signature() !== $meta['signature'] )
                        $meta = self::build( $profile, true, $lock );
                    else
                    {
                        $meta['checked'] = $now;
                        self::writeAtomic( self::metaPath( $profile ), json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
                    }
                }
                self::unlock( $lock );
            }
            $meta = self::meta( $profile );
        }
        return ( $meta && is_file( $path ) ) ? array( 'path' => $path, 'meta' => $meta ) : false;
    }

    /**
     * Builds both files of a profile and records what they were built from.
     *
     * @param string $profile
     * @param bool $force build even when the signature did not change
     * @param resource|null $heldLock a lock the caller already holds
     * @return array|false the new meta data, or false when the build failed (the last good files stay)
     */
    public static function build( $profile, $force = true, $heldLock = null )
    {
        $lock = $heldLock ? $heldLock : self::lock( $profile );
        if ( !$lock )
            return self::meta( $profile );
        try
        {
            $config = self::config( $profile );
            $builder = new expSlashLlmsBuilder( $config );
            $signature = $builder->signature();
            $old = self::meta( $profile );
            if ( !$force && $old && $old['signature'] === $signature && is_file( self::filePath( $profile, self::VARIANT_INDEX ) ) )
                return $old;

            $result = $builder->build();
            if ( !$result || trim( $result['llms'] ) === '' )
            {
                eZDebug::writeError( "llms.txt of profile '$profile' came out empty; the last good file stays", __METHOD__ );
                return $old;
            }
            self::writeAtomic( self::filePath( $profile, self::VARIANT_INDEX ), $result['llms'] );
            self::writeAtomic( self::filePath( $profile, self::VARIANT_FULL ), $result['full'] );
            $now = time();
            $meta = array(
                'profile' => $profile,
                'signature' => $signature,
                'built' => $now,
                'checked' => $now,
                'bytes' => strlen( $result['llms'] ),
                'bytes_full' => strlen( $result['full'] ),
                'words' => expSlashLlmsMarkdown::wordCount( $result['llms'] ),
                'words_full' => expSlashLlmsMarkdown::wordCount( $result['full'] ),
                'sections' => $result['sections'],
                'sections_full' => $result['sections_full'],
                'sources' => $result['sources'],
            );
            self::writeAtomic( self::metaPath( $profile ), json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
            return $meta;
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( "llms.txt of profile '$profile' could not be built: " . $e->getMessage(), __METHOD__ );
            return self::meta( $profile );
        }
        finally
        {
            if ( !$heldLock )
                self::unlock( $lock );
        }
    }

    /**
     * Words to printed pages, at about 500 words a page of plain text.
     */
    public static function pageEstimate( $words )
    {
        return round( $words / 500, 1 );
    }

    private static function lock( $profile )
    {
        $dir = self::cacheDirectory();
        if ( !is_dir( $dir ) )
            eZDir::mkdir( $dir, false, true );
        $handle = @fopen( $dir . '/' . $profile . '.lock', 'c' );
        if ( !$handle )
            return false;
        if ( !flock( $handle, LOCK_EX | LOCK_NB ) )
        {
            fclose( $handle );
            return false;
        }
        return $handle;
    }

    private static function unlock( $handle )
    {
        if ( is_resource( $handle ) )
        {
            flock( $handle, LOCK_UN );
            fclose( $handle );
        }
    }

    private static function writeAtomic( $path, $content )
    {
        $dir = dirname( $path );
        if ( !is_dir( $dir ) )
            eZDir::mkdir( $dir, false, true );
        $tmp = $path . '.' . getmypid() . '.' . mt_rand() . '.tmp';
        if ( @file_put_contents( $tmp, $content ) === false )
            throw new RuntimeException( "Cannot write $tmp" );
        $mode = octdec( eZINI::instance()->variable( 'FileSettings', 'StorageFilePermissions' ) );
        @chmod( $tmp, $mode ? $mode : 0664 );
        if ( !@rename( $tmp, $path ) )
        {
            @unlink( $tmp );
            throw new RuntimeException( "Cannot move the new file to $path" );
        }
    }
}
