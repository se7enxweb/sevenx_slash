# Changelog of sevenx_slash

## Unreleased

- Added: llms.txt and llms-full.txt per siteaccess (view slash/llms, URL wildcards llms.txt and llms-full.txt):
  generated from the published pages, the content classes, the package settings and the release data, cached and
  rebuilt when a source changes, with the profiles `project` (the software) and `site` (a slash news site).
- Added: bin/php/llmstxt.php builds, prints, checks and watches the files and creates the URL wildcards.

## 0.0.1.1 (2026-12-12)

A correction of 0.0.1.0.

- Fixed: sevenx_slash conflicts only with nxc_powercontent, the deprecated fork whose copy of the content module
  from an older Exponential release replaces the kernel's own content module. 0.0.1.0 also declared a conflict with
  se7enxweb/powercontent. That was wrong: powercontent is a supported extension and the slash distribution requires
  it, so 0.0.1.0 cannot be installed next to it. Use 0.0.1.1 instead of 0.0.1.0.

## 0.0.1.0 (2026-12-12)

The first release of sevenx_slash, the engine extension of slash, the free social news engine behind
[slashnews.earth](https://slashnews.earth/), for Exponential 6.0.15 on top of the diggClone engine
(se7enxweb/sevenx_digg and se7enxweb/sevenx_diggclone).

- Added: The extension: the project portal design (design `slash`), its settings, and the tests.
- Added: Template operators `slash_digg_counts` (the vote counts of a whole story list in one query) and
  `slash_vote_state` (the reader's own vote state, added outside the cache), so slash pages can be kept in
  cache-blocks shared by every member with the same roles.
- Updated: The slash template operators load their class themselves when the extension is only active for some
  siteaccesses and the autoload array does not list it.
- Updated: sevenx_slash conflicts with nxc_powercontent and powercontent.
