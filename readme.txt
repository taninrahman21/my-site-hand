=== My Site Hand: AI Website Builder & MCP Server for Claude ===
Contributors: builtbytanin
Tags: mcp server, claude, chatgpt, ai website builder, starter sites
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build and manage your WordPress site with Claude, ChatGPT or by hand. Ten free starter sites, private preview, undo and a site checkup.

== Description ==

**My Site Hand is an extra hand for your WordPress site.** Ask Claude or ChatGPT to build your website, write your posts and update your store. Or do it all yourself with ten ready-made websites and a simple editor.

You connect an AI app by logging in to your own site. There is no Node.js to install, no key to copy and no account to create with us. You decide how much each app may do, and you can disconnect it whenever you want.

= What you can do with it =

* Connect Claude, ChatGPT, Cursor, VS Code or another MCP app to WordPress.
* Build a five-page business website from a starter site, with AI or by hand.
* See the finished site privately before your visitors do, then put it live.
* Go back to your previous website with one click.
* Find broken links, missing alt text and other problems, and fix many of them on the same page.
* See what you and your AI apps changed.

Everything in this plugin is free.

= Connect Claude to WordPress =

1. Go to **My Site Hand > AI apps**, press **Connect an AI app** and pick Claude.
2. Copy your website's link.
3. In Claude, open Connectors, press Add, choose **Add custom connector** and paste the link.
4. Log in to your website, choose what Claude may do and press **Allow**.

Now ask for something real: "Build me a website for my bakery and send me the preview" or "Write a post about our winter menu and save it as a draft."

= Connect ChatGPT to WordPress =

1. In ChatGPT settings, open Apps, then Advanced settings, and turn on Developer mode.
2. Create an app, paste your website's link and choose OAuth.
3. Log in to your website, choose what ChatGPT may do and press **Allow**.

Menu names in ChatGPT can differ by plan.

= Connect Cursor, VS Code and other MCP apps =

The **Connect an AI app** page has the settings ready to copy for Cursor and an install button for VS Code. Any app that supports the Model Context Protocol (MCP) can use the same link. If an app cannot sign in, give it an access key.

Claude and ChatGPT work online, so your site must be public and use HTTPS. Apps on your own computer can also reach a local site.

= You decide what the AI may do =

Pick one of three levels when you connect an app. You can change it later without connecting again.

* **Look only:** reads your site and answers questions.
* **Write drafts:** also writes and edits drafts. It cannot publish, delete or change anything your visitors see.
* **Full help:** does everything you allow, including publishing.

An app can never do more than the WordPress user who connected it. Every action also has its own on and off switch, and **Pause all** stops every app at once.

= What an AI app can help with =

There are 40 actions on a normal site and 52 with WooCommerce:

* Build a website from a starter site and send you a preview link
* Write, edit and publish posts and pages
* Update meta descriptions and focus keywords in Yoast SEO and Rank Math
* Add alt text and find large or unused images
* Manage products, orders and coupons in WooCommerce
* Read error logs, plugin updates, scheduled tasks and database size
* List users and change roles

= Build a website by hand, without AI =

Choose the starter site closest to your business:

* Business and Agency
* Home Services
* Fitness and Gym
* Salon and Spa
* Real Estate
* Law Firm
* Coach and Consultant
* Clinic
* Restaurant
* Portfolio

Each one has five pages with real example text, its own pictures, six colour sets and five font pairs. Type your business name, phone and address once and they appear on every page. Change any text, button or picture. Pick your brand colour, switch to dark, and move, hide or add sections.

Your live website stays the same while you work. Look at the new site on desktop, tablet and phone sizes, then press **Apply to my site**. Open it again later with **Edit website** to change anything.

The pages are made of normal WordPress blocks. If you remove My Site Hand, your website keeps working and you can still edit it in WordPress.

The builder needs a block theme such as Twenty Twenty-Five. If you use a classic theme, the plugin offers to install one for you and asks first. The checkup and AI apps work with any theme.

= Check your site for problems =

