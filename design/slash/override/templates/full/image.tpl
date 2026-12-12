{* The full view of an image in the project portal (the screenshots): the image at its original size, scaled down to
   the column, its caption, and a link back to the page that shows it (the first page embedding the image; the media
   folder itself is not public). No vote box: the project siteaccess has no diggs view for images, and the standard
   full view would render one. *}
{def $users = fetch( 'content', 'reverse_related_objects', hash( 'object_id', $node.contentobject_id, 'all_relations', true() ) )
     $back = false()
     $in_de = false()}
{foreach $users as $u}{if and( $u.main_node, $u.main_node.path_string|contains( concat( '/', ezini( 'NodeSettings', 'RootNode', 'content.ini' ), '/' ) ) )}{set $back = $u.main_node}{break}{/if}{/foreach}
{if and( ezini_hasvariable( 'SlashSettings', 'GermanNodeID', 'site.ini' ), $node.path_string|contains( concat( '/', ezini( 'SlashSettings', 'GermanNodeID', 'site.ini' ), '/' ) ) )}{set $in_de = true()}{/if}
<article class="sl-page sl-image">
  <h1>{$node.name|wash}</h1>
  <figure class="sl-figure">
    {if and( is_set( $node.data_map.image ), $node.data_map.image.has_content )}
    {def $img = $node.data_map.image.content.original}
    <a href={$img.url|ezroot}><img src={$img.url|ezroot} width="{$img.width}" height="{$img.height}" alt="{$node.data_map.image.content.alternative_text|wash}"></a>
    {undef $img}
    {/if}
    {if and( is_set( $node.data_map.caption ), $node.data_map.caption.has_content )}<figcaption class="sl-body">{attribute_view_gui attribute=$node.data_map.caption}</figcaption>{/if}
  </figure>
  <p class="sl-back">{if $back}<a href={$back.url_alias|ezurl}>{if $in_de}Zurück zu {else}Back to {/if}{$back.name|wash}</a>{else}<a href={'/'|ezurl}>{if $in_de}Zur Startseite{else}Back to the home page{/if}</a>{/if}</p>
</article>
{undef $users $back $in_de}
