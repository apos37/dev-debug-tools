=== Developer Debug Tools ===
Contributors: apos37, venutius
Tags: debug, developer, testing, logs, config
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 3.1.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.txt

Lots of debugging and testing tools for developers.

== Description ==
The "Developer Debug Tools" WordPress plugin is a powerhouse for developers and site administrators! It's a FREE comprehensive toolkit that helps you identify, troubleshoot, and resolve issues in your WordPress site, making debugging a breeze. No premium version available.

This plugin offers a suite of features to aid in debugging, including, but not limited to:

* Dashboard with **important site information and server metrics**
* **Enhanced log viewer** for `debug.log`, error logs, custom logs, and an activity log
* **Config file** viewers and editors for `wp-config.php`, `.htaccess` and `.user.ini` files
* **SEO viewer** for `robots.txt`, sitemaps, and `llms.txt` with built-in diagnostics (Added in 3.0.5)
* **Meta Data** viewer and editor for users, posts, tax terms, comments, and media
* **Database Table records** viewer with a read-only SQL query box (Added in 3.1.0)
* **Site Options** viewer and editor
* **Globals** viewer
* **Defined Constants** viewer
* **Transients, Cookies, and Sessions** management
* **REST API** viewer and status checker
* **Post Types and Taxonomies** viewers
* **Auto-Draft** viewer and clearer
* **Shortcode Finder**
* **Cron Jobs** viewer
* **PHP Info** and **php.ini** viewers
* **Discord Notifications** of fatal errors and when users with certain roles log in
* **Discord Messenger** for testing connections with Discord
* **Security Checks** with 55 read-only checks, a security score, and how to fix each issue (Added in 3.0.6)
* **Plugin Data** and **Theme Data** tools showing where a plugin, must-use plugin or theme came from, its author, license, contributors, WordPress.org statistics, what it adds, the options, meta keys, post types, taxonomies and tables its code writes (with a code scan), related Security Checks findings, and a download of its files from your own site (Added in 3.1.0)
* **File Search** tool that finds text in every file of your site, with RegEx, case sensitive and whole word options, file name matching, a file types filter and a full file view with the matches highlighted
* **Full System Report** download with grouped settings, environment details, the end of your debug log, and masked private values, made for sharing with support or an AI agent (Added in 3.1.0)
* **WP_DEBUG switch** on the Dashboard that adds or removes the debug lines in `wp-config.php`, with a backup each time and an optional auto-off timer (Added in 3.1.0)
* **Favorite tools** with tool usage suggestions, plus export and import of your tool order and favorites (Added in 3.1.0)
* **See who's online** and **last online** dates
* **Heartbeat Monitor** for testing WP Heartbeat API sitewide
* **Plugins Page Enhancements** with addt plugin data and notes feature
* **Security Options** for hiding the plugin and password protection to any admin page
* **Admin Bar Tools** such as seeing Post ID/type/status, User ID, an interactive centering tool, and more
* **Quick Debug Links** for debugging users, posts, and comments
* **Gravity Forms** integrations

With "Developer Debug Tools", you can:

* Identify and fix errors, bugs, and conflicts
* Troubleshoot complex issues with ease
* Update user and post meta straight from the admin area
* Streamline your development and testing workflow

This plugin is a must-have for any WordPress developer or site administrator who wants to ensure a stable, efficient, and high-performing website. It's like having a trusty sidekick that helps you tackle even the most challenging debugging tasks!

---------------------

== Installation ==
1. Install the plugin from your website's plugin directory, or upload the plugin to your plugins folder. 
2. Activate it.
3. Go to Developer Debug Tools in your admin menu.

== External Services ==
The Plugin Data and Theme Data tools (Developer Debug Tools > Tools) ask the WordPress.org API (api.wordpress.org) for a plugin's or theme's public statistics when a developer opens a plugin or theme that is hosted on WordPress.org. Sent: the plugin or theme slug. Nothing is sent when the page is not opened, and results are saved for 12 hours. Privacy policy: https://wordpress.org/about/privacy/

