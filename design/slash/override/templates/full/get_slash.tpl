{* The get-slash page (English and German): the article, with the live release versions (design:slash/releases.tpl)
   between the introduction and the guide; under [SlashSettings] GermanNodeID the texts are German (ger-DE).
   The view cache of this page lasts ten minutes, so a new release shows up soon. *}
{set-block scope=root variable=cache_ttl}600{/set-block}
<article class="sl-page sl-get">
  <h1>{$node.data_map.title.content|wash}</h1>
  {if $node.data_map.intro.has_content}<div class="sl-lead">{attribute_view_gui attribute=$node.data_map.intro}</div>{/if}
  {def $de_id = cond( ezini_hasvariable( 'SlashSettings', 'GermanNodeID', 'site.ini' ), ezini( 'SlashSettings', 'GermanNodeID', 'site.ini' )|int, 0 )
       $rel_language = ''}
  {if and( $de_id|gt( 0 ), $node.path_string|contains( concat( '/', $de_id, '/' ) ) )}{set $rel_language = 'ger-DE'}{/if}
  {include uri='design:slash/releases.tpl' language=$rel_language}
  {undef $de_id $rel_language}
  {if $node.data_map.body.has_content}<div class="sl-body">{attribute_view_gui attribute=$node.data_map.body}</div>{/if}
</article>
