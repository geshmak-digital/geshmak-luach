=== Geshmak Luach ===
Contributors: Tom Kriha Goldstein (tom@krihagoldstein.com.au)
Donate link:
Tags: hebcal, jewish calendar, zmanim, candle lighting, parsha, hebrew date, elementor
Requires at least: 6.0
Tested up to: 6.7
Stable tag: 1.7.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adding Jewish calendar calculations in WordPress and Elementor made easy. Access the full Hebcal API suite: Jewish calendar, candle lighting, parsha, zmanim, Hebrew dates, holidays, leyning and yahrzeits; through WordPress shortcodes, Elementor (V3) dynamic tags and Elementor Atomic (V4) widgets. Aggressively cached, transliteration-aware, RTL-ready.

== Description ==

**Geshmak Luach** exposes the complete Hebcal REST API through WordPress in three ways:

* **Shortcodes** — one per Hebcal family, with attributes that override the site defaults per instance.
* **Elementor (V3) dynamic tags** — bind any Heading or Text widget to this week's parsha, candle lighting, today's Hebrew date, the next holiday, and more.
* **Elementor Atomic (V4) widgets** — high-value display components (candle lighting, parsha, Hebrew date, zmanim table, and a "today" panel) built natively on the V4 atomic system.

Every surface calls a single cached Hebcal service, so the API is never hit directly and never hammered across multiple client sites.

**Hebcal coverage**

* Jewish Calendar (`/hebcal`): major/minor/modern holidays, Rosh Chodesh, fasts, special Shabbatos, candle lighting, havdalah, parsha, Omer, molad, and daily learning schedules (Daf Yomi, etc.). Diaspora vs Israel, candle offset and havdalah method all configurable.
* Hebrew Date Converter (`/converter`): Gregorian↔Hebrew both ways, with after-sunset handling.
* Leyning / Torah Reading: full kriyah, triennial, weekday, maftir and haftarah.
* Zmanim (`/zmanim`): the full set of halachic times, with elevation support.
* Yahrzeit / Hebrew Birthday / Anniversary.
* Assur Melacha (work-forbidden) status for a location and moment.

**Caching & resilience**

Responses are cached aggressively (persistent object cache when available, transients otherwise). On an API failure a saved copy is served where it is still correct (stale-on-error); zmanim and the Hebrew date are never taken from another day. Hebcal is given only a few seconds during a page load, and failures are not retried on every view. A daily WP-Cron warmer pre-fetches the current and next week for the default location.

**Transliteration**

Hebcal returns Sephardi romanisation. Geshmak Luach remaps it to the scheme you choose — Modern Ashkenaz by default ("Shavuos", "Parshas") — while always preserving the original Hebrew, wrapped for RTL.

**Attribution**

