<div align="center">

<img src="docs/img/icon.png" alt="" width="96" />

# Media Folders Lite

Upload files to **real folders** on your server, chosen right where you upload, and filter the WordPress Media Library by folder.

<a href="https://wordpress.org/plugins/media-folders-lite/"><img alt="WordPress.org version" src="https://img.shields.io/wordpress/plugin/v/media-folders-lite?logo=wordpress&label=WordPress.org&color=3858e9"></a> <img alt="Tested up to" src="https://img.shields.io/wordpress/plugin/tested/media-folders-lite?logo=wordpress&label=tested"> <img alt="Requires WordPress 6.0" src="https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress&logoColor=white"> <img alt="PHP 8.0+" src="https://img.shields.io/badge/PHP-8.0%2B-777bb4?logo=php&logoColor=white"> <img alt="Active installations" src="https://img.shields.io/wordpress/plugin/installs/media-folders-lite?label=active%20installs"> <img alt="Rating" src="https://img.shields.io/wordpress/plugin/stars/media-folders-lite?label=rating"> <img alt="License GPL v3 or later" src="https://img.shields.io/badge/license-GPL%20v3%20or%20later-6b7c8a"> <a href="https://doi.org/10.5281/zenodo.25204538"><img alt="DOI" src="https://zenodo.org/badge/DOI/10.5281/zenodo.25204538.svg"></a>

<img src="docs/img/block-editor.jpg" alt="Image block in the block editor with the Folder selector below the Upload and Media Library buttons" width="860" />

**[Download from WordPress.org](https://wordpress.org/plugins/media-folders-lite/)**

</div>

---

## What it does

| | |
|---|---|
| **Real folders** | Each upload is saved in a folder of your choice inside `wp-content/uploads`, together with all its generated image sizes. |
| **Chosen where you upload** | The folder selector is right below the upload button: in the media blocks of the editor, in the media window and in *Media > Add New*. |
| **Remembered** | The last folder you chose is kept for your user and preselected everywhere, on any device. |
| **Filtered** | Filter the Media Library by folder, in the grid and list views and in the media window. |

On the server, your uploads end up organized like this:

```
wp-content/uploads/
├── Flowers/
│   ├── Close-ups/
│   │   ├── red-hibiscus-closeup.jpg
│   │   ├── red-hibiscus-closeup-300x218.jpg
│   │   └── ...
│   ├── category-sunflowers.webp
│   ├── category-sunflowers-221x300.webp
│   └── ...
├── People/
│   ├── man-in-hat.webp
│   └── ...
└── Travel/
    ├── coral-square.webp
    └── ...
```

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/img/media-window.jpg" alt="Upload files tab of the media window with the Folder selector"><br><sub><b>Media window.</b> Choose the folder in the <i>Upload files</i> tab.</sub></td>
    <td width="50%"><img src="docs/img/add-new.jpg" alt="Media, Add New screen with the folder selector below the upload area"><br><sub><b>Media &gt; Add New.</b> The selector is right below the upload area.</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/img/library-grid.jpg" alt="Media Library grid filtered by the Flowers folder"><br><sub><b>Media Library.</b> Filter the grid by folder.</sub></td>
    <td width="50%"><img src="docs/img/library-list.jpg" alt="Media Library list view filtered by folder, with the Folder column"><br><sub><b>List view.</b> Folder filter and a <i>Folder</i> column.</sub></td>
  </tr>
  <tr>
    <td colspan="2" align="center"><img src="docs/img/settings.jpg" alt="Settings, Media screen with the list of folders, one per line" width="640"><br><sub><b>Settings &gt; Media.</b> Write your folders one per line; subfolders with a slash.</sub></td>
  </tr>
</table>

> The screenshots come from a test site with public domain (CC0) photos.

## Why real folders

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a real folder of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

## All features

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

[![DOI](https://zenodo.org/badge/DOI/10.5281/zenodo.25204538.svg)](https://doi.org/10.5281/zenodo.25204538)

<p align="center"><sub>License GNU GPL v3 or later · Developed by jbulies</sub></p>
