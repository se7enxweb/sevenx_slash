<article class="sl-page">
  <h1>{$node.data_map.title.content|wash}</h1>
  {if $node.data_map.intro.has_content}<div class="sl-lead">{attribute_view_gui attribute=$node.data_map.intro}</div>{/if}
  {if $node.data_map.body.has_content}<div class="sl-body">{attribute_view_gui attribute=$node.data_map.body}</div>{/if}
</article>
