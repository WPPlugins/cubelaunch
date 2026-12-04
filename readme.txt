=== CubeLaunch ===
Contributors: digibrief
Tags: 3d, webgl, coming soon, block, shortcode
Donate link: https://paypal.me/digibrief
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed interactive, rotatable, pinch and zoom 3D cubes or pyramids with custom faces via Gutenberg blocks, shortcodes, or a site-wide Coming Soon page.


== Description ==

Bored of static content? CubeLaunch lets you embed interactive 3D **cubes** and **pyramids** powered by WebGL—via a Gutenberg block, a shortcode, or a site‑wide “Coming Soon” overlay.

**Key features**
* **Interactive 3D**: drag to spin (X/Y) with inertia; pinch to zoom on touch devices.
* **Cubes & pyramids** with **custom faces** (images from the Media Library; built‑in 1:1 cropper).
* **Gutenberg block** with **Small / Medium / Large** presets + optional background‑color override.
* **Shortcode** to embed anywhere shortcodes are supported.
* **Mobile‑friendly scrolling**: on phones we add slim, invisible “scroll rails” around the canvas so the page still scrolls naturally even when the cube is under your thumb (side rails via CSS; top/bottom rails via a tiny JS helper). All adjustable via CSS variables.
* **Coming Soon overlay** (optional): a full‑page teaser with your shape, copy and a form (shortcodes/HTML).

**Quick mobile tips**
- Want smaller cubes on phones? Set `--cl-mobile-size` per instance (or change the global defaults in `:root`).
- Want easier scrolling near the cube? We already add invisible “rails” on phones. Tweak `--cl-rail-width` (sides) and `--cl-rail-height` (top/bottom). Set them to `0` to disable.  
**Note:** Mobile “rails” affect embedded cubes (Block/Shortcode), **not** the Coming Soon overlay.


**Why Choose CubeLaunch?**

Whether you're looking to create a unique product highlight, an engaging call-to-action, or simply add a touch of interactive flair to your website, CubeLaunch provides an easy-to-use solution. Its "Coming Soon" mode is perfect for building anticipation and capturing leads before your full site goes live. Ideal for portfolios, digital agencies, product launches, or any site wanting to make a memorable first impression.

**CubeLaunch Pro (optional)**
Unlock extras when you need them:
* Video textures for dynamic faces
* Stocks & crypto charts on faces (auto‑updating)
* Clickable face URLs to link to products or pages
* Texture rotation options
* Optional Z‑axis spin

**See it in action →** <strong><a href="https://digibrief.com">DigiBrief.com</a></strong>

== Installation ==

1. **Automatic**: Plugins → Add New → search “CubeLaunch” → Install → Activate.
2. **Manual**: Upload the `cubelaunch.zip` via Plugins → Add New → Upload Plugin.

== Basic Usage ==

**A) Coming Soon overlay**
- Admin → **CubeLaunch → Coming Soon Settings**.
- Configure the shape + faces, text, and (optionally) a signup form (shortcode or HTML).
- Enable the overlay. Visitors who aren’t logged in will see your Coming Soon page.

**B) Gutenberg Block - Reusable shapes (CPT) for Posts & Pages**
- Admin → **CubeLaunch → Shapes for Pages & Posts** → **Add New Shape Configuration**.
- Choose Cube or Pyramid, set faces/background, Publish.
- In the block editor, search for and insert the **“CubeLaunch Shape”** block and pick your saved configuration.
- Adjust “Small / Medium / Large” in block settings.

**C) Shortcodes**
- On the same Shapes for Pages & Posts screen, each saved shape shows a shortcode you can paste into page builders, widgets, or classic editor.
- Example (paste **literally**):
  <pre><code>[cubelaunch_shape id="123"]</code></pre>
- You can add your own class for per‑instance CSS:
  <pre><code>[cubelaunch_shape id="123" class="my-promo-cube"]</code></pre>

== Frequently Asked Questions ==

= What image sizes work best for the faces? =

Square images generally work best, especially for cube faces. For pyramid sides, the image will be masked into a triangle. We recommend images around 512x512 pixels to 1024x1024 pixels for a good balance of quality and performance. The built-in cropper helps you get a 1:1 aspect ratio.

= How do I size cubes on mobile? =

We ship CSS variables so you can tune sizes without `!important`.

**Defaults** (affect embedded cubes only, not Coming Soon):
<pre><code>:root{
  --cl-mobile-size-default: 85vw;  /* shortcodes & blocks with no preset */
  --cl-mobile-size-small:   70vw;
  --cl-mobile-size-medium:  85vw;
  --cl-mobile-size-large:   90vw;
  --cl-rail-width:          20%;   /* left/right rails (each side) */
  --cl-rail-height:         16%;   /* top/bottom rails (each edge) */
}</code></pre>

**Change all cubes** (Appearance → Customize → Additional CSS):
<pre><code>:root{
  --cl-mobile-size-default: 78vw;
  --cl-mobile-size-medium:  78vw;
}</code></pre>

**Change just one cube** (add a class, then override the var):
- Block → select the block → Advanced → Additional CSS class(es): `my-promo-cube`
- Shortcode (paste literally):
  <pre><code>[cubelaunch_shape id="123" class="my-promo-cube"]</code></pre>
- CSS:
  <pre><code>@media (max-width:600px){
  .my-promo-cube{ --cl-mobile-size: 75vw; }
}</code></pre>

= What are “scroll rails”? Can I disable them? =

On small screens we add slim, invisible strips around the canvas so vertical scrolling remains easy even when your finger starts on the cube.

- **Side rails (left/right)** are pseudo‑elements (CSS).
- **Top/bottom rails** are tiny overlay elements added by a small JS helper.

