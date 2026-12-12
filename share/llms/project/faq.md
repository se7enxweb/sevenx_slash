## Frequently asked questions

**What is slash in one sentence?**
The free and open source social news website that runs slashnews.earth, packaged as one Composer project on
Exponential 6.0.15 and the diggClone engine.

**How do I install it?**
`composer create-project se7enxweb/slash slash`, create a database, import the starter dump of your engine from
`dba/` (`slash.postgresql.sql`, `slash.mysql.sql` or `slash.sqlite`), copy `settings/override/site.ini-dist` to
`settings/override/site.ini` and fill in the connection, set the host names, the form-token secret and the
administration host of the request shield, point the web server at the directory, then regenerate autoloads and
clear the caches. The section "Install and build" above has every step.

**Which database should I use?**
PostgreSQL 13 or later is recommended and is what the public demo runs on. MariaDB 10.5 or later and MySQL 8 are
supported. SQLite 3 suits a quick try on your own computer. Each engine has its own starter dump made from the
same clean source; Exponential itself also supports Oracle, MongoDB and Microsoft SQL Server.

**Which web server?**
Apache 2.4 with PHP-FPM (the included `.htaccess` holds the rewrite rules) or Exponential Velocity, the platform's
own application server, which keeps the application loaded between requests and has a response cache. nginx,
LiteSpeed, OpenLiteSpeed, Caddy, FrankenPHP and IIS are described in the kernel's documentation under
`doc/eng-us/examples/web-servers/`. The short addresses (`/all/upcoming`, `/news`) are URL wildcards in the
database, so no server needs slash-specific rules.

**How are stories ranked?**
By the number of diggs, within fixed windows: the front page and Popular take the 260 newest stories with at least
three diggs and order them most first; Top stories takes the last 28 days; Past takes the 800 newest. A list ranks
by the plain count, and every digg weighs exactly one. Freshness comes from the windows: a story stays on the front
page until 260 newer stories have arrived. The section "Algorithms" gives every rule with worked examples.

**Can a member vote twice?**
No. Each voter has one vote record per story (collect.ini `CollectionUserDataList[story]=overwrite`): voting
again changes the record between digg (option 0) and undigg (option 1). Visitors may vote too, told apart by their
session (`CollectAnonymousDataList[story]=enabled`); a site can turn that off.

**How does moderation work?**
Signed-in members report a story for one of the reasons in diggmoderation.ini `ReasonList[]` (spam,
inappropriate, off-topic, poor quality). When four different members have reported it (`Threshold=4`), the reason
most of them gave decides the action of its `[Reason_<id>]` block: move, hide, demote or flag. The moderator gets
a mail with one-time links signed with HMAC-SHA256 and valid for seven days, and every action can be reverted.

**How do pages stay fast for signed-in members?**
Lists are kept in template cache-blocks shared by everyone with the same roles. sevenx_slash's operator
`slash_digg_counts` reads the vote counts of a whole list in one query, and `slash_vote_state` adds each reader's
own vote state after the cache, so a thousand members share one copy of every page. A vote raises the vote version
the list blocks are keyed on and clears the story's view cache.

**How do I change the look?**
Put a design of your own in front of `slashnews` in `[DesignSettings] AdditionalSiteDesignList[]` and override only
the templates you change; brand, footer line and feed link are settings in slash.ini and diggbrand.ini. See
"Build on it: designs and theming" above.

**Can one installation serve several sites?**
Yes. Each host name maps to a siteaccess (`[SiteAccessSettings] MatchOrder=host`, `HostMatchMapItems[]`) with its
own settings, design and part of the content tree (`PathPrefix`). slashnews.earth serves its public site, sign-in,
search, feeds, the administration and this portal from one installation and one database.

**Is there an API?**
Yes: the kernel's REST API (OAuth 2) and the diggClone members' API under `/api/digg/v1` with personal API keys,
described in "REST API and feeds" above. Every site also publishes Atom feeds and a sitemap.

**How do I upgrade?**
Back up (`php bin/php/console exp:upgrade:backup`), commit or stash local changes in the two Git-clone packages,
run `composer update`, then `php bin/php/console exp:upgrade --stages=database,scripts,finish --apply` and check
with `exp:upgrade:status`. Read each package's CHANGELOG.md first.

**Is slash related to Slashdot or Hacker News?**
slash follows the shape of the news-for-nerds sites, Slashdot the best known among them (departments, a quote at
the foot of every page, an archive by date), and the Ask and Show sections known from Hacker News. It is
independent free software by 7x and carries no code of those sites.

**What license is it under, and may I run it commercially?**
GPL-2.0-or-later. You may run, study, change and share it, commercially too; if you distribute it, changed or not,
you pass on the same freedoms with the source. Running it as a website for others does not by itself count as
distribution under the GPL. The fonts of the slashnews design keep their own license (SIL Open Font License for
Inter).

**Where do I report a bug or a security problem?**
Bugs: the issues of the repository the problem belongs to (slash, sevenx_slash, sevenx_themes_slash, sevenx_digg,
sevenx_diggclone). Security problems: follow the security policy of the repository instead of opening a public
issue.

**Where is the starter content from?**
It is made up: fictional members with `example.invalid` addresses, stories linking to the example domains, and
quotes that are public domain or written for slash. No member of slashnews.earth is in the dumps, and they carry no
sessions, keys or secrets. The administrator account `admin` ships with the well-known password `publish`, which
must be changed right after installing.