Press **Start the checkup**. After about 30 seconds you get a score out of 100 and a list that starts with what to fix first. The twelve checks include:

* Broken links, missing alt text and missing meta descriptions
* Large images, unused files and images that load too early
* WordPress and plugin updates, exposed files and XML-RPC
* Pages with very little text and basic accessibility

You can write alt text, replace a broken link or remove an unused file right there. Send a client the report as a PDF, a spreadsheet or a link that expires. Weekly or monthly checks can email you when something changes.

= Use your own AI key (optional) =

You do not need a key to connect Claude or ChatGPT. If you want AI buttons inside WordPress, add your own Anthropic or OpenAI key. The website editor can then write your text, suggest colours or redesign a site from one sentence, and the checkup can write missing alt text and meta descriptions. You review every suggestion before it is saved. A daily limit of $1.00, which you can change, stops new requests once it is reached.

= Privacy =

My Site Hand has no tracking and no analytics. AI apps talk to your website directly, with no server of ours in between. They never see your password. Sign-in tokens and access keys are stored only as hashes.

== Installation ==

1. In WordPress, go to **Plugins > Add New** and search for **My Site Hand**.
2. Press **Install Now**, then **Activate**.
3. Choose what you want a hand with: build a website, improve the one you have, or connect an AI app.

== Frequently Asked Questions ==

= Is it free? =

Yes. The builder, all ten starter sites, the checkup, the reports and the AI app connection are free, with no account. Your AI app or AI provider may charge you for its own service.

= What is an MCP server? =

MCP is a standard way for AI apps to use other tools. My Site Hand adds an MCP server to your WordPress site, so Claude, ChatGPT and other apps can work on it with your permission.

= Can AI break my live website? =

Choose **Write drafts** and it cannot change anything your visitors see. With **Full help** it can publish, edit and delete, so use that level only for an app you trust. Putting a new website live always needs a clear confirmation.

= What can I undo? =

You can undo a website you put live from the builder. Undo brings back your previous front page, header, footer and styles, and moves the new pages to the trash. The last five are kept. Undo does not cover single posts or products edited by an AI app. For posts and pages, use WordPress revisions.

= Do I need Node.js or a terminal? =

No. You only need Node.js if you use Claude Desktop with an access key instead of signing in.

= Why can't Claude or ChatGPT reach my website? =

Your site must be public, use HTTPS and have permalinks set to anything except Plain. A security plugin or firewall can also block the connection. Go to **Help > Fix a connection** and run the tests to see what is wrong.

= Does it work with Elementor or another page builder? =

The checkup and AI apps work next to any theme or page builder. The website builder makes pages with WordPress blocks and needs a block theme.

= Will it replace my existing pages? =

No, your existing pages are kept. If a new page has the same address as an old one, the new address gets a number. Before you apply, you see a list of what will change.

= Will the checkup slow down my site? =

It runs only when you start it or on the schedule you choose, and it works in small steps.

= Where did API Tokens, Abilities and Audit Log go? =

API Tokens is now **AI apps**. Abilities is under AI apps, **Choose exact actions**. Audit Log is now **History**. Your old keys and bookmarks still work.

== Screenshots ==

1. Home shows your website, what to do next, the latest changes and your AI apps.
2. Choose what you want a hand with: build, improve or connect an AI app.
3. Your live website and ten starter sites.
4. Edit the text, buttons and pictures by hand.
5. Preview the new site on desktop, tablet and phone sizes before it goes live.
6. The checkup gives a score and shows what to fix first.
7. Choose what each AI app may do, and disconnect it any time.
8. History lists what you and your AI apps changed.
9. Turn single actions on or off for all AI apps.

== Changelog ==

