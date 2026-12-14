# Media Folders Lite

Upload files to real folders inside `wp-content/uploads` and filter the WordPress Media Library by folder.

| | |
|---|---|
| WordPress plugin | [wordpress.org/plugins/media-folders-lite](https://wordpress.org/plugins/media-folders-lite/) |
| Version | 1.2.0 |
| Requires WordPress | 6.0 or later (tested up to 7.2) |
| Requires PHP | 8.0 or later |
| License | GPLv3 or later |

## Why

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a real folder of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

## Features

* Define your folders (and subfolders) in **Settings > Media**. They are created on the server automatically.
* Choose the folder right where you upload: below the upload button in **Media > Add New**, in the **Upload files** tab of the media window, and inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text).
* The last folder you chose is remembered for your user and preselected everywhere, on any device.
* The original file and all its generated image sizes are stored together in the chosen folder.
* Filter attachments by folder in the Media Library (grid and list views) and in the media window, and see each file's folder in the list view.
* Works with uploads from the Media Library, the block editor and the REST API, including the client-side media processing introduced in WordPress 7.1.

## What it does not do

* It does not move files that are already uploaded. Moving files changes their URLs and can break links in your content, so the folder is chosen once, at upload time.
* Files uploaded without choosing a folder keep the default WordPress location (for example, year and month folders).
* It never changes where other plugins, imports or the Customizer save their files: only uploads made with a folder selector go to a custom folder.

## Installation

1. Install the plugin from the **Plugins** screen in WordPress, or upload the plugin files to `/wp-content/plugins/media-folders-lite`.
2. Activate the plugin.
3. Use the **Settings > Media** screen to set up your folders, one per line.

## Frequently asked questions

**Can I create subfolders?**
Yes. Write the path with a slash, for example `People/Smiling`. Each line is one folder.

**Can I move my attachments?**
No. The folder is assigned when the file is uploaded. This keeps every existing URL working.

**What happens if I deactivate the plugin?**
Nothing breaks. Your files stay in their folders and their URLs keep working. New uploads go back to the default WordPress location.

**Which characters can I use in folder names?**
Letters (including accents), numbers, spaces, dashes and slashes for subfolders. Characters that are not valid in folder names or that break file URLs (`< > : " | ? * , ; # % { }`) and `..` are removed when you save.

## Changelog

See [CHANGES.md](CHANGES.md).

## How to cite

If you use Media Folders Lite in academic work, please cite it using the metadata in [CITATION.cff](CITATION.cff). GitHub shows them under *Cite this repository*.

<p align="center"><sub>License GNU GPL v3 or later · Developed by jbulies</sub></p>
