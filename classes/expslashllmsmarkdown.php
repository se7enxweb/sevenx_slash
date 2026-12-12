<?php
/**
 * File containing the expSlashLlmsMarkdown class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * Turns the stored XML of a rich text attribute (ezxmltext) into Markdown, for llms.txt.
 *
 *     $md = new expSlashLlmsMarkdown( 'https://project.slashnews.earth', 3 );
 *     $text = $md->convert( $attribute->attribute( 'data_text' ) );
 *
 * Sections become headings (the outermost section's header at the base level given), paragraphs, lists, tables,
 * literal blocks (fenced code) and links are kept; images and embedded objects are left out. Links to nodes and
 * objects become absolute addresses on the base URL; links from the URL table (url_id) are looked up there. The
 * resolvers can be replaced, so the class runs without a database in the tests.
 */
class expSlashLlmsMarkdown
{
    /** @var string Base URL without a trailing slash */
    private $baseURL;

    /** @var int Heading level of the outermost section's header */
    private $baseLevel;

    /** @var callable|null function( $type, $id ) returning an address or '' */
    private $linkResolver;

    public function __construct( $baseURL = '', $baseLevel = 2, $linkResolver = null )
    {
        $this->baseURL = rtrim( (string)$baseURL, '/' );
        $this->baseLevel = max( 1, (int)$baseLevel );
        $this->linkResolver = $linkResolver;
    }

