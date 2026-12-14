=== Media Folders Lite ===
Contributors: jbulies
Tags: media, folders, upload, media library, upload directory
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Upload files to real folders inside wp-content/uploads and filter the Media Library by folder.

== Description ==

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a **real folder** of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

= Features =

* Define your folders (and subfolders) in **Settings > Media**. They are created on the server automatically.
* Choose the folder before uploading, in **Media > Add New** or from the block editor sidebar.
* The original file and all its generated image sizes are stored together in the chosen folder.
* Filter attachments by folder in the Media Library, and see each file's folder in the list view.
* Works with uploads from the Media Library, the block editor and the REST API, including the client-side media processing introduced in WordPress 7.1.

= What it does not do =

* It does not move files that are already uploaded. Moving files changes their URLs and can break links in your content, so the folder is chosen once, at upload time.
* Files uploaded without choosing a folder keep the default WordPress location (for example, year and month folders).

== Installation ==

1. Upload the plugin files to the **/wp-content/plugins/media-folders-lite** folder, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the **Plugins** screen in WordPress.
1. Use the **Settings > Media** screen to set up your folders, one per line.

== Frequently Asked Questions ==

= Can I create subfolders? =

Yes. Write the path with a slash, for example `People/Smiling`. Each line is one folder.

= Can I filter my attachments by folders? =

Yes, in the Media Library (grid and list views) and in the media window of the editor.

= Can I move my attachments? =

No. The folder is assigned when the file is uploaded. This keeps every existing URL working.

= What happens if I deactivate the plugin? =

Nothing breaks. Your files stay in their folders and their URLs keep working. New uploads go back to the default WordPress location.

= Which characters can I use in folder names? =

Letters (including accents), numbers, spaces, dashes and slashes for subfolders. Characters that are not valid in folder names or URLs (such as `< > : " | ? * , ;`) and `..` are removed when you save.

== Screenshots ==

1. Media Folders Lite - Settings
2. Media Folders Lite - Upload
3. Media Folders Lite - Filter
4. Media Folders Lite - Gutenberg Sidebar
5. Media Folders Lite - Pop-up

== Changelog ==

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

= 1.1.0 =
Compatibility with WordPress 7.2, a fix for uploads made through the REST API, and safer folder names.
