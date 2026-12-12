<?php
/**
 * File containing the expSlashLlmsBuilder class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * Builds the llms.txt and llms-full.txt of one profile (expslash.ini [LlmsTxt_<profile>]) from its parts, in the
 * order of Sections[] (llms.txt) and FullSections[] (llms-full.txt). Each entry names a part:
 *
 *     intro                  the H1 title, the blockquote summary and IntroFile
 *     index                  a link list of the pages in PageList[], with their intros
 *     packages               a link list of the packages, with the latest release of each (expSlashReleases)
 *     page:<name>[|<title>]  a page by its address below the root, whole ('home' is the root node itself)
 *     node:<id>[|<title>]    any node's text attributes, whole
 *     file:<path>            a Markdown file of the installation, as it is ({generated}, {base_url} filled in)
 *     doc:<path>[|<url>]     a Markdown file of a package, its headings moved one level down
 *     classes                the content classes in ContentClasses[] with every attribute, from the database
 *     settings[:compact]     the settings files in SettingsFiles[]: every block and setting with its comment
 *                            (compact: each block on one line, settings and defaults only)
 *     releases               the latest release of each package and its release notes
 *     links:<name>           a link list from [LlmsTxtLinks_<name>]
 *     categories             the categories below CategoryPath, two levels, with story counts and feeds
 *     feeds                  the RSS feeds that are not a category's own (ExcludeFeedPattern left out)
 *     counts                 the number of published objects of CountClasses[] below RootNodeID
 *
 * The builder reads without policy limitation, but only visible, published nodes below the profile's root (and the
 * nodes named in node: parts), the class definitions and the files named in the settings. It never lists members:
 * user objects are counted, and feeds matching ExcludeFeedPattern (members' own feeds) are left out.
 */
class expSlashLlmsBuilder
{
    /** @var array */
    private $config;

    /** @var string[] Files read during the build, for the signature */
    private $files = array();

    /** @var array|null Release entries, read once */
    private $releases = null;

    /** @var eZContentObjectTreeNode|null|false */
    private $root = null;

    /** @var bool Building llms-full.txt (true) or llms.txt (false) */
    private $full = false;

    public function __construct( array $config )
    {
        $this->config = $config;
    }

    /**
     * A short string that changes whenever a source of the files changes.
     */
    public function signature()
    {
        $parts = array();
        $parts[] = json_encode( $this->config );
        $parts[] = (string)$this->newestModification();
        foreach ( $this->referencedFiles() as $file )
            $parts[] = $file . '@' . ( is_file( $file ) ? filemtime( $file ) . ':' . filesize( $file ) : '-' );
        foreach ( array( __FILE__, __DIR__ . '/expslashllmsmarkdown.php', __DIR__ . '/expslashllmstxt.php' ) as $file )
            $parts[] = basename( $file ) . '@' . filemtime( $file );
        foreach ( $this->releaseEntries() as $name => $entry )
            $parts[] = $name . '=' . ( !empty( $entry['version'] ) ? $entry['version'] : '?' );
        return sha1( implode( "\n", $parts ) );
    }

    /**
     * @return array( 'llms' => string, 'full' => string, 'sections' => string[], 'sections_full' => string[], 'sources' => array )
     */
    public function build()
    {
        $this->full = false;
        $index = $this->assemble( $this->listSetting( 'Sections' ) );
        $fullList = $this->listSetting( 'FullSections' );
        $this->full = true;
        $full = $fullList ? $this->assemble( $fullList ) : $index;
        $this->full = false;
        return array(
            'llms' => $index['text'],
            'full' => $full['text'],
            'sections' => $index['headings'],
            'sections_full' => $full['headings'],
            'sources' => array( 'files' => array_values( array_unique( $this->files ) ),
                                'newest_modification' => $this->newestModification() ),
        );
    }

    private function assemble( array $sections )
    {
        $blocks = array();
        foreach ( $sections as $section )
        {
            $text = trim( $this->section( $section ) );
            if ( $text !== '' )
                $blocks[] = $text;
        }
        $text = expSlashLlmsMarkdown::tidy( implode( "\n\n", $blocks ) ) . "\n";
        preg_match_all( '/^## (.+)$/m', preg_replace( '/^(```|~~~).*?^\1/sm', '', $text ), $matches );
        return array( 'text' => $text, 'headings' => $matches[1] );
    }

