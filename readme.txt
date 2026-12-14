=== Media Folders Lite ===
Contributors: jbulies
Tags: media, folders, upload, media library, upload directory
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.2.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Upload files to real folders inside wp-content/uploads and filter the Media Library by folder.

== Description ==

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a **real folder** of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

= Features =

* Define your folders (and subfolders) in **Settings > Media**. They are created on the server automatically.
* Choose the folder right where you upload: below the upload button in **Media > Add New**, in the **Upload files** tab of the media window, and inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text).
* The last folder you chose is remembered for your user and preselected everywhere, on any device.
* The original file and all its generated image sizes are stored together in the chosen folder.
* Filter attachments by folder in the Media Library (grid and list views) and in the media window, and see each file's folder in the list view.
* Works with uploads from the Media Library, the block editor and the REST API, including the client-side media processing introduced in WordPress 7.1.

= What it does not do =

* It does not move files that are already uploaded. Moving files changes their URLs and can break links in your content, so the folder is chosen once, at upload time.
* Files uploaded without choosing a folder keep the default WordPress location (for example, year and month folders).
* It never changes where other plugins, imports or the Customizer save their files: only uploads made with a folder selector go to a custom folder.

== Installation ==

1. Upload the plugin files to the **/wp-content/plugins/media-folders-lite** folder, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the **Plugins** screen in WordPress.
1. Use the **Settings > Media** screen to set up your folders, one per line.

== Frequently Asked Questions ==

= Can I create subfolders? =

Yes. Write the path with a slash, for example `People/Smiling`. Each line is one folder.

= Can I filter my attachments by folders? =

Yes, in the Media Library (grid and list views) and in the media window of the editor. The list view also shows the folder of each file in its own column.

= Can I move my attachments? =

No. The folder is assigned when the file is uploaded. This keeps every existing URL working.

= What happens if I deactivate the plugin? =

Nothing breaks. Your files stay in their folders and their URLs keep working. New uploads go back to the default WordPress location.

= Which characters can I use in folder names? =

Letters (including accents), numbers, spaces, dashes and slashes for subfolders. Characters that are not valid in folder names or that break file URLs (`< > : " | ? * , ; # % { }`) and `..` are removed when you save.

== Screenshots ==

1. Folder selector inside the Image block of the block editor, right below the Upload and Media Library buttons.
2. Folder selector in the Upload files tab of the media window.
3. Folder selector in Media > Add New.
4. Media Library grid filtered by folder.
5. Media Library list view with the folder filter and the Folder column.
6. Your folders, one per line, in Settings > Media.

== Changelog ==

= 1.2.0 =
* New: the folder selector is now inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text), right below the Upload and Media Library buttons.
* New: the folder selector of the media window and Media > Add New always shows the folder that will be used.
* The last folder chosen is now saved for each user (instead of a browser cookie), so it is the same on every device and browser.
* The chosen folder is now sent with each upload. Uploads made by other plugins, imports or the Customizer are no longer redirected to the last chosen folder.
* Removed the block editor sidebar panel and its pop-up: the selector is now where you upload.
* Removed inline JavaScript from the admin screens.
* Fixed: since WordPress 7.0 the folder filter was hidden in the media window, and the plugin styles squeezed the WordPress filters there. The folder filter now has its own "Filter by folder" label, like the WordPress filters.
* Fixed: folders with similar names (for example "Default" and "- Default", or "People Smiling" and "People/Smiling") shared one label in the Media Library.
* Fixed: folder names with # or % created file URLs that did not work. These characters, and { }, are now removed when the folders are saved.
* Security: folder names are always printed as text in the media window.
* New: folder filter in the list view of the Media Library, next to the type and date filters.
* Coding standards and accessibility improvements.
* The folder selector of the media blocks now looks like the other block editor controls, and it hides with the block buttons when the block is not selected.
* License: GPLv3 or later (before: GPLv3).
* Removed the rating request from the footer of Settings > Media (a WordPress screen). The rating link stays in the Plugins screen.
* Tested with WordPress 6.0 and 7.2.

= 1.1.0 =
* Tested with WordPress 7.2 and PHP 8.3.
* Fixed: files uploaded through the REST API as raw data (mobile apps, external tools) were stored in the default location but labeled with the selected folder. The folder label now always matches the real location of the file.
* Fixed: folder names with commas or special characters could create wrong folder labels or break the folder selection.
* Folder names are now cleaned when saved, and ".." can no longer be used.
* Block editor sidebar panel updated to the current WordPress API (no more deprecation notice).
* The folder pop-up is only loaded in the block editor, and unused folder labels are cleaned when files are deleted instead of on every admin page.
* Security and coding standards improvements (escaping, translations, file system functions, script versions).
* Plugin data (settings and folder labels) is removed from the database when the plugin is deleted. Your files and folders are never deleted.
* Removed the broken donation link.

= 1.0.2 =
* Bug fixes.
* Added plugin action links.

= 1.0.1 =
* Bug fixes.
* Added folder picker in Gutenberg sidebar.
* Compatible with WordPress 6.0

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
The folder selector is now inside the media blocks of the editor and the last folder chosen is remembered for your user.

= 1.1.0 =
Compatibility with WordPress 7.2, a fix for uploads made through the REST API, and safer folder names.
