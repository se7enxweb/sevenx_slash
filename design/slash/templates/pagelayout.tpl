{def $root_node_id = ezini( 'NodeSettings', 'RootNode', 'content.ini' )|int
     $de_id = cond( ezini_hasvariable( 'SlashSettings', 'GermanNodeID', 'site.ini' ), ezini( 'SlashSettings', 'GermanNodeID', 'site.ini' )|int, 0 )
     $current = cond( is_set( $module_result.node_id ), $module_result.node_id, 0 )
     $cur_node = cond( $current|gt( 0 ), fetch( 'content', 'node', hash( 'node_id', $current ) ), false() )
     $in_de = false()}
{if and( $cur_node, $de_id|gt( 0 ) )}{set $in_de = $cur_node.path_string|contains( concat( '/', $de_id, '/' ) )}{/if}
{def $menu = fetch( 'content', 'list', hash( 'parent_node_id', cond( $in_de, $de_id, $root_node_id ),
                                             'sort_by', array( 'priority', true() ),
                                             'class_filter_type', 'include', 'class_filter_array', array( 'article' ) ) )
     $de_node = cond( $de_id|gt( 0 ), fetch( 'content', 'node', hash( 'node_id', $de_id ) ), false() )}
<!DOCTYPE html>
<html lang="{if $in_de}de{else}en{/if}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$site.title|wash}</title>
<meta name="description" content="{ezini( 'SiteSettings', 'SiteDescription' )|wash}">
<script src={'javascript/digg_theme_head.js'|ezdesign}></script>
<link rel="stylesheet" href={'stylesheets/slash.css'|ezdesign}>
</head>
<body>
<header class="sl-top">
  <div class="sl-wrap">
    <a class="sl-brand" href={cond( and( $in_de, $de_node ), $de_node.url_alias, '/' )|ezurl}><span class="sl-dot">./</span>slash</a>
    <nav class="sl-nav" aria-label="{if $in_de}Projekt{else}Project{/if}">
      {if and( $in_de, $de_node )}
      <a href={$de_node.url_alias|ezurl}{if eq( $current, $de_id )} aria-current="page"{/if}>Start</a>
      {else}
      <a href={'/'|ezurl}{if eq( $current, $root_node_id )} aria-current="page"{/if}>Home</a>
      {/if}
      {foreach $menu as $item}<a href={$item.url_alias|ezurl}{if eq( $current, $item.node_id )} aria-current="page"{/if}>{$item.name|wash}</a>{/foreach}
      {if $in_de}<a class="sl-lang" href={'/'|ezurl} lang="en" hreflang="en">English</a>{elseif $de_node}<a class="sl-lang" href={$de_node.url_alias|ezurl} lang="de" hreflang="de">Deutsch</a>{/if}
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
<main class="sl-main">
{$module_result.content}
</main>
<aside class="sl-side" aria-label="{if $in_de}Seitenleiste{else}Sidebar{/if}">
  <nav class="sl-box" aria-label="slash">
    <span class="sl-box-title">slash</span>
    <ul class="sl-box-list">
      {if and( $in_de, $de_node )}<li{if eq( $current, $de_id )} class="sl-current"{/if}><a href={$de_node.url_alias|ezurl}{if eq( $current, $de_id )} aria-current="page"{/if}>Start</a></li>
      {else}<li{if eq( $current, $root_node_id )} class="sl-current"{/if}><a href={'/'|ezurl}{if eq( $current, $root_node_id )} aria-current="page"{/if}>Home</a></li>{/if}
      {foreach $menu as $item}<li{if eq( $current, $item.node_id )} class="sl-current"{/if}><a href={$item.url_alias|ezurl}{if eq( $current, $item.node_id )} aria-current="page"{/if}>{$item.name|wash}</a></li>{/foreach}
    </ul>
  </nav>
  <div class="sl-box">
    <span class="sl-box-title">{if $in_de}Projekt-Links{else}Project links{/if}</span>
    <ul class="sl-box-list">
      <li><a href="https://demo.slashnews.earth/">Demo: demo.slashnews.earth</a></li>
      <li><a href="https://slashnews.earth/">slashnews.earth</a></li>
      <li><a href="https://clone.digg.one/">diggClone: clone.digg.one</a></li>
      <li><a href="https://github.com/se7enxweb/sevenx_digg">GitHub: sevenx_digg</a></li>
      <li><a href="https://github.com/se7enxweb/sevenx_diggclone">GitHub: sevenx_diggclone</a></li>
      <li class="sl-soon">{if $in_de}GitHub: slash, sevenx_slash, sevenx_themes_slash (in Vorbereitung){else}GitHub: slash, sevenx_slash, sevenx_themes_slash (coming soon){/if}</li>
    </ul>
  </div>
  <div class="sl-box">
    <span class="sl-box-title">{if $in_de}Social Networks{else}Social networks{/if}</span>
    <ul class="sl-box-list">
      <li><a href="https://slashnews.earth/">slashnews.earth</a></li>
      <li><a href="https://digg.one/">digg.one</a></li>
      <li><a href="https://hackernewsdelta.com/">hackernewsdelta.com</a></li>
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
{undef $root_node_id $de_id $current $cur_node $in_de $menu $de_node}