= 1.5.0 - 26 December 2026 =
* **New: Connect AI apps by signing in.** Paste one address into Claude, ChatGPT, Cursor or VS Code, log in and press Allow. No Node.js, no terminal, no key to copy. Existing access keys keep working.
* **New: Three access levels.** Look only, Write drafts or Full help. Change an app's level at any time without reconnecting it.
* **New: A simpler admin.** Home, Website, Checkup, AI apps and History replace ten menu items, on desktop and phone.
* **New: History.** See what you and your AI apps changed, in plain words. The full request log is still there.
* **Improved:** Checkup (was Site Health) shows what to fix first, with a Save button beside each fix.
* **Improved:** Connection tests now contact your site for real and tell you what is wrong.
* **Improved:** Admin fonts load from the plugin, not from Google Fonts.
* **Changed:** API Tokens is now AI apps, Audit Log is now History, and Abilities is under AI apps, Choose exact actions. Old addresses still work.
* **Fixed:** "Pause all" (was the MCP server switch) now really stops connected apps.
* **Fixed:** Products and custom post types deleted by an AI app now go to the trash. Before, they were deleted permanently.
* **Fixed:** Activity log export works again and is safe to open in a spreadsheet. Log times and date filters follow your site's timezone.
* **Fixed:** Access keys with an apostrophe in the name can be revoked, and keys with no permissions are no longer shown as having full access.
* **Fixed:** "Delete all data" on uninstall now removes everything the plugin stored.

= 1.4.1 - 24 December 2026 =
* **Security:** AI apps can no longer do more than the WordPress user they belong to. Permissions are checked for every item they read or change.
* **Security:** Actions you switch off can no longer be called.

Older versions are listed in the [full changelog](https://github.com/taninrahman21/my-site-hand/blob/main/changelog.txt).

== Upgrade Notice ==

= 1.5.0 =
Connect AI apps by signing in, three access levels and a simpler admin. If you had switched the MCP server off, connected apps now really stop. Your keys, settings and website are kept.

= 1.4.1 =
Security release. Please update as soon as possible.

== External Services ==

My Site Hand has no analytics and contacts the services below only in the cases described. If you send a message from **Suggest an idea**, it goes to the developer by email, with your site address and the email address you enter.

= Anthropic API (optional) =

Used only if you save an Anthropic key and press an AI button. Requests go to https://api.anthropic.com with your key.

* **Fill, rewrite and suggest colours:** the business details and tone you type, the text and labels of the fields being written, and their example text.
* **Redesign:** your request, the starter site's name and design settings, and its page and section names.
* **Alt text:** the image's file name, title, caption and description, and the title of the page that uses it.
* **Meta descriptions:** the title, excerpt and up to 1,500 characters of the page's text.

Testing the key sends no site content. [Terms](https://www.anthropic.com/legal/commercial-terms), [privacy policy](https://www.anthropic.com/legal/privacy).

= OpenAI API (optional) =

Used only if you save an OpenAI key and press an AI button. The same data goes to https://api.openai.com. [Terms](https://openai.com/policies/terms-of-use), [privacy policy](https://openai.com/policies/privacy-policy).

= The AI app you connect (optional) =

When you sign in an app, your site may read the app's public identity page, for example on claude.ai, chatgpt.com or vscode.dev, to check its name and return address. The request contains only the standard WordPress user agent, which includes your site address. After you connect an app, it receives the site content it asks for, within the level you chose. Anthropic [terms](https://www.anthropic.com/legal/consumer-terms) and [privacy](https://www.anthropic.com/legal/privacy), OpenAI [terms](https://openai.com/policies/terms-of-use) and [privacy](https://openai.com/policies/privacy-policy), Microsoft [privacy](https://privacy.microsoft.com/privacystatement).

= Links in your content =

The broken link check requests the links in your posts and pages to see if they still work. It runs when you start a checkup, on your schedule, or when an AI app asks for it. The checkup's requests include your site address in the user agent.

= WordPress.org (optional) =

If you agree to install Twenty Twenty-Five, WordPress downloads it from api.wordpress.org and downloads.wordpress.org. [Privacy policy](https://wordpress.org/about/privacy/).

The checkup also sends requests to your own website to look for exposed files. Claude, ChatGPT and other names and logos belong to their owners. My Site Hand is not made or endorsed by those companies.