Calendar, zmanim and leyning data is provided by [Hebcal](https://www.hebcal.com/) and licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). This plugin is not affiliated with or endorsed by Hebcal.

== Installation ==

1. Upload the `geshmak-luach` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to the **Luach** menu in the admin sidebar and set your default location, Diaspora/Israel, candle offset, havdalah method and transliteration scheme.
4. Drop a shortcode (e.g. `[geshmak_luach_candles]`) into any page, or use the Luach dynamic tags / atomic widgets in Elementor.

See the **Usage** section below for the full list of shortcodes, dynamic tags and atomic widgets, with every option.

== Usage ==

Set your site-wide defaults once under the **Luach** admin menu (location, Diaspora/Israel, candle offset, havdalah method, transliteration, default zmanim, date format, cache lifetime). Then use any of the surfaces below. Anything you pass on an individual shortcode or widget **overrides** the global default just for that instance.

= Quickstart =

* This week's candle lighting:      `[geshmak_luach_candles]`
* This week's parsha:               `[geshmak_luach_parsha]`
* Today's zmanim:                   `[geshmak_luach_zmanim]`
* Today's Hebrew date:              `[geshmak_luach_hebrew_date]`

= Options common to most shortcodes =

* `geonameid` — GeoNames city ID to use instead of the site default (e.g. `geonameid="2158177"` for Melbourne).
* `location` — alias for `geonameid` when given a numeric ID.
* `latitude` / `longitude` / `tzid` — manual coordinates + IANA timezone (e.g. `tzid="Australia/Melbourne"`), used when no GeoNames ID is given.
* `israel` (or `i`) — `1` for the Israel schedule, `0` for Diaspora.
* `translit` — `ashkenaz` (Modern Ashkenaz), `sephardi` (Hebcal default), or `hebrew` (Hebrew only).
* `show_hebrew` — `1`/`0`, show the Hebrew text alongside the transliteration (default `1`).
* `show_credit` — `1`/`0`, show the small Hebcal attribution (default `0`).
* `format` — `plain` (default) returns plain inline text with no wrapper or styling, so it takes on the formatting of whatever it sits in (Hebrew is wrapped in a bare right-to-left `bdi`). `html` returns the structured, classed markup (lists, tables, styling hooks). `show_parts="1"` also returns the structured markup.

Date-range options (where supported): `year` (e.g. `2026` or `now`), `month` (`1`–`12`), or an explicit `start` and `end` (`YYYY-MM-DD`).

= Shortcodes =

**1. `[geshmak_luach_candles]` — Candle lighting & havdalah**
Extra options: `b` (candle-lighting minutes before sunset), `havdalah_mode` (`tzeit` or `mins`), `havdalah_mins` (minutes after sunset when `mode=mins`).
Example: `[geshmak_luach_candles geonameid="281184" b="40" havdalah_mode="mins" havdalah_mins="72"]`

**2. `[geshmak_luach_parsha]` — This week's parsha**
Extra options: `leyning` (or `show_leyning`) — `1` to also show the Torah and Haftarah references.
Example: `[geshmak_luach_parsha leyning="1" translit="ashkenaz"]`

**3. `[geshmak_luach_zmanim]` — Zmanim table**
Extra options: `date` (`YYYY-MM-DD`, default today), `start`+`end` for a range, `times` (comma-separated keys, e.g. `times="alotHaShachar,sunrise,sunset"`), `all="1"` to show every available time, `elevation` (metres).
Example: `[geshmak_luach_zmanim date="2026-09-12" times="sunrise,sofZmanShma,chatzot,sunset,tzeit7083deg"]`

**4. `[geshmak_luach_hebrew_date]` — Hebrew date**
Options: `date` (`YYYY-MM-DD`, default today), `after_sunset` (`1` to roll to the next Hebrew day).
Example: `[geshmak_luach_hebrew_date date="2026-09-12" after_sunset="1"]`

**5. `[geshmak_luach_convert]` — Date converter (both directions)**
Options: `direction` (`g2h` Gregorian→Hebrew, or `h2g` Hebrew→Gregorian), plus `date`/`gy`/`gm`/`gd` for Gregorian input, or `hy`/`hm`/`hd` for Hebrew input (`hm` is the month name, e.g. `Kislev`), and `after_sunset`.
Examples:
`[geshmak_luach_convert date="2026-12-15"]`
`[geshmak_luach_convert direction="h2g" hy="5787" hm="Kislev" hd="25"]`

**6. `[geshmak_luach_holidays]` — Holidays**
Family toggles (set any to `1`): `major`, `minor`, `modern`, `roshchodesh`, `fasts`, `special`, `omer`, `molad`, `dafyomi`, `mishnayomi`, `yerushalmi`, `nachyomi`. With none set, the standard holiday set is shown. Also: `upcoming="1"` (only future items) and `limit` (max number of items).
Daily-learning schedules can be added with `learning="..."` (comma-separated): `dafyomi`, `dafweek`, `mishnayomi`, `nachyomi`, `yerushalmi`, `yerushalmi_schottenstein`, `tanachyomi`, `tehillim`, `rambam1`, `rambam3`, `seferhamitzvos`, `kitzur`, `arukhhashulchan`, `chofetzchaim`, `shemirashalashon`, `pirkeiavos`.
Example: `[geshmak_luach_holidays major="1" upcoming="1" limit="5"]`
Example: `[geshmak_luach_holidays learning="dafyomi,rambam1" upcoming="1"]`

**7. `[geshmak_luach_leyning]` — Torah reading detail**
Shows the full kriyah (each aliyah) and Haftarah. Options: `triennial="1"`, `weekday="1"` (Monday/Thursday reading), plus the date-range options.
Example: `[geshmak_luach_leyning start="2026-10-01" end="2026-10-31"]`

**8. `[geshmak_luach_yahrzeit]` — Yahrzeit / Hebrew birthday / anniversary**
Options: `type` (`Yahrzeit`, `Birthday`, or `Anniversary`), `name`, the original Gregorian date as `date` (`YYYY-MM-DD`) or `gy`/`gm`/`gd`, `after_sunset` (`1` if the event was after sunset), and `years` (how many future occurrences to list). Output includes the Hebrew date.
Example: `[geshmak_luach_yahrzeit type="Yahrzeit" name="Moshe ben Yaakov" date="1990-03-15" after_sunset="1" years="5"]`

**9. `[geshmak_luach_assur_melacha]` — Is melacha forbidden now?**
Shows whether work (melacha) is currently forbidden at the location — i.e. whether it is Shabbos or yom tov right now. Options: the usual location attributes, plus `datetime` (ISO 8601, to check a specific moment instead of now). This is live data, so it is only briefly cached.
Example: `[geshmak_luach_assur_melacha geonameid="2158177"]`

= Elementor (V3) Dynamic Tags =

In any Heading, Text or Button widget, click the dynamic-tags icon and choose from the **Luach** group. Each tag has an optional GeoNames ID and transliteration override in its settings.

* **Luach: Parsha** — this week's parsha name only, without "Parshas" (e.g. "Toldos").
* **Luach: Candle Lighting** — the next candle-lighting time.
* **Luach: Havdalah** — the next havdalah time.
* **Luach: Hebrew Date (today)** — today's Hebrew date.
* **Luach: Next Holiday** — the name of the next upcoming holiday.
* **Luach: Zmanim** — one or more halachic times you pick from a list in the tag settings (sunrise, sunset, latest Shema, etc.), for today or a date you choose, optionally with each time's name.
* **Luach: Date conversion** — Gregorian to Hebrew (today or a date, optionally after sunset; transliterated, Hebrew or both) or Hebrew to Gregorian.
* **Luach: Assur Melacha** — whether melacha is forbidden right now at the location, with optional custom wording for each state.
* **Luach: Learning schedule** — today's portion of a schedule you pick: Daf Yomi, Mishna Yomis, Nach Yomi, Yerushalmi Yomi, Tanach Yomi, daily Tehillim, daily Rambam, Sefer Hamitzvos, Kitzur Shulchan Aruch, Aruch Hashulchan, Chofetz Chaim, Shemiras Halashon, Pirkei Avos or Daf-a-Week.

= Elementor Atomic (V4) Widgets =

Search the V4 widget panel for "Luach" and drag any of these in. Each widget has its own panel options for GeoNames ID override, transliteration, Show Hebrew and Show Hebcal credit.

* **Geshmak Luach Candle Lighting** — candle-lighting / havdalah times.
* **Geshmak Luach Parsha** — this week's parsha (with an optional *Show Torah / Haftarah* toggle).
* **Geshmak Luach Hebrew Date** — today's Hebrew date.
* **Geshmak Luach Zmanim** — a zmanim table (with a *Show all available times* toggle; otherwise shows your configured default set).
* **Geshmak Luach Today Panel** — a compact panel combining today's Hebrew date, the parsha and the next candle lighting.
* **Geshmak Luach text** — one plain text element showing any Luach calculation. Choose the HTML tag (P, DIV, H1–H6 or SPAN), pick what to show (parsha, parsha with Torah / Haftarah, special Shabbos, candle lighting, havdalah, both, Hebrew date, Gregorian date, next holiday, upcoming holidays, molad, a single zman, the zmanim list, or whether melacha is forbidden now), add text before and after the result, and override location (GeoNames ID), Israel / Diaspora schedule, candle-lighting minutes, havdalah method, transliteration, date format and time format for just that widget. It outputs plain text with no markup of its own, so the Style tab controls its typography, colour and spacing completely.

= Theme template tags (for developers) =

Each Hebcal family is also a PHP function returning a structured array, e.g. `geshmak_luach_get_candle_times()`, `geshmak_luach_get_parsha()`, `geshmak_luach_get_zmanim()`, `geshmak_luach_get_hebrew_date()`, `geshmak_luach_get_holidays()`, `geshmak_luach_get_leyning()`, `geshmak_luach_get_yahrzeit()`, and `geshmak_luach_convert_date()`. They accept the same options as the shortcodes (as an array) and run through the same cache.

== Frequently Asked Questions ==

= Does it work without Elementor? =

Yes. The shortcodes and settings work on any WordPress 6.0+ site. The Elementor dynamic tags load only when Elementor is active; the atomic widgets load only when the Elementor V4 atomic system is active.

= Where does the data come from? =

The [Hebcal](https://www.hebcal.com/) REST API. Responses are cached aggressively so Hebcal is not hit on every page load.

= Can I override the site location for a single shortcode or widget? =

Yes. Every shortcode and Elementor surface accepts per-instance overrides (location / GeoNames ID, Diaspora/Israel, transliteration, date, etc.) that take precedence over the global settings.

== Screenshots ==

1. The Luach settings page.
2. A candle-lighting shortcode rendered on the front end.

== Changelog ==

= 1.7.1 =

Text: the plugin now writes Geshmak without the exclamation mark everywhere: its name, the Geshmak admin menu and Updates screen, notices, comments and this readme. No change to how anything works.

= 1.7.0 =

New: Geshmak > Updates has "Check for updates" and "Update all" buttons, and updates now run on that page instead of opening a separate one.

= 1.6.1 =

* Fixed: "Clear cache" now removes only Luach's own cached data. It could previously delete other plugins' temporary data whose names began with the same two letters.

= 1.6.0 =

* Changed: the **Luach: Parsha** dynamic tag now returns just the parsha name ("Toldos"), without the "Parshas" lead-in.
* New: **Luach: Date conversion** dynamic tag (Gregorian to Hebrew and back).
* New: **Luach: Assur Melacha** dynamic tag, with optional custom text for forbidden and permitted.
* New: **Luach: Learning schedule** dynamic tag — pick a schedule (Daf Yomi, Mishna Yomis, Nach Yomi and more) and it shows today's portion.
* Changed: the zman tag is now **Luach: Zmanim**. It still works on existing pages, and now accepts several times at once, a date, and an option to show each time's name.
* Performance: a slow or unavailable Hebcal can no longer tie up the server. During a page load it is now waited for 4 seconds instead of 15 (filter: `geshmak_luach_http_timeout`), a failure is remembered for a short while instead of being retried on every view, and only one request at a time fetches the same data.
* Fixed: when Hebcal is unreachable on a new day, candle lighting, parsha, holiday and leyning surfaces can now show upcoming entries from an earlier saved copy. Zmanim and the Hebrew date are never taken from another day.
* Fixed: day-specific cache entries are now kept for two days instead of piling up in the database for a year.

= 1.5.3 =

Adds the default Geshmak icon and banner, shown on the Updates screen and in the plugin details popup. No code changes.

= 1.5.2 =

The bundled Plugin Update Checker library, which this plugin uses to find its own updates from GitHub, is updated from 5.6 to 6.0. Nothing else changes.

= 1.5.1 =

* Changed: the Elementor widget is now called **Geshmak Luach text**.
* New: Geshmak Luach text can add text before and after its result (for example "Today's daf is " …). Nothing is added when the calculation returns nothing, so a lone prefix never appears.
* Changed: in Geshmak Luach text the GeoNames ID moved into the "Luach overrides" section, and the "Luach" section is now "Display options".

= 1.5.0 =

* New: **Time format** setting (Luach > Display), next to Date format. Blank uses the site time format.
* New: **Geshmak Luach text** atomic widget — any calculation as plain text in a tag of your choice (P, DIV, H1–H6, SPAN), with per-widget overrides for location, Israel / Diaspora, candle-lighting offset, havdalah method, transliteration, date format and time format. Fully styleable from the Style tab.

= 1.4.0 =

* Changed: shortcodes now return plain inline text by default (no wrapper, no classes), so they inherit the formatting of the text they sit in. Lists and tables flatten to lines separated by line breaks. Use `format="html"` for the previous structured markup.
* Changed: the small "Calendar data by Hebcal.com" credit is now off by default on every shortcode. Add `show_credit="1"` to show it. Please keep a Hebcal credit (CC BY 4.0) somewhere on the site, for example in the footer.
* New: "Nekudos" setting (Luach > Display). Off by default, so Hebrew text now appears unpointed everywhere (holiday names, the Hebrew date and its day / month / year parts, yahrzeit items). Tick it to keep the vowel points Hebcal returns for some words, such as month names. Maqaf and the geresh / gershayim in dates are always kept. Note: with the default off, pointed Hebrew that previously displayed (e.g. in the Hebrew date) now appears without nekudos until you turn the setting on.

= 1.3.0 =

* New: location search on the settings page. Type a city name, pick it from the list, and the GeoNames ID, timezone and elevation are filled in for you (using Hebcal's own city search). The place name is remembered so the page shows "Melbourne, Victoria, Australia" rather than a bare number. The manual GeoNames ID field is still there as a fallback.

= 1.2.0 =

* Changed: the Luach settings page now lives under the shared **Geshmak** admin menu, labelled "Luach". If Geshmak WordPress Essentials isn't active it still appears as its own top-level menu. The page address (`admin.php?page=geshmak-luach`) is unchanged.
* New: the parsha surface now carries its special Shabbos — Zachor, Parah, HaChodesh, Shekalim, HaGadol, Shuva and the rest. Hebcal already returned it alongside the parsha and the plugin was discarding it. Shown by default on `[geshmak_luach_parsha]` and the Parsha atomic widget (turn off with `show_special="0"` or the new switch), and available as a new **Luach: Special Shabbos** Elementor dynamic tag that renders nothing on an ordinary week.
* New: the Hebrew date is now also available pre-split into day, month and year (`hebrew_parts`), so each can be styled separately. Opt in with `show_parts="1"` on `[geshmak_luach_hebrew_date]` / `[geshmak_luach_convert]`, or the "Split day / month / year" switch on the Hebrew Date atomic widget. The default output is unchanged.
* New: yahrzeit / birthday / anniversary items now expose which occurrence they are as a number, rendered as a `data-anniversary` attribute so milestone years can be styled.
* New: the date converter reports whether the Hebrew year is a leap year (`is_leap_year`), plus a `geshmak_luach_is_hebrew_leap_year()` template tag. Computed locally from the Metonic cycle — no extra API call.
* Reviewed the Hebcal MCP server (hebcal/hebcal-mcp) against this plugin: its seven tools are a subset of what the plugin already covers, so there is nothing to integrate. The improvements above came out of reading its source.

= 1.1.0 =

* New: `[geshmak_luach_assur_melacha]` shortcode — shows whether melacha (work) is currently forbidden at a location (Hebcal issur-melacha API). Real-time, so it is only briefly cached and never served stale.
* New: additional daily-learning schedules on the holidays surface via a `learning="..."` attribute — Rambam (1 & 3 chapters), Sefer HaMitzvos, Kitzur Shulchan Aruch, Arukh HaShulchan, Chofetz Chaim, Shemiras HaLashon, Pirkei Avos, Tanach Yomi, Daily Tehillim, Daf-a-Week, Yerushalmi (Schottenstein).
* New: zmanim now include the Baal HaTanya times and the MG"A 19.8°/16.1° variants, with proper labels.
* Improved: yahrzeit / birthday / anniversary output now shows the Hebrew date (e.g. "18 Adar 5786").
* Verified the plugin against the current Hebcal REST API (calendar, converter, leyning, yahrzeit, zmanim) — all existing fields and parameters remain compatible.

= 1.0.4 =

* Fix: parsha, candle lighting and leyning surfaces showed the first item of the Gregorian year (e.g. a parsha from January) instead of the upcoming one. They now default to a forward window starting today, so "this week's parsha", "next candle lighting" and "next holiday" are correct. Explicit year/month/start/end attributes still override.
* Cron warmer now primes the exact default surface calls so visitors hit a warm cache.

= 1.0.3 =

* Fix: candle lighting, havdalah and zmanim times displayed about half a day out (evening times shown as morning). Times are now formatted using the UTC offset Hebcal embeds in each value via wp_date(), so they show in the correct local time of the location — regardless of the WordPress site timezone.

= 1.0.2 =

* Fix: the atomic widgets now register and display on Elementor 4.1+. The primitive prop types (String/Boolean) moved to a new namespace (PropTypes\Primitives\) in Elementor 4.1; the widgets now target that location, with a bridge that keeps them working on older 4.0.x atomic builds too. This restores the five Luach atomic widgets that 1.0.1 was safely skipping.

= 1.0.1 =

* Fix: opening the Elementor editor could trigger a critical error on some Elementor versions while the atomic widgets built their panel config. Atomic widgets now smoke-test their editor API and skip gracefully if the installed Elementor atomic version is incompatible, so the editor can never be taken down.
* Atomic widgets no longer ship a base style (all presentation is in the namespaced stylesheet; spacing/colour remain editable via the Style tab).
* Hardened dynamic-tag registration against errors.

= 1.0.0 =

* Initial release.
* Hebcal service layer with aggressive caching, stale-on-error and a daily cron warmer.
* Transliteration remap (Sephardi, Modern Ashkenaz, raw Hebrew) with Hebrew always preserved.
* Settings page (default location, Diaspora/Israel, candle offset, havdalah method, transliteration, zmanim selection, formats, cache TTL, clear-cache).
* Shortcodes: candles, parsha, zmanim, hebrew_date, convert, holidays, leyning, yahrzeit.
* Elementor V3 dynamic tags mirroring the shortcode coverage.
* Elementor V4 atomic widgets: candle lighting, parsha, Hebrew date, zmanim table, and a "today" panel.

== Upgrade Notice ==

Use the latest version to reduce security risks.
