<div align="center">

<img src="docs/img/icon.png" alt="" width="96" />

# Media Folders Lite

Upload files to **real folders** on your server, chosen right where you upload, and filter the WordPress Media Library by folder.

<a href="https://wordpress.org/plugins/media-folders-lite/"><img alt="WordPress.org version" src="https://img.shields.io/wordpress/plugin/v/media-folders-lite?logo=wordpress&label=WordPress.org&color=3858e9"></a> <img alt="Tested up to" src="https://img.shields.io/wordpress/plugin/tested/media-folders-lite?logo=wordpress&label=tested"> <img alt="Requires WordPress 6.0" src="https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress&logoColor=white"> <img alt="PHP 8.0+" src="https://img.shields.io/badge/PHP-8.0%2B-777bb4?logo=php&logoColor=white"> <img alt="Active installations" src="https://img.shields.io/wordpress/plugin/installs/media-folders-lite?label=active%20installs"> <img alt="Rating" src="https://img.shields.io/wordpress/plugin/stars/media-folders-lite?label=rating"> <img alt="License GPL v3 or later" src="https://img.shields.io/badge/license-GPL%20v3%20or%20later-6b7c8a"> <a href="https://doi.org/10.5281/zenodo.25204538"><img alt="DOI" src="https://zenodo.org/badge/DOI/10.5281/zenodo.25204538.svg"></a>

<img src="docs/img/block-editor.jpg" alt="Image block in the block editor with the folder selector open: folders and subfolders as a tree, and New folder" width="860" />

**[Download from WordPress.org](https://wordpress.org/plugins/media-folders-lite/)**

</div>

---

## What it does

| | |
|---|---|
| **Real folders** | Each upload is saved in a folder of your choice inside `wp-content/uploads`, together with all its generated image sizes. |
| **Chosen where you upload** | The folder selector is where you upload: in the media blocks of the editor, in the media window and in *Media > Add New*. Your folders appear as a tree, with search. |
| **Created where you upload** | *New folder* creates a folder inside any other one, on the server, and selects it. You choose who can do it. |
| **Remembered** | The last folder you chose is kept for your user and preselected everywhere, on any device. |
| **Filtered** | Filter the Media Library by folder, in the grid and list views and in the media window. A folder includes its subfolders. |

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
    ├── Greece/
    │   ├── parthenon-square.webp
    │   └── ...
    ├── Hawaii/
    │   ├── coral-square.webp
    │   └── ...
    ├── marshland-birds-square.webp
    └── ...
```

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/img/media-window.jpg" alt="Upload files tab of the media window with the New folder form: inside Travel, name Italy, and its real path"><br><sub><b>New folder.</b> Choose where it goes and see its real path before creating it.</sub></td>
    <td width="50%"><img src="docs/img/add-new.jpg" alt="Media, Add New screen with the folder selector open on Travel, Greece"><br><sub><b>Media &gt; Add New.</b> The same selector, above the upload area.</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/img/library-grid.jpg" alt="Media Library grid filtered by the Flowers folder, with the photos of its Close-ups subfolder"><br><sub><b>Media Library.</b> A folder shows its subfolders too, with the number of files.</sub></td>
    <td width="50%"><img src="docs/img/library-list.jpg" alt="Media Library list view filtered by Travel, with the Folder column showing Travel, Travel/Greece and Travel/Hawaii"><br><sub><b>List view.</b> Folder filter and a <i>Folder</i> column.</sub></td>
  </tr>
  <tr>
    <td colspan="2" align="center"><img src="docs/img/settings.jpg" alt="Settings, Media screen with the list of folders, one per line, and the Who can create folders setting" width="640"><br><sub><b>Settings &gt; Media.</b> All your folders at once, one per line, and who can create folders.</sub></td>
  </tr>
</table>

> The screenshots come from a test site with public domain (CC0) photos.

## Why real folders

Most media folder plugins organize your files only inside the WordPress dashboard: the folders are stored in the database and the files on the server stay where they were. Media Folders Lite does the opposite. It saves each upload in a real folder of your choice inside `wp-content/uploads`, so your files are organized on the server too.

That makes them easy to find when you browse your site over FTP or your hosting file manager, when you work with backups, or when you move your site to another server.

## All features

* Choose the folder right where you upload: in **Media > Add New**, in the **Upload files** tab of the media window, and inside the media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover, Media & Text).
* Your folders appear as a **tree**, with subfolders inside their folders. With many folders, a search box finds them by name, with or without accents. It works with the keyboard and screen readers.
* **Create folders where you upload** with **New folder**: write a name, choose which folder it goes inside, and it is created on the server and selected. Choose who can do it in **Settings > Media**: administrators (default), editors, or anyone who can upload files.
* Or write all your folders at once in **Settings > Media**, one per line. They are created on the server automatically.
* The last folder you chose is remembered for your user and preselected everywhere, on any device.
* The original file and all its generated image sizes are stored together in the chosen folder.
* **Filter the Media Library by folder** (grid and list views) and in the media window. The filter shows your folders as a tree with the number of files, and a folder shows the files of its subfolders too. The list view also has a *Folder* column.
* Files uploaded before you installed the plugin, or while it was inactive, get their folder label automatically, in the background.
* Works with uploads from the Media Library, the block editor and the REST API, including the client-side media processing introduced in WordPress 7.1.

## What it does not do

* It does not move files that are already uploaded. Moving files changes their URLs and can break links in your content, so the folder is chosen once, at upload time.
* Files uploaded without choosing a folder keep the default WordPress location (for example, year and month folders).
* It never changes where other plugins, imports or the Customizer save their files: only uploads made with a folder selector go to a custom folder.

## Installation

1. Install the plugin from the **Plugins** screen in WordPress, or upload the plugin files to `/wp-content/plugins/media-folders-lite`.
2. Activate the plugin.
3. Create your folders with **New folder** in the folder selector, or write them in **Settings > Media**, one per line.

## Frequently asked questions

**Can I create subfolders?**
Yes, as many levels as you need. With **New folder**, choose the folder it goes inside in *Inside*. In **Settings > Media**, write the path with a slash, for example `People/Smiling`.

**Who can create folders?**
By default, only administrators. In **Settings > Media** you can let editors, or anyone who can upload files, create folders with **New folder**. Only administrators can rename or remove folders, in **Settings > Media**.

**Does filtering by a folder include its subfolders?**
Yes. Choose a subfolder to see only its files.

**I installed the plugin on a site with files. Can I filter them?**
Yes. They get the *- Default* label in the background, a few minutes after you activate the plugin. Files that are already in one of your folders get the label of that folder.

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
