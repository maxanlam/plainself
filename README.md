# Plain Self

Plain Self is a lightweight, self-publishing CMS built on DokuWiki. It combines DokuWiki's file-based wiki engine (article editing with familiar wiki markup syntax, user accounts, access controls, internal cross-referencing, media management and version history) with a publication-oriented reading experience, to host simple hybrid publications on your webserver.  With the custom built admin panel, Administrators get a better oversight, do edit, manage or reorder articles and media. Paged.js turns selected articles into browser-paginated, print-ready publications.

Articles and media are stored as files, so no database is required. PHP runs the CMS on the web host; once installed, the entire system is accessed and managed through a web browser.

> **Important:** Sharing the project files is not the same as running Plain Self. The editable website needs a web host that supports PHP.

> **For non-technical readers:** You can write, organize and publish articles in a browser; you do not need to code for everyday use. A technical helper may be needed to set up the website and hosting.

## Choose how to publish

You can publish Plain Self in two ways. You write and manage articles in the PHP-based wiki either way; the difference is what runs on the public server.

- **Static site (recommended if visitors only need to read):** Build an export and upload only `public/`. It contains the public pages, styles, media and paginated publication, but no PHP, login or admin area. This reduces what must run on the public host. You edit the wiki separately and rebuild the export when content changes.
- **Live PHP site:** Run the wiki on a PHP host so visitors can read online and admins can edit there. This keeps editing and publishing online, but requires HTTPS, server protections, updates and backups.

## What you can do

### Read

- Browse articles in a publication-focused reading interface and follow links between them.
- View media and browse an article's saved versions.
- Create a publication from selected articles or the full collection, then print it or save it as a PDF.

### Write

- Create and edit articles in a browser with buttons for common formatting.
- Use DokuWiki markup for headings, lists, tables, links, images and footnotes.
- Compare or restore earlier versions after edits.

### Publish and manage

- Reorder articles and manage accounts through the admin panel.
- Upload and manage images, audio and video.
- Build a read-only static copy for a host that does not run PHP.

### Design and modify

- Change the reader, publication and publication-preview designs with CSS.
- Extend the reader with PHP templates and JavaScript interactions.

## Why use a wiki engine?

Plain Self uses DokuWiki because its content is a collection of linked articles that people edit and reorganize over time. A wiki engine already provides the editor, links, media manager, access controls and revision history a publishing CMS needs. Plain Self can build on those established features instead of recreating them.

DokuWiki provides:

- **A simple writing format:** articles are text files with markup for headings, links, images and other content.
- **Links between articles:** readers can follow related topics through the publication.
- **A history of changes:** admins can compare or restore earlier versions.
- **Media and access controls:** admins manage uploads and decide who can edit.
- **File-based storage:** pages, media and settings are stored as files, so no database server is needed.

With Plain Self, I’ve turned these wiki features into an admin-managed CMS rather than an open-editing wiki. Visitors can read and browse articles through a publication-focused frontend, while signed-in admins use the editor to write, organize and publish. A trusted team can collaborate, review changes and restore earlier versions. Admins can manage content through the admin panel and use quick-access controls from the frontend. Editing is limited to signed-in admins, helping prevent anonymous vandalism.

## Things to note regarding PHP

DokuWiki is written in PHP, so the live, editable website needs a PHP host. PHP handles signing in, editing articles, managing media and checking permissions. A static HTML host can display exported pages, but cannot provide those live features.

PHP is widely supported by inexpensive web hosts and can also run on a small computer such as a Raspberry Pi. With DokuWiki's file-based storage, you do not need a separate database server, which can make a small site quicker and cheaper to set up. A public PHP site still needs routine care: updates, HTTPS, protected files and backups.

## Why Paged.js?

Paged.js is a JavaScript library that lays out web content as pages for printing. Plain Self uses it to arrange selected articles into a paginated publication in the browser. Readers can preview the result, then print it or save it as a PDF using the browser's print dialog; the PDF is created in the browser, not on the server. Plain Self bundles the library, so it runs locally without downloading it from an external service.

## Prepare before setup

For the editable website, choose a host or Raspberry Pi that supports:

- PHP 8.1 or newer, with `mbstring` and `json` enabled;
- Apache with `.htaccess` support, or equivalent rules to protect private files;
- HTTPS for any site reachable by other people.

`ffmpeg` is optional and can provide media-duration information. Keep backups of your settings, articles and media.

### Install PHP on your computer

Choose the guide for the computer you want to use:

