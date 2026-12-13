# Changelog of sevenx_slash

## Unreleased

- Updated: An anonymous voter sees their own votes after a reload: the vote-state operator (slash_vote_state) reads
  the votes of the reader's session (sevenx_digg tells anonymous voters apart by session id), so a dugg story shows
  the undigg arrow instead of the vote-up arrow, whose second click looked like a rejected vote. No session is started
  for it, and a page with a session is private to its reader.
- Added: llms.txt and llms-full.txt per siteaccess (view slash/llms, URL wildcards llms.txt and llms-full.txt):
  generated from the published pages, the content classes, the package settings and the release data, cached and
  rebuilt when a source changes, with the profiles `project` (the software) and `site` (a slash news site).
- Added: bin/php/llmstxt.php builds, prints, checks and watches the files and creates the URL wildcards.
- Added: Hover preloading for anonymous visitors with the browser's Speculation Rules API. The pagelayout of the
  slash design includes `design:page_head_speculation_rules.tpl`, which writes a `<script type="speculationrules">`
  block from `site.ini [SpeculationSettings]` (Enabled, Mode prefetch or prerender, Eagerness, ExcludeSiteAccesses[],
  ExcludePaths[], ExcludeSelectors[]): the browser loads a site link while the pointer rests on it, so the click shows a
  page that is already there. Same-origin links only; never sign-in, sign-out, user, edit, action, vote, digg, collect,
  download, layout or admin links, links with a query string, in a form, with an onclick, rel=nofollow or
  data-no-prefetch; never for signed-in members. Off until a siteaccess sets `Enabled=true`. The template writes the
  same rule set as the kernel's `{speculation_rules()}` (Exponential 6.0.15), so it also works on an older kernel.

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
