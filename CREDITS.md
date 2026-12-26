# Credits and Third-Party Notices

Sports League Platform's own PHP code and documentation are released under the MIT License (see `LICENSE`).
The following third-party works are bundled or adapted in this repository and remain under their respective licenses.

## Front-end landing theme

- **Road Trip** by TEMPLATED (templated.co) — released for free under the Creative Commons Attribution 3.0 Unported license.
  - Files: `assets/css/main.css`, `assets/js/main.js`, `assets/js/jquery.scrollex.min.js`, `assets/js/jquery.scrolly.min.js`, `assets/js/skel.min.js`, `assets/js/util.js`
  - License text: `licenses/CC-BY-3.0.txt`
  - Changes: removed the remote Google Fonts import, replaced section background photos with CSS gradients, added `css/public.css` and accessibility/styling tweaks.
- **Images from the original template package**: `images/banner5.jpg` (a credited Unsplash photo from the template package; see `licenses/CREDITS-template-images.txt`).
  - The template's original credit list is preserved verbatim. Verify individual photo attributions before commercial use.

## Admin dashboard theme

- **Bootstrap 4 Admin Template** by Bootstrapious (bootstrapious.com/p/admin-template).
  - Files: `css/style.default.css`, `css/bootstrap.min.css`, `images/user.jpg`, `img/bg.jpg`, `img/favicon.ico`.
  - The footer attribution to Bootstrapious is retained in `includes/footer.php` as required by the template's license terms.

## JavaScript libraries

- **jQuery v1.11.3** — (c) jQuery Foundation, Inc. — MIT License (`assets/js/jquery.min.js`).
- **Bootstrap v4.0.0-alpha.6 CSS** — (c) Twitter, Inc. — MIT License (`css/bootstrap.min.css`). Only the stylesheet is bundled; the Bootstrap jQuery plugin file is not required by this application.

## Icons and fonts

- **Font Awesome 4.7.0** by Dave Gandy — Fonts: SIL OFL 1.1; CSS: MIT License (`assets/css/font-awesome.min.css`, `assets/fonts/*`).

## Removed third-party assets

The following items from the source archive were removed and are **not** part of this repository:

- Sports photography with unclear licensing and visible commercial brands (former section banners).
- A third-party bundled code archive under `cgi-bin/` and its demo HTML pages.
- Remote chat widgets, remote font/icon CDNs, analytics spreadsheet scripts and other hard-coded third-party integrations.

## Icons in the admin menu

Font Awesome 4.7 icon classes (`fa fa-*`) are used through the bundled Font Awesome stylesheet; no remote icon fonts are loaded.
