## How the site works

### Stories

A story is a link with a title and a write-up, filed in a category below `/c`. A signed-in member opens a category
and posts it with the site's editor, which keeps drafts (`/content/draft`), saves automatically and keeps
versions; the story is published when the member sends it. Stories can carry a picture, tags and a "from the ...
dept." line under the title. A YouTube video in a story shows as a picture with a play button, and the player is
loaded only on a click. Questions to the community are stories titled "Ask SlashNews ...", gathered at `/ask`;
projects members built are stories titled "Show SlashNews ...", gathered at `/show`.

### Voting

Every story, comment and picture can be dugg. One vote per reader and item: voting again switches the same vote
between digg and undigg, so it never counts twice. Signed-in members are told apart by their account, visitors by
their session. Every digg counts exactly one; the lists rank by the plain count:

- The front page and Popular (`/stories`) take the 260 newest stories that have at least three diggs, most diggs
  first, 15 to a page. A story is promoted the moment its third digg arrives, with no editor step in between, and
  leaves when 260 newer stories have come in.
- Top stories (`/tools/top-stories`): the last 28 days, stories with at least three diggs.
- Past (`/past`): the 800 newest stories ranked by diggs. A category page: its stories, newest first, 15 to a
  page, each page ranked by diggs.
- Every story has a page of who voted (`/contextual/diggcollectedinfo/<node>`), and Spy (`/spy/overview`) lists
  everything that has received votes.

### Comments

Comments belong to their story; a reply belongs to the comment it answers, and threads show up to ten levels deep,
oldest first. A comment's score is its number of diggs, shown as "(Score: n)". The slider above the comments, from
-1 to 5, shows each comment in full, abbreviated or hidden by score (at the starting position 0, a comment with
three diggs or more shows in full, one with one or two abbreviated, and one without diggs is hidden until the
reader chooses "Load All Comments"), and the tabs All, Insightful, Informative, Interesting and Funny
filter them. Posting a comment needs a member account, and comments can be switched off per story. `/comments` shows
every comment of the site in one stream.

### Membership

Registration is open to everyone at `/user/register`, checked by reCAPTCHA v3 (a score of at least 0.5). Signing in
on login.slashnews.earth signs a member in on every host. A member's page lists the stories the member submitted
and the stories the member dugg; members can subscribe to email alerts for new content (`/notification/settings`)
and keep their drafts and a personal content dashboard. Top users (`/tools/top-users`) ranks members by the stories
they submitted.

### Moderation

Members keep the front page clean together. A signed-in member can report a story (not their own) as spam,
inappropriate, off-topic or poor quality, and counts once per story. When four different members have reported a
story, the reason most of them gave decides what happens: inappropriate content is hidden at once with its
comments; spam, off-topic and poor-quality reports are flagged to the moderators, who decide. The moderators get a
mail on the first report and on every action, with links to move, hide, unhide or trash the story or to revert a
decision, and they also use the administration's own tools (hide, move, trash, versions).
The moderation policy below says what is not allowed and how to appeal.

### Protection

The site is guarded by a request firewall that checks every request before the site answers: sign-in,
registration and forms get a browser check, posts from other websites are refused, and fast clients are paced (past
120 pages a minute, or more than 10 searches a minute, a visitor gets a browser check). Automated programs should
use the feeds or ask for API access rather than crawl the lists page by page.