- **Windows:** [PHP installation on Windows](https://www.php.net/manual/en/install.windows.php).
- **macOS:** Install [Homebrew](https://brew.sh/), then use its [PHP package](https://formulae.brew.sh/formula/php) (`brew install php`).
- **Debian, Ubuntu or Raspberry Pi OS:** [Install PHP from packages](https://www.php.net/manual/en/install.unix.debian.php).
- **Other Linux systems:** See the [PHP Unix installation guide](https://www.php.net/manual/en/install.unix.php) and choose your distribution.

After installation, `php -v` in a terminal should show PHP 8.1 or newer; `php -m` lists the enabled extensions, including the required `mbstring` and `json`. On shared hosting, you usually select the PHP version in the provider's control panel instead of installing PHP yourself.

## Try it on your computer

You need PHP 8.1 or newer. From the project folder, copy the empty account template once, then start the local test server. Do not run the copy command again after creating an account: it replaces the local account file.

```bash
cp conf/users.auth.php.dist conf/users.auth.php
php -d upload_max_filesize=512M -d post_max_size=520M -d max_execution_time=300 -S localhost:8000 -t . router.php
```

Open `http://localhost:8000/` and follow the setup link to create the first admin account. Sign in at `http://localhost:8000/doku.php?do=login`; the admin panel is at `http://localhost:8000/admin.php`. Keep `router.php` in the command: it protects private folders on this test server. Press **Ctrl+C** in the terminal to stop it.

> **For non-technical readers:** This server is only for testing on your own computer. If the terminal steps are unfamiliar, ask someone to set it up once; you can then use the site through your browser. Never use this test server as a public website.

### Testing on a Raspberry Pi

The `.htaccess` rule redirects HTTP whenever Apache reads the file and `mod_rewrite` is enabled; it does not check whether a certificate exists. On a Pi without HTTPS, the redirect still happens and the page may not load. Either configure HTTPS on the Pi, or comment out the HTTPS redirect block in the Pi's local copy of `.htaccess`. This is the block containing `RewriteCond %{HTTPS} !=on` and `RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]`; prefix each line in the block with `#`. Do not publish or commit this local-only change. A browser connecting to the Pi over Wi-Fi is not using `localhost`; use a throwaway password because HTTP does not encrypt logins.

## Use Plain Self

### Articles and versions

Choose **Edit** on an article to write or update it. The editor has buttons for headings, links, images, lists and tables. Common markup includes `**bold**`, `//italic//`, `[[other-article]]` for links and `{{picture.jpg?300}}` for images.

Each save creates a version that admins can compare or restore. The first image in an article is used as its cover. Deleting an article also deletes its history, so keep backups.

### Organize, manage and publish

Admins can reorder articles and manage accounts from the admin panel. Upload images, audio and video through the Media Manager; upload limits depend on the host's PHP settings. Public registration and password reset are disabled.

On the home page, select articles to create a paginated publication, or create one from the full collection in its saved order. Use the browser's print dialog to print or save it as a PDF.

### Design the screen and publication

For everyday writing and publishing, you do not need to edit code. To change the appearance, edit these CSS files:

- `lib/tpl/plainself/css/style.css` for the reader pages;
- `lib/tpl/plainself/publication/publication.css` for the printed publication;
- `lib/tpl/plainself/publication/interface.css` for the publication preview on screen.

To add a local font, place its file in `lib/tpl/plainself/fonts/`. For example, to use `Example.woff2`, add this to `lib/tpl/plainself/css/style.css`:

```css
@font-face {
    font-family: "Example";
    src: url("../fonts/Example.woff2") format("woff2");
}
```

Then set `font-family: "Example", sans-serif` where you want to use it. The exporter copies fonts to `public/fonts/`. To use the font in printed publications too, add the same `@font-face` rule to `lib/tpl/plainself/publication/publication.css`.

Make design changes on a local copy, keep a backup and test them before publishing.

### Modify the front end

If you are comfortable with PHP, edit Plain Self's templates in `lib/tpl/plainself/` to change page structure or add elements. Useful starting points include:

- `main.php` for the reader layout, article views and tabs;
- `pages/media.php` and `pages/media-detail.php` for media pages;
- `pages/publication.php` for the live, paginated publication.

To add a browser interaction, put its markup in the relevant template and its JavaScript in `lib/tpl/plainself/script.js`. DokuWiki automatically loads that file as part of its JavaScript bundle on pages that use the template. The publication page is separate and loads Paged.js directly, so reader interactions do not automatically run there.

Use buttons for actions, give controls accessible names, and connect them to elements with unique IDs. For example, a template can provide a button and a hidden panel:

```html
<button type="button" class="js-toggle" aria-expanded="false" aria-controls="extra-info">
    Show details
</button>
<div id="extra-info" hidden>Additional information.</div>
```

Then add the interaction to `script.js`:

```javascript
jQuery(function () {
    document.querySelectorAll('.js-toggle').forEach(function (button) {
        var panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) return;

        button.addEventListener('click', function () {
            var expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            panel.hidden = expanded;
        });
    });
});
```

The script runs on more than one page, so check that an element exists before using it, and use specific classes or data attributes for your own controls. If you add an element or interaction to the live site and also want it in the static export, update `bin/plainself-export.php` too: it renders the static pages separately and copies only the assets listed there. Keep changes local while testing, preserve a backup, and avoid editing DokuWiki core files or `lib/tpl/dokuwiki/`.

## Publish your site

### Static export

While signed in as an admin, choose **Build static site** in the dashboard or the frontend admin bar. This creates a read-only copy in `public/` and replaces any previous export there. Only pages and media that anonymous visitors are allowed to read are included.

You can also build it from the project folder:

```bash
php bin/plainself-export.php
```

Upload only the contents of `public/` to a static web host; that host does not need PHP. The export includes article pages, media, styles, the paginated publication and local fonts. It does not include editing, login, search or page history. Rebuild the static site after changing articles or design.

To preview the export on your computer:

```bash
php -S localhost:8080 -t public
```

This preview server is for local testing only.

### Live PHP site

Plain Self uses DokuWiki's core security model; it is not a security-hardened fork. Public reading is allowed, editing is restricted to signed-in admins, and public registration and password reset are disabled. The custom Plain Self templates, admin actions and publication code also need to be maintained. Actual security depends on software versions and server configuration.

The login limiter blocks further attempts from a client IP for 15 minutes after 10 failed login attempts within 15 minutes. A successful login clears that IP's counter. It stores a SHA-256 hash of the client IP and recent attempt counts under `data/meta/`; expired entries are removed during later login attempts. The limit is per IP, so people sharing a network may share the limit. If the site is behind a reverse proxy, configure DokuWiki's trusted proxy settings correctly; otherwise the limiter may see the proxy address instead of each visitor's address. This is an extra safeguard, not a replacement for strong passwords, HTTPS or server-level protection.

1. Use a PHP host and upload the project securely with SFTP or the provider's secure file manager. Keep PHP and DokuWiki updated.
2. Create the first admin account locally using the steps above, then transfer `conf/users.auth.php` securely to the host. Do not enable first-admin setup on a public server.
3. Activate HTTPS with your provider. The Apache `.htaccess` redirects HTTP to HTTPS if Apache reads it and `mod_rewrite` is enabled. If HTTPS ends at a reverse proxy, comment out the Apache redirect block and configure the redirect at the proxy.
4. Visit the site's `http://` address and confirm it redirects to `https://`.
5. Test these addresses on the real host. Each private address must show **403 Forbidden** or **404 Not Found**:

   - `https://your-site/conf/users.auth.php`
   - `https://your-site/data/pages/start.txt`
   - `https://your-site/bin/`
   - `https://your-site/inc/`
   - `https://your-site/vendor/`
   - `https://your-site/wikiadmin/setup.php`

If a private address shows file contents, a directory listing or a normal page, do not publish the site. Ask the host to add access-deny rules. `.htaccess` works only if Apache reads it; Nginx and some providers need equivalent server settings.

Custom actions that change content or settings must remain restricted to admins and validate DokuWiki's security token (CSRF protection). Do not apply a blanket rate limit to every POST request: uploads and article edits can be large or frequent. Keep server-side upload and request-size limits enabled.

> **For non-technical readers:** A certificate alone may not redirect visitors from HTTP to HTTPS. Check that the address changes to `https://`. Also check that the private addresses above do not reveal files.

The account file contains account details and password hashes, not plaintext passwords, but it is still sensitive. HTTPS protects login and session data while it travels between the browser and server; a stored password hash does not replace HTTPS. Never commit a populated `conf/users.auth.php`. If you create an account in a Git checkout, remove the file from Git's index with `git rm --cached conf/users.auth.php`; this leaves the file on your computer. Removing it in a later commit does not erase it from earlier Git history. If a populated account file was already published, change the affected passwords. Do not publish private user data or content you do not have permission to share.

## Updates and licenses

Keep PHP, DokuWiki and the host updated. Before updating, back up `conf/`, `data/` and uploaded media. When replacing DokuWiki core files, keep your data and `lib/tpl/plainself/`, then check the home page, an article and the admin panel.

Plain Self includes and modifies DokuWiki, licensed under GPL version 2; retain the root `COPYING` file and existing notices. The bundled Paged.js library is MIT-licensed; retain `lib/tpl/plainself/publication/LICENSE.md`. Your own articles and media are separate from the software licenses.

## How Plain Self differs from standard DokuWiki

DokuWiki remains the engine for accounts, access rules, editing, media and version history. Plain Self adds a publication-focused reader, article ordering, a combined article overview in the admin panel and the Paged.js publication workflow. The custom additions live mainly in `lib/tpl/plainself/`, `wikiadmin/setup.php` and `publication.php`.

The included DokuWiki version is listed in `VERSION` as `2026-07-14d` (“Mort”). This repository does include a separate DokuWiki README, now named `dokuwiki_README` in root; this `README.md` explains Plain Self. See the [DokuWiki manual](https://www.dokuwiki.org/manual) for upstream documentation.

### Technical notes for maintainers

#### Which stylesheet to edit

The public reader, admin panel and Paged.js publication use separate stylesheets. A change to the reader’s `style.css` does not automatically change the publication.

| File | What it styles |
|---|---|
| `lib/tpl/plainself/css/style.css` | The normal reader view: tabs, article list, article layout and media pages. |
| `lib/tpl/plainself/css/footnotes.css` | Footnote markers and the numbered References list. |
| `lib/tpl/plainself/css/admin.css` | The DokuWiki admin panel. |
| `lib/tpl/plainself/css/admin-frontend.css` | Admin-only controls shown on reader pages, such as the admin bar and setup hint. |
| `lib/tpl/plainself/publication/publication.css` | The paginated publication: paper size, margins, cover/article page breaks, crop marks and which blocks should stay together. Add publication-specific text styles here. |
| `lib/tpl/plainself/publication/interface.css` | The publication preview in the browser: background, paper sheets, spacing and screen layout. It does not set the printed page’s typography. |

The publication page loads `publication.css` and `interface.css`; it does not load the reader’s `style.css`. If article text looks right on screen but wrong in a publication, add or adjust the rules in `publication.css`.

#### How Paged.js works

The root `publication.php` loads `lib/tpl/plainself/pages/publication.php`. That page renders each selected, readable DokuWiki article as HTML inside its own `<article>`. It sets `window.PagedConfig.auto = true` before loading the local `paged.polyfill.js` file, which tells Paged.js to paginate the document automatically in the browser.

The current `publication.css` sets A4 paper with 20 mm top/bottom and 18 mm left/right margins. It starts the cover and each article on new pages, keeps headings with the content that follows, and tries to avoid splitting paragraphs, lists, tables, images and other blocks. It is intentionally a small layout starting point; publication-specific fonts, text sizes, colors and spacing belong there. `interface.css` controls how those generated pages are arranged on screen.

Paged.js lays out the HTML in the browser; it does not create a PDF on the server. Use the browser’s print dialog to print or save as PDF. The library is bundled locally, so it does not need an internet connection at runtime. See the [Paged.js documentation](https://pagedjs.org/documentation/) for its page-layout features. Keep `lib/tpl/plainself/publication/LICENSE.md` with the bundled library when updating or sharing it.

The home page shows six articles per page; the media list shows 24 files per page. The values can be changed in `lib/tpl/plainself/main.php` and `lib/tpl/plainself/pages/media.php`.

#### Login rate-limit plugin

`lib/plugins/plainselfratelimit/` is a custom Plain Self DokuWiki action plugin, not a third-party dependency or a change to DokuWiki core. `action.php` hooks into `AUTH_LOGIN_CHECK` to count failed logins and block further attempts from that client IP; `plugin.info.txt` registers the plugin, and `lang/en/lang.php` contains its user-facing message. The limit and lockout duration are set by `MAX_ATTEMPTS` and `WINDOW_SECONDS` in `action.php`.

The plugin stores hashed client-IP identifiers and attempt state in `data/meta/plainself_login_rate_limit.json`. Keep `data/` protected and writable by PHP. Client IP detection follows DokuWiki's proxy settings, so only configure trusted proxies that you control; otherwise visitors may share a proxy's limit.

Do not change `lib/tpl/dokuwiki/`; it is DokuWiki’s standard template and is used by the admin editor.
