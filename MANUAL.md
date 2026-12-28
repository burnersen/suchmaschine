# Search engine without ads: full manual

[← Back to the overview](README.en.md) · [Deutsche Anleitung](ANLEITUNG.md)

## Screenshots

<table>
  <tr>
    <td align="center"><img src="docs/en/start.png" width="400" alt="Home page"><br><sub>Home page</sub></td>
    <td align="center"><img src="docs/en/dunkel.png" width="400" alt="Dark theme"><br><sub>Dark theme</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/bilder.png" width="400" alt="Image search"><br><sub>Image search</sub></td>
    <td align="center"><img src="docs/en/bildvorschau.png" width="400" alt="Image preview"><br><sub>Image preview</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/news.png" width="400" alt="News"><br><sub>News</sub></td>
    <td align="center"><img src="docs/en/videos.png" width="400" alt="Videos"><br><sub>Videos</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/fragen.png" width="400" alt="People also ask"><br><sub>People also ask</sub></td>
    <td align="center"><img src="docs/en/vorschlaege.png" width="400" alt="Suggestions from recent searches"><br><sub>Suggestions from your own recent searches</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/verwaltung.png" width="400" alt="Admin: settings"><br><sub>Admin: key, name, logo, color</sub></td>
    <td align="center"><img src="docs/en/konten.png" width="400" alt="Admin: accounts"><br><sub>Admin: accounts</sub></td>
  </tr>
</table>

<p align="center">
  <img src="docs/en/handy-start.png" width="200" alt="Phone: home">
  <img src="docs/en/handy-ergebnisse.png" width="200" alt="Phone: results">
  <img src="docs/en/handy-bilder.png" width="200" alt="Phone: images">
</p>

