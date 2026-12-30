=== LaunchYay Before You Launch ===
Contributors: launchyay
Tags: launch, lorem ipsum, broken links, staging, content audit
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A walk around your site before you launch it: menu items that lead to drafts, dead links, staging pictures, lorem ipsum. It only reads.

== Description ==

A pilot walks around the plane before every flight. This plugin does that for a site you are about to launch.

Such a site often still carries things from the time it was built: a menu item that leads to a draft, a picture that comes from localhost, a page with "lorem ipsum". You no longer see them, your first visitor does.

LaunchYay Before You Launch reads all your pages, menus and settings and names each of them, with a link to the place where you mend it. You find it under **Tools, Before You Launch**.

= In your menus and content =

* menu items that lead to a draft or to something that is gone, in classic menus and in navigation blocks
* "Hello world!" and "Sample Page"
* words left from a template, such as "lorem ipsum" (code samples don't count)
* links and pictures that still point to localhost or a staging address
* pages without a title, with the same title, or with nothing on them
* pictures without alternative text
* pages that are still a draft

= In your settings =

* the box that asks search engines to stay away, often ticked while building and forgotten
* a site title or tagline that is still the one from the installation
* an address without https, or one that looks like a test address
* no site icon, plain permalinks, no published privacy policy
* PHP errors that visitors can see
* registration that makes anyone an editor or administrator at once

= From outside, when you press the button =

The plugin opens your own site as a visitor would:

* does the home page open, or does it answer with a maintenance page
* does the page, a header or robots.txt keep search engines away
* is there a description, and does the share picture open
* can anyone read your error log
* do the links between your own pages lead somewhere (at most 25)

= Privacy =

No account, no tracking, nothing stored. The look from outside only asks your own address. Nothing is sent to us or to anyone else.

= For developers =

`wp launchyay-prelaunch check --outside` does the same from the command line, with `--format=json` when you want data. It ends with 1 when there is something to mend, so a deploy can stop on it.

Two filters: `launchyay_prelaunch_words` for the words that shouldn't stand on a finished page, and `launchyay_prelaunch_post_types` for the types of content that are looked at.

The source and its test site are on [GitHub](https://github.com/LaunchYay/wp-before-you-launch).

= Who makes it =

[LaunchYay](https://launchyay.com), where founders launch together every Tuesday. The same kind of look at a single page, without installing anything, is at [launchyay.com/check](https://launchyay.com/check).

== Installation ==

1. In your dashboard go to Plugins, Add New, and search for LaunchYay Before You Launch.
2. Install and activate it.
3. Open Tools, Before You Launch.

You can remove it after the launch. It leaves nothing behind.

== Frequently Asked Questions ==

= Does it change anything on my site? =

No. It reads and tells you. Every line has a link to the place where you can mend it yourself.

= Does it slow my site down? =

No. Nothing of it runs while visitors read your site. The checks run when you open its page.

= It says that a page is empty, but it isn't =

Then your theme or a page builder fills that page. The plugin sees only what is stored as the text of the page. You can ignore that line.

= The look from outside says that the home page gives no answer =

Some hosts don't let a site open its own address. The other checks still count.

= Can I change the list of unfinished words? =

Yes, in a small plugin or your theme:

`
add_filter( 'launchyay_prelaunch_words', function ( $words ) {
	$words[] = 'to be written';
	return $words;
} );
`

== Screenshots ==

1. What to mend, with links to the place where you mend it.

== Changelog ==

= 1.0.0 =
* First version.
