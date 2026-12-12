{* A table of slash and its packages with the latest version of each, read live (fetch( 'slash', 'releases' )).
   Parameters (optional): releases  the result of fetch( 'slash', 'releases', ... ); heading  the section heading. *}
{if is_unset( $releases )}{def $releases = fetch( 'slash', 'releases', hash() )}{/if}
{def $roles = hash( 'se7enxweb/slash', 'The distribution: the Exponential 6.0.15 kernel, settings, the public and administration siteaccesses, starter databases and request shield rules.',
                    'se7enxweb/sevenx_slash', 'The engine extension: the project portal design, the template operators slash_digg_counts and slash_vote_state, and tests that run without a database.',
                    'se7enxweb/sevenx_themes_slash', 'The slashnews design: the lists, sections, member pages, quotes, icons, and light and dark mode.',
                    'se7enxweb/sevenx_diggclone', "diggClone's social news site: stories, categories, members and the base designs.",
                    'se7enxweb/sevenx_digg', "diggClone's social core: the vote datatype, vote counting, following and moderation.",
                    'se7enxweb/powercontent', 'Content creation in one step from a form.' )}
<section class="sl-body sl-rel-table" aria-labelledby="sl-rel-table">
  <h2 id="sl-rel-table">{if is_set( $heading )}{$heading|wash}{else}Packages{/if}</h2>
  <table>
    <thead><tr><th scope="col">Package</th><th scope="col">Latest version</th><th scope="col">What it holds</th></tr></thead>
    <tbody>
    {foreach $releases as $r}
      <tr>
        <td><a href="{$r.packagist_url|wash}">{$r.name|wash}</a></td>
        <td>{if $r.available}<a href="{$r.release_url|wash}">{$r.version|wash}</a>{if $r.date}<br><small><time datetime="{$r.date_iso|wash}">{$r.date|datetime( 'custom', '%F %j, %Y' )}</time></small>{/if}{else}<a href="{$r.repository_url|wash}/releases">releases</a>{/if}</td>
        <td>{if is_set( $roles[$r.name] )}{$roles[$r.name]|wash}{else}{$r.description|wash}{/if}</td>
      </tr>
    {/foreach}
    </tbody>
  </table>
  <p>sevenx_slash and sevenx_themes_slash install from source, as Git clones with their full history, so a fix can be
     made, committed and sent back from the site itself. The versions are the latest stable releases on Packagist.</p>
</section>
{undef $roles}
