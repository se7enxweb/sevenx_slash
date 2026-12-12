{* A short callout for the latest release of slash, read live (fetch( 'slash', 'release' )): version, date, release
   notes and the install command. Parameters (optional): link  the URL of a page with every way to get slash. *}
{def $slash = fetch( 'slash', 'release', hash( 'package', 'se7enxweb/slash' ) )}
{if $slash}
<section class="sl-body sl-rel-callout" aria-labelledby="sl-rel-callout">
  <h2 id="sl-rel-callout">slash {$slash.version|wash} is out</h2>
  <p>The latest release of slash{if $slash.date} was published on <time datetime="{$slash.date_iso|wash}">{$slash.date|datetime( 'custom', '%F %j, %Y' )}</time>{/if}.
     One command installs a working site with a starter database for PostgreSQL, MariaDB/MySQL or SQLite:</p>
  <pre><code>{$slash.create_project|wash}</code></pre>
  {if $slash.notes_summary}<p>{$slash.notes_summary|wash}</p>{/if}
  <p><a href="{$slash.release_url|wash}">Release notes of slash {$slash.version|wash}</a> &middot;
     <a href="{$slash.packagist_url|wash}">Packagist</a>{if is_set( $link )} &middot;
     <a href={$link|ezurl}>Every way to get slash</a>{/if}</p>
</section>
{/if}
{undef $slash}
