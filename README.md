# Custom WP Fieldkit

Take advantage of metafields and custom fields that will give better functionality to your WordPress site.

**Use at your own risk.** This is a homebrew WordPress plugin provided as-is, without warranty. You are responsible for deciding where to install it, testing it, keeping backups, and recovering your site if it breaks.

## Install and use

- Requires WordPress 6.2 or later and PHP 7.4 or later.
- Download the repository ZIP, upload it under **Plugins → Add New → Upload Plugin**, and activate Custom WP Fieldkit.
- Under **Fieldkit → Add Field Group**, name the group, select posts, pages, or an existing custom post type, and add fields. Publish the group, then edit a post of an assigned type. In the block editor, open **Meta Boxes** if the group is collapsed.
- Use a repeater for an ordered list of rows. Add its subfields in the field group, then add, remove, or move rows in the post editor.

## Read values in PHP

Copy the group ID from the Fieldkit editor. Pass that ID and the field name to the helper. The last argument defaults to the current post.

```php
$title = fieldkit_get_value( 42, 'subtitle', get_the_ID() );
$items = fieldkit_get_value( 42, 'items', get_the_ID() );
```

A repeater returns an array of rows keyed by subfield name. An empty, saved repeater returns an empty array. A field with no saved value returns an empty string. Image fields store attachment IDs, and toggles store `'1'` or `'0'`. Escape values for their output context.

Field names identify saved values. Renaming a field or subfield stops it from loading data saved under its previous name.

## Run the local test

Point the test at a disposable WordPress installation with Custom WP Fieldkit activated. The test creates temporary posts and field groups and deletes them on completion.

```sh
php tests/wordpress.php /path/to/wordpress
```
