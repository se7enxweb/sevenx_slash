{* The latest release of one package, next to its name in the sidebar's "Packages and source" box.
   Included by pagelayout.tpl when [SlashSettings] PackageVersions=enabled (site.ini); reads the release lookup of the
   get-slash page (fetch( 'slash', 'release' ), classes/expslashreleases.php), which keeps one cached answer per
   package, so this adds no request of its own. Parameter: package, "vendor/name". Prints nothing when unknown. *}
{def $rel = fetch( 'slash', 'release', hash( 'package', $package ) )}
{if $rel}<span class="sl-pkg-version" title="{$rel.tag|wash}{if $rel.date_iso}, {$rel.date_iso|wash}{/if}">{$rel.version|wash}</span>{/if}
{undef $rel}
