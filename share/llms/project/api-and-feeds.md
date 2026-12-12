## REST API and feeds

Source: the settings and documentation of the slash distribution and the diggClone engine.

### Feeds

- Every slash site publishes Atom feeds through Exponential's RSS exports (`/rss/feed/<name>`), managed in the
  administration under Setup, RSS exports. The starter database carries the site's main feed, `/rss/feed/main`,
  and a feed for each category.
- slash.ini `[SlashThemeSettings] MainFeedURL` sets the feed the header links to.
- A host of its own can serve the feeds: slashnews.earth answers on feed.slashnews.earth through the siteaccess
  sn_feed, which opens on the main feed. A new site adds such a host with one more `HostMatchMapItems[]` entry and a
  siteaccess.
- Search engines get `/sitemap.xml` (bcgooglesitemaps) and per-page metadata with Open Graph pictures
  (xrowmetadata, the `metadata` attribute of the classes).

### The REST API

Exponential's REST layer answers under `/api` (rest.ini `[System] ApiPrefix=/api`). The slash distribution
registers these providers in `settings/override/rest.ini.append.php`, `[ApiProvider] ProviderClass[]`:

- `auth` (ezpRestAuthProvider): the OAuth 2 token and sign-in routes.
- `ezp` (ezpRestApiProvider): the kernel's content API, version 1, such as
  `/api/ezp/v1/content/node/<nodeId>` and `/api/ezp/v1/content/node/<nodeId>/list`.
- `digg` (sevenxDiggRestProvider, from sevenx_diggclone): the members' API under `/api/digg/v1`.

Authentication is required (`[Authentication] RequireAuthentication=enabled`, OAuth 2 through
`ezpRestOauthAuthenticationStyle`, `RequireHTTPS=enabled`, tokens live `[OAuthSettings] TokenTTL=3600` seconds).
Answers are kept in the application cache for ten minutes (`[CacheSettings] DefaultCacheTTL=600`).

The members' API (`/api/digg/v1`) lets a member's own program read and post with that member's rights and never
more. A member makes a key under account, My account, API keys (`/apikey/list`): it starts with `expk_`, is shown
once, carries the scopes the member ticks (`read`, `publish`, `vote`) and an expiry; a member holds up to ten keys
and can revoke any of them at once. Every call sends `Authorization: Bearer <key>` and gets JSON back:

| Call | Scope | Sends | Answers |
|---|---|---|---|
| `GET /api/digg/v1/categories` | read | nothing | `categories`: identifier, name, nodeId, url, canSubmit |
| `GET /api/digg/v1/stories` | read | `category`, `limit` (1 to 50, default 20), `offset` | `stories`: objectId, nodeId, class, title, link, url, category, published |
| `POST /api/digg/v1/story/submit` | publish | JSON `title` (3 to 255 characters), `url` (http or https), `category`, `description` (1 to 5000 characters) | 201 with `objectId` and `status` |
| `POST /api/digg/v1/story/<objectId>/digg` | vote | nothing | `vote` and the counts `diggs.digg`, `diggs.undigg` |
| `POST /api/digg/v1/story/<objectId>/undigg` | vote | nothing | the same, after taking the digg back |

Errors: 400 lists what to fix under `fields`; 401 means no key or a wrong, revoked or expired one; 403 is
`insufficient_scope` (the key lacks the scope) or `access_denied` (the member may not do it); 404 `not_found`;
405 a wrong method; 429 means too fast (the request shield paces clients; wait a minute). One vote per member and
story applies here as on the site: digging a story twice changes nothing. The engine's step-by-step guide with
complete example programs in Bash, Python and Node.js is `doc/build-your-own-agent.md` in
https://github.com/se7enxweb/sevenx_diggclone.