    private function section( $section )
    {
        $section = trim( $section );
        $argument = '';
        if ( strpos( $section, ':' ) !== false )
            list( $section, $argument ) = explode( ':', $section, 2 );
        switch ( $section )
        {
            case 'intro':      return $this->intro();
            case 'index':      return $this->index();
            case 'packages':   return $this->packages();
            case 'page':       return $this->page( $argument );  // page:<name>[|<title>]
            case 'node':       return $this->nodeSection( $argument );
            case 'file':       return $this->fileSection( $argument );
            case 'doc':        return $this->docSection( $argument );
            case 'classes':    return $this->classes();
            case 'settings':   return $this->settings( $argument === 'compact' );
            case 'releases':   return $this->releasesSection();
            case 'links':      return $this->links( $argument );
            case 'categories': return $this->categories();
            case 'feeds':      return $this->feeds();
            case 'counts':     return $this->counts();
        }
        eZDebug::writeWarning( "Unknown llms.txt section '$section'", __METHOD__ );
        return '';
    }

    /* ---------------------------------------------------------------- parts */

    private function intro()
    {
        $out = '# ' . $this->setting( 'Title', 'llms.txt' ) . "\n\n";
        $summary = $this->setting( 'Summary', '' );
        $root = $this->root();
        if ( $summary === '' && $root )
        {
            $attribute = $this->firstAttribute( $root, array( 'short_description', 'intro' ) );
            if ( $attribute )
                $summary = $this->markdown( 2 )->plain( $attribute->attribute( 'data_text' ) );
        }
        if ( $summary !== '' )
            $out .= '> ' . preg_replace( '/\s*\n\s*/', ' ', $summary ) . "\n\n";
        $file = $this->setting( 'IntroFile', '' );
        if ( $file !== '' )
            $out .= $this->readFile( $file );
        return $out;
    }

    private function index()
    {
        $out = '## ' . $this->setting( 'IndexTitle', 'Pages' ) . "\n\n";
        foreach ( $this->listSetting( 'PageList' ) as $name )
        {
            $node = $this->pageNode( $name );
            if ( !$node )
                continue;
            $intro = '';
            $attribute = $this->firstAttribute( $node, array( 'intro', 'short_description' ) );
            if ( $attribute )
                $intro = preg_replace( '/\s+/', ' ', $this->markdown( 3 )->plain( $attribute->attribute( 'data_text' ) ) );
            $out .= '- [' . $this->pageTitle( $node ) . '](' . $this->nodeURL( $node ) . ')' . ( $intro !== '' ? ': ' . $intro : '' ) . "\n";
        }
        return $out;
    }

