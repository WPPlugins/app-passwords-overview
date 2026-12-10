=== App Passwords Overview ===
Contributors: priyank57
Tags: application passwords, security, users, rest api, audit
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See every user's application passwords on one screen, find the unused or stale ones, and revoke them in bulk.

== Description ==

WordPress lets each user create application passwords for apps and scripts that use the REST API or XML-RPC. Core only shows them on each user's own profile, so on a site with many users it is hard to answer simple questions like "which passwords exist?" or "which ones have not been used in months?".

App Passwords Overview adds a **Users > Application Passwords** screen that lists every application password on the site in one table:

* Password name, owner, created date, last used date and last IP address.
* Status for each password: **Active**, **Stale** (not used for 90 days) or **Never used**.
* A **Needs review** filter for stale passwords and passwords that were created long ago but never used.
* Revoke one password, or select several and revoke them in bulk.
* Sort by name, user, created date or last used date.
* A Site Health check that recommends cleaning up when unused passwords are found.

The plugin only uses the WordPress core Application Passwords API. It adds no database tables, stores no settings and makes no external requests.

= Permissions =

The screen is available to users who can list users (Administrators by default). Each row is shown and can be revoked only when the current user has the core `list_app_passwords` and `delete_app_password` capabilities for that password's owner, so the plugin never gives anyone more access than core already does.

= For developers =

Change the number of days after which a password is considered stale:

`add_filter( 'app_passwords_overview_stale_days', function () { return 30; } );`

== Installation ==

1. Install the plugin from the Plugins screen, or upload the `app-passwords-overview` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **Users > Application Passwords**.

== Frequently Asked Questions ==

= Does this plugin create or show the actual passwords? =

No. WordPress only stores a hash of each application password, and the plugin never sees or shows the password itself. New passwords are still created from each user's profile screen.

= What happens when I revoke a password? =

It is deleted with the core API, exactly as if the owner had clicked "Revoke" on their profile. Any app or script using it stops working immediately. This cannot be undone, but the user can create a new password.

= Does it work on multisite? =

Yes. On each site, the screen lists the passwords of that site's users. Application passwords belong to the user across the network, so a password revoked on one site is revoked everywhere.

= Application passwords are disabled on my site. Does the plugin still help? =

Yes. The screen shows a notice that application passwords are currently disabled and still lists any existing ones so you can clean them up.

== Screenshots ==

1. The Users > Application Passwords screen with status filters and bulk revoke.
2. The Site Health recommendation for unused application passwords.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
