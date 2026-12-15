=== Media Folders Lite ===
Contributors: jbulies
Tags: media, folders, upload, media library, upload directory
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Upload files to real folders inside wp-content/uploads and filter the Media Library by folder.

== Description ==

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a **real folder** of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

= Features =

* Choose the folder right where you upload: in **Media > Add New**, in the **Upload files** tab of the media window, and inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text).
* Your folders appear as a **tree**, with subfolders inside their folders. With many folders, a search box finds them by name, with or without accents. It works with the keyboard and screen readers.
* **Create folders where you upload** with **New folder**: write a name, choose which folder it goes inside, and it is created on the server and selected. Choose who can do it in **Settings > Media**: administrators (default), editors, or anyone who can upload files.
* Or write all your folders at once in **Settings > Media**, one per line. They are created on the server automatically.
* The last folder you chose is remembered for your user and preselected everywhere, on any device.
* The original file and all its generated image sizes are stored together in the chosen folder.
* **Filter the Media Library by folder** (grid and list views) and in the media window. The filter shows your folders as a tree with the number of files, and a folder shows the files of its subfolders too. The list view also has a *Folder* column.
* Files uploaded before you installed the plugin, or while it was inactive, get their folder label automatically, in the background.
* Works with uploads from the Media Library, the block editor and the REST API, including the client-side media processing introduced in WordPress 7.1.

= What it does not do =

* It does not move files that are already uploaded. Moving files changes their URLs and can break links in your content, so the folder is chosen once, at upload time.
* Files uploaded without choosing a folder keep the default WordPress location (for example, year and month folders).
* It never changes where other plugins, imports or the Customizer save their files: only uploads made with a folder selector go to a custom folder.

== Installation ==

1. Upload the plugin files to the **/wp-content/plugins/media-folders-lite** folder, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the **Plugins** screen in WordPress.
1. Create your folders with **New folder** in the folder selector, or write them in **Settings > Media**, one per line.

== Frequently Asked Questions ==

= Can I create subfolders? =

Yes, as many levels as you need. With **New folder**, choose the folder it goes inside in *Inside*. In **Settings > Media**, write the path with a slash, for example `People/Smiling`.

= Who can create folders? =

By default, only administrators. In **Settings > Media** you can let editors, or anyone who can upload files, create folders with **New folder**. Only administrators can rename or remove folders, in **Settings > Media**.

= Can I filter my attachments by folders? =

Yes, in the Media Library (grid and list views) and in the media window of the editor. Choosing a folder also shows the files of its subfolders. The list view also shows the folder of each file in its own column.

= I installed the plugin on a site with files. Can I filter them? =

Yes. They get the *- Default* label in the background, a few minutes after you activate the plugin. Files that are already in one of your folders get the label of that folder.

= Can I move my attachments? =

No. The folder is assigned when the file is uploaded. This keeps every existing URL working.

= What happens if I deactivate the plugin? =

Nothing breaks. Your files stay in their folders and their URLs keep working. New uploads go back to the default WordPress location.

= Which characters can I use in folder names? =

Letters (including accents), numbers, spaces, dashes and slashes for subfolders. Characters that are not valid in folder names or that break file URLs (`< > : " | ? * , ; # % { }`) and `..` are removed when you save.

== Screenshots ==

1. Folder selector inside the Image block of the block editor: your folders as a tree.
2. New folder in the Upload files tab of the media window: choose where it goes and see its real path.
3. Folder selector in Media > Add New.
4. Media Library grid filtered by folder: the Flowers folder also shows its Close-ups subfolder.
5. Media Library list view with the folder filter, the number of files and the Folder column.
6. Settings > Media: your folders, one per line, and who can create folders.

== Changelog ==

= 1.3.0 =
* New: the folder selector shows your folders as a tree, with search (from 8 folders), keyboard navigation and screen reader support.
* New: create folders right where you upload with "New folder", inside any folder, as many levels deep as you need.
* New: "Who can create folders" setting in Settings > Media: administrators (default), editors and administrators, or anyone who can upload files.
* New: parent folders can be chosen too. With "Docs/Minutes/2026" in your list, you can also upload to "Docs" and "Docs/Minutes".
* New: the folder filter shows your folders as a tree with the number of files, and choosing a folder also shows the files of its subfolders.
* New: files uploaded before installing the plugin, while it was inactive, or before deleting and installing it again get their folder label automatically, in the background.
* Spanish translation now uses the same words as the translations of WordPress.org ("- Por defecto", "carpeta").
* Tested with WordPress 6.0 and 7.2.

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

= 1.3.0 =
Your folders as a tree, a "New folder" button where you upload, and a folder filter that includes subfolders.

= 1.2.0 =
The folder selector is now inside the media blocks of the editor and the last folder chosen is remembered for your user.

= 1.1.0 =
Compatibility with WordPress 7.2, a fix for uploads made through the REST API, and safer folder names.
