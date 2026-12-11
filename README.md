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
