<?php
/**
 * File containing the expSlashReleases class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * The latest release of each slash package, for templates:
 *
 *     fetch( 'slash', 'releases', hash() )                                   every package in expslash.ini
 *     fetch( 'slash', 'releases', hash( 'packages', array( 'se7enxweb/slash' ) ) )
 *     fetch( 'slash', 'release', hash( 'package', 'se7enxweb/slash' ) )       one package, or false
 *
 * The version is the newest stable version on Packagist (https://repo.packagist.org/p2/<vendor>/<name>.json),
 * compared position by position, so 0.0.1.10 follows 0.0.1.9. The release date, the release notes link and the
 * notes themselves come from the GitHub release of that tag. When Packagist does not answer, the latest GitHub
 * release stands in for it.
 *
 * Every answer is kept in the cache directory (var/<site>/cache/expslash/releases/) for CacheTTL seconds. A stale
 * answer is renewed by one request at a time, under a lock and with short timeouts, while every other request
 * keeps showing the last good answer. When both services are down, the last good answer stays and the next try
 * waits RetryTTL seconds. A page never waits longer than the timeouts in expslash.ini [ReleaseSettings].
 */
class expSlashReleases
{
    /** Request-wide memo: the pagelayout and the page view share one lookup. */
    private static $memo = array();

    /**
     * The latest release of each package, keyed by package name in the order asked for.
     *
     * @param array|false $packages Package names (vendor/name); false for the list in expslash.ini.
     * @return array name => release (see release()), or name => an entry with 'available' false.
     */
    public static function fetch( $packages = false )
    {
        $settings = self::settings();
        if ( !is_array( $packages ) || !$packages )
            $packages = $settings['packages'];

        $names = array();
        foreach ( $packages as $name )
        {
            $name = strtolower( trim( (string)$name ) );
            if ( preg_match( '#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$#', $name ) )
                $names[$name] = true;
        }
        $names = array_keys( $names );

        $now = time();
        $cached = array();
        $stale = array();
        foreach ( $names as $name )
        {
            if ( isset( self::$memo[$name] ) )
                continue;
            $entry = self::readCache( $name );
            $cached[$name] = $entry;
            $fresh = $entry && isset( $entry['fetched'] ) && $now - (int)$entry['fetched'] < $settings['cache_ttl'];
            $resting = $entry && isset( $entry['attempted'] ) && $now - (int)$entry['attempted'] < $settings['retry_ttl'];
            if ( !$fresh && !$resting )
                $stale[] = $name;
        }

        if ( $stale )
        {
            $lock = self::lock();
            if ( $lock )
            {
                $renewed = self::renew( $stale, $cached, $settings );
                foreach ( $renewed as $name => $entry )
                {
                    self::writeCache( $name, $entry );
                    $cached[$name] = $entry;
                }
                self::unlock( $lock );
            }
        }

        $result = array();
        foreach ( $names as $name )
        {
            if ( !isset( self::$memo[$name] ) )
                self::$memo[$name] = self::present( $name, isset( $cached[$name] ) ? $cached[$name] : false, $settings );
            $result[$name] = self::$memo[$name];
        }
        return $result;
    }

    /**
     * The latest release of one package, or false when it was never found.
     */
    public static function release( $package )
    {
        $all = self::fetch( array( $package ) );
        $entry = $all ? reset( $all ) : false;
        return ( $entry && $entry['available'] ) ? $entry : false;
    }

    /**
     * The newest stable version in a Packagist p2 version list (already expanded), or false.
     * Stable: every position numeric (no -dev, -alpha, -beta, -RC, -patch suffix).
     */
    public static function latestStable( array $versions )
    {
        $best = false;
        foreach ( $versions as $version )
        {
            if ( !is_array( $version ) || !isset( $version['version'] ) )
                continue;
            $normalized = isset( $version['version_normalized'] ) ? $version['version_normalized'] : ltrim( $version['version'], 'vV' );
            if ( !preg_match( '/^\d+(\.\d+)*$/', $normalized ) )
                continue;
            if ( $best === false || self::compare( $normalized, $best['_normalized'] ) > 0 )
            {
                $best = $version;
                $best['_normalized'] = $normalized;
            }
        }
        return $best;
    }