[Cost](#what-does-it-cost) · [Setting up Brave](#setting-up-brave-getting-api-keys) · [Google through DataForSEO](#google-yahoo-and-bing-through-dataforseo) · [Perplexity](#fast-searching-with-perplexity) · [Features](#features) · [Guests and fallback](#guests-and-fallback-search-engine) · [Helpers from Brave](#helpers-from-brave) · [Big images](#big-images-also-with-other-search-engines) · [Tools](#tools) · [Appearance](#appearance-and-loading) · [Reader mode, recipes and PDF](#reader-mode-and-pdf) · [More features](#more-features) · [Accounts and token login](#accounts-and-token-login) · [Keyboard shortcuts](#keyboard-shortcuts) · [Requirements](#requirements) · [Installation](#installation) · [Protecting your data](#protecting-your-data) · [Updating](#updating) · [Backup](#backup) · [Code layout](#code-layout) · [Building it yourself](#building-it-yourself) · [Good to know](#good-to-know) · [Disclaimer](#disclaimer) · [License](#license)

## What does it cost?

Nothing for normal private use. Brave adds **$5 of credit per month** to every plan. Everything is counted in **requests**, exactly like the Brave dashboard:

| Brave plan | For | $5 covers | Brake here (default) |
|---|---|---|---|
| [Search](https://brave.com/search/api/) | the search itself (web, images, news, videos) | 1,000 requests | 950 |
| Autosuggest | suggestions while typing | 10,000 requests | 9,950 |
| Spellcheck | “Did you mean …?” | 10,000 requests | 9,950 |
| Answers | AI answer above the results | about 80 requests (Brave also charges by text length) | 70 |

- Only **Search** is needed, the other three are optional. It even works without any key: every search then goes straight to the fallback search engine.
- **Brake:** one limit in requests per plan, just below the free credit by default. When it is reached, the search engine stops **before** any costs arise.
- Under *Admin → Search services* and *Admin → Usage* every plan looks like the Brave dashboard: **Requests**, **Credits remaining**, **Credits used this month** ($x / $5), **Burn rate** and **Runway**. The dollars are calculated from the requests (for Answers with the real average price Brave reports with every answer).
- **Requests according to dashboard:** enter the number from the Brave dashboard at any time, the counter takes over exactly that value and keeps counting from there (e.g. after moving to a new server mid-month).
- **Keep automatic top-up switched off.** To be doubly safe, set a “Monthly usage limit” of $5 for every plan in the Brave dashboard.
- A **cache** of 60 minutes (the maximum Brave’s terms allow) makes reloading, the back button and paging free.
- **Instant answers** (calculator, currencies, weather …), **bangs**, **tools**, **reader mode** and every search that goes to the **fallback search engine** cost nothing.

For comparison: 10 searches a day add up to about 300 searches a month.

## Setting up Brave (getting API keys)

Enter the keys after installing under **Admin → Search services**. Every key (except Answers, where even the test would cost money) is checked with a test request first. Keys **never** belong in the code or in Git, they only live in your database in the `data/` folder.

1. Sign up at [api-dashboard.search.brave.com](https://api-dashboard.search.brave.com).
2. Choose the **“Search”** plan. Brave wants to see a **credit card** (against abuse), billing works with credit, no subscription. **Keep automatic top-up switched off.**
3. Create a key under **“API Keys”** (starts with `BSA`) and enter it in the search engine.
4. Optionally choose the **“Autosuggest”**, **“Spellcheck”** and **“Answers”** plans the same way. Every plan has **its own key**, which goes into the matching section.
5. Brave sends the reset date with every search, no reference date needed.

## Google, Yahoo and Bing through DataForSEO

If you want real Google results, also enable **DataForSEO** under *Admin → Search services*. Both services can be used side by side.

- **What it does:** web, images, news (Google) and videos (YouTube), plus **places** with rating, address and “Open · Closes at …” (e.g. for “dentist berlin mitte”), top stories, videos and related searches between the results. For “All” you choose between **Google**, **Yahoo** and **Bing** (experimental).
- **Cost:** credit instead of a subscription, and it **does not expire**. A search usually costs **0.2 cents** (web 10 results, images 100, news 10, YouTube 20). The **real price from every answer** is counted, and the **remaining balance** is fetched free of charge straight from DataForSEO and shown on the plan card. When it runs out, the search engine stops before anything is charged.
- **Setup:** create an account at [app.dataforseo.com](https://app.dataforseo.com); **API Access** shows the API login and API password. Enter either `login:password` or the ready-made **“Base64 format”** line in the key field, both work. The access is checked with one search when saving.
- **Speed:** DataForSEO asks Google at that very moment, which usually takes **2 to 5 seconds**, sometimes much longer. It will never be as fast as Brave (under a second). That is why there is a **time limit** (6 seconds by default): if it takes longer, the search uses another enabled service (e.g. Brave) this one time, otherwise the fallback search engine. Repeated searches come from the cache and cost nothing.
- **Addresses:** since late August 2026 Google only returns results as redirects (`google.com/goto?url=…`). Since late October Google also throttles them: per results page only the first five or six links work right away, after that Google shows a waiting page (“Verifying your request”). The search engine resolves what it can within one second while searching, quietly fetches the rest in the background after the page has loaded and remembers every target. If you click such a result earlier, it tries twice more itself. If that fails, you land on the site's home page instead of Google's waiting page. The site name is always shown. Yahoo and Bing return real addresses.
- **Search suggestions** from Google (Autocomplete) are available too, using the search access. Every request costs 0.2 cents, so they are off by default and can be switched on in the plan card.

**Tip:** under *Admin → Search services* you also set the **fallback search engine** for guests and for accounts without their own choice.

## Fast searching with Perplexity

Under *Admin → Search services* you can also enable **Perplexity** (only the results of its Search API, no AI texts).

- **Speed:** in a test with eight German searches Perplexity typically took **0.25 seconds**, Brave 0.74 and Google through DataForSEO 3.6.
- **Two levels:** **fast** costs **0.1 cents** per search, **thorough** 0.5 cents and takes about as long as Brave. Switch per search in the filter bar. Up to 20 results arrive at once, there is no second page.
- **“All” only:** images, news and videos automatically come from another service you have set up, for example Brave. Without one, these tabs are missing.
- **Setup:** create an API key in the Perplexity dashboard (it starts with `pplx-`), enable Perplexity under *Admin → Search services* and enter the key there.
- **Remaining credit:** Perplexity does not reveal it through its interface. Enter it once under *Search services → Perplexity*, then the search engine deducts every search itself. It cannot see what other programs use on the same account.
- Perplexity has no **SafeSearch**.

## Features

- **Web, images, news, videos** in tabs, as you would expect.
- **Mixed results** like the big search engines: top stories, videos, “People also ask” and forum discussions between the results, plus an **overview panel** at the side. Whatever the service returns for a search is shown.
- **Fallback search engine of your choice**, straight away and without a stop in between when the service can’t, and always for guests.
- **Page by page or endless scrolling**, per account.
- **Time filter** (last hour, 24 hours, week, month, year or **from/to**), **language and region** per search, **verbatim**, **spelling correction** with “Search instead for …” and “Did you mean …?”, **“Feeling lucky”**.
- **Large image preview** with arrow keys and swiping, plus a **real full-screen mode** (button or key `F`) and a **slideshow** (button or key `S`, seconds per image selectable, starts over after the last image) for TVs and big screens: borderless on black, controls fade out. The image is loaded in **full resolution through your own server**, without loosening the strict security rules and without using a search. For other search engines’ image search there is the **“Big images”** bookmark.
- **File type filter** (PDF, DOCX, XLSX, PPTX, TXT, EPUB, CSV, ODT and more, or type any other extension). Kept while paging and endless scrolling.
- **Help page** with every search operator Brave supports (`site:`, `filetype:`, `intitle:`, `"…"`, `OR`, `NOT`, `-` …), clickable examples and an overview of your own bangs, lenses and domain lists.
- **Suggestions while typing:** from your own recent searches (stored only in the browser) and, if set up, from Brave or Google (DataForSEO).
- **Switch the source while searching:** if several services are enabled, the first menu in the filter bar (e.g. “Google ▾”) offers Brave, Google, Yahoo, Bing. The choice applies to this search, while paging and across tabs. Set your default under *Settings → Search*.
- **Play videos here** (*Settings → Search*, off by default): YouTube and Vimeo play right in the results, YouTube through `youtube-nocookie.com`, usually without ads. Nothing is sent to YouTube or Vimeo until you click. Key `F` for full screen, `Esc` closes.
- **Play videos and music from a link:** paste a link from YouTube, YouTube Music, Vimeo, Dailymotion, Twitch, SoundCloud, Spotify, Arte or PeerTube into the search box and the menu shows *▶ Play* at the top (sent via *Share* on your phone, it starts right away). It plays on its own page in the service's official player. YouTube without cookies through `youtube-nocookie.com`. **Playlists** get their own list with thumbnails to pick from, plus previous, next, shuffle and repeat (remembered in the browser), a search within the list and a sleep timer. **Bar below the picture** for YouTube and Vimeo: timeline, 10 seconds back and forward, previous and next track, volume, speed, full screen, and for YouTube a menu with sleep timer, visualizer, *picture off* and diagnostics. Tap the time to see how much is left. The other services cannot be controlled from outside and keep their own bar. **Keys like a small media player:** `←`/`→` seek 30 seconds (10 with `Shift`, 5 with `Ctrl`), `↑`/`↓` volume, `Space` pause, `M` mute, `N`/`P` next and previous video, `0`–`9` jump, `<`/`>` speed, `F` full screen, `?` shows them all. For long videos the browser remembers where you were. Blocked videos are skipped, and for a playlist the page offers to continue where you left off last time. Ads are up to each service, embedded players usually show far fewer. Spotify only plays full tracks if you are signed in to Spotify in your browser.
- **Your own playlists in your account** (menu → *Playlists*): folders with any names, nested as deep as you like (e.g. *Work → Songs*, *Work → Chair dancing*), holding playlists of videos and music from all the services above, mixed too. *➕ Add to playlist* in the player and in the ⋮ menu of a video in the search results adds to an existing playlist or straight into a new one. YouTube only: one player with the whole list, like on YouTube. Mixed: one track after another, YouTube and Vimeo move on by themselves at the end. Reorder and remove tracks, rename and move folders and playlists. Deleting a folder takes nothing with it, its contents move one level up. Playlists are part of the admin backup.
- **Image search with origin:** below every image you always see which site it comes from and how large it is. If the service doesn’t report sizes (Google), the large preview shows them once the original has loaded.
- **Light and dark**, following the device or by button.
- **German and English**, depending on the browser, switchable at the bottom of the page.
- **Phone and desktop**, can be added to the home screen as an app. **Installed as an app, about 30 tools also work offline**, such as Video Studio, calculator, QR codes and scanner.
- **Default search in your browser** via OpenSearch, e.g. in Firefox with one click.
- **Accounts:** whoever signs up first becomes the administrator and can add more accounts, e.g. for the family. Every account has its own settings (region and language, Germany and German by default, SafeSearch, new tab, pages or endless, fallback search engine, thumbnails, domain lists, bangs, lenses).
- **Admin page:** search services with keys, reference date, limits and status, fallback search engine, name, **own logo**, **color**, defaults for everyone, usage with forecast, per-account quotas, site open to guests or sign-in only, full-resolution images on or off, backup.
- **One-click updates:** the search engine checks the latest release on GitHub, verifies the file by checksum, backs up the running version and installs the new one. Going back to the previous version takes one click. Optionally automatic once a day.
- **Self-test:** the admin page checks that the internal folders are really blocked from outside and warns otherwise.
- **No ads, no tracking, no third-party scripts.** Strict Content Security Policy, links open without referrer, thumbnails come through Brave’s image proxy or through your own server (Google, YouTube), the browser never loads directly from third-party image servers.

## Guests and fallback search engine

- **Search services only search for signed-in accounts.** Guests can still use the site: home page, bangs, instant answers, tools and help. Their searches **never use your keys**, they go straight to the fallback search engine. Whether guests may come in at all is set under *Admin → Settings → Guests*: **“Everyone (open)”** or **“Sign-in only”**.
- **Fallback search engine:** if the service has no key, the limit is reached, the account’s quota is used up or the service is down, the search goes on **straight away, without a stop in between**. Choose Startpage, DuckDuckGo, Brave Search (website), Ecosia, Qwant, Mojeek, Google, Bing or your own address with `{q}`. Images, news and videos land in the matching section there.
  - The administrator sets the **default** (*Admin → Search services*).
  - **Every account** picks its own under *Settings → Search*.
  - **Guests** pick theirs right on the home page, remembered only in their own browser.

## Helpers from Brave

Three optional extras, each with its own Brave plan, key, monthly limit and brake. Only for signed-in accounts. Whether they run and how the AI answer appears is decided by the administrator alone, under *Admin → Search services → Brave*. Everything about Brave lives there (plans, keys, limits, cache, “Powered by Brave”).

- **Search suggestions** while typing (Brave *Autosuggest*), below your own recent searches. Every suggestion is cached for an hour.
- **“Did you mean …?”** (Brave *Spellcheck*). Brave usually fixes typos in the search itself (“Results for …”, one click on the corrected search searches for it directly), so the search engine only asks when it doesn’t: with “Verbatim” and when hardly anything was found.
- **AI answer** above the results (Brave *Answers*): off, on request (default) or automatic, the same for everyone. The result list never waits for it. An answer costs about 6 cents at Brave, so the brake is at 70 requests a month.

## Big images, also with other search engines

With Brave the image preview shows every image in full resolution and full screen. For other search engines’ image search there is the **“Big images”** bookmark (Help → Big images):

- Tap it on the other image page: it collects the images in the largest version the page reveals and shows them **edge to edge on black**. Swipe or use the arrow keys to browse, `F` toggles full screen, `S` starts and stops a slideshow (seconds per image selectable), `Esc` or swiping down closes.
- On a computer drag the button to the bookmarks bar. On iPad and iPhone bookmark any page, edit the bookmark and replace the address with the copied code.
- It works best with **Bing’s image search**, where the originals are right in the page. With other search engines you get the largest previews, depending on the page.
- The bookmark only runs in your browser and sends nothing to the server or anywhere else.

## Like ..., but free

Some paid search engines are known for a few ideas that are available here for everyone who self-hosts. Every account has **its own space**: what one person sets up, the others do not see.

- **Block, raise and lower domains.** Unwanted sites disappear, favorites move up with a small star, others drop to the end. Quickest via the ⋮ menu next to every result, or as lists under *Settings → Domains*. Filtering happens after fetching, so the cache stays the same for everyone.
- **Bangs** like `!w Berlin`, `!gh`, `!yt`, `!osm`, `!so`, `!r`, `!dl`, `!leo` jump straight to another site’s search. They are handled before any service is asked and **cost no credit**. `!i`, `!n` and `!v` switch to images, news and videos. **Over 10,800 bangs** from [Kagi’s open list](https://github.com/kagisearch/bangs) (MIT) are built in, plus German extras. Typing `!` (or the `!` button) suggests bangs and shows where they lead. Under *Settings → Bangs* you can search, edit and delete any bang and restore the defaults; admins can do this for everyone. The list updates itself weekly and targets are checked step by step (does the site respond, does its search still exist), both without using searches and both can be switched off. *Admin → Bangs → Check all* does it in one go within a few minutes. Works from the browser’s address bar too.
- **Lenses** narrow the search to a topic such as forums, programming, wikis or science. Everyone can build **their own lenses** from domains and operators and hide the built-in ones. Pick one on the results page under “Lens”.
- **Back up and restore:** under *Admin → Backup* the administrator saves everything in one file, including all accounts and their personal settings, and restores it there, even on another installation.

## Tools


<p align="center"><img src="docs/en/werkzeuge.png" alt="Tools with search, favourites and groups" width="820"></p>

<table>
  <tr>
    <td align="center"><img src="docs/en/qr-studio.png" width="400" alt="QR studio"><br><sub>QR studio with design and read test</sub></td>
    <td align="center"><img src="docs/en/passwort.png" width="400" alt="Password generator"><br><sub>Password generator with strength check</sub></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/en/waehrung.png" width="400" alt="Currencies with rate history"><br><sub>Currencies with ECB rate history</sub></td>
    <td align="center"><img src="docs/en/wetter.png" width="400" alt="Weather with warnings"><br><sub>Weather with hours, 7 days and official warnings</sub></td>
  </tr>
</table>

**Overview:** tool search (key `/`), favourites with ☆, “recently used”, shortcuts in the search box such as `!qr Hello`, `!pw`, `!short https://…`, `!json`, `!dns example.org`.

**QR codes and scanner** (building blocks from CodeForge, same author)
- **QR studio:** templates for link, text, Wi-Fi, contact (vCard), phone, SMS, email, event, location, **GiroCode**, **2FA key**, product (GS1) and **dynamic QR codes** (they point to your own short link, the target can be changed later). Colours, gradients, six dot shapes, custom corners, **logo in the centre**, frame with caption. Also Data Matrix, Aztec, PDF417 and all barcodes. Export as PNG (up to 4096 px) and SVG.
- **Read test:** every code is automatically printed small, blurred, tilted and darkened and read back, with a print size recommendation.
- **Scanner:** webcam on the PC, camera on the phone (with torch, zoom, camera switch), photos and screenshots (also with Ctrl+V). QR, Data Matrix, Aztec, PDF417, EAN, UPC, Code 128 and more. Batch and inventory mode with CSV.
- **Search what you scan:** camera button in the search box, scan a barcode, ISBN or text and the search starts right away. In the scanner optionally with “Search right away”.
- **Link X-ray against quishing:** shows the real domain, warns about look-alike addresses (`pаypal.com` with a Cyrillic a), foreign brand names, IP addresses and tricks. The server resolves short links without opening the page.
- **Print QR:** guest Wi-Fi sign, table card, business card, donation sign, label sheets (Avery, Herma, label printers) with serial numbers.
- **Number detective:** check IBAN, EAN, ISBN, ISSN, PZN, IMEI, with check digit and a hint which digits were swapped.

**Security and sharing**
- **Password generator:** random characters, passphrases (large German and English word lists), PINs without 1234 and the like, pronounceable, custom pattern, tokens (hex, Base64url, Base32, UUID). Presets for Wi-Fi, online account, maximum security and fussy sites, 50 at once with CSV, **strength check** for your own passwords with crack time and pattern detection. Everything in the browser only.
- **Video Studio (`!video`):** cut videos without re-encoding like LosslessCut (keep scenes or remove parts such as adverts, as single files or joined into one), shrink and convert them (H.264, H.265, AV1, using the graphics card where the browser offers it), measure the optimal bitrate per codec (auto quality) and play direct video links (`!video https://…/movie.mp4`), full screen included. On the timeline green stays and striped red is removed, the yellow handles move the cuts. Plus speed, picture in picture and your own subtitles for viewing (`.srt`, `.vtt`, from the menu or dropped onto the page). For videos of a minute or more the browser remembers the last position, stored as a checksum only, not the file name. Subtitles inside the file are dropped when cutting and compressing, for MKV, MP4 and MOV the tool tells you beforehand. Runs entirely in the browser, no video is uploaded. Self-test: `?a=tools&tool=video&selftest=1`.
- **Short links 2.0** (ideas from [ShrinkURL](https://github.com/burnersen/ShrinkURL)): custom name, expiry date, visit limit (“only once”), password, intermediate page against messenger previews, preview with `+` at the end, remove tracking parameters, change the target later, on/off, **statistics as a daily counter only** (no IP, no cookie), target title, check targets for dead links, CSV, bookmarklet, entry in the phone’s share menu.
- **Drop (`!drop`, `!senden`, `!p2p`):** files and text straight from device to device, like AirDrop but in the browser and across all systems. Open the page on two devices on the same Wi-Fi and they see each other at once, no setup and no codes. Every device remembers its identity and name, so reloading or a locked screen never leave duplicates. Data travels encrypted over a direct connection (WebRTC) and never through the server, which only brokers the connection setup for a few seconds. The receiver has to accept every file. Self-test: `?a=tools&tool=drop&selftest=1`.
- **Text snippets:** encrypted in the browser (AES-256-GCM) with a required password the key is derived from. So the link is short (`…/?n=Ab3xK9pQ`) and the server knows neither password nor content. Expiry, “gone after reading”, a wrong password does not use up a view.

**Calculating:** calculator that works as you type (history, scientific, degrees/radians), percent and VAT, rule of three, live units (also fuel economy, pressure, energy, power, angle, cooking), currencies with several targets and **ECB rate history**, compound interest, savings plan, loan with repayment plan, fuel costs, split the bill, Roman numerals, Morse code with sound and light.

**Time and date:** several timers at once, Pomodoro, interval training, alarm, stopwatch with laps (timers survive a reload), countdown with title, full screen and link, **working days with the holidays of a German state**, weekday, **bridge day planner**, holidays as a **calendar file (.ics)**, printable year calendar, world clock with meeting planner.

**Network and web** (after signing in, with safe fetching modelled on [LinkVault](https://github.com/burnersen/LinkVault)): what sites see about you (headers, browser, WebRTC), is the site down?, headers and redirects with security check, SSL certificate, DNS with SPF and DMARC, WHOIS via RDAP, link checker for up to 200 links, **link preview** (how your link looks in messengers), **clean up bookmarks** (remove duplicates and dead links from a browser export).

**For developers:** JSON (format, validate, CSV), encode (Base64, URL, HTML, hex, binary, Unicode), hash (SHA-256/512, SHA-1, MD5, CRC32, HMAC, also of files), JWT decoder with signature check, UUID v4/v7, ULID, Nano ID, regex tester, cron explainer with the next runs, compare text, colours with WCAG contrast, number systems, subnet calculator (IPv4 and IPv6), chmod, `.htpasswd`, text tools, Unix timestamp.

**Everyday:** Lotto 6 out of 49, Eurojackpot, draw a card, yes or no, **weather with hours, 7 days, UV and official German Weather Service warnings**.

**Removed:** “draw lots and make groups”.

**Privacy stays:** passwords, QR contents, hashes, JWTs, regexes and texts never leave the browser. Outbound requests (network tools, link X-ray) are made only by your server, only to public addresses, without storing anything. The scan engine (zxing-wasm, MIT) lives on your server and is only loaded when you scan.

## Appearance and loading

### Appearance

Under **Settings → Appearance** every account sets how the search engine looks. The administrator sets the default for everyone under **Admin → Appearance** (it also applies to visitors who are not signed in).

- **17 ready-made designs**, light and dark. Besides clear white and black there are muted tones for anyone who finds white too bright and black too dark: **Paper**, **Mist**, **Sage**, **Slate**, **Dusk**. One favourite design each for light and dark; with “Like the device” it switches automatically.
- **Colour mixer** (from “Kaufen”): background, surfaces, text, accent, optionally titles/links and secondary text. With sliders for hue, saturation and lightness, colour code, live preview, a warning when contrast is too low and a button that matches the text colours automatically. Also works without JavaScript using the browser’s colour pickers.
- **Fonts built in:** Atkinson Hyperlegible, Lexend, Source Sans 3, Inter and Literata (serif). They live on your own server, **nothing is loaded from Google**. All under the SIL Open Font License (license files in `app/assets/fonts/`).
- **Sizes and spacing:** everything at once, result titles and descriptions separately, line spacing, space between results (compact to airy) and width of the result list for big screens.
- **Admin and settings adapt to the screen:** on a computer all sections sit in a sidebar, grouped by topic, with the cards side by side. On phones and tablets it is a single row to swipe that stays at the top while scrolling.

### Loading and news

- **Endless or paged** applies to all tabs: All, Images, News and Videos.
- **Loading with resistance:** plain scrolling loads nothing. Only after reaching the bottom and deliberately pulling on (a clear swipe on phones, several wheel notches on a computer) do the next results load. A bar shows how far there is to go, letting go resets it. Reading the last entry in peace costs nothing. The “More results” button loads at once.
- **Images:** up to 200 with a single search (Google: 100), paging and loading more cost nothing afterwards.
- **News:** Brave fetches 50 at once, usually the whole day in one request. At the end it continues with the last week. Empty sections are skipped.

## Reader mode and PDF

Any page can be read without ads, printed or saved as PDF (accounts only). Ways to get there:

- **Paste a link into the search box** (e.g. `https://www.chefkoch.de/rezepte/…` or `chefkoch.de/rezepte/…`), Enter. A bare domain like `spiegel.de` simply opens the site, searches like `node.js` stay searches.
- In the **⋮** menu of every result: **“Read without ads”**.
- The **“Read & print”** bookmark (Help → Read & print or in the *Recipes* area): tap it on the open page and it appears in reader mode. The bookmark is personal and sends the page your browser already loaded, so it also works with sites that block servers (e.g. Chefkoch, REWE, kochbar).
- Installed as an app on Android or a computer, the search engine also appears in the **share menu**: shared links can be read and printed, shortened or opened.

### Recipes

The **Recipes** area (account menu and home page) has a field for recipe links, the bookmark and a list of all tested recipe sites, split into “works with the link” and “works with the bookmark”. Recipes in JSON-LD and microdata format (schema.org) are recognised, which almost every recipe site provides.

- Only the recipe: image, ingredients, times, method. **“Print recipe”** prints exactly that.
- **Scale servings** with + and −: amounts like `250 ml`, `1/2 tsp`, `1½ tbsp` or `2-3 tbsp` are recalculated, also in print and PDF.
- “Whole article” switches to the page text with all images.

### Reading and PDF

- Your own server fetches the page (or receives it from the bookmark) and cuts out the actual content: ads, menus, cookie banners, comments and scripts are removed. Everything is shown in your font and your colours.
- **Recipes** are detected from their structured data (schema.org), which almost every recipe site provides for search engines: ingredients, method, times, image. One click switches to the whole article with all images.
- **Save as PDF:** with live preview, font (clear or classic), size, line spacing, 1 or 2 columns and margins. **Images of your choice:** tapping an image leaves it out, so the PDF only contains what you want. The PDF is created in the browser, without third-party services. It handles umlauts, ß and €, but no characters outside Western Europe. For those there is **Print** with a clean print layout (where the browser can also “Save as PDF”).

**Please use it fairly.** Reader mode is meant for private reading and archiving (private copy), not for redistribution. Therefore:
- accounts only, at most 60 pages per hour and account,
- nothing is stored on the server, there are no links others could use to open reader mode,
- paywalls are not bypassed, paid articles stay with the provider,
- source, retrieval date and “for private use only, rights remain with the author” appear in the view and on every PDF page,
- the request honestly identifies itself as “Suchmaschine … reader mode”.

Rights to the content remain with the respective sites. Whoever passes on or publishes a PDF is responsible for it.

## Newest first and links

- **Newest first** is the default for news and videos, “All” shows the best matches first (relevance). Every account can change it under *Settings → Search*, the administrator sets the default for everyone under *Admin → Settings*. Switch any time with “Sorting” above the results.
- **News from the last 24 hours.** At the end of the list it automatically continues with the last week, then the last month and the last year. If there is no recent news at all, the range widens right away. Range and widening are per account. With YouTube through DataForSEO the age is filtered locally, further time ranges come from the cache at no cost.
- **New tab everywhere:** “Open links in a new tab” applies to every outgoing link, including weather, overview panel and loaded results.
- **Bangs without flashing:** the redirect page is empty and uses the page colours. A “Continue” button only appears after 2 seconds if the target hangs.

## More features

### Search service, failures, fallback

- **Search services as modules:** every search service (API) is a file of its own in `app/providers/` (guide: `app/providers/README.md`, in German). **Brave Search**, **DataForSEO** (Google, Yahoo, Bing) and **Perplexity** are included. Under *Admin → Search services* you enable which services are used and pick the default. Only enabled services are shown and counted, each on its own. If several are enabled, every account can choose under *Settings → Search*, and switch at any time in the filter bar. Tabs (images, news, videos), suggestions and AI answer follow what the service can do. Missing tabs are taken over by another service set up for the account. If none is enabled, every search goes to the fallback search engine set by the administrator.
- Searches go to the chosen service, **Brave Search** by default. If the service returns an error, takes too long or cannot be reached, it pauses briefly so no search has to wait for it. Meanwhile searches go to another enabled service of the account, otherwise straight to the fallback search engine. The admin page shows last success, last error in plain words and average response time.

### Usage and quotas

- Under **Admin → Usage** the plans of the enabled services (all four for Brave) like the dashboard (requests, credits, burn rate, runway, reset), with a field for the requests according to the dashboard, plus monthly history and usage per account. For DataForSEO the card shows the balance straight from the service and the real cost.
- **Warning:** from 80 % of a brake (configurable) the administrator sees a notice at the top, likewise when a brake kicks in.
- **Per-account quotas:** under *Admin → Accounts → Quota* you decide which search services an account may use and how many searches it gets per period. When it is used up, the account’s searches go to its fallback search engine. “Split fairly” divides the limit evenly across all accounts.

### Instant answers (cost no credit)

Right in the search box, answered before any search service is asked. Every answer has “Search the web anyway” below it.

| Input | Result |
|---|---|
| `(12.5 + 7) * 3`, `200 + 19%`, `15% of 80`, `2^10`, `sqrt 2` | calculator (own parser, no `eval`), comma and point |
| `100 usd in eur`, `50 chf in eur`, `20 € in £` | currencies, ECB rates via frankfurter.app, stored once a day |
| `10 km in miles`, `20 °c in f`, `1 gib in mb`, `100 km/h in mph` | units: length, weight, temperature, data, volume, area, speed, time |
| `weather berlin`, `weather` | weather with 4-day forecast: German Weather Service via Bright Sky, Open-Meteo (DWD ICON model) or wttr.in, all free |
| `my ip` | your own IP address |
| `week`, `week 12`, `week 1 2027` | calendar week with date range |
| `date`, `time` | date, time, day of the year |
| `dice`, `2d20`, `coin`, `random 1-49` | dice, coin toss, random number |
| `timer 5 min`, `stopwatch`, `countdown christmas` | timer with sound, stopwatch, countdown |
| `password`, `password 32`, `passphrase` | password generator, runs only in the browser |
| `qr https://…` | QR code as SVG, created on your own server |
| `short https://…` | your own short link (`…/?s=abc123`) |
| `days between 2026-01-01 and 2026-12-24`, `today + 6 weeks` | date calculator with weeks and working days |
| `age 1940-05-12` | age, next birthday, days on earth |
| `holidays 2027 bavaria`, `holidays nrw` | public holidays by German state |
| `workdays between 2026-12-01 and 2026-12-31 bavaria`, `today + 10 workdays` | working days with the holidays of the state |
| `weekday 2027-12-24` | weekday, calendar week, day of the year |
| `bridge days 2027 nrw` | bridge day planner: little leave, many days off |
| `year calendar 2027`, `calendar 2027` | year calendar with weeks and holidays, for printing |
| `lotto`, `eurojackpot`, `draw a card`, `yes or no` | lottery numbers, playing card, decision helper |
| `!qr Hello`, `!pw`, `!short https://…`, `!scan`, `!json`, `!dns example.org` | opens the matching tool |

### Tools in the search box

Under **Tools** (grid icon at the top right, account menu or home page) there are 50 tools in one place, by group, with shortcuts to each group, search, favourites and “recently used”. Every tool has a page of its own. None of them asks a search service, so they cost no credit. The number at the top of the page only counts what you can really use: disabled tools are left out, and guests are told separately how many more they get after signing in. See [Tools](#tools) for everything included.

- **QR codes and scanner:** QR studio, scanner (also straight from the search box), print QR, number detective
- **Security and sharing:** password generator, short links, encrypted text snippets, Drop (files straight from device to device)
- **Calculating and converting:** calculator, percent and VAT, units, currencies, interest, fuel and splitting the bill
- **Time and date:** timer and stopwatch, countdown, date calculator, holidays and bridge days, calendar, world clock
- **Network and web:** my IP, is the site down?, headers, SSL, DNS, WHOIS, link checker, link preview, clean up bookmarks
- **For developers:** JSON, encode, hash, JWT, UUID, regex, cron, compare text, colours, number systems, subnet, chmod, .htpasswd, text tools, timestamps
- **Everyday and chance:** dice, coin, lotto, weather, Roman numerals, Morse code

The simple calculation and date tools also work without JavaScript. The apps (QR studio, scanner, passwords, developer tools …) need JavaScript because they deliberately calculate only in the browser. The network tools fetch other servers and are therefore only available after signing in.

**Sounds:** the timer has six sounds (bell, gong, ding-dong, gentle chime, birdsong, alarm clock) with “Test sound”. They are generated purely by calculation, without third-party recordings, and live as MP3 in `app/assets/sounds/`. Free to use (CC0), also in other projects.

### Filters, sorting, result menu

- **Sort by date (newest first):** strictly chronological, results without a date at the end. Automatic with an active time filter.
- **Max. 3 results per domain:** switch in the filter bar, on by default.
- **“Reset all filters”** appears as soon as a filter differs from the default.
- **×** in the search box to clear it, extra large on phones.
- **⋮ menu** next to every result: *Search only this domain* (`site:`), *Archive* at web.archive.org and archive.today, *Show as QR code*, *Copy address*, with an account also raise/lower/block.

### Images

- **Filters:** orientation (landscape, portrait, square) and size (very large from 1 MP, large from 0.3 MP, medium, small below 0.15 MP), based on the sizes the service reports (Brave).
- **Sort by resolution** (width × height, highest first).
- **Full screen** always shows the whole image: centred on black, at most as large as the screen, never cropped.

### Complete backup

Under **Admin → Backup**: one file with everything (settings, all API keys, accounts with password hashes, login tokens, personal settings, quotas, playlists, image collections, snippets, short links, usage, logo). **Optionally encrypted with a password** (AES-256-GCM, key derived from the password with PBKDF2). Restoring works in the same place, afterwards everyone signs in again.

## Accounts and token login

- **First account:** whoever opens the search engine first creates the administrator account. The Brave key is optional there, keys can also be added later under *Admin → Search services*.
- **More accounts** are created by the administrator under *Admin → Accounts*, optionally with a quota of their own. Password and quota sit right next to the account, “Make admin” and “Delete” are in the ⋮ menu beside them.
- **Login token:** under *Settings → Browser* every account creates a long secret token (48 characters) or sets its own (at least 32 characters, at least three kinds of characters). Token, login address and search address can be shown, copied and renewed there, only while signed in of course.
- **How it works:** `https://your-domain/search/?token=YOUR_TOKEN` (also combined: `?token=…&q=…`) signs you in at once and sets a session cookie for **365 days** (`HttpOnly`, `Secure` on HTTPS, `SameSite=Lax`). The token is removed from the address right away by a redirect. The session lives on the server (the cookie holds only a random value, the database only its hash), so it can be ended at any time: sign out, clear cookies or *Sign out all other devices*.
- **Default search in the browser:** add the search address with token (`…/?token=…&q=%s`) or in Firefox add it from the account page via the magnifier icon (OpenSearch with token). Then the browser stays signed in, even in private windows.
- **Security:** wrong tokens are throttled (growing wait after 5 failures), comparison is constant-time. The token is stored encrypted in the database, the key in `data/config.php`. A token is like a password: only use it on your own devices. Note that web server logs may record addresses containing a token.

## Keyboard shortcuts

On the results page, as long as no input field is focused:

| Key | Action |
|---|---|
| `↓` / `J`, `↑` / `K` | move through the results with a visible frame |
| `Enter` | open the marked result, with `Ctrl`/`⌘` in a new tab |
| `←` `→` | previous/next results page, browse in the image preview |
| `/` | focus and select the search box |
| `F` | full screen in the image preview and the video player |
| `S` | start and stop the slideshow in the image preview |
| `?` | overview of all shortcuts |
| `Esc` | close overview, menus, image preview, video player, full screen |

## Requirements

- Web space with **PHP 8.0 or newer** and the extensions `pdo_sqlite`, `curl` and `mbstring`. Practically every host has them. From **PHP 8.5** searches are a little faster, because the connection to the search service stays open.
- The server must be allowed to make outgoing connections: to `api.search.brave.com` (with DataForSEO also `api.dataforseo.com` and `www.google.com` to resolve Google’s redirects, with Perplexity `api.perplexity.ai`), for instant answers to `api.frankfurter.dev`, `geocoding-api.open-meteo.com`, `api.brightsky.dev`, `api.open-meteo.com`, `wttr.in`, `*.wikipedia.org`, and for updates to `github.com`.
- The `openssl` extension for the encrypted backup and the encrypted login tokens (almost always available).
- **HTTPS.** Without it the password travels in plain text. Most hosts set up a free Let’s Encrypt certificate with one click.
- **Apache** (or LiteSpeed) blocks the internal folders by itself via `.htaccess`. **nginx** needs two lines in the configuration, see [Protecting your data](#protecting-your-data).
- Optionally a **Brave key** (free, see [Setting up Brave](#setting-up-brave-getting-api-keys)). Without a key every search goes to the fallback search engine.

## Installation

1. Optionally **get a Brave key**, see [Setting up Brave](#setting-up-brave-getting-api-keys). Without a key every search goes to the fallback search engine.
2. Download **`suchmaschine-install.php`** from the [latest release](../../releases/latest) and copy it by FTP or file manager to a folder on your web space, e.g. `httpdocs/search/`. To run the search engine right under the domain, put the file straight into `httpdocs/`.
3. Open the file in the browser **right away**, e.g. `https://your-domain/search/suchmaschine-install.php`, and click **“Install now”**. It unpacks the program, deletes itself and redirects. If it reports that it could not delete itself, please delete the file by hand.
4. **Create your account** right afterwards and optionally **paste the Brave key**. The key is checked with a test search. This account is the administrator. Don’t put it off: whoever comes first becomes administrator. The optional Brave helpers (suggestions, spelling, AI answer) and DataForSEO are added later under *Admin → Search services*.
5. **Test:** in the admin page under *Update → Data protection* click “Check now”. It must say “All tight”. By hand: open `https://your-domain/search/app/lib/db.php`, which must return **403** or **404**.

<p align="center"><img src="docs/de/einrichten.png" width="560" alt="Setup: account and API key"></p>

Prefer installing by hand? Unpack the ZIP from the release and upload the contents of the `suchmaschine/` folder.

### Netcup and other hosts with Plesk

On many hosts an **nginx** runs in front of Apache, serves files directly and skips `.htaccess`. Then open the domain’s **“Apache & nginx Settings”** and turn off **“Serve static files directly by nginx”** or **“Smart static files processing”**. After that the block on the internal folders works. The self-test in the admin page shows whether everything is tight.

Even if the block does not work, the most important part stays protected: from 4.15 the **database is stored next to the web folder** (`suchmaschine-daten-…`), where nobody can reach it from outside, no matter if Apache or nginx is running. New installations do this by themselves, existing ones with one tap under *Admin → Update → Data protection*. If your host does not allow it, the database stays in `data/`. There it has a random name that only appears in a `.php` file, and `.php` files cannot be downloaded from outside.

## Protecting your data

**1. Block the internal folders.** With Apache the search engine creates the needed `.htaccess` files itself. With **nginx** and your own configuration, these two lines belong in the `server` block. The `^~` matters, it gives the block priority over the rule for `.php` files. If the search engine lives in a subfolder, adjust the path, e.g. `/search/data/`:

```nginx
location ^~ /data/ { deny all; return 404; }
location ^~ /app/  { deny all; return 404; }
```

With a backup first and a way back:

```bash
# Back up the configuration (path depends on the system, often /etc/nginx/sites-available/)
sudo cp -a /etc/nginx/sites-available/default /etc/nginx/sites-available/default.bak
# Add the two lines above to the server block, then check and reload:
sudo nano /etc/nginx/sites-available/default
sudo nginx -t && sudo systemctl reload nginx
# If something is wrong, restore it:
sudo cp -a /etc/nginx/sites-available/default.bak /etc/nginx/sites-available/default && sudo systemctl reload nginx
```

**2. Switch on HTTPS** and preferably redirect to HTTPS.

**3. Never publish the `data/` folder or put it into Git.** It holds accounts, settings, all API keys and the key for the login tokens.

## Updating

**Easiest in the admin page** under *Update*: “Check for updates” and then “Update now”. PHP must be allowed to overwrite the program files for this. The running version is backed up first, “Back to …” restores it. If you want no connection to GitHub at all, add `'update_url' => ''` to `data/config.php`.

By hand: upload the new `suchmaschine-install.php` and open it. Only the program files are replaced, the `data/` folder is never touched.

## Backup

Everything that matters is in the folder **`data/`** and, if the database is stored next to the web folder, in the folder **`suchmaschine-daten-…`** (*Admin → Update → Data protection* shows the exact place): accounts, settings, API keys, own logo. Download both by FTP and you are done. To restore, upload both to the same place again.

Without FTP it works in the browser:
- **Complete backup** under *Admin → Backup*: everything in one file, optionally encrypted with a password. Ideal for moving.
- An older “installation settings” file (up to version 4.17) can still be restored there.

Everything can be restored in the same place.

## Code layout

```
index.php       entry point: version, paths, loads app/lib/ and starts the flow
app/lib/        the core, one file per topic: flow, search, accounts, security, appearance, administration, update
app/providers/  the search services (APIs), one file per service: Brave, DataForSEO, Perplexity
app/modules/    the tools, one folder per tool (manifest, app, form, API, instant answer, texts)
app/views/      HTML templates of the core
app/lang/       English texts of the core (en.php)
app/assets/     CSS, JavaScript, fonts, sounds, icons (served through index.php)
  cf/, kit/     shared building blocks of the tool apps
  vendor/       scan engine zxing-wasm (MIT), only loaded when scanning
data/           created on first run: database, settings, logo (secret!)
tests/          automatic tests
tools/          build a release, check the app texts (developers only)
```

The files in `app/` do nothing when opened directly, everything runs through `index.php`.

**Tools are modules.** A new folder under `app/modules/` is a new tool at once: in the overview, as a shortcut in the search box, in the help and in the administration. Deleting the folder (or renaming it with a leading `_`) removes it again without touching anything else. `app/modules/_beispiel/` is included as a template.

- [ARCHITECTURE.md](ARCHITECTURE.md): the layout on one page, which file is responsible for what (in German).
- [app/modules/README.md](app/modules/README.md): building or changing a tool (in German).

### Who may use which tool?

Under *Admin → Tools* the administrator sets every tool to **public** (every visitor), **accounts only** or **off**. A recommendation with a short reason is preselected: tools that run entirely in the browser are public, tools that fetch other sites through your server (DNS, WHOIS, SSL, headers, link checker …) are for accounts only. Short links, text snippets and “Big images” store data in the account and therefore always need a sign-in. “Off” removes a tool including its shortcut and instant answer for everyone and survives updates. The **Tidy up** button switches off 30 rarely used tools at once, and back on, while the instant answers in the search box stay.

## Building it yourself

In the source the program is split into many files, users still get **one file**. Anyone can build it with nothing but PHP:

```sh
php tools/build-release.php
```

This checks the syntax, runs all tests, builds `dist/suchmaschine-install.php`, installs it as a test and writes checksums. The build is reproducible: the same source gives the same file, so every release can be compared with the source. All details, including signed updates: [BUILD.md](BUILD.md). Contributing: [CONTRIBUTING.md](CONTRIBUTING.md), reporting security issues: [SECURITY.md](SECURITY.md).

## Good to know

- **Privacy:** the search service sees the search terms but not who searches, because the request comes from your server. The fallback search engine, however, is visited by the browser directly and sees the visit like any other. Only the number of requests per account is counted, never their content. The search engine itself stores no search terms, only briefly in the cache. Recent searches for suggestions stay in each device’s browser. Thumbnails and icons are loaded through Brave’s image proxy or your own server. With DataForSEO, a click on a result that is still a Google redirect goes through Google.
- **Full-resolution images:** for the large preview the server fetches the original image and passes it on. The other site only sees the server, the browser still only loads from your own address. Every image address is signed against abuse, internal networks are blocked, nothing is stored. It costs no search, only some traffic, and can be switched off in the admin page.
- **Search operators** are passed to the search service unchanged. Brave and Google understand most of them, the other services mainly quotes and `site:`. Brave doesn’t know brackets. With DataForSEO, operators like `site:` make a search cost five times as much.
- **Several people:** accounts for family or friends are created quickly. All searches use the same credit. Per-account quotas split it up.
- **Searching without signing in** can be switched on, e.g. for a home network. Every search then uses your credit. The limit per hour and visitor slows down abuse, the monthly limit applies anyway.
- **Endless scrolling:** every load is a real search at the service. That is why the search engine fetches 20 results at a time with Brave. Brave delivers at most 10 pages per query.
- **Providers’ terms:** results may not be resold, Brave only allows short-term caching. The services used are named at the bottom of every page.
- **Weather, exchange rates, Wikipedia:** these free services are asked only by the server, with caching (rates 12 hours, weather 20 to 30 minutes, Wikipedia one day).

## Security

For 1.2 the search engine was reviewed from an attacker’s point of view and hardened:

- **XSS:** every output is escaped, texts from the services with `<strong>` as the only exception. Strict Content Security Policy without inline scripts, QR codes, logos and images from the proxy come with their own sandbox CSP. Embedded videos only from `youtube-nocookie.com` and `player.vimeo.com`, and only for accounts that switch it on.
- **CSRF:** every form needs the session token and must come from your own site. The token login only works directly (address bar, bookmark, browser search), not through links from other sites, and never silently switches accounts.
- **SQL injection:** prepared statements only. Restores are checked field by field.
- **SSRF:** the image proxy only loads signed addresses, only public IPs (DNS pinned, every redirect checked again), only real images. Weather, rates and Wikipedia only go to fixed built-in HTTPS addresses, without redirects. Resolving Google’s redirects only asks `google.*`, follows no redirect and gives up after one second.
- **Brute force and timing:** password and token login are throttled after failures, comparisons use `hash_equals()` and `password_verify()` in constant time.
- **Calculator:** own parser, no `eval`, limits for length, depth and exponents.
- **Path traversal:** fixed file names, updates only with checksum and allowed paths.
- **Secrets:** login tokens are stored encrypted in the database, the key in `data/config.php`. Redirects with a token are not cached. Sessions live on the server and can be ended at any time.
- **Abuse without signing in:** weather counts toward the hourly limit.

## Disclaimer

The search engine is free hobby software and is provided **as is, without any warranty**. It is built and tested with care, but use is **at your own risk**. Whoever runs it is responsible for the server, its updates and backups, and for complying with the terms of the providers used. This project is not affiliated with Brave Software, DataForSEO, Perplexity, Google, Yahoo or Microsoft.

## License

GNU Affero General Public License v3.0, see [LICENSE](LICENSE).

Built in: scan engine [zxing-wasm](https://github.com/Sec-ant/zxing-wasm) (MIT) with zxing-cpp (Apache 2.0), details in `app/assets/vendor/LIZENZEN.txt`. Passphrase word lists: German from [dys2p/wordlists-de](https://github.com/dys2p/wordlists-de) (CC0), English from the [EFF](https://www.eff.org/deeplinks/2016/07/new-wordlists-random-passphrases) word lists (CC BY 3.0 US). Icons in the style of Lucide (ISC). Bang list from [kagisearch/bangs](https://github.com/kagisearch/bangs) (MIT), license in `app/lists/LIESMICH.txt`.
