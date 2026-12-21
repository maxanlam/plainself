# plainself

plainself is a lightweight publishing system built on DokuWiki. DokuWiki provides article editing, accounts, access controls, media management and version history. plainself adds a publication-focused reader, an admin panel for managing and ordering content, and tools for creating print-ready publications with Paged.js.

Articles and media are stored as files, so plainself does not need a database. The live, editable site needs a web host that runs PHP. Once set up, you use it in a web browser.

> **Not technical?** You can write, organize and publish articles in a browser without coding. You may need technical help to install the site or configure its hosting.

## Where to start

- [Choose how to publish](#first-choose-how-to-publish) if you are deciding between a live site and a static one.
- [Set up and test plainself](#set-up-and-test-plainself) if you are new to the project.
- [Use and customize plainself](#use-and-customize-plainself) for writing, design and frontend changes.
- [Publish plainself](#publish-plainself) for hosting and security checks.
- [Updates, backups and licenses](#updates-backups-and-licenses) for maintenance.

## First, choose how to publish

There are two ways to publish. In both cases, you write and manage articles in the PHP-based wiki. The difference is what runs on the public website:

- **Static site:** Best if visitors only need to read. Export the site and upload only `public/`. The public host does not need PHP and does not receive the wiki's login or admin area. Rebuild and upload the export when content changes.
- **Live PHP site:** Visitors read the site while admins can edit and publish online. This needs a PHP host and ongoing maintenance, including HTTPS, security checks, updates and backups.

## What you can do

### Read

- Read articles in a publication-focused layout and follow links between them.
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

## Why DokuWiki?

DokuWiki is designed for connected articles that can change over time. It already provides editing, links, media management, access controls and version history, so plainself does not need to build those features from scratch.

DokuWiki provides:

- **A simple writing format:** articles are text files with markup for headings, links, images and other content.
- **Links between articles:** readers can follow related topics through the publication.
- **A history of changes:** admins can compare or restore earlier versions.
- **Media and access controls:** admins manage uploads and decide who can edit.
- **File-based content:** pages and media are stored as files, so no separate database server is needed.

plainself uses these wiki features as an admin-managed publishing system. Visitors read and browse articles through the publication-focused frontend, while signed-in admins write, organize and publish. Editing is limited to signed-in admins.

### How plainself differs from standard DokuWiki

DokuWiki remains responsible for accounts, access rules, editing, media and version history. plainself adds the publication-focused reader, article ordering, a combined article overview in the admin panel and the Paged.js publication workflow. The custom additions live mainly in `lib/tpl/plainself/`, `wikiadmin/setup.php` and `publication.php`.

The included DokuWiki version is listed in `VERSION` as `2026-07-14d` (“Mort”). [`dokuwiki_README`](./dokuwiki_README) is the upstream DokuWiki readme; this `README.md` explains plainself. See the [DokuWiki manual](https://www.dokuwiki.org/manual) for the full upstream documentation.

## What PHP means for hosting

The live site uses PHP for sign-in, editing, media management and access checks. A static HTML host can show an exported site, but it cannot provide those live features.

PHP is available from many web hosts and can also run on a small home server, such as a Raspberry Pi. Like any public-facing software, it needs routine updates, HTTPS, protected files and backups. If your visitors only need to read, a static export avoids running PHP on the public host.

## Making print-ready publications with Paged.js

[Paged.js](https://pagedjs.org/) formats web content into pages for printing. This lets you design print-ready publications with web technologies, without special publishing software. Learn more: [About Paged.js](https://pagedjs.org/en/about/) · [Getting Started](https://pagedjs.org/en/documentation/2-getting-started-with-paged.js/).

In plainself, you can select articles, preview the paginated publication, then print it or save it as a PDF through your browser's print dialog.

### How the publication is built (technical detail)

The root `publication.php` loads `lib/tpl/plainself/pages/publication.php`. It renders each selected, readable article as HTML and loads the locally bundled `paged.polyfill.js`, which paginates it in the browser.

`publication.css` sets the A4 page size and print layout. `interface.css` controls the preview on screen. Both are starting points you can customize.

Paged.js lays out the publication in the browser; it does not create a PDF on the server. The library is bundled locally, so it does not need an internet connection at runtime. See the [Paged.js documentation](https://pagedjs.org/documentation/) for more layout options. Keep `lib/tpl/plainself/publication/LICENSE.md` with the bundled library when updating or sharing it.

## Set up and test plainself

### What you'll need for a live site

Choose a web host or Raspberry Pi that supports:

- PHP 8.1 or newer, with `mbstring` and `json` enabled;
- Apache with `.htaccess` support, or equivalent rules to protect private files;
- HTTPS for any site reachable by other people.

`ffmpeg` is optional. It can provide extra media information, such as audio or video duration.

### Install PHP for local testing

You only need to install PHP on your own computer if you want to test plainself locally. Choose the guide for your operating system:

- **Windows:** [PHP installation on Windows](https://www.php.net/manual/en/install.windows.php).
- **macOS:** Install [Homebrew](https://brew.sh/), then use its [PHP package](https://formulae.brew.sh/formula/php) (`brew install php`).
- **Debian, Ubuntu or Raspberry Pi OS:** [Install PHP from packages](https://www.php.net/manual/en/install.unix.debian.php).
- **Other Linux systems:** See the [PHP Unix installation guide](https://www.php.net/manual/en/install.unix.php) and choose your distribution.

After installation, `php -v` should show PHP 8.1 or newer. Run `php -m` to check that `mbstring` and `json` are enabled. On shared hosting, you usually choose the PHP version in the provider's control panel instead.

### Run it on your computer (optional)

Open a terminal in the project folder. Copy the empty account template once, then start the local test server. Do not run the copy command again after creating an account; it replaces the local account file.

```bash
cp conf/users.auth.php.dist conf/users.auth.php
php -d upload_max_filesize=512M -d post_max_size=520M -d max_execution_time=300 -S localhost:8000 -t . router.php
```

Open `http://localhost:8000/` and follow the setup link to create the first admin account. Sign in at `http://localhost:8000/doku.php?do=login`; the admin panel is at `http://localhost:8000/admin.php`. Keep `router.php` in the command because it protects private folders on this test server. Press **Ctrl+C** in the terminal to stop it.

> **In plain language:** This starts a small PHP server on your own computer for testing. It is not for public hosting. If terminal commands are unfamiliar, ask someone to set it up; once it is running, you can use plainself in your browser.

### Testing on a Raspberry Pi

If you are testing from another device on your home network, the Pi is not `localhost`; the browser connects over Wi-Fi or Ethernet. Use a throwaway password unless you have configured HTTPS, because HTTP does not encrypt logins.

The `.htaccess` rule redirects HTTP whenever Apache reads it and `mod_rewrite` is enabled; it does not check whether a certificate exists. On a Pi without HTTPS, the redirect still happens and the page may not load. Either configure HTTPS on the Pi, or comment out the HTTPS redirect block in the Pi's local copy of `.htaccess`. This is the block containing `RewriteCond %{HTTPS} !=on` and `RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]`; prefix each line in the block with `#`. Do not publish or commit this local-only change.

## Use and customize plainself

### Articles and versions

Choose **Edit** on an article to write or update it. The editor has buttons for headings, links, images, lists and tables. Common markup includes `**bold**`, `//italic//`, `[[other-article]]` for links and `{{picture.jpg?300}}` for images.

Each save creates a version that admins can compare or restore. The first image in an article is used as its cover. Deleting an article also deletes its history, so keep backups.

### Organize, manage and publish

Admins can reorder articles and manage accounts from the admin panel. Upload images, audio and video through the Media Manager; upload limits depend on the host's PHP settings. Public registration and password reset are disabled.

On the home page, select articles to create a paginated publication, or create one from the full collection in its saved order. Use the browser's print dialog to print or save it as a PDF.

### Change the look (CSS and fonts)

For everyday writing and publishing, you do not need to edit code. To change how plainself looks, edit these CSS files:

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

### Advanced: change page structure and interactions

If you are comfortable with PHP, edit plainself's templates in `lib/tpl/plainself/` to change page structure or add elements. The important frontend templates are:

- `lib/tpl/plainself/main.php` for the reader layout, article views and tabs;
- `lib/tpl/plainself/pages/media.php` and `lib/tpl/plainself/pages/media-detail.php` for media pages;
- `lib/tpl/plainself/pages/publication.php` for the live, paginated publication.

The reader interactions are in `lib/tpl/plainself/js/plainself.js`, separate from DokuWiki's root `script.js`, and are linked from `main.php` and included in the static reader pages. Use vanilla JavaScript for new interactions. To load an additional JS file on reader pages, add a script link inside the `<head>` in `lib/tpl/plainself/main.php`:

```php
<script src="<?php echo tpl_basedir() ?>js/your-script.js" defer></script>
```

For an interaction on one page only, add the script link to that page's PHP template instead. The publication has its own `<head>` in `pages/publication.php`, so a script linked only from `main.php` will not run there.

The exporter copies only assets explicitly listed in `bin/plainself-export.php`. Its existing stylesheets and `js/plainself.js` are included when you rebuild; a new CSS or JS file is not. To include a new file in the static site, add it to the export's asset-copy list and link it in the generated HTML there. Test changes locally, keep a backup, and avoid editing DokuWiki core files or `lib/tpl/dokuwiki/`.

## Publish plainself

### Option A: live PHP site

Visitors can read articles, but only signed-in admins can edit them. Public registration and password reset are disabled. plainself also limits repeated login attempts, but that is only an extra safeguard: HTTPS, updates, strong passwords and correct server settings are still important.

The custom templates and admin features also need to be kept up to date. The security of a live site depends on both the software and the way its host is configured.

#### Before opening the site to visitors

1. Use a PHP host and upload the project securely with SFTP or the provider's secure file manager. Keep PHP and DokuWiki updated.
2. Create the first admin account locally using the steps above, then transfer `conf/users.auth.php` securely to the host. Do not enable first-admin setup on a public server.
3. Activate HTTPS with your provider. The Apache `.htaccess` redirects HTTP to HTTPS if Apache reads it and `mod_rewrite` is enabled. If HTTPS ends at a reverse proxy, comment out the Apache redirect block and configure the redirect at the proxy.
4. Visit the site's `http://` address and confirm it redirects to `https://`.

#### Block the first-admin setup page

After the first admin account exists, uncomment the `RedirectMatch 403 ^/wikiadmin/setup\.php$` rule in the root `.htaccess`. This prevents visitors from opening the first-admin setup page.

#### Check that private files are blocked

Visit these addresses on the real host. Each must show **403 Forbidden** or **404 Not Found**:

- `https://your-site/conf/users.auth.php`
- `https://your-site/conf/local.php`
- `https://your-site/data/pages/start.txt`
- `https://your-site/bin/`
- `https://your-site/inc/`
- `https://your-site/vendor/`
- `https://your-site/install.php`
- `https://your-site/wikiadmin/setup.php`

This is a starting checklist, not a complete audit. Check the actual deployed project for every sensitive folder and file, including account/configuration files, page and media storage, backups, logs, setup tools and version-control files. Test their direct URLs using the correct site prefix: an installation inside `/plainself/` has different URLs from one placed directly in the web root. A denied folder listing is not enough; test a known file inside each sensitive folder too.

Do not assume the rules work just because they worked on another host. Some providers block private paths by default; a self-managed Apache server, such as a Raspberry Pi, may not. If a test shows file contents, a directory listing or a normal page, do not publish the site until access is denied.

> **If you're not technical:** Ask your host or a trusted administrator to check these URLs and confirm HTTPS. If any URL shows file contents, don't leave the site accessible until it is fixed.

#### If DokuWiki says its data folder is missing or inaccessible

On Debian-based hosts such as Raspberry Pi OS, Apache usually runs as `www-data`. The `data/pages` folder may exist but still be inaccessible because of its filesystem permissions. Check the actual path and whether Apache can read and write it:

```bash
namei -l /var/www/html/data/pages
sudo -u www-data sh -c 'test -r /var/www/html/data/pages && echo readable || echo NOT-readable; test -w /var/www/html/data/pages && echo writable || echo NOT-writable'
```

If needed, grant access to the project's `data/` directory only; adjust the path if the project is in a subfolder. Do not use `chmod 777`:

```bash
sudo chown -R www-data:www-data /var/www/html/data
sudo find /var/www/html/data -type d -exec chmod 750 {} +
sudo find /var/www/html/data -type f -exec chmod 640 {} +
```

These are filesystem permissions: they let DokuWiki run as `www-data` and do not by themselves block visitors from requesting files over HTTP. Once the wiki loads, test direct URLs separately and configure Apache's web-access rules below. Conversely, an Apache `403 Forbidden` rule blocks browser requests but does not prevent PHP from accessing files on disk.

#### Make Apache apply the web-access rules

Apache reads `.htaccess` only when overrides are enabled for the project's actual filesystem directory. The root `.htaccess` in plainself requires that support. Add a project-specific block to the active virtual-host configuration or Apache configuration (not to `.htaccess`), using the absolute filesystem path where the project files were uploaded:

```apache
<Directory "/var/www/html">
    AllowOverride All
    Require all granted
</Directory>
```

Replace `/var/www/html` with the directory containing the project files. For example, use `/var/www/html/plainself` if the project is installed in that subfolder. Keep the existing `.htaccess` files in place. Check and reload Apache after changing its configuration:

```bash
sudo apache2ctl configtest
sudo systemctl reload apache2
```

Only reload if the configuration test reports `Syntax OK`. Then repeat the URL checks above. For Nginx or another server, use its equivalent access rules.

If you cannot enable `.htaccess`, configure equivalent deny rules in the Apache virtual host instead. For example, if the project files are directly in `/var/www/html`, add this to the active virtual host or Apache configuration:

```apache
<DirectoryMatch "^/var/www/html/(conf|data|inc|bin|vendor|\.git|\.svn|\.hg)(/|$)">
    Require all denied
</DirectoryMatch>
```

Change the filesystem path prefix to match the actual project location; for `/var/www/html/plainself`, use `/var/www/html/plainself/` before the directory names. This rule protects those directories from direct HTTP requests, but does not block sensitive individual files such as `install.php` or `.git/config`. Keep testing those file URLs too, and add equivalent file-deny rules if needed. PHP can still read and write the directories through the filesystem, so keep the DokuWiki data-directory permissions correct.

Custom actions that change content or settings must remain restricted to admins and validate DokuWiki's security token (CSRF protection). Do not apply a blanket rate limit to every POST request: uploads and article edits can be large or frequent. Keep server-side upload and request-size limits enabled.

> **For non-technical readers:** A certificate alone may not redirect visitors from HTTP to HTTPS. Check that the address changes to `https://`. Also check that the private addresses above do not reveal files.

The account file contains account details and password hashes, not plaintext passwords, but it is still sensitive. HTTPS protects login and session data while it travels between the browser and server; a stored password hash does not replace HTTPS. Never commit a populated `conf/users.auth.php`. If you create an account in a Git checkout, remove the file from Git's index with `git rm --cached conf/users.auth.php`; this leaves the file on your computer. Removing it in a later commit does not erase it from earlier Git history. If a populated account file was already published, change the affected passwords. Do not publish private user data or content you do not have permission to share.

### Option B: static export

Choose a static export if visitors only need to read and you do not want PHP running on the public host. While signed in as an admin, choose **Build static site** in the dashboard or frontend admin bar. Your browser downloads a ZIP containing the read-only site; extract it and upload the extracted files to a static web host. The ZIP is built in a temporary location and does not create or replace `public/`. The PHP ZIP extension must be enabled on the wiki server. Only pages and media that anonymous visitors are allowed to read are included.

For a command-line export without a ZIP download, run this from the project folder. This alternative writes the files to `public/`:

```bash
php bin/plainself-export.php
```

The export includes article pages, media, styles, the paginated publication and local fonts. It does not include editing, login, search or page history. Download a fresh ZIP and upload its extracted files again after changing articles or design.

To preview the export on your computer:

```bash
php -S localhost:8080 -t public
```

## Updates, backups and licenses

Keep PHP, DokuWiki and the host updated. Before updating, back up `conf/`, `data/` and uploaded media. When replacing DokuWiki core files, keep your data and `lib/tpl/plainself/`, then check the home page, an article and the admin panel.

plainself includes and modifies DokuWiki, licensed under GPL version 2; retain the root `COPYING` file and existing notices. The bundled Paged.js library is MIT-licensed; retain `lib/tpl/plainself/publication/LICENSE.md`. Your own articles and media are separate from the software licenses.

## Developer and maintainer notes

### Where to change styles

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

### Pagination defaults

The home page shows six articles per page; the media list shows 24 files per page. Change these values in `lib/tpl/plainself/main.php` and `lib/tpl/plainself/pages/media.php`.

### How login throttling works

The custom plugin in `lib/plugins/plainselfratelimit/` blocks an IP for 15 minutes after 10 failed attempts within 15 minutes. A successful login clears that IP's counter. This limit is per IP, so people sharing a network may share the limit.

The plugin stores hashed client-IP identifiers and attempt state in `data/meta/plainself_login_rate_limit.json`. Client IP detection follows DokuWiki's proxy settings; only configure trusted proxies that you control, or the plugin may see the proxy address instead of each visitor's address.

For maintainers: `action.php` hooks into `AUTH_LOGIN_CHECK`; `plugin.info.txt` registers the plugin, and `lang/en/lang.php` contains its user-facing message. `MAX_ATTEMPTS` and `WINDOW_SECONDS` in `action.php` control the threshold and time window. Keep `data/` protected and writable by PHP.

Do not change `lib/tpl/dokuwiki/`; it is DokuWiki’s standard template and is used by the admin editor.
