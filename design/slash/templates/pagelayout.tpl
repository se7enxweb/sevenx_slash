{def $root_node_id = ezini( 'NodeSettings', 'RootNode', 'content.ini' )|int
     $de_id = cond( ezini_hasvariable( 'SlashSettings', 'GermanNodeID', 'site.ini' ), ezini( 'SlashSettings', 'GermanNodeID', 'site.ini' )|int, 0 )
     $current = cond( is_set( $module_result.node_id ), $module_result.node_id, 0 )
     $cur_node = cond( $current|gt( 0 ), fetch( 'content', 'node', hash( 'node_id', $current ) ), false() )
     $in_de = false()}
{if and( $cur_node, $de_id|gt( 0 ) )}{set $in_de = $cur_node.path_string|contains( concat( '/', $de_id, '/' ) )}{/if}
{def $menu = fetch( 'content', 'list', hash( 'parent_node_id', cond( $in_de, $de_id, $root_node_id ),
                                             'sort_by', array( 'priority', true() ),
                                             'class_filter_type', 'include', 'class_filter_array', array( 'article' ) ) )
     $de_node = cond( $de_id|gt( 0 ), fetch( 'content', 'node', hash( 'node_id', $de_id ) ), false() )
     $home_url = cond( and( $in_de, $de_node ), $de_node.url_alias, '/' )
     $home_id = cond( and( $in_de, $de_node ), $de_id, $root_node_id )}
{* the sidebar groups a page by the last part of its URL (English and German); a page not listed here goes
   to "Project", so a new page always shows up *}
{def $page_groups = hash( 'features', 'overview', 'funktionen', 'overview', 'screenshots', 'overview', 'demo', 'overview',
                          'network', 'overview', 'netzwerk', 'overview',
                          'get-slash', 'using', 'slash-holen', 'using', 'install-and-build', 'using',
                          'installieren-und-bauen', 'using',
                          'architecture', 'hood', 'architektur', 'hood', 'algorithms', 'hood', 'algorithmen', 'hood' )
     $groups = array( hash( 'key', 'overview', 'title', cond( $in_de, 'Überblick', 'Overview' ) ),
                      hash( 'key', 'using', 'title', cond( $in_de, 'slash nutzen', 'Using slash' ) ),
                      hash( 'key', 'hood', 'title', cond( $in_de, 'Unter der Haube', 'Under the hood' ) ),
                      hash( 'key', 'project', 'title', cond( $in_de, 'Projekt', 'Project' ) ) )}
{* every package of the slash distribution: the project se7enxweb/slash and the packages its composer.json
   (v0.0.1.0) requires for slash itself; each one checked on GitHub and Packagist (2026-12-12) *}
{def $packages = array( hash( 'name', 'slash', 'role', cond( $in_de, 'die Distribution (Projekt)', 'the distribution (project)' ) ),
                        hash( 'name', 'sevenx_slash', 'role', cond( $in_de, 'Engine-Erweiterung', 'engine extension' ) ),
                        hash( 'name', 'sevenx_themes_slash', 'role', cond( $in_de, 'slashnews-Design', 'slashnews theme' ) ),
                        hash( 'name', 'sevenx_diggclone', 'role', cond( $in_de, 'diggClone-Engine', 'diggClone engine' ) ),
                        hash( 'name', 'sevenx_digg', 'role', cond( $in_de, 'Abstimmungs-Datentyp', 'voting datatype' ) ),
                        hash( 'name', 'powercontent', 'role', cond( $in_de, 'Inhalte ohne Bearbeitungsformular', 'content without the edit form' ) ) )}
{* hook for the release lookup of the get-slash page: with [SlashSettings] PackageVersions=enabled the box
   includes design:parts/slash_package_version.tpl once per package (parameter package = "se7enxweb/<name>") *}
{* and() evaluates every argument, so the read is guarded with cond(), which does not *}
{def $show_versions = eq( cond( ezini_hasvariable( 'SlashSettings', 'PackageVersions', 'site.ini' ),
                                ezini( 'SlashSettings', 'PackageVersions', 'site.ini' ), 'disabled' ), 'enabled' )
     $get_item = false()
     $demo_item = false()
     $shots_item = false()
     $arch_item = false()
     $parts = array()
     $slug = ''
     $group = ''
     $pkg_full = ''}
{foreach $menu as $item}{set $parts = $item.url_alias|explode( '/' )|reverse()
                              $slug = $parts.0}
{if or( eq( $slug, 'get-slash' ), eq( $slug, 'slash-holen' ) )}{set $get_item = $item}{elseif eq( $slug, 'demo' )}{set $demo_item = $item}{elseif eq( $slug, 'screenshots' )}{set $shots_item = $item}{elseif or( eq( $slug, 'architecture' ), eq( $slug, 'architektur' ) )}{set $arch_item = $item}{/if}
{/foreach}
<!DOCTYPE html>
<html lang="{if $in_de}de{else}en{/if}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$site.title|wash}</title>
<meta name="description" content="{ezini( 'SiteSettings', 'SiteDescription' )|wash}">
<script src={'javascript/digg_theme_head.js'|ezdesign}></script>
<link rel="stylesheet" href={'stylesheets/slash.css'|ezdesign}>
{* hover preloading for anonymous visitors (site.ini [SpeculationSettings]) *}
{include uri='design:page_head_speculation_rules.tpl'}
</head>
<body>
<a class="sl-skip" href="#sl-content">{if $in_de}Zum Inhalt{else}Skip to content{/if}</a>
<header class="sl-top">
  <div class="sl-wrap">
    <a class="sl-brand" href={$home_url|ezurl} title="{if $in_de}Startseite{else}Home{/if}"{if eq( $current, $home_id )} aria-current="page"{/if}><span class="sl-dot">./</span>slash<span class="sl-sr"> {if $in_de}Startseite{else}home{/if}</span></a>
    <nav class="sl-nav" aria-label="{if $in_de}Schnellzugriff{else}Quick links{/if}">
      {if $get_item}<a class="sl-nav-cta" href={$get_item.url_alias|ezurl}{if eq( $current, $get_item.node_id )} aria-current="page"{/if}>{$get_item.name|wash}</a>{/if}
      {if $demo_item}<a href={$demo_item.url_alias|ezurl}{if eq( $current, $demo_item.node_id )} aria-current="page"{/if}>{$demo_item.name|wash}</a>{/if}
      {if $shots_item}<a href={$shots_item.url_alias|ezurl}{if eq( $current, $shots_item.node_id )} aria-current="page"{/if}>{$shots_item.name|wash}</a>{/if}
      {if $arch_item}<a href={$arch_item.url_alias|ezurl}{if eq( $current, $arch_item.node_id )} aria-current="page"{/if}>{$arch_item.name|wash}</a>{/if}
      <a href="https://github.com/se7enxweb/slash">GitHub</a>
      <a class="sl-nav-menu" href="#sl-side">{if $in_de}Alle Seiten{else}All pages{/if}</a>
    </nav>
    <button type="button" id="digg-theme-toggle" class="sl-theme-toggle" aria-pressed="false"
            aria-label="{if $in_de}Dunkler Modus{else}Dark mode{/if}"
            title="{if $in_de}Zum dunklen Modus wechseln{else}Switch to dark mode{/if}"
            data-title-light="{if $in_de}Zum dunklen Modus wechseln{else}Switch to dark mode{/if}"
            data-title-dark="{if $in_de}Zum hellen Modus wechseln{else}Switch to light mode{/if}">
      <svg class="sl-theme-icon sl-theme-icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4.5" /><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8" /></svg>
      <svg class="sl-theme-icon sl-theme-icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z" /></svg>
    </button>
    <span id="digg-theme-status" class="sl-sr" role="status" aria-live="polite"></span>
  </div>