The Security Checks tool (Developer Debug Tools > Tools > Security Checks) connects to the services below when a developer runs a check, and on a daily or weekly schedule if Scheduled Runs is turned on in Settings > Security Checks (off by default). Nothing is sent on page loads.

* **WordPress.org API (api.wordpress.org)**: The Core Files Modified check downloads the official file checksums for your WordPress version and language. The Closed or Abandoned Plugins and Themes check looks up each installed plugin and the active theme. Sent: your WordPress version and locale, and the folder names (slugs) of your plugins and active theme. Privacy policy: https://wordpress.org/about/privacy/
* **WordPress.org downloads (downloads.wordpress.org)**: The Plugin Files Modified check downloads the official file checksums for each installed plugin from WordPress.org. Sent: the plugin's slug and version. Privacy policy: https://wordpress.org/about/privacy/
* **Discord (discord.com)**: If Discord alerts for Security Checks are turned on, a scheduled run that finds new problems sends the site name, the security score, and the names of the newly failing checks to the webhook URL you enter. Terms: https://discord.com/terms Privacy policy: https://discord.com/privacy

The Security Checks tool also requests this site's own pages the way a logged-out visitor would, opens a secure connection to this site to read its certificate, and looks up DNS records for this site's domain and the admin email's domain with your server's DNS resolver. These do not send data to any third party.

== Frequently Asked Questions ==
= Should I backup my wp-config.php and .htaccess files before using the tools to add/remove snippets? =
Yes! It is always best to back these files up when making updates to them. You can do so on the config file pages or all together with your functions.php in a zip file from the dashboard.

= Can I use this plugin on a live website? =
Yes, but you should always make a backup of your site before using functionality that makes changes to your core files or database.

= My site broke when updating my wp-config.php or .htaccess from your plugin. How do I revert back to my original? =
The file editors have been improved to include a code/lint checker and other checks to ensure that they include certain working pieces. However, nothing is full-proof, so in the case that something happens, a backup is automatically stored in the same folders as the originals before being saved. The backups are named with the date and time from which they were replaced. For example, the `wp-config.php` file will have been renamed to `wp-config-2022-08-22-15-25-46.php` and replaced with a new file. Simply log into your FTP or File Manager (from your host), rename the current file to something else such as `wp-config-BROKEN.php` (just in case you need it), and then rename the version you want to revert back to as `wp-config.php`. If everything looks good, then you can either delete the broken file or send a copy of it to PluginRx so we can figure out what went wrong.

= How can I switch between dark and light mode? =
Click on the bug icon in the header. ;)

= What is Test Mode? And How do I get out of it? =
If you are seeing that Test Mode is Active in the header, you likely accidentally clicked on the version number. Test Mode is for our developers only. If you contact support with an issue you are having with the plugin not working the way it should be, we may have you activate Test Mode with additional instructions on what to provide so we can handle it promptly. It is of no use to you otherwise. Just click on the version number in the header again to disable it.

= Why can't I edit a username for a user? =
Some hosts will not allow you to update a user's username directly from WP. In order to do so, you'll have to update it in your database directly.

= Where is the centering tool? =
Viewable only on the front-end, there is a link on the admin bar that shows `+ Off`. Click on it and it will add a semi-transparent bar with lines on it at the top of the page underneath the admin bar. If you click on this bar it will expand all the way down the page. Click on it again and it will minimize back to the top. You can click on the `+ On` link from the admin bar to make it go away.

= Where are the quick debug links? =
You have to enable them on the Developer Debug Tools settings first under the Admin Menu tab. Once they are enabled, an "ID" column will be added to the corresponding admin list pages. Next to the user or post's ID you will see a lightning bolt icon. Clicking on the lightning bolt will redirect you to the Metadata page on the plugin where you can view and edit all of the meta easily. Links are also added to the user profile and post edit screens.

= I hid the plugin, now I can't find it! =
You can get there directly by going to `https://yourdomain.com/wp-admin/admin.php?page=dev-debug-dashboard`. Be sure to bookmark it next time like the instructions say to do!

