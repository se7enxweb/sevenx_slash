{* The project home: the folder's text with the latest release and the package versions read live
   (design:slash/release_callout.tpl, design:slash/release_packages.tpl), then a card per page.
   The view cache of this page lasts ten minutes, so a new release shows up soon. *}
{set-block scope=root variable=cache_ttl}600{/set-block}
{def $pages = fetch( 'content', 'list', hash( 'parent_node_id', $node.node_id, 'sort_by', array( 'priority', true() ) ) )
     $get = fetch( 'content', 'list', hash( 'parent_node_id', $node.node_id, 'class_filter_type', 'include', 'class_filter_array', array( 'article' ), 'attribute_filter', array( array( 'name', '=', 'Get slash' ) ), 'limit', 1 ) )}
<article class="sl-page sl-home">
  <h1>{$node.data_map.name.content|wash}</h1>
  {if $node.data_map.short_description.has_content}<div class="sl-lead">{attribute_view_gui attribute=$node.data_map.short_description}</div>{/if}
  {if $get|count}{include uri='design:slash/release_callout.tpl' link=$get[0].url_alias}{else}{include uri='design:slash/release_callout.tpl'}{/if}
  {if $node.data_map.description.has_content}<div class="sl-body">{attribute_view_gui attribute=$node.data_map.description}</div>{/if}
  {include uri='design:slash/release_packages.tpl'}
  {if $pages|count}
  <section class="sl-body" aria-labelledby="sl-explore"><h2 id="sl-explore">Explore the project</h2>
  <p>The pages below cover each part in depth: what slash does, how it is built, how it decides what members see, how to get it, install it and build on it, and how to take part.</p></section>
  <ul class="sl-cards">
    {foreach $pages as $p}
    <li><a class="sl-card-title" href={$p.url_alias|ezurl}>{$p.name|wash}</a>{if and( is_set( $p.data_map.intro ), $p.data_map.intro.has_content )}<div class="sl-card-text">{attribute_view_gui attribute=$p.data_map.intro}</div>{/if}</li>
    {/foreach}
  </ul>
  {/if}
  {undef $pages $get}
</article>
