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

## Release versions, live

`fetch( 'slash', 'releases', hash() )` returns the latest release of slash and of each of its packages (the list in
`settings/expslash.ini`, `[ReleaseSettings] Packages[]`), keyed by package name; `fetch( 'slash', 'release',
hash( 'package', 'se7enxweb/sevenx_digg' ) )` returns one, or false. Each entry holds `version`, `tag`, `date`
(and `date_iso`), `release_url`, `packagist_url`, `repository_url`, `require` (a pinned `composer require` line),
`create_project` and `create_project_pinned` for the project, and `notes_summary` and `notes_items` from the GitHub
release notes.

The version is the newest stable version on Packagist (`https://repo.packagist.org/p2/<vendor>/<name>.json`),
compared position by position, so 0.0.1.10 follows 0.0.1.9; the date and notes come from the GitHub release of that
tag, and the latest GitHub release stands in when Packagist does not answer. Answers are kept in
`var/<site>/cache/expslash/releases/` for an hour; one request at a time renews them, in parallel and with short
timeouts, while every other request shows the last good answer, which also stays when both services are down.

The templates `design:slash/releases.tpl` (latest release, install commands, "what's new", one card per package),
`design:slash/release_callout.tpl` and `design:slash/release_packages.tpl` (a table) show them. Tests without a
database or network: `php extension/sevenx_slash/tests/releases.php`.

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