= I password-protected the plugin and forgot my password, how can I reset it? =
If you password-protected your `options.php` page like you should have (included by default), then you will need to log in directly to your database and clear the password manually (`{prefix}_options` table > delete key `ddtt_pass`). We used to have a forgot password option that would email a reset link to the devs, but it's easy to intercept that email with various email logging plugins if you have access to the admin area of your site.

= Why does the SEO tool show a request error on my staging site? =
The SEO tool fetches your `robots.txt` and sitemaps over HTTP, just like a search engine would. If your staging site uses basic authentication or your host blocks requests from the server back to itself, those requests will fail. The diagnostics table shows the exact error so you can work out the cause.

= Does a high Security Checks score mean my site is secure? =
No. The Security Checks tool is a starting point, not a full security audit. It tests a limited set of common problems from the site's own point of view, and it can miss things or be wrong. It cannot detect stolen or weak passwords, unpublished vulnerabilities, server-level problems, or a site that is already compromised. Keep everything updated, use two-factor authentication, keep tested backups, and consider a reputable security service and a professional review for important sites. The tool is provided as is, without warranty.

= How do I ignore a specific Security Checks finding? =
Use the `ddtt_security_ignore` filter. Return an array keyed by check key, each with a list of patterns that are matched, ignoring case, against the text of a finding. Use an asterisk as a wildcard. For example: `add_filter( 'ddtt_security_ignore', function( $ignore ) { $ignore[ 'rest_write_public' ][] = '*my-plugin/v1/contact*'; return $ignore; } );`. The check stays on and still reports everything else. Findings that were ignored are counted in the result message, and a check with nothing left shows as passed. Each check's key is shown at the bottom of its Details.

= Why does the Plugin Data code scan show "DYNAMIC" names? =
The scan reads the PHP files without running them. When a plugin builds an option or meta key name while it runs, such as combining a prefix with a variable, the name cannot be read from the file, so the scan counts those calls per function instead and shows any beginning it could read. The scan also skips `vendor`, `node_modules`, `.git` and `.svn` folders unless you tick the box to include them.

