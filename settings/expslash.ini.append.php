<?php /* #?ini charset="utf-8"?

# The release versions shown by fetch( 'slash', 'releases' ) (classes/expslashreleases.php).
[ReleaseSettings]
# Packages listed when the fetch names none, in this order
Packages[]
Packages[]=se7enxweb/slash
Packages[]=se7enxweb/sevenx_slash
Packages[]=se7enxweb/sevenx_themes_slash
Packages[]=se7enxweb/sevenx_digg
Packages[]=se7enxweb/sevenx_diggclone
Packages[]=se7enxweb/powercontent
# Seconds an answer is kept before it is asked again
CacheTTL=3600
# Seconds to wait before asking again after Packagist and GitHub both failed (the last good answer stays)
RetryTTL=300
# Seconds per request (all packages are asked in parallel)
ConnectTimeout=2
Timeout=3
# Items of the release notes in the "what's new" excerpt
NotesItems=8
PackagistURL=https://repo.packagist.org/p2/%s.json
GitHubAPI=https://api.github.com
# Optional: a file with a GitHub token (raises the API's rate limit). Leave empty to ask without one.
GitHubTokenFile=

# llms.txt and llms-full.txt (https://llmstxt.org/), served by the view slash/llms, which the URL wildcards llms.txt
# and llms-full.txt lead to (php extension/sevenx_slash/bin/php/llmstxt.php --wildcards creates them). Both files
# are built from the published pages, the content classes, the package files and the release versions
# (classes/expslashllmsbuilder.php) and kept in var/<site>/cache/expslash/llms/.
[LlmsTxtSettings]
# The profile of a siteaccess: the name of a block [LlmsTxt_<name>] below. Set it per siteaccess, in
# settings/siteaccess/<name>/expslash.ini.append.php; without it a siteaccess has no llms.txt and answers 404.
# It is not set here, so that this file, which an active extension's settings are read after, never hides it.
#Profile=project
# Seconds a built file is served before one request checks its sources again and rebuilds it when they changed
CheckTTL=600
# Seconds browsers and shared caches may keep the answer (Cache-Control: public, max-age). As long as CheckTTL, so
# a rebuilt file reaches readers within that time also through a response cache (Velocity's) that keeps it whole.
MaxAge=600

# The llms.txt of the project portal (design slash): the software, from the portal's pages and the packages.
[LlmsTxt_project]
Title=slash
# The root of the portal's pages and the address they are served at. Empty: the siteaccess's
# [SiteAccessSettings] PathPrefix and https://<[SiteSettings] SiteURL>.
RootNodeID=
BaseURL=
HomeTitle=Overview
IntroFile=extension/sevenx_slash/share/llms/project/intro.md
# index: the pages' intros appear in the index of llms.txt only (llms-full.txt has them with every page); enabled:
# with every page as well
PageIntros=index
IndexTitle=Pages of the project portal
# The pages of the index, by their address below the root ('home' is the root itself)
PageList[]
PageList[]=home
PageList[]=about
PageList[]=features
PageList[]=algorithms
PageList[]=architecture
PageList[]=network
PageList[]=install-and-build
PageList[]=get-slash
PageList[]=contributing
PageList[]=demo
PageList[]=screenshots
PageList[]=license
PageList[]=credits
PackagesText=Every repository is also a Composer package on Packagist. The slash distribution requires the others; sevenx_slash and sevenx_themes_slash install as Git clones (preferred-install source).
# The packages listed and their release versions (expSlashReleases). Empty: [ReleaseSettings] Packages[].
Packages[]
Packages[]=se7enxweb/slash
Packages[]=se7enxweb/sevenx_slash
Packages[]=se7enxweb/sevenx_themes_slash
Packages[]=se7enxweb/sevenx_digg
Packages[]=se7enxweb/sevenx_diggclone
Packages[]=se7enxweb/powercontent
Packages[]=se7enxweb/exp_request_shield
# Descriptions used instead of a package's description on Packagist
PackageDescription[]
PackageDescription[se7enxweb/sevenx_digg]=the social core of the diggClone engine: the vote datatype ezdiggboxoption, DiggVoteService (every vote is checked, stored and made visible there), the AJAX vote and story moderation with reports, thresholds and signed moderator links
PackageDescription[se7enxweb/sevenx_diggclone]=the shared social news site of the diggClone engine: the designs digg and digg_account, category pages and menu, following, member pages, top stories and top users, light and dark mode, and the members' REST API
PackageDescription[se7enxweb/powercontent]=publishes content of any class straight from a form post (POST), without opening the editing view first; required by the slash distribution
# The packages whose release notes llms.txt carries (llms-full.txt carries every package's)
ReleaseNotesPackages[]
ReleaseNotesPackages[]=se7enxweb/slash
ReleaseNotesPackages[]=se7enxweb/sevenx_slash
ReleaseNotesPackages[]=se7enxweb/sevenx_themes_slash
ClassesTitle=Content classes and attributes (reference)
ClassesText=Generated from the class definitions of slashnews.earth, which match the starter databases of the distribution. Each line gives the attribute identifier, its name, its datatype and its flags.
ContentClasses[]
ContentClasses[]=story
ContentClasses[]=comment
ContentClasses[]=category
ContentClasses[]=youtube_video
ContentClasses[]=instagram_video
ContentClasses[]=image
ContentClasses[]=link
ContentClasses[]=slash_quote
ContentClasses[]=header_quote
ContentClasses[]=folder
ContentClasses[]=article
ContentClasses[]=feedback_form
ContentClasses[]=bug_report_form
ContentClasses[]=user
ContentClasses[]=user_group
SettingsTitle=Configuration reference (package defaults)
SettingsText=Generated from the settings files the packages ship, with the comment above each setting. These are the defaults; a site sets its own values in settings/override/ or in a siteaccess, and the kernel's own files (site.ini, content.ini, viewcache.ini and the rest) are described in the Exponential documentation. Secrets are shown as a placeholder: every site sets its own.
SettingsCompactText=Every setting the packages ship, with its default, generated from their settings files; a site sets its own values in settings/override/ or in a siteaccess. llms-full.txt has the same reference with the comment that explains each setting. The kernel's own files (site.ini, content.ini, viewcache.ini, collect.ini, rest.ini and the rest) are described in the Exponential documentation; the settings a slash site changes most are listed under Architecture, Configuration.
# Blocks left out of the reference (a regular expression on the block name)
SettingsSkipBlocks=/^LlmsTxt/
SettingsFiles[]
SettingsFiles[]=extension/sevenx_slash/settings/expslash.ini.append.php
SettingsFiles[]=extension/sevenx_slash/settings/site.ini.append.php
SettingsFiles[]=extension/sevenx_themes_slash/settings/slash.ini.append.php
SettingsFiles[]=extension/sevenx_themes_slash/settings/project.ini.append.php
SettingsFiles[]=extension/sevenx_digg/settings/sevenx_digg.ini
SettingsFiles[]=extension/sevenx_digg/settings/diggmoderation.ini
ReleasesTitle=Releases and versioning
ReleasesText=The latest release of each package, read from Packagist and GitHub when this file was built. Version numbers have four positions and only the last one counts on (0.0.1.9 is followed by 0.0.1.10); a published version never changes, and a correction is always a new version.
# The parts of llms.txt, in order (see classes/expslashllmsbuilder.php)
Sections[]
Sections[]=intro
Sections[]=index
Sections[]=packages
Sections[]=page:about
Sections[]=page:features
Sections[]=page:algorithms
Sections[]=page:architecture
Sections[]=classes
Sections[]=settings:compact
Sections[]=file:extension/sevenx_slash/share/llms/project/api-and-feeds.md
Sections[]=page:install-and-build
Sections[]=page:get-slash
Sections[]=page:contributing
Sections[]=page:license
Sections[]=releases
Sections[]=file:extension/sevenx_slash/share/llms/project/faq.md
Sections[]=file:extension/sevenx_slash/share/llms/project/glossary.md
Sections[]=links:project_optional
# The parts of llms-full.txt: everything, with the settings and the packages' own documentation
FullSections[]
FullSections[]=intro
FullSections[]=index
FullSections[]=packages
FullSections[]=page:home
FullSections[]=page:about
FullSections[]=page:features
FullSections[]=page:algorithms
FullSections[]=page:architecture
FullSections[]=classes
FullSections[]=settings
FullSections[]=file:extension/sevenx_slash/share/llms/project/api-and-feeds.md
FullSections[]=page:install-and-build
FullSections[]=page:get-slash
FullSections[]=page:network
FullSections[]=page:contributing
FullSections[]=page:demo
FullSections[]=page:screenshots
FullSections[]=page:license
FullSections[]=page:credits
FullSections[]=releases
FullSections[]=file:extension/sevenx_slash/share/llms/project/faq.md
FullSections[]=file:extension/sevenx_slash/share/llms/project/glossary.md
FullSections[]=doc:extension/sevenx_slash/README.md|https://github.com/se7enxweb/sevenx_slash
FullSections[]=doc:extension/sevenx_slash/CHANGELOG.md|https://github.com/se7enxweb/sevenx_slash/blob/main/CHANGELOG.md
FullSections[]=doc:extension/sevenx_themes_slash/README.md|https://github.com/se7enxweb/sevenx_themes_slash
FullSections[]=doc:extension/sevenx_themes_slash/CHANGELOG.md|https://github.com/se7enxweb/sevenx_themes_slash/blob/main/CHANGELOG.md
FullSections[]=links:project_optional

[LlmsTxtLinks_project_optional]
Title=Optional
Text=Secondary links: the portal in German, the full text of this file, the sites built on slash and the platform.
Links[]
Links[]=llms-full.txt|/llms-full.txt|this file with every page in full, the settings reference and the packages' own README and CHANGELOG files
Links[]=Projekt auf Deutsch|/de|the project portal in German
Links[]=Live demo|https://demo.slashnews.earth/|slash with its starter content, rebuilt from the repository every night
Links[]=slashnews.earth|https://slashnews.earth/|the news site slash was built for; its own llms.txt is https://slashnews.earth/llms.txt
Links[]=diggClone|https://clone.digg.one/|the engine slash builds on
Links[]=digg.one|https://digg.one/|the diggClone site
Links[]=Hacker News Delta|https://hackernewsdelta.com/|a diggClone-based site with a design of its own
Links[]=Exponential|https://exponential.earth/|the content management platform underneath, formerly known as eZ Publish
Links[]=Exponential documentation|https://doc.exponential.earth/|the platform's documentation
Links[]=Packagist: se7enxweb|https://packagist.org/packages/se7enxweb/|every package of the family

# The llms.txt of a slash news site (siteaccess slashnews): the site, its sections, categories and policies.
[LlmsTxt_site]
Title=SlashNews (slashnews.earth)
Summary=
RootNodeID=
BaseURL=
FeedBaseURL=https://feed.slashnews.earth
HomeTitle=SlashNews
IntroFile=extension/sevenx_slash/share/llms/site/intro.md
# The categories (below the root) and the classes counted as stories
CategoryPath=c
StoryClasses[]
StoryClasses[]=story
StoryClasses[]=youtube_video
StoryClasses[]=instagram_video
StoryClasses[]=image
# Categories left out of the list (by address): spam holds what moderation moved away
ExcludeCategories[]
ExcludeCategories[]=spam
CategoriesTitle=Categories
CategoriesText=Every category has its own page with its stories, newest first, and most have a feed. Generated from the published categories, two levels deep, with the number of stories, videos and pictures where a category has any.
# Feeds left out by address (a regular expression). Members' own feeds are never listed in any case: only feeds
# built on content below the site's root are.
ExcludeFeedPattern=/^user/
FeedsTitle=More feeds
FeedsText=Feeds of the site besides the categories' own. Every feed is served at feed.slashnews.earth and at the same path on slashnews.earth.
CountsTitle=The site in numbers
CountClasses[]
CountClasses[]=story,youtube_video,instagram_video;Stories (including video stories)
CountClasses[]=image;Pictures in the image gallery
CountClasses[]=comment;Comments
CountClasses[]=category;Categories
Sections[]
Sections[]=intro
Sections[]=links:site_sections
Sections[]=file:extension/sevenx_slash/share/llms/site/how-it-works.md
Sections[]=categories
Sections[]=feeds
Sections[]=file:extension/sevenx_slash/share/llms/site/feeds-and-api.md
Sections[]=file:extension/sevenx_slash/share/llms/site/policies.md
Sections[]=page:about/faq/guidelines|Community guidelines
Sections[]=counts
Sections[]=links:site_pages
Sections[]=links:site_optional
FullSections[]
FullSections[]=intro
FullSections[]=links:site_sections
FullSections[]=file:extension/sevenx_slash/share/llms/site/how-it-works.md
FullSections[]=categories
FullSections[]=feeds
FullSections[]=file:extension/sevenx_slash/share/llms/site/feeds-and-api.md
FullSections[]=file:extension/sevenx_slash/share/llms/site/policies.md
FullSections[]=page:about/faq/guidelines|Community guidelines
FullSections[]=page:about/faq/moderation|Content moderation policy
FullSections[]=page:about/legal/terms|Terms of service
FullSections[]=page:about/legal/privacy-policy|Privacy policy
FullSections[]=counts
FullSections[]=links:site_pages
FullSections[]=links:site_optional

[LlmsTxtLinks_site_sections]
Title=Sections
Text=The lists of the site. Every list pages with the view parameter (offset) and turns its order around with (dir)/1; the Algorithms page of the project portal states the rules behind each one.
Links[]
Links[]=Front page|/|the popular stories: the newest 260 stories with at least three diggs, most diggs first, 15 to a page
Links[]=Popular|/stories|the same list as the front page
Links[]=Recent and All|/all|every story, ten to a page, each page ranked by diggs
Links[]=Upcoming|/all/upcoming|the All list in reverse order, as the header's Recent link opens it
Links[]=Past|/past|the 800 most recent stories ranked by diggs
Links[]=Ask|/ask|questions to the community: stories titled "Ask SlashNews"
Links[]=Show|/show|projects members built: stories titled "Show SlashNews"
Links[]=Comments|/comments|every comment of the site in one stream
Links[]=Categories|/c|every topic category, by editor priority, then by name
Links[]=Top stories|/tools/top-stories|the stories of the last 28 days with at least three diggs
Links[]=Top users|/tools/top-users|members ranked by the stories they submitted
Links[]=Spy|/spy/overview|every story and comment that has received votes
Links[]=Lists|/lists|the lists in one place
Links[]=Tools|/tools|sitemap, search, tag cloud, email alerts, drafts and the member tools
Links[]=Search|https://search.slashnews.earth/|the site's search, on its own host
Links[]=Image gallery|/c/images|pictures members posted, dugg like stories

[LlmsTxtLinks_site_pages]
Title=About the site
Links[]
Links[]=About|/about|what SlashNews is
Links[]=FAQ|/about/faq|the questions members ask
Links[]=Guidelines|/about/faq/guidelines|what to submit and how to comment
Links[]=Moderation policy|/about/faq/moderation|conduct, prohibited content, enforcement and appeals
Links[]=Content license|/about/faq/license|CC BY-SA 4.0 for everything members post
Links[]=RSS feeds|/about/faq/rss-feeds|the feeds and their addresses
Links[]=Terms of service|/about/legal/terms|the terms of use
Links[]=Privacy policy|/about/legal/privacy-policy|what the site collects and why
Links[]=Security|/about/faq/security|how to report a security problem
Links[]=Contact|/about/contact|the contact form, the bug report form and the site's address
Links[]=Sign up|/user/register|create a member account
Links[]=Sitemap|/sitemap.xml|every public page, for search engines

[LlmsTxtLinks_site_optional]
Title=Optional
Links[]
Links[]=llms-full.txt|/llms-full.txt|this file with the moderation policy, the terms of service and the privacy policy in full
Links[]=The software: slash|https://project.slashnews.earth/llms.txt|the llms.txt of slash, the free software that runs this site: architecture, algorithms, installation and configuration
Links[]=Project portal|https://project.slashnews.earth/|slash's own site, in English and German
Links[]=Source code|https://github.com/se7enxweb/slash|the slash distribution on GitHub

*/ ?>
