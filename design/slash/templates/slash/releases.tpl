{* The latest release of slash and of each package, read live from Packagist and GitHub (fetch( 'slash', 'releases' ),
   classes/expslashreleases.php): version, date, release notes, Packagist, install commands and a "what's new" excerpt.
   Parameters (all optional): releases  the result of fetch( 'slash', 'releases', ... ); fetched here when not given. *}
{if is_unset( $releases )}{def $releases = fetch( 'slash', 'releases', hash() )}{/if}
{def $slash = cond( is_set( $releases['se7enxweb/slash'] ), $releases['se7enxweb/slash'], false() )
     $roles = hash( 'se7enxweb/sevenx_slash', 'The engine extension: the project portal design and the template operators that keep member pages fast.',
                    'se7enxweb/sevenx_themes_slash', 'The slashnews design of the public site, in light and dark mode, from phone to wide screen.',
                    'se7enxweb/sevenx_digg', 'The diggClone engine: stories, votes, comments, categories, feeds, members and moderation.',
                    'se7enxweb/sevenx_diggclone', 'The diggClone design and the shared theme script that slash builds on.',
                    'se7enxweb/powercontent', 'Creates stories and comments from the submit forms with the permissions of the member.' )
     $checked = 0
     $packages = array()}
{foreach $releases as $r}{if $r.available}{if $r.checked|gt( $checked )}{set $checked = $r.checked}{/if}{if $r.is_project|not}{set $packages = $packages|append( $r )}{/if}{/if}{/foreach}
<div class="sl-body sl-rel">
{if and( $slash, $slash.available )}
  <section class="sl-rel-current" aria-labelledby="sl-rel-current">
    <h2 id="sl-rel-current">Latest release: slash {$slash.version|wash}</h2>
    <p>Released {if $slash.date}<time datetime="{$slash.date_iso|wash}">{$slash.date|datetime( 'custom', '%F %j, %Y' )}</time>{/if} &middot;
       <a href="{$slash.release_url|wash}">Release notes</a> &middot;
       <a href="{$slash.packagist_url|wash}">Packagist</a> &middot;
       <a href="{$slash.repository_url|wash}">GitHub</a></p>
    <p>Create a new slash site in the directory <code>{$slash.short|wash}</code>, with the latest release:</p>
    <pre><code>{$slash.create_project|wash}</code></pre>
    <p>Or pin exactly this version:</p>
    <pre><code>{$slash.create_project_pinned|wash}</code></pre>
    {if or( $slash.notes_summary, $slash.notes_items|count )}
    <h3 id="sl-rel-new">What's new in slash {$slash.version|wash}</h3>
    {if $slash.notes_summary}<p>{$slash.notes_summary|wash}</p>{/if}
    {if $slash.notes_items|count}
    <ul class="sl-rel-notes">
      {foreach $slash.notes_items as $item}<li>{if $item.kind}<strong>{$item.kind|wash}:</strong> {/if}{$item.text|wash}</li>{/foreach}
    </ul>
    {/if}
    <p><a href="{$slash.release_url|wash}">Read the full release notes of slash {$slash.version|wash}{if $slash.notes_more|gt( 0 )} ({$slash.notes_more} more items){/if}</a></p>
    {/if}
  </section>
{else}
  <section class="sl-rel-current" aria-labelledby="sl-rel-current">
    <h2 id="sl-rel-current">Latest release of slash</h2>
    <p>The releases of slash are listed on <a href="https://github.com/se7enxweb/slash/releases">GitHub</a> and on
       <a href="https://packagist.org/packages/se7enxweb/slash">Packagist</a>. Create a new slash site with:</p>
    <pre><code>composer create-project se7enxweb/slash slash</code></pre>
  </section>
{/if}
{if $packages|count}
  <section class="sl-rel-packages" aria-labelledby="sl-rel-packages">
    <h2 id="sl-rel-packages">The packages and their versions</h2>
    <p>The slash project installs these packages for you. Each one is a Composer package of its own, released on
       its own schedule, so an existing Exponential site can add slash piece by piece. The versions below are the
       latest stable releases on Packagist.</p>
    <ul class="sl-cards sl-rel-list">
      {foreach $packages as $r}
      <li class="sl-rel-pkg">
        <div class="sl-pkg-head"><span class="sl-pkg-name">{$r.name|wash}</span> <span class="sl-pkg-version">{$r.version|wash}</span></div>
        <span class="sl-pkg-role">{if is_set( $roles[$r.name] )}{$roles[$r.name]|wash} {/if}{if $r.date}Released <time datetime="{$r.date_iso|wash}">{$r.date|datetime( 'custom', '%F %j, %Y' )}</time>.{/if}</span>
        <pre><code>{$r.require|wash}</code></pre>
        <div class="sl-pkg-links">
          <a href="{$r.release_url|wash}" aria-label="Release notes of {$r.short|wash} {$r.version|wash}">Release notes</a>
          <a href="{$r.packagist_url|wash}" aria-label="{$r.short|wash} on Packagist">Packagist</a>
          <a href="{$r.repository_url|wash}" aria-label="{$r.short|wash} on GitHub">GitHub</a>
        </div>
      </li>
      {/foreach}
    </ul>
    <h3 id="sl-rel-require">Every package in one command</h3>
    <p>To add slash to an existing Exponential 6.0.15 site, pinned to the versions above:</p>
    <pre><code>composer require{foreach $packages as $r} \
  {$r.name|wash}:"{$r.constraint|wash}"{/foreach}</code></pre>
    {if $checked}<p class="sl-rel-checked"><small>Versions read from Packagist and GitHub; last checked <time datetime="{$checked|datetime( 'custom', '%Y-%m-%dT%H:%i' )}">{$checked|datetime( 'custom', '%F %j, %Y, %H:%i' )}</time>.</small></p>{/if}
  </section>
{/if}
</div>
{undef $slash $roles $checked $packages}
