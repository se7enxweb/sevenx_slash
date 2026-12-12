{* The latest release of slash and of each package, read live from Packagist and GitHub (fetch( 'slash', 'releases' ),
   classes/expslashreleases.php): version, date, release notes, Packagist, install commands and a "what's new" excerpt.
   Parameters (all optional): releases  the result of fetch( 'slash', 'releases', ... ); fetched here when not given.
                              language  a locale code (ger-DE) for the texts; '' or unset: the siteaccess locale.
   Texts: i18n context sevenx_slash/releases (translations/<locale>/translation.ts), through slash_i18n. The release
   notes themselves are shown as published (English). *}
{if is_unset( $releases )}{def $releases = fetch( 'slash', 'releases', hash() )}{/if}
{if is_unset( $language )}{def $language = ''}{/if}
{def $ctx = 'sevenx_slash/releases'}
{def $slash = cond( is_set( $releases['se7enxweb/slash'] ), $releases['se7enxweb/slash'], false() )
     $date_format = '%F %j, %Y'|slash_i18n( $ctx, $language )
     $roles = hash( 'se7enxweb/sevenx_slash', 'The engine extension: the project portal design and the template operators that keep member pages fast.'|slash_i18n( $ctx, $language ),
                    'se7enxweb/sevenx_themes_slash', 'The slashnews design of the public site, in light and dark mode, from phone to wide screen.'|slash_i18n( $ctx, $language ),
                    'se7enxweb/sevenx_digg', 'The diggClone engine: stories, votes, comments, categories, feeds, members and moderation.'|slash_i18n( $ctx, $language ),
                    'se7enxweb/sevenx_diggclone', 'The diggClone design and the shared theme script that slash builds on.'|slash_i18n( $ctx, $language ),
                    'se7enxweb/powercontent', 'Creates stories and comments from the submit forms with the permissions of the member.'|slash_i18n( $ctx, $language ) )
     $checked = 0
     $packages = array()}
{foreach $releases as $r}{if $r.available}{if $r.checked|gt( $checked )}{set $checked = $r.checked}{/if}{if $r.is_project|not}{set $packages = $packages|append( $r )}{/if}{/if}{/foreach}
<div class="sl-body sl-rel">
{if and( $slash, $slash.available )}
  <section class="sl-rel-current" aria-labelledby="sl-rel-current">
    <h2 id="sl-rel-current">{'Latest release: slash %version'|slash_i18n( $ctx, $language, hash( '%version', $slash.version|wash ) )}</h2>
    <p>{if $slash.date}{'Released %date'|slash_i18n( $ctx, $language, hash( '%date', concat( '<time datetime="', $slash.date_iso|wash, '">', $slash.date|datetime( 'custom', $date_format ), '</time>' ) ) )} &middot;{/if}
       <a href="{$slash.release_url|wash}">{'Release notes'|slash_i18n( $ctx, $language )}</a> &middot;
       <a href="{$slash.packagist_url|wash}">Packagist</a> &middot;
       <a href="{$slash.repository_url|wash}">GitHub</a></p>
    <p>{'Create a new slash site in the directory %directory, with the latest release:'|slash_i18n( $ctx, $language, hash( '%directory', concat( '<code>', $slash.short|wash, '</code>' ) ) )}</p>
    <pre><code>{$slash.create_project|wash}</code></pre>
    <p>{'Or pin exactly this version:'|slash_i18n( $ctx, $language )}</p>
    <pre><code>{$slash.create_project_pinned|wash}</code></pre>
    {if or( $slash.notes_summary, $slash.notes_items|count )}
    <h3 id="sl-rel-new">{"What's new in slash %version"|slash_i18n( $ctx, $language, hash( '%version', $slash.version|wash ) )}</h3>
    {if $slash.notes_summary}<p lang="en">{$slash.notes_summary|wash}</p>{/if}
    {if $slash.notes_items|count}
    <ul class="sl-rel-notes" lang="en">
      {foreach $slash.notes_items as $item}<li>{if $item.kind}<strong>{$item.kind|wash}:</strong> {/if}{$item.text|wash}</li>{/foreach}
    </ul>
    {/if}
    <p><a href="{$slash.release_url|wash}">{'Read the full release notes of slash %version'|slash_i18n( $ctx, $language, hash( '%version', $slash.version|wash ) )}{if $slash.notes_more|gt( 0 )}{' (%count more items)'|slash_i18n( $ctx, $language, hash( '%count', $slash.notes_more|int ) )}{/if}</a></p>
    {/if}
  </section>
{else}
  <section class="sl-rel-current" aria-labelledby="sl-rel-current">
    <h2 id="sl-rel-current">{'Latest release of slash'|slash_i18n( $ctx, $language )}</h2>
    <p>{'The releases of slash are listed on %github and on %packagist. Create a new slash site with:'|slash_i18n( $ctx, $language, hash( '%github', '<a href="https://github.com/se7enxweb/slash/releases">GitHub</a>', '%packagist', '<a href="https://packagist.org/packages/se7enxweb/slash">Packagist</a>' ) )}</p>
    <pre><code>composer create-project se7enxweb/slash slash</code></pre>
  </section>
{/if}
{if $packages|count}
  <section class="sl-rel-packages" aria-labelledby="sl-rel-packages">
    <h2 id="sl-rel-packages">{'The packages and their versions'|slash_i18n( $ctx, $language )}</h2>
    <p>{'The slash project installs these packages for you. Each one is a Composer package of its own, released on its own schedule, so an existing Exponential site can add slash piece by piece. The versions below are the latest stable releases on Packagist.'|slash_i18n( $ctx, $language )}</p>
    <ul class="sl-cards sl-rel-list">
      {foreach $packages as $r}
      <li class="sl-rel-pkg">
        <div class="sl-pkg-head"><span class="sl-pkg-name">{$r.name|wash}</span> <span class="sl-pkg-version">{$r.version|wash}</span></div>
        <span class="sl-pkg-role">{if is_set( $roles[$r.name] )}{$roles[$r.name]|wash} {/if}{if $r.date}{'Released %date.'|slash_i18n( $ctx, $language, hash( '%date', concat( '<time datetime="', $r.date_iso|wash, '">', $r.date|datetime( 'custom', $date_format ), '</time>' ) ) )}{/if}</span>
        <pre><code>{$r.require|wash}</code></pre>
        <div class="sl-pkg-links">
          <a href="{$r.release_url|wash}" aria-label="{'Release notes of %name %version'|slash_i18n( $ctx, $language, hash( '%name', $r.short, '%version', $r.version ) )|wash}">{'Release notes'|slash_i18n( $ctx, $language )}</a>
          <a href="{$r.packagist_url|wash}" aria-label="{'%name on Packagist'|slash_i18n( $ctx, $language, hash( '%name', $r.short ) )|wash}">Packagist</a>
          <a href="{$r.repository_url|wash}" aria-label="{'%name on GitHub'|slash_i18n( $ctx, $language, hash( '%name', $r.short ) )|wash}">GitHub</a>
        </div>
      </li>
      {/foreach}
    </ul>
    <h3 id="sl-rel-require">{'Every package in one command'|slash_i18n( $ctx, $language )}</h3>
    <p>{'To add slash to an existing Exponential 6.0.15 site, pinned to the versions above:'|slash_i18n( $ctx, $language )}</p>
    <pre><code>composer require{foreach $packages as $r} \
  {$r.name|wash}:"{$r.constraint|wash}"{/foreach}</code></pre>
    {if $checked}<p class="sl-rel-checked"><small>{'Versions read from Packagist and GitHub; last checked %time.'|slash_i18n( $ctx, $language, hash( '%time', concat( '<time datetime="', $checked|datetime( 'custom', '%Y-%m-%dT%H:%i' ), '">', $checked|datetime( 'custom', '%F %j, %Y, %H:%i'|slash_i18n( $ctx, $language ) ), '</time>' ) ) )}</small></p>{/if}
  </section>
{/if}
</div>
{undef $slash $roles $checked $packages $ctx $date_format}
