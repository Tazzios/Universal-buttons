[![Donate](https://img.shields.io/badge/Donate-PayPal-green.svg)](https://www.paypal.com/donate/?business=SAT23GPU7F6AS&no_recurring=1&currency_code=EUR)

![Universal Buttons - Build your own editor buttons](documentation/universal-buttons-logo.png)

# Universal-buttons
Create your own editor buttons in Joomla 6, without writing code.  
Has your favorite content plugin no button? Create one yourself.

![Universal buttons in the CMS Content menu of TinyMCE](documentation/editor-buttons.png)

## Features

 - Unlimited buttons with one extension, each with its own label, icon and user groups
 - **Popup**: open a page of your site in a popup, with an icon to open it in a new window
 - **Dialog**: insert text or HTML; variables are asked in a dialog before inserting
 - Variable field types: text field, text area, list, list (multiple), database list, database list (multiple), photo finder, switch, date, color, number, radio buttons, read-only text
 - Searchable lists and required fields
 - Optional parts with `[[ ]]`: left out when a variable is empty
 - Icon picker with the TinyMCE icons
 - Export and import of buttons

### Switch, date, color, number, radio buttons and read-only text

| Field type | Settings | Value in the code |
| --- | --- | --- |
| Switch | text when on (empty: `1`), text when off | the on or off text |
| Date | date format with `d j m n Y y`, default `d-m-Y` | the date in that format; default value as `yyyy-mm-dd` |
| Color | - | `#rrggbb`, without default `#000000` |
| Number | minimum, maximum, step (empty: whole numbers) | the number |
| Radio buttons | options, as for a list | the value of the chosen option |
| Read-only text | the text as default value | that text; also usable as information only |

![Dialog with a searchable database list, a list and a text field](documentation/dialog.png)

## Documentation
See the [wiki](https://github.com/Tazzios/Universal-buttons/wiki) for installation, configuration and examples.

## Examples
[Demo website](https://famrodenburg.net/demo/)

Ready-made buttons to import are in the [Example buttons](Example%20buttons) folder: Alert, Collapsible block, AllVideos, Tabs and Sliders, 2 Click OpenStreetMap, Community Builder profile/list, JoomGallery image and tag (with the photo finder), Phoca Gallery image and Image from media folder. A new install starts with the Alert, Collapsible block and Image from media folder buttons.

 - Create a help button with a work instruction in a popup
 - Create a button for a plugin without a button, for example a content plugin tag such as `{cbprofile username="admin"}`