</header>
<div class="sl-wrap sl-layout">
<main class="sl-main" id="sl-content">
{$module_result.content}
</main>
<aside class="sl-side" id="sl-side" aria-label="{if $in_de}Seitenleiste{else}Sidebar{/if}">
  {if $de_node}<nav class="sl-box sl-langbox" aria-labelledby="sl-lang-title">
    <span class="sl-box-title" id="sl-lang-title"><span lang="de">Sprache</span> / <span lang="en">Language</span></span>
    <ul class="sl-langlist">
      <li><a href={'/'|ezurl} lang="en" hreflang="en"{if $in_de|not} aria-current="true"{/if}>English</a></li>
      <li><a href={$de_node.url_alias|ezurl} lang="de" hreflang="de"{if $in_de} aria-current="true"{/if}>Deutsch</a></li>
    </ul>
  </nav>{/if}
  <nav class="sl-box sl-sitenav" id="sl-sitenav" aria-label="{if $in_de}Alle Seiten{else}All pages{/if}">
    {foreach $groups as $g}
    <span class="sl-box-title">{$g.title|wash}</span>
    <ul class="sl-box-list sl-navlist">
      {if eq( $g.key, 'overview' )}<li{if eq( $current, $home_id )} class="sl-current"{/if}><a href={$home_url|ezurl}{if eq( $current, $home_id )} aria-current="page"{/if}>{if $in_de}Start{else}Home{/if}</a></li>{/if}
      {foreach $menu as $item}{set $parts = $item.url_alias|explode( '/' )|reverse()
                                    $slug = $parts.0
                                    $group = cond( is_set( $page_groups[$slug] ), $page_groups[$slug], 'project' )}
      {if eq( $group, $g.key )}<li{if eq( $current, $item.node_id )} class="sl-current"{/if}><a href={$item.url_alias|ezurl}{if eq( $current, $item.node_id )} aria-current="page"{/if}>{$item.name|wash}</a></li>{/if}
      {/foreach}
    </ul>
    {/foreach}
  </nav>
  <section class="sl-box sl-packages" aria-labelledby="sl-packages-title">
    <h2 class="sl-box-title" id="sl-packages-title">{if $in_de}Pakete und Quellcode{else}Packages and source{/if}</h2>
    <ul class="sl-box-list sl-pkglist">
      {foreach $packages as $p}
      <li class="sl-pkg" data-package="se7enxweb/{$p.name|wash}">
        <span class="sl-pkg-head"><code class="sl-pkg-name">{$p.name|wash}</code>{if $show_versions}{set $pkg_full = concat( 'se7enxweb/', $p.name )}{include uri='design:parts/slash_package_version.tpl' package=$pkg_full}{/if}</span>
        <span class="sl-pkg-role">{$p.role|wash}</span>
        <span class="sl-pkg-links"><a href="https://github.com/se7enxweb/{$p.name|wash}" aria-label="{$p.name|wash} {if $in_de}auf{else}on{/if} GitHub">GitHub</a><a href="https://packagist.org/packages/se7enxweb/{$p.name|wash}" aria-label="{$p.name|wash} {if $in_de}auf{else}on{/if} Packagist">Packagist</a></span>
      </li>
      {/foreach}
    </ul>
    <p class="sl-pkg-note"><a href="https://github.com/se7enxweb/slash/blob/main/composer.json">{if $in_de}Alle Abhängigkeiten: composer.json{else}All dependencies: composer.json{/if}</a></p>
  </section>
  <div class="sl-box">
    <span class="sl-box-title">{if $in_de}Seiten mit slash{else}Sites running slash{/if}</span>
    <ul class="sl-box-list sl-navlist">
      <li><a href="https://demo.slashnews.earth/">Demo: demo.slashnews.earth</a></li>
      <li><a href="https://slashnews.earth/">slashnews.earth</a></li>
      <li><a href="https://digg.one/">digg.one</a></li>
      <li><a href="https://hackernewsdelta.com/">hackernewsdelta.com</a></li>
      <li><a href="https://clone.digg.one/">diggClone: clone.digg.one</a></li>
    </ul>
  </div>
</aside>
</div>
<footer class="sl-foot">
  <div class="sl-wrap">
    <p lang="en">Powered by <a href="https://project.slashnews.earth/">slash</a>, <a href="https://clone.digg.one/">diggClone</a> and <a href="https://exponential.earth/">Exponential 6.0.15</a></p>
    {if $in_de}<p>slash betreibt <a href="https://slashnews.earth/">slashnews.earth</a>. Freie Software unter der GNU GPL v2 oder später. Copyright &copy; 7x.</p>
    {else}<p>slash runs <a href="https://slashnews.earth/">slashnews.earth</a>. Free software under the GNU GPL v2 or later. Copyright &copy; 7x.</p>{/if}
  </div>
</footer>
</body>
</html>
{undef $root_node_id $de_id $current $cur_node $in_de $menu $de_node $home_url $home_id $page_groups $groups $packages $show_versions $get_item $demo_item $shots_item $arch_item $parts $slug $group $pkg_full}
