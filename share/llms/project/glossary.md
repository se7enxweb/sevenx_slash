## Glossary

- **Digg**: a vote for a story, a comment or a picture; an information collection with option 0 on the item's
  `diggs` attribute (datatype `ezdiggboxoption`). The count shown is the number of diggs.
- **Undigg**: taking a digg back; the same vote record set to option 1.
- **Story**: a submitted item: a link with a write-up, filed in a category. Classes `story`, `youtube_video` and
  `instagram_video`.
- **Category**: a topic below `/c`, with its own page and feed (class `category`).
- **Front page / Popular**: the 260 newest stories with at least three diggs, most diggs first.
- **Firehose**: the slashnews design's list of everything new, next to Recent, Popular and All.
- **All / Recent**: every story at `/all`, ten to a page; Recent opens it in reverse order.
- **Ask / Show**: stories titled "Ask SlashNews ..." or "Show SlashNews ...", gathered at `/ask` and `/show`.
- **Past**: the archive of the 800 most recent stories, ranked by diggs.
- **Department line**: the "from the ... dept." line under a story's title (attribute `department_slug`).
- **Quote**: a line shown in the header or at the foot of every page, picked from a folder of `slash_quote`
  objects (project.ini `[SlashdotQuoteSettings] QuoteNodeID`).
- **Threshold slider**: the Slashdot-style control above the comments that shows each comment in full,
  abbreviated or hidden by its score.
- **Report / moderation threshold**: a member's report of a story for a reason; at four reports from different
  members (`Threshold=4`) the winning reason's action runs.
- **diggClone**: the social news engine of digg.one (sevenx_digg and sevenx_diggclone) that slash builds on.
- **Exponential**: the content management platform underneath, version 6.0.15, formerly known as eZ Publish.
- **Siteaccess**: a named set of settings chosen per request, here by host name; one installation serves several.
- **PathPrefix**: the part of the content tree a siteaccess serves from the root of its host.
- **Design / override**: templates are looked up through a list of designs; a site overrides only the templates it
  changes (override.ini chooses templates by class, node or section).
- **View cache**: the stored full view of a node, cleared by smart cache clearing when content is published.
- **Cache-block**: a cached part of a template, keyed on the values given to it (`{cache-block keys=...}`).
- **Vote version**: the expiry timestamp `digg-vote-version` that every vote raises; the list cache-blocks are keyed
  on it.
- **Request shield**: exp_request_shield, the request firewall that decides every request before the kernel starts
  (rules in `settings/request-shield/`, modes enforce, monitor and off).
- **Velocity**: Exponential Velocity, the platform's own application server with a response cache.
- **URL wildcard**: an address pattern stored in the database that leads to another address (Setup, URL
  wildcards); slash's short addresses are wildcards.
- **Starter database**: the clean dump in `dba/` for PostgreSQL, MariaDB/MySQL or SQLite that a new site imports.
- **Composer project**: the package type of `se7enxweb/slash`, installed with `composer create-project`.
