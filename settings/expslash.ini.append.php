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

*/ ?>