    /**
     * Compares two numeric versions position by position (1.10 > 1.9; 1.0 == 1.0.0).
     */
    public static function compare( $a, $b )
    {
        $a = array_map( 'intval', explode( '.', $a ) );
        $b = array_map( 'intval', explode( '.', $b ) );
        $length = max( count( $a ), count( $b ) );
        for ( $i = 0; $i < $length; $i++ )
        {
            $x = isset( $a[$i] ) ? $a[$i] : 0;
            $y = isset( $b[$i] ) ? $b[$i] : 0;
            if ( $x !== $y )
                return $x < $y ? -1 : 1;
        }
        return 0;
    }

    /**
     * Expands Packagist's minified p2 format (composer/2.0): each version lists only what differs from the one
     * before it, and "__unset" removes a key.
     */
    public static function expand( array $versions )
    {
        $expanded = array();
        $previous = array();
        foreach ( $versions as $version )
        {
            if ( !is_array( $version ) )
                continue;
            $current = $previous;
            foreach ( $version as $key => $value )
            {
                if ( $value === '__unset' )
                    unset( $current[$key] );
                else
                    $current[$key] = $value;
            }
            $expanded[] = $current;
            $previous = $current;
        }
        return $expanded;
    }

    /**
     * The opening paragraph and the list items of release notes written in Markdown, as plain text.
     *
     * @return array( 'summary' => string, 'items' => array( array( 'kind' => 'Added', 'text' => '...' ), ... ) )
     */
    public static function parseNotes( $markdown, $maxItems = 8 )
    {
        $lines = preg_split( '/\r\n|\r|\n/', (string)$markdown );
        $summary = array();
        $items = array();
        $inSummary = true;
        $current = null;
        foreach ( $lines as $line )
        {
            $trimmed = trim( $line );
            if ( preg_match( '/^[-*+]\s+(.*)$/', $trimmed, $match ) && !preg_match( '/^\s{4,}/', $line ) && $line[0] !== ' ' )
            {
                if ( $current !== null )
                    $items[] = $current;
                $current = $match[1];
                $inSummary = false;
                continue;
            }
            if ( $trimmed === '' )
            {
                if ( $summary )
                    $inSummary = false;
                if ( $current !== null )
                {
                    $items[] = $current;
                    $current = null;
                }
                continue;
            }
            if ( $current !== null )
                $current .= ' ' . $trimmed;
            elseif ( $inSummary && $trimmed[0] !== '#' )
                $summary[] = $trimmed;
        }
        if ( $current !== null )
            $items[] = $current;

        $list = array();
        foreach ( array_slice( $items, 0, max( 0, (int)$maxItems ) ) as $item )
        {
            $text = self::plain( $item );
            $kind = '';
            if ( preg_match( '/^(Added|Updated|Removed|Renamed|Fixed|Changed|Security):\s*(.*)$/', $text, $match ) )
            {
                $kind = $match[1];
                $text = $match[2];
            }
            $list[] = array( 'kind' => $kind, 'text' => $text );
        }
        return array( 'summary' => self::plain( implode( ' ', $summary ) ),
                      'items' => $list,
                      'more' => max( 0, count( $items ) - count( $list ) ) );
    }

    /** Markdown inline syntax to plain text: links keep their text, code and emphasis lose their marks. */
    private static function plain( $text )
    {
        $text = preg_replace( '/!\[([^\]]*)\]\([^)]*\)/', '$1', $text );
        $text = preg_replace( '/\[([^\]]+)\]\([^)]*\)/', '$1', $text );
        $text = preg_replace( '/`([^`]*)`/', '$1', $text );
        $text = preg_replace( '/(\*\*|__)(.+?)\1/', '$2', $text );
        $text = preg_replace( '/<[^>]*>/', '', $text );
        return trim( preg_replace( '/\s+/', ' ', $text ) );
    }

