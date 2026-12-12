{* A short callout for the latest release of slash, read live (fetch( 'slash', 'release' )): version, date, release
   notes and the install command. Parameters (optional): link      the URL of a page with every way to get slash;
                                                         language  a locale code (ger-DE) for the texts; '' or unset:
                                                                   the siteaccess locale.
   Texts: i18n context sevenx_slash/releases, through slash_i18n (see releases.tpl). *}
{if is_unset( $language )}{def $language = ''}{/if}
{def $ctx = 'sevenx_slash/releases'
     $slash = fetch( 'slash', 'release', hash( 'package', 'se7enxweb/slash' ) )}
{if $slash}
<section class="sl-body sl-rel-callout" aria-labelledby="sl-rel-callout">
  <h2 id="sl-rel-callout">{'slash %version is out'|slash_i18n( $ctx, $language, hash( '%version', $slash.version|wash ) )}</h2>
  <p>{if $slash.date}{'The latest release of slash was published on %date.'|slash_i18n( $ctx, $language, hash( '%date', concat( '<time datetime="', $slash.date_iso|wash, '">', $slash.date|datetime( 'custom', '%F %j, %Y'|slash_i18n( $ctx, $language ) ), '</time>' ) ) )}{else}{'This is the latest release of slash.'|slash_i18n( $ctx, $language )}{/if}
     {'One command installs a working site with a starter database for PostgreSQL, MariaDB/MySQL or SQLite:'|slash_i18n( $ctx, $language )}</p>
  <pre><code>{$slash.create_project|wash}</code></pre>
  {if $slash.notes_summary}<p lang="en">{$slash.notes_summary|wash}</p>{/if}
  <p><a href="{$slash.release_url|wash}">{'Release notes of slash %version'|slash_i18n( $ctx, $language, hash( '%version', $slash.version|wash ) )}</a> &middot;
     <a href="{$slash.packagist_url|wash}">Packagist</a>{if is_set( $link )} &middot;
     <a href={$link|ezurl}>{'Every way to get slash'|slash_i18n( $ctx, $language )}</a>{/if}</p>
</section>
{/if}
{undef $slash $ctx}
