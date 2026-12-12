This file describes slash for language models and the people who use them, in the llms.txt format
(https://llmstxt.org/). It is generated from the published pages of {base_url}, the class definitions, the
settings the packages ship and their release data, and was last built on {generated}. Every page of the portal is
linked below and most are included in full; {base_url}/llms-full.txt adds the overview, the screenshots and credits
pages, the complete settings reference and the packages' own README and CHANGELOG files.

Key facts:

- What it is: a complete social news website (submit, vote, discuss, Ask and Show, categories, feeds, moderation,
  top lists, an archive by date and rotating quotes) as one installable Composer project, the software behind
  https://slashnews.earth/.
- Latest release: slash {version} ({version_date}). Install: `composer create-project se7enxweb/slash slash`.
- Platform: Exponential 6.0.15, the open source content management platform formerly known as eZ Publish. PHP 8.0
  to 8.5 (8.5 recommended). PostgreSQL (recommended), MariaDB or MySQL, or SQLite, each with its own starter
  database. Apache with PHP-FPM or Exponential Velocity; nginx, LiteSpeed, Caddy and FrankenPHP are documented.
- Engine: the diggClone packages sevenx_digg (votes, moderation) and sevenx_diggclone (the shared social news
  site), with slash's own sevenx_slash (engine extension, project portal design) and sevenx_themes_slash (the
  slashnews design) on top. The request shield exp_request_shield guards every request.
- Ranking: every list ranks by the plain number of diggs within a fixed window (the front page takes the 260 newest
  stories with at least three diggs); every digg counts exactly once, one vote per member and story.
- License: GNU General Public License, version 2 or later (GPL-2.0-or-later). Copyright 7x.
- Try it: https://demo.slashnews.earth/ (rebuilt from the repository every night). Source:
  https://github.com/se7enxweb/slash.
