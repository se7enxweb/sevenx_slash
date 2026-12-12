## Feeds, sitemap and API

- Main feed: https://feed.slashnews.earth/rss/feed/main (Atom; also at https://slashnews.earth/rss/feed/main). The
  feed host opens on it.
- Every category has its own feed at `/rss/feed/<category>`, for example
  https://feed.slashnews.earth/rss/feed/linux; the category list above names each one.
- Sitemap for search engines: https://slashnews.earth/sitemap.xml, linked from https://slashnews.earth/robots.txt.
- Search: https://search.slashnews.earth/ (the site's built-in search, simple and advanced, and a tag cloud).
- API: the site's REST API answers under https://slashnews.earth/api/ and requires an OAuth 2 token for every call
  (for example `/api/ezp/v1/content/node/<nodeId>/list`); a member in good standing requests a token through the
  contact form (https://slashnews.earth/about/contact/contact-form). Feeds need no token and are the simplest way
  to follow the site.
