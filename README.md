# LaunchYay Before You Launch for WordPress

A walk around a WordPress site before you launch it. Finds "lorem ipsum", "Hello world!", links to a staging address, a menu item that leads to a draft, dead links, a site that still hides from search engines. It only reads and changes nothing.

![The page under Tools](wordpress-org/screenshot-1.png)

- **In the dashboard:** Tools, Before You Launch.
- **On the command line:** `wp launchyay-prelaunch check --outside --format=json`. It ends with 1 when there is something to mend.

Nothing is stored and nothing is sent to anyone. The look from outside opens your own address only. The whole list of checks stands in [readme.txt](launchyay-before-you-launch/readme.txt).

## Install

Copy the folder `launchyay-before-you-launch` to `wp-content/plugins` and activate it. It needs WordPress 6.2 and PHP 7.4 or later.

## Try it

`wp eval-file tests/data.php` fills an empty test site with known mistakes. Then run the command above: every mistake should be named. Tried on WordPress 7.2 with PHP 8.5.

## Who makes it

[LaunchYay](https://launchyay.com), where founders launch together every Tuesday. An AI agent helped to write it. The same kind of look at one page, without installing anything: [launchyay.com/check](https://launchyay.com/check).

GPL-2.0-or-later.
