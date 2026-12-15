# Changes

To upgrade, update the plugin from the **Plugins** screen in WordPress, or replace the plugin folder. Your folders, folder labels and files are kept.

The short version of this list is in [readme.txt](readme.txt), which WordPress.org shows on the plugin page.

## 1.3.0 (2026-12-15)

- **Folder tree.** The folder selector is now a button that opens a panel below it, in the page (not over it, so it works the same inside the media window and the editor blocks). Folders are shown as a tree, and the branch of the chosen folder opens by itself. From 8 folders on, a search box finds folders by name, ignoring accents and letter case (by path if the search has a `/`). Full keyboard support (arrows, Home, End, Enter, Escape; Escape only closes the panel, never the media window) and ARIA tree roles for screen readers. The same selector is used in *Media > Add New*, the *Upload files* tab of the media window and the media blocks of the editor. The plain `<select>` stays in the page and comes back if the selector cannot load (`assets/css/picker.css` not applied), so uploads to folders always work.
- **New folder.** Create a folder from the selector: choose where it goes in *Inside* (the main uploads folder or any folder), write a name and see its real path before creating it. The folder is created on the server, added to the list of *Settings > Media* right after its parent folder and its subfolders, and selected in every selector of the page. To create folders inside folders, create them one level at a time: the form stays ready for the next one. Names are cleaned with the same rules as the settings. Slashes are not allowed in the name (the place is chosen in *Inside*), nor names that only differ in letter case or in the way accents are stored from an existing folder, nor paths longer than 120 characters. If the server does not allow creating the folder, it is not added to the list. New REST route: `POST /media-folders-lite/v1/folders`.
- **Who can create folders.** New setting in *Settings > Media*: administrators (`manage_options`, the default, as in previous versions where folders were only defined in the settings), editors and administrators (`edit_others_posts`), or anyone who can upload files (`upload_files`). Folders are still renamed and removed only in *Settings > Media*.
- **Parent folders can be chosen.** Saving `Docs/Minutes/2026` creates `Docs` and `Docs/Minutes` on the server too; now files can also be uploaded to them and they get their own label. The folder list is not changed. Lists saved by old versions with `..` or empty parts do not make any parent folder valid.
- **Folder filter as a tree.** In the grid and list views and in the media window, the folder filter shows subfolders indented, in the order of your list, with the number of files. Choosing a folder also shows the files of its subfolders, like categories in WordPress. A folder without files of its own is listed when one of its subfolders has files. Empty folders are still hidden. Old links to the list view filtered by folder keep working.
- **Existing files get their folder label.** Labels were only given at upload time, so files uploaded before installing the plugin, while it was inactive, or before deleting and installing it again had no label and did not appear in the folder filter. Now they are labeled in the background (WP-Cron, batches of 200 files), when the plugin is activated, when the folder list changes, and once after updating. Files labeled *- Default* get the label of their folder when files can now be uploaded to it. A folder label is never removed or changed, and files and URLs are never touched. If WP-Cron does not run on the site, a short batch runs on each visit of an administrator. A notice in the Media Library shows that it is working.
- Spanish translation aligned with the translations of WordPress.org, which sites use first: "- Por defecto", "carpeta" (before: "- Predeterminado", "directorio"). New texts translated. Files labeled "- Predeterminado" by earlier versions (sites without the WordPress.org language pack) count as "- Por defecto": one option in the folder filter.
- The "Developed by" line now closes the plugin section of *Settings > Media*, after the new setting.
- Deleting the plugin also removes the new setting, the labeling state and its scheduled task. Deactivating it removes the scheduled task.
- New screenshots and README.
- Tested with WordPress 6.0 and 7.2 (PHP 8.3).

## 1.2.0 (2026-12-14)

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