    /** Settings of expslash.ini [ReleaseSettings], with the defaults when a value is not set. */
    public static function settings()
    {
        $settings = array(
            'packages' => array( 'se7enxweb/slash', 'se7enxweb/sevenx_slash', 'se7enxweb/sevenx_themes_slash',
                                 'se7enxweb/sevenx_digg', 'se7enxweb/sevenx_diggclone', 'se7enxweb/powercontent' ),
            'cache_ttl' => 3600,
            'retry_ttl' => 300,
            'connect_timeout' => 2,
            'timeout' => 3,
            'notes_items' => 8,
            'packagist_url' => 'https://repo.packagist.org/p2/%s.json',
            'github_api' => 'https://api.github.com',
            'github_token_file' => '',
        );
        if ( !class_exists( 'eZINI' ) )
            return $settings;
        $ini = eZINI::instance( 'expslash.ini' );
        if ( !$ini->hasSection( 'ReleaseSettings' ) )
            return $settings;
        $map = array( 'Packages' => 'packages', 'CacheTTL' => 'cache_ttl', 'RetryTTL' => 'retry_ttl',
                      'ConnectTimeout' => 'connect_timeout', 'Timeout' => 'timeout', 'NotesItems' => 'notes_items',
                      'PackagistURL' => 'packagist_url', 'GitHubAPI' => 'github_api',
                      'GitHubTokenFile' => 'github_token_file' );
        foreach ( $map as $iniName => $key )
        {
            if ( !$ini->hasVariable( 'ReleaseSettings', $iniName ) )
                continue;
            $value = $ini->variable( 'ReleaseSettings', $iniName );
            if ( $key === 'packages' )
            {
                if ( is_array( $value ) && array_filter( $value ) )
                    $settings[$key] = array_values( array_filter( $value ) );
            }
            elseif ( is_int( $settings[$key] ) )
                $settings[$key] = max( 1, (int)$value );
            else
                $settings[$key] = (string)$value;
        }
        return $settings;
    }

    /**
     * Asks Packagist, then GitHub, for every stale package at once (parallel requests with short timeouts).
     * Returns name => cache entry for every package asked for; a package that got no answer keeps its old data
     * and records the attempt.
     */
    private static function renew( array $names, array $cached, array $settings )
    {
        $now = time();
        $urls = array();
        foreach ( $names as $name )
            $urls[$name] = sprintf( $settings['packagist_url'], $name );
        $answers = self::getAll( $urls, array( 'Accept: application/json' ), $settings );

        $found = array();
        foreach ( $names as $name )
        {
            $data = isset( $answers[$name] ) ? json_decode( $answers[$name], true ) : null;
            if ( !is_array( $data ) || !isset( $data['packages'][$name] ) || !is_array( $data['packages'][$name] ) )
                continue;
            $versions = $data['packages'][$name];
            if ( isset( $data['minified'] ) && $data['minified'] === 'composer/2.0' )
                $versions = self::expand( $versions );
            $latest = self::latestStable( $versions );
            if ( !$latest )
                continue;
            $found[$name] = array(
                'version' => ltrim( $latest['version'], 'vV' ),
                'tag' => $latest['version'],
                'time' => isset( $latest['time'] ) ? strtotime( $latest['time'] ) : 0,
                'description' => isset( $latest['description'] ) ? (string)$latest['description'] : '',
                'type' => isset( $latest['type'] ) ? (string)$latest['type'] : '',
                'repository' => self::gitHubRepository( isset( $latest['source']['url'] ) ? $latest['source']['url'] : '', $name ),
                'source' => 'packagist',
            );
        }

        // GitHub: the release of the Packagist tag, or the latest release when Packagist gave nothing
        $headers = array( 'Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28' );
        $token = self::gitHubToken( $settings );
        if ( $token !== '' )
            $headers[] = 'Authorization: Bearer ' . $token;
        $urls = array();
        foreach ( $names as $name )
        {
            if ( isset( $found[$name] ) )
                $repository = $found[$name]['repository'];
            elseif ( !empty( $cached[$name]['data']['repository'] ) )
                $repository = $cached[$name]['data']['repository'];
            else
                $repository = $name;
            $urls[$name] = rtrim( $settings['github_api'], '/' ) . '/repos/' . $repository . '/releases/'
                         . ( isset( $found[$name] ) ? 'tags/' . rawurlencode( $found[$name]['tag'] ) : 'latest' );
            if ( !isset( $found[$name] ) )
                $found[$name] = array( 'repository' => $repository, 'source' => 'github' );
        }
        $answers = self::getAll( $urls, $headers, $settings );

        $entries = array();
        foreach ( $names as $name )
        {
            $release = isset( $answers[$name] ) ? json_decode( $answers[$name], true ) : null;
            $data = $found[$name];
            if ( is_array( $release ) && isset( $release['tag_name'] ) )
            {
                if ( $data['source'] === 'github' )
                {
                    $data['tag'] = $release['tag_name'];
                    $data['version'] = ltrim( $release['tag_name'], 'vV' );
                    $data['time'] = 0;
                    if ( !preg_match( '/^\d+(\.\d+)*$/', $data['version'] ) )
                        unset( $data['version'] );
                }
                if ( $data['source'] === 'github' && !empty( $cached[$name]['data'] ) )
                {
                    foreach ( array( 'type', 'description' ) as $key )
                    {
                        if ( isset( $cached[$name]['data'][$key] ) )
                            $data[$key] = $cached[$name]['data'][$key];
                    }
                }
                $data['release_name'] = isset( $release['name'] ) ? (string)$release['name'] : '';
                $data['release_url'] = isset( $release['html_url'] ) ? (string)$release['html_url'] : '';
                $data['published'] = !empty( $release['published_at'] ) ? strtotime( $release['published_at'] ) : 0;
                $data['notes'] = isset( $release['body'] ) ? (string)$release['body'] : '';
            }
            elseif ( $data['source'] === 'packagist' && !empty( $cached[$name]['data']['tag'] )
                     && $cached[$name]['data']['tag'] === $data['tag'] )
            {
                // GitHub did not answer: keep what it said about the same tag last time
                foreach ( array( 'release_name', 'release_url', 'published', 'notes' ) as $key )
                {
                    if ( isset( $cached[$name]['data'][$key] ) )
                        $data[$key] = $cached[$name]['data'][$key];
                }
            }

            $entry = $cached[$name] ? $cached[$name] : array();
            $entry['attempted'] = $now;
            if ( isset( $data['version'] ) )
            {
                $entry['data'] = $data;
                $entry['fetched'] = $now;
                unset( $entry['error'] );
            }
            else
                $entry['error'] = 'no answer from Packagist or GitHub';
            $entries[$name] = $entry;
        }
        return $entries;
    }

