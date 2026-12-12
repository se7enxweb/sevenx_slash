# sevenx_slash

**slash** is the free and open source social news engine that runs [slashnews.earth](https://slashnews.earth/):
members submit stories, vote them up, discuss them, ask and show, and read it all by feed, by search or by date.
Project portal, in English and German: [project.slashnews.earth](https://project.slashnews.earth/).

This is the engine extension of the slash distribution for [Exponential](https://exponential.earth/) 6.0.15. It
builds on the [diggClone](https://clone.digg.one/) engine (se7enxweb/sevenx_digg and se7enxweb/sevenx_diggclone)
instead of copying it, so a fix to voting or moderation reaches every site of the family.

Version 0.0.1.0 carries the design `slash` of the project portal (a light and dark mode switch that uses
sevenx_diggclone's theme script, a sidebar, English and German navigation). Sections, quotes and the siteaccess
tools of slashnews.earth follow as they are extracted.

## Fast pages for signed-in members

Two template operators let a design keep its pages in cache-blocks shared by every member with the same roles:

- `$children|slash_digg_counts` returns object id => digg count for a whole story list in one query (the numbers of
  `fetch( 'contextual', 'collected_digg_info_count_list' )`, which asks twice per story);
- `$module_result.content|slash_vote_state` keeps, for each vote widget, the form that fits the reader: the widget
  writes its vote-up form between `<!--sdg:<object id>:up-->` and `<!--/sdg-->` and its undigg form between
  `<!--sdg:<object id>:dn-->` and `<!--/sdg-->`; one query for the stories on the page, anonymous readers vote up.

The slashnews design (se7enxweb/sevenx_themes_slash) uses both. Tests without a database:
`php extension/sevenx_slash/tests/run.php`.

## Install

Most sites get it with the distribution [se7enxweb/slash](https://github.com/se7enxweb/slash). On its own:

    composer require se7enxweb/sevenx_slash

    [ExtensionSettings]
    ActiveExtensions[]=sevenx_slash

The portal design needs `digg` in the siteaccess design list (for sevenx_diggclone's theme script):

    [DesignSettings]
    SiteDesign=slash
    AdditionalSiteDesignList[]=digg
    AdditionalSiteDesignList[]=standard
    AdditionalSiteDesignList[]=base

## License

GNU General Public License v2.0 or (at your option) any later version. Copyright 7x. See [LICENSE](LICENSE).
