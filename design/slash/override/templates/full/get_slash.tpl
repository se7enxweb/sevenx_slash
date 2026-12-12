{* The get-slash page: the article, with the live release versions (design:slash/releases.tpl) between the
   introduction and the guide. The view cache of this page lasts ten minutes, so a new release shows up soon. *}
{set-block scope=root variable=cache_ttl}600{/set-block}
<article class="sl-page sl-get">
  <h1>{$node.data_map.title.content|wash}</h1>
  {if $node.data_map.intro.has_content}<div class="sl-lead">{attribute_view_gui attribute=$node.data_map.intro}</div>{/if}
  {include uri='design:slash/releases.tpl'}
  {if $node.data_map.body.has_content}<div class="sl-body">{attribute_view_gui attribute=$node.data_map.body}</div>{/if}
</article>