    /**
     * Markdown of a stored ezxmltext document; '' for an empty or unreadable one.
     */
    public function convert( $xml )
    {
        $xml = trim( (string)$xml );
        if ( $xml === '' )
            return '';
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $previous = libxml_use_internal_errors( true );
        $loaded = $doc->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$loaded || !$doc->documentElement )
            return '';
        $blocks = $this->blocks( $doc->documentElement, 0 );
        return self::tidy( implode( "\n\n", $blocks ) );
    }

    /**
     * Plain text of a stored ezxmltext document: the Markdown without emphasis and with links as their text.
     */
    public function plain( $xml )
    {
        $text = $this->convert( $xml );
        $text = preg_replace( '/\[([^\]]*)\]\([^)]*\)/u', '$1', $text );
        $text = str_replace( array( '**', '`' ), '', $text );
        $text = preg_replace( '/(^|\s)\*([^*\s][^*]*)\*/u', '$1$2', $text );
        return trim( preg_replace( "/\n{2,}/", "\n\n", $text ) );
    }

    /**
     * The block-level Markdown of a section's children.
     *
     * @return string[]
     */
    private function blocks( DOMNode $parent, $depth )
    {
        $out = array();
        foreach ( $parent->childNodes as $node )
        {
            if ( !$node instanceof DOMElement )
                continue;
            switch ( $node->localName )
            {
                case 'section':
                    $out = array_merge( $out, $this->blocks( $node, $depth + 1 ) );
                    break;
                case 'header':
                    $text = self::oneLine( $this->inline( $node ) );
                    if ( $text !== '' )
                        $out[] = str_repeat( '#', min( 6, $this->baseLevel + max( 0, $depth - 1 ) ) ) . ' ' . $text;
                    break;
                case 'paragraph':
                    $out = array_merge( $out, $this->paragraph( $node, '' ) );
                    break;
                default:
                    $block = $this->block( $node, '' );
                    if ( $block !== '' )
                        $out[] = $block;
            }
        }
        return $out;
    }

    /**
     * A paragraph: its inline text, with the lists, tables and literal blocks it holds as blocks of their own.
     *
     * @return string[]
     */
    private function paragraph( DOMElement $paragraph, $indent )
    {
        $out = array();
        $inline = '';
        foreach ( $paragraph->childNodes as $node )
        {
            if ( $node instanceof DOMElement && in_array( $node->localName, array( 'ul', 'ol', 'table', 'literal', 'embed', 'custom' ), true )
                 && ( $node->localName !== 'custom' || $this->isBlockCustom( $node ) ) )
            {
                if ( trim( $inline ) !== '' )
                    $out[] = $indent . self::wrapLines( trim( $inline ), $indent );
                $inline = '';
                $block = $this->block( $node, $indent );
                if ( $block !== '' )
                    $out[] = $block;
                continue;
            }
            $inline .= $this->inlineNode( $node );
        }
        if ( trim( $inline ) !== '' )
            $out[] = $indent . self::wrapLines( trim( $inline ), $indent );
        return $out;
    }

    /**
     * A block element: list, table, literal, custom tag. Embedded objects give ''.
     */
    private function block( DOMElement $node, $indent )
    {
        switch ( $node->localName )
        {
            case 'ul':
            case 'ol':
                return $this->listBlock( $node, $indent );
            case 'table':
                return $this->table( $node, $indent );
            case 'literal':
                $text = rtrim( str_replace( "\r", '', $node->textContent ) );
                if ( trim( $text ) === '' )
                    return '';
                $fence = strpos( $text, '```' ) !== false ? '~~~' : '```';
                $lines = explode( "\n", $text );
                foreach ( $lines as $i => $line )
                    $lines[$i] = $indent . $line;
                return $indent . $fence . "\n" . implode( "\n", $lines ) . "\n" . $indent . $fence;
            case 'custom':
                $inner = array();
                foreach ( $node->childNodes as $child )
                {
                    if ( $child instanceof DOMElement && $child->localName === 'paragraph' )
                        $inner = array_merge( $inner, $this->paragraph( $child, '' ) );
                    elseif ( $child instanceof DOMElement && $child->localName === 'section' )
                        $inner = array_merge( $inner, $this->blocks( $child, 1 ) );
                }
                if ( !$inner )
                {
                    $text = trim( $this->inline( $node ) );
                    if ( $text !== '' )
                        $inner[] = $text;
                }
                $text = implode( "\n\n", $inner );
                if ( $text === '' )
                    return '';
                if ( $node->getAttribute( 'name' ) === 'quote' )
                    return $indent . '> ' . str_replace( "\n", "\n" . $indent . '> ', $text );
                return $indent . str_replace( "\n", "\n" . $indent, $text );
            default:
                return '';
        }
    }

    private function listBlock( DOMElement $list, $indent )
    {
        $ordered = $list->localName === 'ol';
        $lines = array();
        $number = 0;
        foreach ( $list->childNodes as $li )
        {
            if ( !$li instanceof DOMElement || $li->localName !== 'li' )
                continue;
            $number++;
            $marker = $ordered ? $number . '. ' : '- ';
            $childIndent = $indent . str_repeat( ' ', strlen( $marker ) );
            $parts = array();
            foreach ( $li->childNodes as $child )
            {
                if ( $child instanceof DOMElement && $child->localName === 'paragraph' )
                    $parts = array_merge( $parts, $this->paragraph( $child, $childIndent ) );
                elseif ( $child instanceof DOMElement )
                {
                    $block = $this->block( $child, $childIndent );
                    if ( $block !== '' )
                        $parts[] = $block;
                    elseif ( trim( $this->inlineNode( $child ) ) !== '' )
                        $parts[] = $childIndent . trim( $this->inlineNode( $child ) );
                }
                elseif ( trim( $child->textContent ) !== '' )
                    $parts[] = $childIndent . trim( $child->textContent );
            }
            if ( !$parts )
                continue;
            $first = substr( array_shift( $parts ), strlen( $childIndent ) );
            $item = $indent . $marker . $first;
            foreach ( $parts as $part )
                $item .= ( preg_match( '/^\s*([-*]|\d+\.) /', $part ) ? "\n" : "\n\n" ) . $part;
            $lines[] = $item;
        }
        return implode( "\n", $lines );
    }

    private function table( DOMElement $table, $indent )
    {
        $rows = array();
        $headerRow = false;
        foreach ( $table->childNodes as $tr )
        {
            if ( !$tr instanceof DOMElement || $tr->localName !== 'tr' )
                continue;
            $cells = array();
            $allHeaders = true;
            foreach ( $tr->childNodes as $cell )
            {
                if ( !$cell instanceof DOMElement || ( $cell->localName !== 'td' && $cell->localName !== 'th' ) )
                    continue;
                if ( $cell->localName !== 'th' )
                    $allHeaders = false;
                $text = array();
                foreach ( $cell->childNodes as $child )
                {
                    if ( $child instanceof DOMElement && $child->localName === 'paragraph' )
                        $text[] = $this->inline( $child );
                    else
                        $text[] = $this->inlineNode( $child );
                }
                $cells[] = str_replace( '|', '\\|', self::oneLine( implode( ' ', $text ) ) );
            }
            if ( !$cells )
                continue;
            if ( !$rows && $allHeaders )
                $headerRow = true;
            $rows[] = $cells;
        }
        if ( !$rows )
            return '';
        $width = 0;
        foreach ( $rows as $cells )
            $width = max( $width, count( $cells ) );
        foreach ( $rows as $i => $cells )
            $rows[$i] = array_pad( $cells, $width, '' );
        if ( !$headerRow )
            array_unshift( $rows, array_fill( 0, $width, ' ' ) );
        $out = array();
        foreach ( $rows as $i => $cells )
        {
            $out[] = $indent . '| ' . implode( ' | ', $cells ) . ' |';
            if ( $i === 0 )
                $out[] = $indent . '|' . str_repeat( '---|', $width );
        }
        return implode( "\n", $out );
    }

    private function isBlockCustom( DOMElement $node )
    {
        foreach ( $node->childNodes as $child )
        {
            if ( $child instanceof DOMElement && in_array( $child->localName, array( 'paragraph', 'section' ), true ) )
                return true;
        }
        return $node->getAttribute( 'name' ) === 'quote';
    }

    /**
     * The inline Markdown of an element's children.
     */
    private function inline( DOMNode $node )
    {
        $text = '';
        foreach ( $node->childNodes as $child )
            $text .= $this->inlineNode( $child );
        return $text;
    }

    private function inlineNode( DOMNode $node )
    {
        if ( $node instanceof DOMText )
            return preg_replace( '/[ \t\r\n]+/', ' ', $node->data );
        if ( !$node instanceof DOMElement )
            return '';
        switch ( $node->localName )
        {
            case 'strong':
                return self::emphasis( $this->inline( $node ), '**' );
            case 'emphasize':
                return self::emphasis( $this->inline( $node ), '*' );
            case 'line':
                return $this->inline( $node ) . "\n";
            case 'link':
                $text = trim( $this->inline( $node ) );
                $url = $this->linkURL( $node );
                if ( $url === '' || $text === '' )
                    return $text;
                if ( $text === $url )
                    return '<' . $url . '>';
                return '[' . str_replace( array( '[', ']' ), array( '(', ')' ), $text ) . '](' . str_replace( array( ' ', ')' ), array( '%20', '%29' ), $url ) . ')';
            case 'literal':
                return '`' . str_replace( '`', "'", trim( $node->textContent ) ) . '`';
            case 'anchor':
            case 'embed':
            case 'embed-inline':
                return '';
            case 'custom':
                return $this->inline( $node );
            default:
                return $this->inline( $node );
        }
    }

    private function linkURL( DOMElement $link )
    {
        $url = '';
        if ( $link->hasAttribute( 'url_id' ) )
            $url = $this->resolve( 'url', (int)$link->getAttribute( 'url_id' ) );
        elseif ( $link->hasAttribute( 'node_id' ) )
            $url = $this->resolve( 'node', (int)$link->getAttribute( 'node_id' ) );
        elseif ( $link->hasAttribute( 'object_id' ) )
            $url = $this->resolve( 'object', (int)$link->getAttribute( 'object_id' ) );
        elseif ( $link->hasAttribute( 'href' ) )
            $url = $link->getAttribute( 'href' );
        $url = trim( (string)$url );
        if ( $url !== '' && $link->hasAttribute( 'anchor_name' ) )
            $url .= '#' . $link->getAttribute( 'anchor_name' );
        if ( $url === '' || preg_match( '#^(javascript|data):#i', $url ) )
            return '';
        if ( $url[0] === '/' && $this->baseURL !== '' && substr( $url, 0, 2 ) !== '//' )
            $url = $this->baseURL . $url;
        if ( $url[0] === '#' )
            return '';
        return $url;
    }

    private function resolve( $type, $id )
    {
        if ( $id <= 0 )
            return '';
        if ( $this->linkResolver )
            return (string)call_user_func( $this->linkResolver, $type, $id );
        return self::defaultResolver( $type, $id, $this->baseURL );
    }

    /**
     * Address of a URL table entry, a node or an object (its main node), on the base URL.
     */
    public static function defaultResolver( $type, $id, $baseURL )
    {
        if ( $type === 'url' )
        {
            $url = class_exists( 'eZURL' ) ? eZURL::url( $id ) : '';
            return is_string( $url ) ? $url : '';
        }
        $node = false;
        if ( $type === 'node' && class_exists( 'eZContentObjectTreeNode' ) )
            $node = eZContentObjectTreeNode::fetch( $id );
        elseif ( $type === 'object' && class_exists( 'eZContentObjectTreeNode' ) )
            $node = eZContentObjectTreeNode::fetchByContentObjectID( $id, true, false );
        if ( is_array( $node ) )
            $node = reset( $node );
        if ( !$node instanceof eZContentObjectTreeNode )
            return '';
        $alias = $node->attribute( 'url_alias' );
        return rtrim( $baseURL, '/' ) . '/' . ( $node->attribute( 'node_id' ) == eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' ) ? '' : ltrim( $alias, '/' ) );
    }

    private static function emphasis( $text, $mark )
    {
        if ( trim( $text ) === '' )
            return $text;
        preg_match( '/^(\s*)(.*?)(\s*)$/su', $text, $m );
        return $m[1] . $mark . $m[2] . $mark . $m[3];
    }

    private static function oneLine( $text )
    {
        return trim( preg_replace( '/\s+/u', ' ', $text ) );
    }

    /**
     * Keeps explicit line breaks (line elements) inside a block, indented like the block.
     */
    private static function wrapLines( $text, $indent )
    {
        $lines = array_map( 'trim', explode( "\n", trim( $text ) ) );
        $lines = array_values( array_filter( $lines, 'strlen' ) );
        return implode( "\n" . $indent, $lines );
    }

    /**
     * No trailing spaces, at most one empty line in a row, outside fenced blocks.
     */
    public static function tidy( $text )
    {
        $out = array();
        $blank = 0;
        $fenced = false;
        foreach ( explode( "\n", str_replace( "\r", '', $text ) ) as $line )
        {
            if ( preg_match( '/^\s*(```|~~~)/', $line ) )
                $fenced = !$fenced;
            if ( !$fenced )
                $line = rtrim( $line );
            if ( !$fenced && $line === '' )
            {
                if ( ++$blank > 1 )
                    continue;
            }
            else
                $blank = 0;
            $out[] = $line;
        }
        return trim( implode( "\n", $out ), "\n" );
    }

    /**
     * Words in a text, as a word processor counts them: runs of characters between white space.
     */
    public static function wordCount( $text )
    {
        return count( preg_split( '/\s+/u', trim( (string)$text ), -1, PREG_SPLIT_NO_EMPTY ) );
    }
}
