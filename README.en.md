<p align="center"><img src="app/assets/icon.svg" width="88" alt=""></p>

<h1 align="center">Search engine without ads</h1>

<p align="center"><b>Your own search engine. No ads, no tracking, on your own web space.</b><br>
Fast results from Brave Search or real Google results through DataForSEO, and when the service can’t, straight away the search engine of your choice.<br>
Entirely within the free monthly quotas for normal private use, with a built-in brake before the limit.</p>

<p align="center"><a href="README.md">Deutsche Version</a> · <a href="../../releases/latest">Download the latest version</a> · <a href="../../releases">What changed when</a></p>

<p align="center"><img src="docs/en/ergebnisse.png" alt="Results page with results, top stories and overview panel" width="820"></p>

Upload `suchmaschine-install.php`, open it in the browser, create your account, optionally paste the Brave key. That is the whole installation.

The server runs PHP and SQLite, the browser plain JavaScript and CSS. No frameworks, no dependencies, no build step, no MySQL database. Runs on ordinary shared hosting.

<table>
  <tr>
    <td align="center"><img src="docs/en/bilder.png" width="400" alt="Image search"><br><sub>Image search</sub></td>
    <td align="center"><img src="docs/en/dunkel.png" width="400" alt="Dark theme"><br><sub>Dark theme</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/werkzeuge.png" width="400" alt="Tools"><br><sub>Tools</sub></td>
    <td align="center"><img src="docs/en/verwaltung.png" width="400" alt="Admin page"><br><sub>Admin: key, name, logo, color</sub></td>
  </tr>
</table>

Every detail, more screenshots and tips are in the **[full manual](MANUAL.md)**.

## What it does

- **Web, images, news, videos** with mixed results like the big ones: top stories, “People also ask”, overview panel at the side.
- **Brave or real Google results** (through DataForSEO, also Yahoo and Bing) **or Perplexity**, switchable per search.
- **Fallback search engine of your choice** when there is no key, the limit is reached, or for guests: Startpage, DuckDuckGo, Ecosia, Qwant, Google and more.
- **Like paid search engines:** block or boost domains, over 10,800 **bangs** (`!w`, `!yt` …), your own **lenses** for topics.
- **Image preview** in full resolution with full screen and slideshow, play videos and playlists right there.
- **About 50 tools:** QR studio and scanner, password generator, Video Studio, short links, Drop (files from device to device), calculator, weather with DWD warnings, network and developer tools. Many also work offline as an app.
- **Reader mode**, 17 themes with a color mixer, light and dark, German and English, for phone and desktop.
- **Accounts** for family or friends, each with its own settings and quota.
- **One-click updates**, with checksum and a way back.
- **No ads, no tracking, no third-party scripts.** Brave sees the search terms, but not who is searching.

## What does it cost?

Nothing for normal private use. Brave gives every plan **$5 a month**, enough for about 1,000 searches. A built-in **brake** stops before the limit, before any cost. Cache, bangs, tools and instant answers cost nothing at all. It also works without any key, then the fallback search engine always answers. DataForSEO costs about 0.2 cents per search, with credit that never expires.

How to get the keys: [Setting up Brave](MANUAL.md#setting-up-brave-getting-api-keys) and [DataForSEO](MANUAL.md#google-yahoo-and-bing-through-dataforseo).

## Installation

You need web space with **PHP 8.0+** (`pdo_sqlite`, `curl`, `mbstring`, `openssl`) and **HTTPS**.

1. Upload **`suchmaschine-install.php`** from the [latest release](../../releases/latest) into a folder on your web space, e.g. `httpdocs/search/`.
2. Open it in the browser right away and click **“Install now”**. The file unpacks and deletes itself.
3. Right after that **create your account** (the first one becomes administrator) and optionally paste the Brave key.
4. On the admin page under *Update → Data protection*, check that it says “All tight”.

Plesk hosts (e.g. Netcup) and nginx need one small extra step, see [Protecting your data](MANUAL.md#protecting-your-data).

**Updating** is done on the admin page under *Update*. **Backing up** means downloading the `data/` folder, or using the full backup under *Admin → Backup*.

## For developers

PHP and SQLite, no dependencies. Structure: [ARCHITECTURE.md](ARCHITECTURE.md), build with `php tools/build-release.php`: [BUILD.md](BUILD.md), contributing: [CONTRIBUTING.md](CONTRIBUTING.md), security: [SECURITY.md](SECURITY.md).

## License and disclaimer

GNU AGPL v3.0, see [LICENSE](LICENSE). Free hobby software, without warranty and at your own risk. Not affiliated with Brave Software, DataForSEO, Perplexity, Google, Yahoo or Microsoft.