    private function packages()
    {
        $out = '## ' . $this->setting( 'PackagesTitle', 'Packages and repositories' ) . "\n\n";
        $text = $this->setting( 'PackagesText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        foreach ( $this->releaseEntries() as $name => $entry )
        {
            $line = '- [' . $name . '](' . $entry['repository_url'] . ')';
            $descriptions = isset( $this->config['PackageDescription'] ) && is_array( $this->config['PackageDescription'] )
                ? $this->config['PackageDescription'] : array();
            $description = isset( $descriptions[$name] ) ? $descriptions[$name] : ( isset( $entry['description'] ) ? $entry['description'] : '' );
            if ( trim( $description ) !== '' )
                $line .= ': ' . rtrim( trim( $description ), '. ' ) . '.';
            if ( !empty( $entry['available'] ) )
            {
                $line .= ' Latest release ' . $entry['version'] . ( $entry['date_iso'] ? ' (' . $entry['date_iso'] . ')' : '' )
                       . ': [release notes](' . $entry['release_url'] . '), [Packagist](' . $entry['packagist_url'] . '). Install: `'
                       . ( !empty( $entry['create_project'] ) ? $entry['create_project'] : $entry['require'] ) . '`.';
            }
            else
                $line .= ' [Packagist](' . $entry['packagist_url'] . ').';
            $out .= $line . "\n";
        }
        return $out;
    }

    private function page( $argument )
    {
        $parts = explode( '|', $argument, 2 );
        $node = $this->pageNode( $parts[0] );
        if ( !$node )
            return '';
        return $this->nodeText( $node, isset( $parts[1] ) && trim( $parts[1] ) !== '' ? trim( $parts[1] ) : $this->pageTitle( $node ) );
    }

    private function nodeSection( $argument )
    {
        $parts = explode( '|', $argument, 2 );
        $node = eZContentObjectTreeNode::fetch( (int)$parts[0] );
        if ( !$node instanceof eZContentObjectTreeNode || !$this->isVisible( $node ) )
            return '';
        return $this->nodeText( $node, isset( $parts[1] ) && trim( $parts[1] ) !== '' ? trim( $parts[1] ) : $this->pageTitle( $node ) );
    }

    /**
     * A node as a section: its title, its address, its intro and its body.
     */
    private function nodeText( eZContentObjectTreeNode $node, $title )
    {
        $out = '## ' . $title . "\n\nSource: " . $this->nodeURL( $node ) . "\n\n";
        // llms.txt has the intros in its index already (PageIntros=index); llms-full.txt has them everywhere
        $intro = ( $this->full || $this->setting( 'PageIntros', 'enabled' ) !== 'index' )
            ? $this->firstAttribute( $node, array( 'intro', 'short_description' ) ) : false;
        if ( $intro )
            $out .= $this->markdown( 3 )->convert( $intro->attribute( 'data_text' ) ) . "\n\n";
        $body = $this->firstAttribute( $node, array( 'body', 'description' ) );
        if ( $body )
            $out .= $this->markdown( 3 )->convert( $body->attribute( 'data_text' ) ) . "\n";
        return $out;
    }

    private function fileSection( $path )
    {
        return $this->readFile( $path );
    }

    private function docSection( $argument )
    {
        $parts = explode( '|', $argument, 2 );
        $text = $this->readFile( $parts[0], false );
        if ( $text === '' )
            return '';
        $fenced = false;
        $lines = array();
        $first = true;
        foreach ( explode( "\n", $text ) as $line )
        {
            if ( preg_match( '/^(```|~~~)/', $line ) )
                $fenced = !$fenced;
            if ( !$fenced && preg_match( '/^(#{1,5}) (.*)$/', $line, $m ) )
            {
                $line = '#' . $m[1] . ' ' . $m[2];
                if ( $first && isset( $parts[1] ) && trim( $parts[1] ) !== '' )
                    $line .= "\n\nSource: " . trim( $parts[1] );
                $first = false;
            }
            $lines[] = $line;
        }
        return implode( "\n", $lines );
    }

    private function classes()
    {
        $identifiers = $this->listSetting( 'ContentClasses' );
        if ( !$identifiers )
            return '';
        $out = '## ' . $this->setting( 'ClassesTitle', 'Content classes and attributes' ) . "\n\n";
        $text = $this->setting( 'ClassesText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        foreach ( $identifiers as $identifier )
        {
            $class = eZContentClass::fetchByIdentifier( $identifier );
            if ( !$class instanceof eZContentClass )
                continue;
            $out .= '### ' . $class->attribute( 'name' ) . ' (`' . $identifier . '`)' . "\n\n";
            $description = '';
            if ( $class->hasAttribute( 'description' ) )
                $description = trim( (string)$class->attribute( 'description' ) );
            $facts = array();
            if ( $class->attribute( 'is_container' ) )
                $facts[] = 'a container (it can have children)';
            $facts[] = 'object name pattern `' . $class->attribute( 'contentobject_name' ) . '`';
            $out .= ( $description !== '' ? $description . ' ' : '' ) . ucfirst( implode( '; ', $facts ) ) . ".\n\n";
            foreach ( $class->fetchAttributes() as $attribute )
            {
                $flags = array();
                if ( $attribute->attribute( 'is_required' ) )
                    $flags[] = 'required';
                if ( $attribute->attribute( 'is_searchable' ) )
                    $flags[] = 'searchable';
                if ( $attribute->attribute( 'is_information_collector' ) )
                    $flags[] = 'collects information';
                if ( !$attribute->attribute( 'can_translate' ) )
                    $flags[] = 'not translated';
                $out .= '- `' . $attribute->attribute( 'identifier' ) . '` (' . $attribute->attribute( 'name' ) . '): '
                      . $this->datatypeName( $attribute->attribute( 'data_type_string' ) )
                      . ( $flags ? '; ' . implode( ', ', $flags ) : '' ) . "\n";
            }
            $out .= "\n";
        }
        return $out;
    }

    private function settings( $compact = false )
    {
        $files = $this->listSetting( 'SettingsFiles' );
        if ( !$files )
            return '';
        $out = '## ' . $this->setting( 'SettingsTitle', 'Configuration reference' ) . "\n\n";
        $text = $this->setting( $compact ? 'SettingsCompactText' : 'SettingsText', $this->setting( 'SettingsText', '' ) );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        foreach ( $files as $path )
        {
            $content = $this->readFile( $path, false );
            if ( $content === '' )
                continue;
            $name = preg_replace( '/\.append(\.php)?$/', '', basename( $path ) );
            if ( $compact )
            {
                $out .= '- **' . $name . '** (`' . $path . '`): ' . $this->iniCompact( $content, $this->setting( 'SettingsSkipBlocks', '' ) ) . "\n";
                continue;
            }
            $out .= '### ' . $name . "\n\nFile: `" . $path . '`; a site changes it in `settings/override/' . $name
                  . '.append.php` or in a siteaccess.' . "\n\n" . $this->iniReference( $content, $this->setting( 'SettingsSkipBlocks', '' ) ) . "\n";
        }
        return $out;
    }

    /**
     * Every block of an INI file on one line with its settings and their defaults, without the comments.
     */
    public function iniCompact( $content, $skipBlocks = '' )
    {
        $blocks = array();
        foreach ( explode( "\n", $this->iniReference( $content, $skipBlocks ) ) as $line )
        {
            if ( preg_match( '/^`\[([^\]]+)\]`/', $line, $m ) )
                $blocks[] = array( 'name' => $m[1], 'settings' => array() );
            elseif ( $blocks && preg_match( '/^- `([^`]+)`(?: \(empty\))?(?:: (`.*?`(?:, `.*?`)*|empty))?/', $line, $m ) )
                $blocks[count( $blocks ) - 1]['settings'][] = isset( $m[2] ) && $m[2] !== '' && substr( $m[1], -2 ) === '[]'
                    ? '`' . $m[1] . '` = ' . $m[2] : '`' . $m[1] . '`';
        }
        $parts = array();
        foreach ( $blocks as $block )
            $parts[] = '[' . $block['name'] . '] ' . ( $block['settings'] ? implode( ', ', $block['settings'] ) : '(no settings)' );
        return implode( '; ', $parts );
    }

    /**
     * Every block and setting of an INI file, with the comment above it; secrets are masked.
     */
    public function iniReference( $content, $skipBlocks = '' )
    {
        $skipping = false;
        $content = preg_replace( '#^\s*<\?php\s*/\*\s*#', '', $content );
        $content = preg_replace( '#\*/\s*\?>\s*$#', '', $content );
        $out = array();
        $comment = array();
        $block = '';
        $arrays = array();
        $flush = function () use ( &$arrays, &$out ) {
            foreach ( $arrays as $key => $entry )
            {
                $values = $entry['values'];
                $line = '- `' . $key . '[]`: ' . ( $values ? '`' . implode( '`, `', $values ) . '`' : 'empty' );
                if ( $entry['comment'] !== '' )
                    $line .= '. ' . $entry['comment'];
                $out[$entry['position']] = $line;
            }
            $arrays = array();
        };
        foreach ( explode( "\n", str_replace( "\r", '', $content ) ) as $line )
        {
            $trim = trim( $line );
            if ( $trim === '' )
                continue;
            if ( $trim[0] === '#' || $trim[0] === ';' )
            {
                $text = trim( substr( $trim, 1 ) );
                if ( $text === '' || preg_match( '/^\?ini /', $text ) || preg_match( '/^#?\s*[A-Za-z0-9_]+(\[[^\]]*\])?=/', $text )
                     || preg_match( '/^\[[A-Za-z0-9_\-]+\]$/', $text ) )
                    continue;
                $comment[] = $text;
                continue;
            }
            if ( preg_match( '/^\[([^\]]+)\]$/', $trim, $m ) )
            {
                $flush();
                $block = $m[1];
                $skipping = $skipBlocks !== '' && @preg_match( $skipBlocks, $block );
                if ( $skipping )
                {
                    $comment = array();
                    continue;
                }
                $out[] = '';
                $out[] = '`[' . $block . ']`' . ( $comment ? ' ' . self::sentence( implode( ' ', $comment ) ) : '' );
                $out[] = '';
                $comment = array();
                continue;
            }
            if ( !$skipping && preg_match( '/^([A-Za-z0-9_\-]+)\[\]$/', $trim, $m ) )
            {
                // an array emptied before its values: the comment above it belongs to the array
                $text = self::sentence( implode( ' ', $comment ) );
                $comment = array();
                if ( !isset( $arrays[$m[1]] ) )
                {
                    $out[] = '';
                    end( $out );
                    $arrays[$m[1]] = array( 'values' => array(), 'comment' => $text, 'position' => key( $out ) );
                }
                elseif ( $text !== '' )
                    $arrays[$m[1]]['comment'] = trim( $arrays[$m[1]]['comment'] . ' ' . $text );
                continue;
            }
            if ( $skipping || !preg_match( '/^([A-Za-z0-9_\-]+)(\[([^\]]*)\])?=(.*)$/', $trim, $m ) )
            {
                $comment = array();
                continue;
            }
            $key = $m[1];
            $isArray = isset( $m[2] ) && $m[2] !== '';
            $index = isset( $m[3] ) ? $m[3] : '';
            $value = self::maskSecret( $key . $index, $m[4] );
            $text = self::sentence( implode( ' ', $comment ) );
            $comment = array();
            if ( $isArray && $index === '' )
            {
                if ( !isset( $arrays[$key] ) )
                {
                    $out[] = '';
                    end( $out );
                    $arrays[$key] = array( 'values' => array(), 'comment' => $text, 'position' => key( $out ) );
                }
                elseif ( $text !== '' )
                    $arrays[$key]['comment'] = trim( $arrays[$key]['comment'] . ' ' . $text );
                if ( $value !== '' )
                    $arrays[$key]['values'][] = $value;
                continue;
            }
            $name = $isArray ? $key . '[' . $index . ']' : $key;
            $out[] = '- `' . $name . '=' . $value . '`' . ( $value === '' ? ' (empty)' : '' ) . ( $text !== '' ? ': ' . $text : '' );
        }
        $flush();
        $lines = array();
        foreach ( $out as $line )
        {
            if ( $line === '' && ( !$lines || end( $lines ) === '' ) )
                continue;
            $lines[] = $line;
        }
        return trim( implode( "\n", $lines ) ) . "\n";
    }

    private function releasesSection()
    {
        $entries = $this->releaseEntries();
        if ( !$entries )
            return '';
        $out = '## ' . $this->setting( 'ReleasesTitle', 'Releases' ) . "\n\n";
        $text = $this->setting( 'ReleasesText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        $out .= "| Package | Latest release | Date | Release notes |\n|---|---|---|---|\n";
        foreach ( $entries as $name => $entry )
        {
            if ( empty( $entry['available'] ) )
                continue;
            $out .= '| ' . $name . ' | ' . $entry['version'] . ' | ' . $entry['date_iso'] . ' | ' . $entry['release_url'] . " |\n";
        }
        $out .= "\n";
        // llms.txt carries the notes of ReleaseNotesPackages[] only; llms-full.txt those of every package
        $withNotes = $this->listSetting( 'ReleaseNotesPackages' );
        foreach ( $entries as $name => $entry )
        {
            if ( empty( $entry['available'] ) || ( empty( $entry['notes_items'] ) && empty( $entry['notes_summary'] ) ) )
                continue;
            if ( !$this->full && $withNotes && !in_array( $name, $withNotes, true ) )
                continue;
            $out .= '### ' . $name . ' ' . $entry['version'] . "\n\n";
            if ( !empty( $entry['notes_summary'] ) )
                $out .= trim( $entry['notes_summary'] ) . "\n\n";
            foreach ( $entry['notes_items'] as $item )
                $out .= '- ' . $item['kind'] . ': ' . trim( $item['text'] ) . "\n";
            if ( !empty( $entry['notes_more'] ) )
                $out .= '- (more in the release notes: ' . $entry['release_url'] . ")\n";
            $out .= "\n";
        }
        return $out;
    }

    private function links( $name )
    {
        $ini = eZINI::instance( 'expslash.ini' );
        $group = 'LlmsTxtLinks_' . $name;
        if ( !$ini->hasGroup( $group ) )
            return '';
        $settings = $ini->group( $group );
        $out = '## ' . ( isset( $settings['Title'] ) ? $settings['Title'] : ucfirst( $name ) ) . "\n\n";
        if ( !empty( $settings['Text'] ) )
            $out .= $settings['Text'] . "\n\n";
        foreach ( isset( $settings['Links'] ) && is_array( $settings['Links'] ) ? $settings['Links'] : array() as $link )
        {
            $parts = array_map( 'trim', explode( '|', $link, 3 ) );
            if ( count( $parts ) < 2 || $parts[1] === '' )
                continue;
            $out .= '- [' . $parts[0] . '](' . $this->absolute( $parts[1] ) . ')' . ( !empty( $parts[2] ) ? ': ' . $parts[2] : '' ) . "\n";
        }
        return $out;
    }

    private function categories()
    {
        $node = $this->categoryNode();
        if ( !$node )
            return '';
        $exclude = array_map( 'strtolower', $this->listSetting( 'ExcludeCategories' ) );
        $feeds = $this->feedMap();
        $countClasses = $this->listSetting( 'StoryClasses' );
        $out = '## ' . $this->setting( 'CategoriesTitle', 'Categories' ) . "\n\n";
        $text = $this->setting( 'CategoriesText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        $render = function ( eZContentObjectTreeNode $parent, $indent, $depth ) use ( &$render, $exclude, $feeds, $countClasses )
        {
            $lines = '';
            $children = $parent->subTree( array( 'Depth' => 1, 'Limitation' => array(), 'ClassFilterType' => 'include',
                                                 'ClassFilterArray' => array( 'category' ), 'IgnoreVisibility' => false,
                                                 'SortBy' => array( array( 'priority', true ), array( 'name', true ) ) ) );
            foreach ( $children as $child )
            {
                $slug = strtolower( basename( $child->attribute( 'url_alias' ) ) );
                if ( in_array( $slug, $exclude, true ) )
                    continue;
                $count = $countClasses ? (int)$child->subTreeCount( array( 'Limitation' => array(), 'ClassFilterType' => 'include',
                                                                            'ClassFilterArray' => $countClasses, 'IgnoreVisibility' => false ) ) : 0;
                $line = $indent . '- [' . $child->attribute( 'name' ) . '](' . $this->nodeURL( $child ) . ')';
                $attribute = $this->firstAttribute( $child, array( 'short_description' ) );
                $description = $attribute ? preg_replace( '/\s+/', ' ', $this->markdown( 3 )->plain( $attribute->attribute( 'data_text' ) ) ) : '';
                $facts = array();
                if ( $countClasses && $count > 0 )
                    $facts[] = $count . ( $count === 1 ? ' story' : ' stories' );
                if ( isset( $feeds[$slug] ) )
                    $facts[] = 'feed ' . $feeds[$slug];
                $line .= ( $description !== '' ? ': ' . rtrim( $description, '. ' ) . '.' : '' ) . ( $facts ? ' (' . implode( '; ', $facts ) . ')' : '' );
                $lines .= $line . "\n";
                if ( $depth < 2 )
                    $lines .= $render( $child, $indent . '  ', $depth + 1 );
            }
            return $lines;
        };
        return $out . $render( $node, '', 1 );
    }

    private function feeds()
    {
        $map = $this->feedMap( true );
        if ( !$map )
            return '';
        $out = '## ' . $this->setting( 'FeedsTitle', 'Feeds' ) . "\n\n";
        $text = $this->setting( 'FeedsText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        $categories = $this->categorySlugs();
        foreach ( $map as $slug => $feed )
        {
            if ( isset( $categories[$slug] ) )
                continue;
            $out .= '- ' . $feed['url'] . ( $feed['title'] !== '' ? ': ' . $feed['title'] : '' ) . "\n";
        }
        return $out;
    }

    private function counts()
    {
        $root = $this->root();
        if ( !$root )
            return '';
        $out = '## ' . $this->setting( 'CountsTitle', 'The site in numbers' ) . "\n\n";
        $text = $this->setting( 'CountsText', '' );
        if ( $text !== '' )
            $out .= $text . "\n\n";
        foreach ( $this->listSetting( 'CountClasses' ) as $entry )
        {
            $parts = array_map( 'trim', explode( ';', $entry, 2 ) );
            $classes = array_filter( array_map( 'trim', explode( ',', $parts[0] ) ) );
            $count = (int)$root->subTreeCount( array( 'Limitation' => array(), 'ClassFilterType' => 'include',
                                                      'ClassFilterArray' => $classes, 'IgnoreVisibility' => false ) );
            $out .= '- ' . ( isset( $parts[1] ) ? $parts[1] : implode( ', ', $classes ) ) . ': ' . $count . "\n";
        }
        $feeds = $this->feedMap();
        if ( $feeds )
            $out .= '- Feeds of the site: ' . count( $feeds ) . "\n";
        $out .= "\nCounted on " . gmdate( 'F j, Y' ) . ".\n";
        return $out;
    }

    /* ---------------------------------------------------------------- helpers */

    /**
     * slug => feed address (or with $details: slug => array( 'url', 'title' )), for the published RSS exports whose
     * address does not match ExcludeFeedPattern.
     */
    private function feedMap( $details = false )
    {
        if ( !class_exists( 'eZRSSExport' ) )
            return array();
        $base = rtrim( $this->setting( 'FeedBaseURL', $this->setting( 'BaseURL', '' ) ), '/' );
        $exclude = $this->setting( 'ExcludeFeedPattern', '' );
        $map = array();
        $exports = eZRSSExport::fetchList( true );
        foreach ( is_array( $exports ) ? $exports : array() as $export )
        {
            if ( (int)$export->attribute( 'active' ) !== 1 )
                continue;
            $slug = strtolower( trim( (string)$export->attribute( 'access_url' ) ) );
            if ( $slug === '' || ( $exclude !== '' && @preg_match( $exclude, $slug ) ) )
                continue;
            // only the feeds of the site's own content: a feed whose sources all lie outside the profile's root
            // (members' own feeds, built on the users tree) is never listed
            if ( !$this->feedInsideRoot( $export ) )
                continue;
            $url = $base . '/rss/feed/' . $slug;
            $map[$slug] = $details ? array( 'url' => $url, 'title' => trim( (string)$export->attribute( 'title' ) ) ) : $url;
        }
        ksort( $map );
        return $map;
    }

    private function feedInsideRoot( eZRSSExport $export )
    {
        $root = $this->root();
        if ( !$root )
            return false;
        $rootPath = $root->attribute( 'path_string' );
        foreach ( $export->itemList() as $item )
        {
            $node = eZContentObjectTreeNode::fetch( (int)$item->attribute( 'source_node_id' ) );
            if ( $node instanceof eZContentObjectTreeNode && strpos( $node->attribute( 'path_string' ), $rootPath ) === 0 )
                return true;
        }
        return false;
    }

    private function categorySlugs()
    {
        $node = $this->categoryNode();
        if ( !$node )
            return array();
        $slugs = array();
        foreach ( $node->subTree( array( 'Depth' => 2, 'Limitation' => array(), 'ClassFilterType' => 'include',
                                         'ClassFilterArray' => array( 'category' ) ) ) as $child )
            $slugs[strtolower( basename( $child->attribute( 'url_alias' ) ) )] = true;
        return $slugs;
    }

    private function root()
    {
        if ( $this->root === null )
        {
            $id = (int)$this->setting( 'RootNodeID', 0 );
            $node = false;
            if ( $id > 0 )
                $node = eZContentObjectTreeNode::fetch( $id );
            else
            {
                // the siteaccess's own part of the tree
                $prefix = trim( (string)eZINI::instance()->variable( 'SiteAccessSettings', 'PathPrefix' ), '/' );
                if ( $prefix !== '' )
                    $node = eZContentObjectTreeNode::fetchByURLPath( $prefix );
            }
            $this->root = $node instanceof eZContentObjectTreeNode ? $node : false;
        }
        return $this->root;
    }

    private function pageNode( $name )
    {
        $root = $this->root();
        if ( !$root )
            return false;
        $name = trim( $name, '/ ' );
        if ( $name === '' || $name === 'home' )
            return $root;
        $base = trim( (string)$root->attribute( 'path_identification_string' ), '/' );
        $node = eZContentObjectTreeNode::fetchByURLPath( ( $base !== '' ? $base . '/' : '' ) . $name );
        if ( !$node instanceof eZContentObjectTreeNode
             || strpos( $node->attribute( 'path_string' ), $root->attribute( 'path_string' ) ) !== 0 )
            return false;
        return $this->isVisible( $node ) ? $node : false;
    }

    private function categoryNode()
    {
        $path = trim( $this->setting( 'CategoryPath', '' ), '/' );
        return $path !== '' ? $this->pageNode( $path ) : false;
    }

    private function isVisible( eZContentObjectTreeNode $node )
    {
        return !$node->attribute( 'is_hidden' ) && !$node->attribute( 'is_invisible' )
            && $node->object() && (int)$node->object()->attribute( 'status' ) === eZContentObject::STATUS_PUBLISHED;
    }

    private function pageTitle( eZContentObjectTreeNode $node )
    {
        $root = $this->root();
        if ( $root && $node->attribute( 'node_id' ) == $root->attribute( 'node_id' ) && $this->setting( 'HomeTitle', '' ) !== '' )
            return $this->setting( 'HomeTitle', '' );
        $attribute = $this->firstAttribute( $node, array( 'title', 'name' ) );
        $title = $attribute ? trim( (string)$attribute->attribute( 'data_text' ) ) : '';
        return $title !== '' ? $title : $node->attribute( 'name' );
    }

    private function nodeURL( eZContentObjectTreeNode $node )
    {
        $root = $this->root();
        if ( $root && $node->attribute( 'node_id' ) == $root->attribute( 'node_id' ) )
            return rtrim( $this->setting( 'BaseURL', '' ), '/' ) . '/';
        return rtrim( $this->setting( 'BaseURL', '' ), '/' ) . '/' . ltrim( $node->attribute( 'url_alias' ), '/' );
    }

    private function absolute( $url )
    {
        if ( preg_match( '#^[a-z]+://#i', $url ) )
            return $url;
        return rtrim( $this->setting( 'BaseURL', '' ), '/' ) . '/' . ltrim( $url, '/' );
    }

    /**
     * @return eZContentObjectAttribute|false the first of the attributes that exists and holds text
     */
    private function firstAttribute( eZContentObjectTreeNode $node, array $identifiers )
    {
        $dataMap = $node->dataMap();
        foreach ( $identifiers as $identifier )
        {
            if ( !isset( $dataMap[$identifier] ) )
                continue;
            $text = (string)$dataMap[$identifier]->attribute( 'data_text' );
            if ( trim( strip_tags( $text ) ) !== '' )
                return $dataMap[$identifier];
        }
        return false;
    }

    private function markdown( $level )
    {
        $base = $this->setting( 'BaseURL', '' );
        return new expSlashLlmsMarkdown( $base, $level, function ( $type, $id ) use ( $base ) {
            return expSlashLlmsMarkdown::defaultResolver( $type, $id, $base );
        } );
    }

    private function datatypeName( $type )
    {
        static $names = array();
        if ( !isset( $names[$type] ) )
        {
            $names[$type] = $type;
            $datatype = eZDataType::create( $type );
            if ( $datatype )
            {
                $information = $datatype->attribute( 'information' );
                if ( is_array( $information ) && !empty( $information['name'] ) && $information['name'] !== $type )
                    $names[$type] = $information['name'] . ' (`' . $type . '`)';
                else
                    $names[$type] = '`' . $type . '`';
            }
            else
                $names[$type] = '`' . $type . '`';
        }
        return $names[$type];
    }

    private function newestModification()
    {
        $root = $this->root();
        if ( !$root )
            return 0;
        $db = eZDB::instance();
        $path = $db->escapeString( $root->attribute( 'path_string' ) );
        $rows = $db->arrayQuery( "SELECT MAX( o.modified ) AS newest, COUNT( * ) AS objects
                                  FROM ezcontentobject o, ezcontentobject_tree t
                                  WHERE t.contentobject_id = o.id AND t.path_string LIKE '$path%'" );
        return $rows ? (int)$rows[0]['newest'] . '/' . (int)$rows[0]['objects'] : 0;
    }

    private function releaseEntries()
    {
        if ( $this->releases === null )
        {
            $packages = $this->listSetting( 'Packages' );
            $this->releases = class_exists( 'expSlashReleases' ) ? expSlashReleases::fetch( $packages ? $packages : false ) : array();
        }
        return $this->releases;
    }

    /**
     * Every file of the installation the profile reads, for the signature.
     */
    private function referencedFiles()
    {
        $files = array();
        $intro = $this->setting( 'IntroFile', '' );
        if ( $intro !== '' )
            $files[] = $intro;
        foreach ( $this->listSetting( 'SettingsFiles' ) as $file )
            $files[] = $file;
        foreach ( array_merge( $this->listSetting( 'Sections' ), $this->listSetting( 'FullSections' ) ) as $section )
        {
            if ( preg_match( '/^(file|doc):([^|]+)/', $section, $m ) )
                $files[] = trim( $m[2] );
        }
        return array_values( array_unique( $files ) );
    }

    /**
     * A file below the installation root, with {generated} and {base_url} filled in; '' when it is missing or lies
     * outside the installation.
     */
    private function readFile( $path, $fill = true )
    {
        $path = trim( $path );
        if ( $path === '' || strpos( $path, '..' ) !== false || $path[0] === '/' )
            return '';
        if ( !is_file( $path ) )
        {
            eZDebug::writeWarning( "llms.txt source $path not found", __METHOD__ );
            return '';
        }
        $this->files[] = $path;
        $text = str_replace( "\r", '', (string)file_get_contents( $path ) );
        if ( $fill )
        {
            $slash = $this->releaseEntries();
            $first = $slash ? reset( $slash ) : false;
            $text = strtr( $text, array(
                '{generated}' => gmdate( 'F j, Y' ),
                '{base_url}' => rtrim( $this->setting( 'BaseURL', '' ), '/' ),
                '{version}' => $first && !empty( $first['version'] ) ? $first['version'] : '',
                '{version_date}' => $first && !empty( $first['date'] ) ? gmdate( 'F j, Y', $first['date'] ) : '',
            ) );
        }
        return rtrim( $text ) . "\n";
    }

    private function setting( $name, $default )
    {
        if ( $name === 'BaseURL' && ( !isset( $this->config[$name] ) || trim( (string)$this->config[$name] ) === '' ) )
            return 'https://' . trim( (string)eZINI::instance()->variable( 'SiteSettings', 'SiteURL' ), '/' );
        return isset( $this->config[$name] ) && !is_array( $this->config[$name] ) && trim( (string)$this->config[$name] ) !== ''
            ? trim( (string)$this->config[$name] ) : $default;
    }

    private function listSetting( $name )
    {
        if ( !isset( $this->config[$name] ) || !is_array( $this->config[$name] ) )
            return array();
        return array_values( array_filter( array_map( 'trim', $this->config[$name] ), 'strlen' ) );
    }

    private static function sentence( $text )
    {
        $text = trim( preg_replace( '/\s+/', ' ', $text ) );
        return $text;
    }

    /**
     * The value of a setting, or a placeholder when the setting holds a secret.
     */
    public static function maskSecret( $key, $value )
    {
        $value = trim( $value );
        if ( $value !== '' && preg_match( '/(secret|password|passwd|token|privatekey|apikey|salt)$/i', $key ) )
            return '<your own value>';
        return $value;
    }
}