**Per instance:**
<pre><code>@media (max-width:600px){
  .my-promo-cube{
    --cl-rail-width:  0;   /* disable side rails */
    --cl-rail-height: 0;   /* disable top/bottom rails */
  }
}</code></pre>

**Shipped opt‑out classes** (add to the wrapper):
- `cl-rails-off` → turns off both
- `cl-rails-x-off` → turns off side rails only
- `cl-rails-y-off` → turns off top/bottom rails only

= Can I place a class on a shortcode? =

Yes (paste literally):
<pre><code>[cubelaunch_shape id="123" class="homepage-hero"]</code></pre>

= Can developers change the defaults in PHP? =

Use the `cubelaunch_mobile_css` filter to alter the values we inject:

<pre><code>add_filter( 'cubelaunch_mobile_css', function( $args ){
  $args['sizes']['default'] = '82vw';
  $args['sizes']['small']   = '68vw';
  $args['sizes']['medium']  = '82vw';
  $args['sizes']['large']   = '92vw';
  $args['rail_width']       = '18%'; // side rails
  $args['rail_height']      = '12%'; // top/bottom rails
  // $args['breakpoint']     = 640;  // optional
  // $args['enable_rails_x'] = true; // optional (side rails)
  // $args['enable_rails_y'] = true; // optional (top/bottom rails)
  return $args;
});</code></pre>

= Can I use videos or charts on the faces? =

Image textures are supported in this free version. Video textures, auto-updating stock/crypto charts on faces, clickable URLs, and texture rotation are premium features available in **CubeLaunch Pro**.

= How do I add a subscription form to the "Coming Soon" page? =

In the `CubeLaunch` > `Coming Soon Settings`, there's a field for "Subscription Form Integration". You can paste a shortcode from your favorite forms plugin (like Contact Form 7, Gravity Forms, WPForms) or HTML embed code from services like Mailchimp or ConvertKit.

= Is the plugin responsive? =

Yes. Desktop sizing uses vmin presets; on small screens we switch to CSS‑variable widths (above). You can override them per instance.

= Will CubeLaunch slow down my website? =

No, CubeLaunch doesn’t touch your server. Each shape is rendered in the visitor’s browser with WebGL, so the only performance factors are the viewer’s device and how big the images/videos you give it are.

= What are the browser requirements? =

CubeLaunch uses WebGL for rendering the 3D shapes. Most modern desktop and mobile browsers support WebGL. If WebGL is not supported or disabled, a fallback message will be displayed. The admin interface requires a modern browser (no Internet Explorer 11 support).

= Where can I get support? =

For support with the free version of CubeLaunch, please use the support forum on the WordPress.org plugin page.

== Screenshots ==
1. screenshot-1.png – Configuring the “Coming Soon” page with a 3D pyramid.
2. screenshot-2.png – Adding and customizing a CubeLaunch Shape block in the editor.
3. screenshot-3.png – Rendered interactive 3D shapes on the front-end.

== Changelog ==

= 1.0.4 =
* Update: Added compatibility with WordPress 7.1 and updated block metadata to Block API v3.
* Update: Raised the minimum supported WordPress version to 6.6.
* Update: Upgraded Cropper.js to 1.7.0 and gl-matrix to 3.4.4.
* Improvement: Improved the image cropper layout and usability on phones.
* Improvement: Restores the settings-page scroll position after saving cropped media.
* Improvement: Added additional Save Changes button near the top of the Coming Soon settings page.
* Improvement: Reworked Coming Soon request handling, redirects, REST access, robots and sitemap behaviour.
* Improvement: Added a configurable browser/search title suffix for Coming Soon mode.
* Fix: Improved settings sanitization and partial-form saving so unrelated CubeLaunch settings are preserved.
* Fix: Improved compatibility when Core and Pro are updated in different orders.
* Security/Standards: Hardened request handling and sanitization and resolved all Core Plugin Check warnings.

= 1.0.3 =
* Update: Confirmed compatibility with WordPress 6.9.
* Security/Standards: Replaced direct $_POST access with filter_input() and improved sanitization to comply with Plugin Check.
* Standards: Prefixed global-scope variables in template and uninstall files to prevent potential conflicts.

= 1.0.2 =
* Fix: Eliminated black halo/“shadow” around PNG/WebP textures with transparency on WebGL shapes. 
  The fragment shader now composites the sampled texel **over white** using its alpha 
  (`mix(vec3(1.0), texel.rgb, texel.a)`) instead of branching on `alpha == 0.0`. 
  This prevents black-matte bleed from straight/lossy alpha during filtering/mipmapping.

= 1.0.1 =
* Fix: Elementor placeholder visibility.

= 1.0.0 =
* Initial release.


== Third Party Libraries ==

This plugin incorporates the following third-party libraries. We are grateful to their developers for making their work available.

*   **glMatrix**
    *   Source: Official gl-matrix 3.4.4 npm package, https://registry.npmjs.org/gl-matrix/-/gl-matrix-3.4.4.tgz (bundled locally in `/vendor/js/`)
    *   License: MIT License
    *   License URI: https://github.com/toji/gl-matrix/blob/master/LICENSE.md
    *   Copyright (c) 2015-2025, Brandon Jones, Colin MacKenzie IV.

*   **Cropper.js**
    *   Source: Official Cropper.js 1.7.0 npm package, https://registry.npmjs.org/cropperjs/-/cropperjs-1.7.0.tgz (bundled locally in `/vendor/js/` and `/vendor/css/`)
    *   License: MIT License
    *   License URI: https://github.com/fengyuanchen/cropperjs/blob/v1.7.0/LICENSE
    *   Copyright (c) 2015-present Chen Fengyuan