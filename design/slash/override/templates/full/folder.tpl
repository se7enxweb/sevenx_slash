{* the project home: the folder's text, then a card per page *}
<article class="sl-page sl-home">
  <h1>{$node.data_map.name.content|wash}</h1>
  {if $node.data_map.short_description.has_content}<div class="sl-lead">{attribute_view_gui attribute=$node.data_map.short_description}</div>{/if}
  {if $node.data_map.description.has_content}<div class="sl-body">{attribute_view_gui attribute=$node.data_map.description}</div>{/if}
  {def $pages = fetch( 'content', 'list', hash( 'parent_node_id', $node.node_id, 'sort_by', array( 'priority', true() ) ) )}
  {if $pages|count}
  <ul class="sl-cards">
    {foreach $pages as $p}
    <li><a class="sl-card-title" href={$p.url_alias|ezurl}>{$p.name|wash}</a>{if and( is_set( $p.data_map.intro ), $p.data_map.intro.has_content )}<div class="sl-card-text">{attribute_view_gui attribute=$p.data_map.intro}</div>{/if}</li>
    {/foreach}
  </ul>
  {/if}
  {undef $pages}
</article>