= Where can I get further support? =
We recommend using our [website support forum](https://pluginrx.com/support/plugin/dev-debug-tools/) as the primary method for requesting features and getting help. You can also reach out via our [Discord support server](https://discord.gg/3HnzNEJVnR) or the [WordPress.org support forum](https://wordpress.org/support/plugin/dev-debug-tools/), but please note that WordPress.org doesn’t always notify us of new posts, so it’s not ideal for time-sensitive issues.

== Demo ==
https://youtu.be/36aebqdzHQw

== Screenshots ==
1. Dashboard
2. Tools page: enable/disable, sort, favorite
3. Debug Log viewer using Easy Reader
4. Post Meta viewer and editor
5. Config file viewer and editor
6. Database table records viewer
7. Post Type viewer
8. Shortcode finder
9. Online users settings in light mode and admin bar drop down
10. Admin bar centering tool

== Changelog ==
= 3.1.0 =
* Update: Added a read-only SQL query box to Database Tables (developers only): SELECT, SHOW, DESCRIBE, EXPLAIN, and WITH queries run inside a read-only transaction that is rolled back, with a 500-row display limit and a 10-second timeout
* Tweak: Updated Database Tables to show NULL values as "NULL" instead of a blank cell
* Update: Added pagination above the Database Tables records table
* Update: Added a horizontal scrollbar above the Database Tables records table and the query results
* Update: Added a Request Timeout setting to Security Checks (default 5 seconds, maximum 30)
* Tweak: Changed the Testing tool to save the last test code as an option and run it from a temporary file that is deleted right after, instead of leaving a PHP file in the uploads folder
* Tweak: Changed the activity log to be saved in a folder above the web root when PHP can write there, and moved any existing log; otherwise it stays in the uploads folder with an .htaccess that blocks PHP and .log files, and the Logs tool shows a notice on nginx servers
* Update: Added a USER.INI tool to view and edit .user.ini files, with snippets, backups, a syntax checker, a button to create the file, and a setting to manage more than one .user.ini file
* Update: Added a Block Access to .user.ini Files snippet to the HTACCESS tool
* Tweak: Changed the WP_DEBUG indicator on the Dashboard into a switch that adds or removes the debug lines in wp-config.php, with a backup each time, a setting to choose which options it manages, and an optional auto-off timer
* Update: Added Reset Order to Alphabetical, Export Order & Favorites and Import Order & Favorites links to the Tools page, so the same order and favorites can be copied between sites
* Fix: New tools being placed near the top of the Navigate menu after the tools were sorted; they now go to the bottom of both the Navigate menu and the Tools page, or in alphabetical order if the tools are already alphabetical
* Fix: Favorited tools in the admin menu not following the order set on the Tools page
* Update: Added a Recommended Plugins link to the Need Help section on the Dashboard and to the Resources page (use Reset Resources to Defaults to see it on the Resources page if you have saved your own)
* Update: Added tool usage tracking, saved on this site only, that suggests adding a tool to your favorites on that tool's own page after it is opened 5 times, and stops suggesting it if you choose No thanks or remove it from your favorites, with a Track Tool Usage setting to turn it off
* Tweak: Updated the System Status Report to include the server software (Apache or nginx), setting labels instead of keys, webhook URLs masked, the Security Checks score with errors and warnings from the last run, the tool order, favorites and usage counts, and copies of wp-config.php and .htaccess with private values and IP addresses masked
* Tweak: Updated the System Status Report to group settings by settings tab with the same labels, list multiple values as bullets, group tool settings by tool, use larger section banners, and add PHP, database, WordPress, cron, update, folder, must-use, drop-in and inactive plugin details; server account names in paths are masked
* Tweak: Updated the System Status Report to list every setting with its default, show the requesting user's admin and developer status, add the last 20 lines of the debug log and a Testing Code section, mask email addresses, and add the ddtt_status_report_sections, ddtt_status_report and ddtt_status_report_debug_log_lines filters for developers who want to customize the report or give it to an AI agent
* Update: Added the Plugin Data tool: pick any plugin or must-use plugin to see its icon and banner, source, author, license with a link, contributors linked to WordPress.org, requirements, update and auto-update state, dependencies, extra header details such as custom URIs, latest changelog entry, file footprint, what it adds (hooks, shortcodes, REST routes, AJAX actions, cron events, widgets, blocks and admin menu items), WordPress.org statistics (active installs, downloads, last updated, rating), Security Checks findings that mention it, and a button to download its files from this site as a zip
* Update: Added a Code Scan to Plugin Data and Theme Data that reads the PHP files, with a progress bar, to list the options (including WordPress core options), meta keys, post types, taxonomies and database tables its code writes, with dynamic names counted per function
* Update: Added the Theme Data tool: the same details for your active theme (selected for you) or any installed theme
* Update: Added the File Search tool: search the text inside every file of the site for a word, phrase or pattern, with RegEx, case sensitive and whole word options, file name matching, a file types filter, an option to include the folder above the WordPress root when the server allows it, a progress bar, and a View file button that opens the whole file with every match highlighted. It remembers your last search settings and keeps the results for 12 hours so you can come back to them
* Update: Added a Backups to Keep setting (default 3) that deletes the oldest backups after each save in the WP-Config, HTACCESS and USER.INI tools
* Update: Added a .user.ini Files Exposed check to Security Checks
* Update: Added a ddtt_security_ignore filter to Security Checks that lets you keep a check on while ignoring specific findings, using an array of check keys with wildcard patterns, and shows how many findings were ignored
* Tweak: Changed the Risky Upload Types Allowed check to pass when SVG uploads are allowed and Safe SVG is active (more sanitizing plugins can be added with the ddtt_security_svg_sanitizers filter)
* Tweak: Changed the Powerful Capabilities Outside Administrators check to accept unfiltered_html on the Yoast SEO Manager and SEO Editor roles while Yoast SEO is active
* Tweak: Changed the PHP Files in Unexpected Places check to ignore the dated wp-config.php and .htaccess backups saved by the WP Config and HTACCESS tools
* Fix: Canceling a snippet preview in the HTACCESS and WP-CONFIG tools leaving the temporary preview file behind
* Fix: Adding a custom snippet in the HTACCESS tool checking wp-config.php instead of .htaccess to see if the snippet was already in the file
* Fix: The HTACCESS and WP-CONFIG tools accepting any file name when deleting or previewing a backup; only the tool's own backup files are accepted now

= 3.0.7 =
* Tweak: Changed Dev Debug Tools tab on Add Plugins page to "For Developers"
* Tweak: Added SlimPress to recommended plugins
* Fix: Add Links to Admin Bar could show only the default WordPress links on the front end after the cached menu was cleared and rebuilt, because page caches stored the front end while the cache was empty
* Tweak: Rebuilding the cached admin menu links now purges page caches through Clear Cache Everywhere when it is active
* Update: Added an Export Issues (JSON) button to the Security Checks tool that downloads failed checks and warnings with their details, risks and fixes
* Update: Added wp-config snippets for each security header (X-Content-Type-Options, X-Frame-Options, Content-Security-Policy frame-ancestors, Referrer-Policy, Permissions-Policy, and HSTS), with notes to run Security Checks first to avoid duplicate headers and a WP Rocket note on nginx sites where it is active
* Tweak: The HTACCESS and WP-CONFIG tools and the Security Checks tool now share one list of security headers
* Update: The WP-CONFIG and HTACCESS safeguards now separate errors, which block saving, from warnings, which can be reviewed and saved anyway; the wp-config check no longer flags safe PHP and never runs the file
* Update: Added a notice to the HTACCESS tool on nginx servers explaining that nginx ignores .htaccess files and pointing to the WP-CONFIG tool
* Tweak: The fix for the Security Headers Missing check now points nginx sites to the WP-CONFIG tool
* Tweak: Removed the apache2ctl check from .htaccess validation
* Update: Added the server's IPv6 address to Server Metrics on the Dashboard; the IPv4 row now only shows an IPv4 address
* Update: Added OpenSSL to Versions and Object Cache to Environment on the Dashboard, and moved the Blog ID into the Multisite row
* Tweak: Server IP addresses on the Dashboard are now redacted unless viewing sensitive info is enabled
* Tweak: The Detected column in the WP-CONFIG and HTACCESS snippet tables is now narrow and the Code column fills the rest of the width
* Fix: Help popups near the bottom of a table were cut off; they now open upward when there is not enough room
* Fix: Snippets containing characters such as && were saved as HTML entities
* Fix: Updating a wp-config snippet could replace the wrong line or write a literal <br> into the file
* Fix: New default snippets added in plugin updates were hidden on sites that had saved custom snippets
* Fix: Deleting a snippet could change the code of saved custom snippets
* Fix: Restoring a backup after a failed save deleted the backup file
* Fix: The Save Current button could stay stuck on "Reloading"
* Fix: The debug.log snippet in the HTACCESS tool added 127.0.0.1 twice when the server IP could not be detected or was the same address
* Fix: The current .htaccess file view showed the first redacted IP address in place of every IP address
* Fix: A possible fatal error when the server's IP address was not valid
* Tweak: Role changes in the activity log are now hooked through class methods instead of closures
* Tweak: Corrected docblocks that described the wrong parameters or return types

= 3.0.6 =
* Update: Added a Security Checks tool with 55 read-only checks across Public Exposure, Configuration, Users & Access, Software & Files, and Code Review, each explaining what an attacker could do and how to fix it
* Update: Added a security score to the Security Checks tool, weighted by severity, with a notice that it is not a guarantee of security
* Update: Added a Security Checks settings tab for turning individual checks on and off
* Update: Added Add Security Headers, Force HTTPS in Browsers (HSTS), and Hide PHP and WordPress Versions snippets to the HTACCESS tool
* Update: Meta keys can now be edited inline in the Custom Meta section of the Metadata tool; renaming preserves the key's meta ID and all of its values, rejects protected keys, and rejects keys that already exist on the object
* Tweak: Added a "Saving..." spinner to the Edit/Save and Save New buttons in the Metadata tool to show a save is in progress and prevent double submits
* Tweak: AJAX handlers for Test Mode, Save Mode and What's New now return false for logged-out visitors
* Fix: Saving Test Mode did not check the user's capability; it now requires manage_options
* Fix: The emergency login file no longer ships with the example token enabled in its token list
* Fix: Checkbox settings showed every box as checked after all of them were unchecked and saved
* Fix: Saving .htaccess logged a PHP deprecation notice on servers without apache2ctl
* Fix: The "enter a meta key" alert on Add New in the Metadata tool displayed "undefined" because its text was never localized
* Fix: Add New and Delete in the Metadata tool sent the nonce under the wrong parameter name and were rejected by the AJAX handlers
* Update: Added a Security Checks card to the Dashboard with the security score, the results of the last run, and buttons to run the checks or view the results
* Tweak: Renamed the Dashboard's "Check for Site Issues" section to "Site Setup Checks" and noted that it does not check security
* Update: Added scheduled Security Checks runs (daily or weekly, off by default) that send email and Discord alerts when a check newly fails or the score drops
* Update: Added a Run Now button to the Cron Jobs tool that runs an event immediately and updates its next run time
* Tweak: Added a couple extra recommended plugins
* Update: Replaced the Force Update Check button on the Updates page with "Check and Update All Plugins" and "Check and Update All Themes" buttons, which check WordPress.org directly, show a "Checking plugins… 12 of 40" progress message, and then start WordPress's bulk update immediately
* Update: The per-plugin "Check for Updates" link on the Plugins page now refreshes WordPress's last-checked time and installed versions so the update link it produces works reliably
* Update: Removed the ALLOW_UNFILTERED_UPLOADS option from the wp-config tool per WP repo rules
* Tweak: Removed the filters that protected plugin and theme update data from being overwritten, along with the hardcoded WordPress.org icon URLs and cron schedule clearing the old update check relied on
* Tweak: Database queries in the Signups, Site Options and DB Tables tools now use prepared statements and validated table names
* Tweak: Output is now escaped in more places across the Logs, Inactive Users, File Editor and Dashboard tools
* Tweak: Added translator comments and numbered placeholders to translatable strings in various places, and replaced a hardcoded text domain
* Tweak: Dates in the Inactive Users tool now use gmdate()
* Tweak: Resolved all WordPress Plugin Check errors and warnings, and documented each intentional exception in the code
* Fix: Links in an Inactive Users message were broken by a misplaced placeholder
* Fix: The deprecated-function backtrace log entry printed "Array" instead of the "Backtrace" label
* Fix: The Defines and Globals tools no longer throw a PHP error when the submitted data is not an array
* Fix: The DB Tables tool no longer runs a record count on a stored table that no longer exists

= 3.0.5 =
* Update: Added an LLMs.txt tab to the SEO tool for viewing llms.txt and llms-full.txt, with format, link, generator plugin, and robots.txt AI crawler diagnostics
* Update: Added a new SEO tool with Robots.txt and Sitemap tabs, including Output and Code views, a child sitemap selector, search, pagination, and download buttons
* Update: Added diagnostics to the SEO tool for robots.txt (physical vs. virtual, blocked resources, blocked site while public, missing or unreachable Sitemap lines, invalid directives, cache headers, subdirectory installs)
* Update: Added diagnostics to the SEO tool for sitemaps (HTTP status, content type, XML validity, 50,000 URL and 50 MB limits, host and protocol mismatches, duplicates, missing lastmod, unreachable or empty child sitemaps, multiple sitemap generators)
* Update: Added an optional URL sampling setting to check listed sitemap URLs for errors, redirects, and noindex
* Update: Added an SEO settings tab with robots.txt and sitemap path fields, additional sitemaps, cache duration, and URL sample size
* Tweak: Added a URL path field type with HTTP verification to settings
* Tweak: Moved File Editor default syntax colors to a shared constant so other tools can reuse them
* Tweak: The "Check for Update" link on the Plugins page is now disabled by default and only enabled once required scripts load successfully, preventing conflicts with other plugins/themes from breaking the link or causing unintended page behavior
* Tweak: Moved the full version history to changelog.txt to stay within the WordPress.org readme limit; the in-plugin Changelog page reads it first

[See the full changelog](https://plugins.svn.wordpress.org/dev-debug-tools/trunk/changelog.txt)