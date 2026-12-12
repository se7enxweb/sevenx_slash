<?php /* #?ini charset="utf-8"?

# slash_digg_counts and slash_vote_state (autoloads/eztemplateautoload.php)
[TemplateSettings]
ExtensionAutoloadPath[]=sevenx_slash

# The sidebar of the project portal (design slash) shows the latest release of each package next to its links
# (design:parts/slash_package_version.tpl, fetch( 'slash', 'release' )); disabled leaves only the links.
[SlashSettings]
PackageVersions=enabled

# The view slash/llms serves llms.txt and llms-full.txt (expslash.ini [LlmsTxtSettings]) to every reader, without
# a policy: a siteaccess without an llms.txt profile answers 404 there.
[RoleSettings]
PolicyOmitList[]=slash/llms

*/ ?>
