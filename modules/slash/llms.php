<?php
/**
 * The view slash/llms: the llms.txt of this siteaccess (Variant empty) or its llms-full.txt (Variant "full"), as
 * text/plain. A siteaccess without an llms.txt profile answers 404, like any address it does not have.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/** @var array $Params */
$Module = isset( $Params['Module'] ) ? $Params['Module'] : null;

// Not found, through the kernel's error module when the view runs as a module view, else as a bare 404
$notFound = function () use ( $Module )
{
    if ( $Module instanceof eZModule )
        return $Module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );
    header( 'HTTP/1.1 404 Not Found', true, 404 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    echo "Not found\n";
    eZExecution::cleanExit();
};

foreach ( array( 'expSlashLlmsTxt' => 'expslashllmstxt.php', 'expSlashLlmsBuilder' => 'expslashllmsbuilder.php',
                 'expSlashLlmsMarkdown' => 'expslashllmsmarkdown.php', 'expSlashReleases' => 'expslashreleases.php' ) as $class => $file )
{
    if ( !class_exists( $class ) )
        require_once __DIR__ . '/../../classes/' . $file;
}

$variant = isset( $Params['Variant'] ) ? (string)$Params['Variant'] : '';
if ( $variant !== '' && $variant !== expSlashLlmsTxt::VARIANT_FULL )
    return $notFound();
$variant = $variant === '' ? expSlashLlmsTxt::VARIANT_INDEX : $variant;

$profile = expSlashLlmsTxt::profile();
$file = $profile !== '' ? expSlashLlmsTxt::current( $profile, $variant ) : false;
if ( !$file )
    return $notFound();

$config = expSlashLlmsTxt::config( $profile );
$etag = '"' . substr( sha1( $file['meta']['signature'] . '/' . $file['meta']['built'] . '/' . $variant ), 0, 32 ) . '"';
$lastModified = gmdate( 'D, d M Y H:i:s', (int)$file['meta']['built'] ) . ' GMT';

if ( method_exists( 'eZExecution', 'discardOutputBuffers' ) )
    eZExecution::discardOutputBuffers();
else
    while ( ob_get_level() > 0 && @ob_end_clean() );

header( 'Content-Type: text/plain; charset=utf-8' );
header( 'Cache-Control: public, max-age=' . $config['_max_age'] );
header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $config['_max_age'] ) . ' GMT' );
header( 'Last-Modified: ' . $lastModified );
header( 'ETag: ' . $etag );
header( 'X-Content-Type-Options: nosniff' );
header_remove( 'Pragma' );

$ifNoneMatch = eZSys::serverVariable( 'HTTP_IF_NONE_MATCH', true );
if ( is_string( $ifNoneMatch ) && $ifNoneMatch !== '' && in_array( $etag, array_map( 'trim', explode( ',', $ifNoneMatch ) ), true ) )
{
    header( 'HTTP/1.1 304 Not Modified', true, 304 );
    eZExecution::cleanExit();
}

header( 'Content-Length: ' . filesize( $file['path'] ) );
if ( eZSys::serverVariable( 'REQUEST_METHOD', true ) !== 'HEAD' )
    readfile( $file['path'] );
eZExecution::cleanExit();
