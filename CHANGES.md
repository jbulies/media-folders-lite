# Changes

To upgrade, update the plugin from the **Plugins** screen in WordPress, or replace the plugin folder. Your folders, folder labels and files are kept.

The short version of this list is in [readme.txt](readme.txt), which WordPress.org shows on the plugin page.

## 1.2.0 (not released yet)

- **Folder selector where you upload.** The selector is now inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text), right below the *Upload* and *Media Library* buttons. It also appears in the blocks that draw their own placeholder (Image, Video, Featured Image, Site Logo). The same selector stays in the *Upload files* tab of the media window and in *Media > Add New*, and all of them always show the same folder.
- **No more cookie.** The chosen folder is sent as the `mediafolders_folder` field with each upload: the multi-file uploader, the browser uploader, the block editor (through the REST API) and REST clients (in the URL). Uploads without this field (other plugins, imports, the Customizer) always use the default WordPress location. Before, the cookie could send them to the last chosen folder.
- **Last folder remembered for each user.** It is saved as a user preference (user meta `mediafolders_last_folder`) and preselected in every selector, on any device and browser. The folder kept in the 1.1.0 cookie is moved to the preference once, and the cookie is deleted.
- **New: folder filter in the list view** of the Media Library, next to the type and date filters.
- Removed the block editor sidebar panel, its pop-up and the inline JavaScript of the admin screens: the selector is now where you upload.
- **Fix:** since WordPress 7.0 the folder filter was hidden in the media window (the filter bar became a two-column grid and a third filter was cut off), and the plugin styles squeezed the WordPress filters there. The folder filter now has its own *Filter by folder* label and takes one more column. The previous layout rules are only used with WordPress 6.9 and earlier.
- **Fix:** folders with similar names shared one label in the Media Library, because WordPress looks labels up by slug: "Default" and "- Default", "People Smiling" and "People/Smiling", "Docs" and "docs". Each folder now gets the label with its exact name. Files labeled before this version are not changed.
- **Fix:** folder names with `#` or `%` created file URLs that did not work. These characters, and `{ }`, are now removed when the folders are saved.
- **Security:** in the media window the folder selector is part of a JavaScript template, where `{{ }}` runs code. A folder name with `{{ }}` (which only users who can manage options can set) could run JavaScript for anyone who opened the media window. Braces are now always printed as text.
- Removed the rating request from the footer of *Settings > Media*, a WordPress screen. The rating link stays in the *Plugins* screen.
- The folder selector of the media blocks is styled like the block editor controls (the editor canvas is an iframe without the admin styles). Like the *Upload* and *Media Library* buttons, it is hidden when the block is not selected and its placeholder shows an illustration (WordPress 7.x); a new `assets/css/editor.css` is loaded in the editor with `enqueue_block_assets`.
- New screenshots, banner (with the "Upload files to a custom folders" typo fixed) and README.
- Deleting the plugin also removes the last folder saved for each user.
- Coding standards and accessibility: method visibility, labels linked to their fields, `rel="noopener noreferrer"` on external links, current notice classes. Removed unused constants (`MEDIAFOLDERS_PLUGIN_FILE_NAME`, `MEDIAFOLDERS_TEXT_DOMAIN`, `MEDIAFOLDERS_PLUGIN_NAME`).
- New text: *Filter by folder*. Spanish translation updated.
- License: GNU GPL v3 or later (before: GPL v3). Added the `LICENSE` file.
- Tested with WordPress 6.0 and 7.2 (PHP 8.3).

## 1.1.0 (2026-12-14)

- Tested with WordPress 7.2 and PHP 8.3. Requires WordPress 6.0 and PHP 8.0.
- **Fix:** files uploaded through the REST API as raw data (mobile apps, external tools) were stored in the default location but labeled with the selected folder. The folder label now always comes from the real location of the file.
- **Fix:** folder names with commas or special characters could create wrong folder labels or break the folder selection.
- **Fix:** on translated sites the "- Default" label was never moved to its translation (the query did not find the files).
- Folder names are cleaned when saved, and `..` can no longer be used to point outside the uploads folder.
- Block editor sidebar panel updated to the current WordPress API (no more deprecation notice).
- The folder pop-up is only loaded in the block editor, and unused folder labels are cleaned when files are deleted instead of on every admin page.
- Security and coding standards: escaped output, literal text domain, WordPress file system functions, script versions, prefixed names. Plugin Check: 0 errors.
- New `uninstall.php`: deleting the plugin removes its settings and folder labels from the database. Files and folders are never deleted.
- Restored `readme.txt`. Removed the broken donation link and the Instagram author link.

## 1.0.2 (2022-06-01)

- Bug fixes.
- Added plugin action links.

## 1.0.1 (2022-06-01)

- Bug fixes.
- Added folder picker in the block editor sidebar.
- Compatible with WordPress 6.0.

## 1.0.0 (2022-05-29)

- First version published on WordPress.org.
