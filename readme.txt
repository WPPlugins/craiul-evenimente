=== Craiul: evenimente ===
Contributors: craiul
Tags: events, craiova, calendar, widget, shortcode
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Events in Craiova, Romania, from craiul.ro on your site: this week in town or one venue's events, each linked to its page.

== Description ==

A box with upcoming events in Craiova, Romania, from craiul.ro, the city guide. The list updates itself; there is nothing to maintain.

* **This week in Craiova:** events in the next 7 days, at most two per day. For blogs, student groups, universities, hotels.
* **One venue's events:** what is coming up at your venue, as listed on craiul.ro.

Three layouts (rows with thumbnails, a dense list, a poster carousel) and a light or dark theme. Text uses your site's font; colors are CSS variables (`--crl-*`) you can override. The box itself is in Romanian, like craiul.ro.

= Shortcode =

`[craiul_evenimente]` shows this week in Craiova.

For a venue's events, open the venue's page on craiul.ro, copy the address from the browser and put it in `local`:

`[craiul_evenimente local="https://craiul.ro/ro/locuri/venue-name"]`

Attributes:

* `local`: the venue's page on craiul.ro (or just its last part). Empty = this week in Craiova.
* `count`: how many events (4–20, default 10).
* `title`: the box title. Missing = an automatic title; empty (`title=""`) = no title.
* `layout`: `miniaturi` (thumbnails), `lista` (list) or `carusel` (carousel). Missing = the one in Settings → Craiul.
* `theme`: `light` or `dark`. Missing = the one in Settings → Craiul.

The same box is available as a widget: "Craiul: evenimente".

= "via Craiul" =

In Settings → Craiul you can show "via Craiul" in the box, linking to craiul.ro. It is optional and off until you turn it on.

== External services ==

This plugin shows data from craiul.ro, through the service at `https://api.craiul.ro/embed/v1/events`. Without it, the box has nothing to show.

* **What is sent:** at most every 15 minutes per box, your site's server asks for the list, with the number of events and, for a venue, its craiul.ro address. The request carries the plugin version and your site's name (in the User-Agent). Nothing is sent about your visitors. Their browsers load only the event posters (in the layouts with pictures) from api.craiul.ro, like any image, without cookies.
* **Links** to craiul.ro carry UTM parameters with your site's name, so craiul.ro can see where visits come from.
* Terms of use: https://craiul.ro/ro/legal/terms
* Privacy policy: https://craiul.ro/ro/legal/privacy

== Installation ==

1. Plugins → Add New → search for "Craiul", or upload the zip from Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Put the `[craiul_evenimente]` shortcode in a page, or the "Craiul: evenimente" widget in a sidebar.
4. Optionally, choose the layout and theme in Settings → Craiul.

== Frequently Asked Questions ==

= How do I find my venue's address? =

Search for your venue on craiul.ro, open its page and copy the address from the browser bar. It looks like `https://craiul.ro/ro/locuri/venue-name`.

= My venue has no events on craiul.ro. =

The box then says that no events are announced, with a link to the venue's page. New events show up by themselves once they are published on craiul.ro.

= Can I change the colors? =

Yes. All colors are CSS variables on `.crl`: `--crl-fg`, `--crl-muted`, `--crl-line`, `--crl-accent`, `--crl-surface`, `--crl-bg`, `--crl-radius`. Set them in Appearance → Customize → Additional CSS.

== Screenshots ==

1. Rows with thumbnails, in a page: this week in Craiova.
2. The poster carousel.
3. The dense list.
4. One venue's events, as a sidebar widget.
5. Settings → Craiul: layout, theme and the optional "via Craiul".

== Changelog ==

= 1.1.1 =
* The box stylesheet loads as a regular file through WordPress, never inline.
* All PHP names, options and hooks use the plugin's own prefix. Settings from 1.1.0 are not carried over: choose them again in Settings → Craiul.

= 1.1.0 =
* One venue's events (`local`), besides this week in Craiova.
* Three layouts (thumbnails, list, carousel), a dark theme and the Settings → Craiul page.
* Optional "via Craiul", off by default.
* Empty state: a venue without events keeps its box, with a link to its page.
* Runs on PHP 7.4 and newer.

= 1.0.0 =
* First version, for craiovaforum.ro.