    /**
     * GET requests in parallel; returns key => body for every 200 answer. Never throws.
     */
    private static function getAll( array $urls, array $headers, array $settings )
    {
        $bodies = array();
        if ( !$urls )
            return $bodies;
        $headers[] = 'User-Agent: exp-slash-releases (+https://project.slashnews.earth/)';

        if ( !function_exists( 'curl_multi_init' ) )
        {
            $context = stream_context_create( array( 'http' => array(
                'header' => implode( "\r\n", $headers ), 'timeout' => $settings['timeout'], 'ignore_errors' => true ) ) );
            foreach ( $urls as $key => $url )
            {
                $body = @file_get_contents( $url, false, $context );
                $status = isset( $http_response_header[0] ) ? $http_response_header[0] : '';
                if ( $body !== false && preg_match( '#^HTTP/\S+\s+200#', $status ) )
                    $bodies[$key] = $body;
            }
            return $bodies;
        }

        $multi = curl_multi_init();
        $handles = array();
        foreach ( $urls as $key => $url )
        {
            $handle = curl_init( $url );
            curl_setopt_array( $handle, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => $settings['connect_timeout'],
                CURLOPT_TIMEOUT => $settings['timeout'],
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_ENCODING => '',
            ) );
            curl_multi_add_handle( $multi, $handle );
            $handles[$key] = $handle;
        }
        $deadline = microtime( true ) + $settings['timeout'] + 1;
        do
        {
            $status = curl_multi_exec( $multi, $running );
            if ( $running )
                curl_multi_select( $multi, 0.2 );
        }
        while ( $running && $status === CURLM_OK && microtime( true ) < $deadline );

        foreach ( $handles as $key => $handle )
        {
            if ( (int)curl_getinfo( $handle, CURLINFO_HTTP_CODE ) === 200 )
            {
                $body = curl_multi_getcontent( $handle );
                if ( is_string( $body ) && $body !== '' )
                    $bodies[$key] = $body;
            }
            curl_multi_remove_handle( $multi, $handle );
        }
        curl_multi_close( $multi );
        return $bodies;
    }

    /** The template view of a cache entry. */
    private static function present( $name, $entry, array $settings )
    {
        list( $vendor, $short ) = explode( '/', $name, 2 );
        $result = array(
            'name' => $name,
            'short' => $short,
            'available' => false,
            'stale' => false,
            'packagist_url' => 'https://packagist.org/packages/' . $name,
            'repository_url' => 'https://github.com/' . $name,
        );
        if ( !$entry || empty( $entry['data']['version'] ) )
            return $result;

        $data = $entry['data'];
        $repository = !empty( $data['repository'] ) ? $data['repository'] : $name;
        $date = !empty( $data['published'] ) ? (int)$data['published'] : ( !empty( $data['time'] ) ? (int)$data['time'] : 0 );
        $notes = self::parseNotes( isset( $data['notes'] ) ? $data['notes'] : '', $settings['notes_items'] );
        $constraint = '~' . $data['version'];
        $isProject = isset( $data['type'] ) && $data['type'] === 'project';

        return array_merge( $result, array(
            'available' => true,
            'stale' => isset( $entry['fetched'] ) && time() - (int)$entry['fetched'] >= $settings['cache_ttl'],
            'version' => $data['version'],
            'tag' => isset( $data['tag'] ) ? $data['tag'] : 'v' . $data['version'],
            'type' => isset( $data['type'] ) ? $data['type'] : '',
            'is_project' => $isProject,
            'description' => isset( $data['description'] ) ? $data['description'] : '',
            'date' => $date,
            'date_iso' => $date ? gmdate( 'Y-m-d', $date ) : '',
            'release_name' => isset( $data['release_name'] ) ? $data['release_name'] : '',
            'release_url' => !empty( $data['release_url'] )
                ? $data['release_url']
                : 'https://github.com/' . $repository . '/releases/tag/' . rawurlencode( isset( $data['tag'] ) ? $data['tag'] : 'v' . $data['version'] ),
            'repository_url' => 'https://github.com/' . $repository,
            'notes_summary' => $notes['summary'],
            'notes_items' => $notes['items'],
            'notes_more' => $notes['more'],
            'constraint' => $constraint,
            'require' => 'composer require ' . $name . ':"' . $constraint . '"',
            'create_project' => $isProject ? 'composer create-project ' . $name . ' ' . $short : '',
            'create_project_pinned' => $isProject ? 'composer create-project ' . $name . ' ' . $short . ' ' . $data['version'] : '',
            'checked' => isset( $entry['fetched'] ) ? (int)$entry['fetched'] : 0,
        ) );
    }

    /** owner/repo of a github.com source URL; the package name when the source is elsewhere. */
    private static function gitHubRepository( $url, $name )
    {
        if ( preg_match( '#github\.com[/:]([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(\.git)?/?$#', (string)$url, $match ) )
            return $match[1] . '/' . $match[2];
        return $name;
    }

    /** A GitHub token from GitHubTokenFile, when one is set and readable; never printed or logged. */
    private static function gitHubToken( array $settings )
    {
        $file = $settings['github_token_file'];
        if ( $file === '' || !is_readable( $file ) )
            return '';
        $token = trim( (string)@file_get_contents( $file ) );
        return preg_match( '/^[A-Za-z0-9_]{20,255}$/', $token ) ? $token : '';
    }

    private static function cacheDirectory()
    {
        $base = class_exists( 'eZSys' ) ? eZSys::cacheDirectory() : sys_get_temp_dir();
        return rtrim( $base, '/' ) . '/expslash/releases';
    }

    private static function cacheFile( $name )
    {
        return self::cacheDirectory() . '/' . str_replace( '/', '--', $name ) . '.json';
    }

    private static function readCache( $name )
    {
        $file = self::cacheFile( $name );
        if ( !is_file( $file ) )
            return false;
        $entry = json_decode( (string)@file_get_contents( $file ), true );
        return is_array( $entry ) ? $entry : false;
    }

    private static function writeCache( $name, array $entry )
    {
        $directory = self::cacheDirectory();
        if ( !is_dir( $directory ) && !@mkdir( $directory, 0775, true ) && !is_dir( $directory ) )
            return false;
        $file = self::cacheFile( $name );
        $temporary = $file . '.' . getmypid() . '.tmp';
        if ( @file_put_contents( $temporary, json_encode( $entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) === false )
            return false;
        @chmod( $temporary, 0664 );
        return @rename( $temporary, $file );
    }

    /** A non-blocking lock: when another request renews the answers, this one shows the cached ones. */
    private static function lock()
    {
        $directory = self::cacheDirectory();
        if ( !is_dir( $directory ) && !@mkdir( $directory, 0775, true ) && !is_dir( $directory ) )
            return false;
        $handle = @fopen( $directory . '/.lock', 'c' );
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
        flock( $handle, LOCK_UN );
        fclose( $handle );
    }

    /** Forgets the request-wide memo (tests, CLI scripts that run fetch() more than once). */
    public static function reset()
    {
        self::$memo = array();
    }
}
