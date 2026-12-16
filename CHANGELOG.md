The format is based on [Keep a Changelog](http://keepachangelog.com/) and this project adheres to [Semantic Versioning](http://semver.org/).

## [1.11.1] - 14 December, 2026

* Improved: Improve the Link Health Digest, #450
* Update: Accessibility fixes for VPAT 2.5, #439
* Update: use the shared Hub license screen, #454
* Fixed: Nofollow feature is wrong, #443
* Fixed: Fix MCP field schemas when native modules load later, #446⁠

## [1.11.0] - 11 November, 2026

* Added: Private MCP actions for native Shortlinks settings, links and supported workflows, 436
* Added: Add quick edit feature, #420
* Update: Duplicate rather than Copy, #423
* Update: Require PHP 8.2, #422
* Update: Join the CHANGELOG.md introduction onto one line, #421
* Fixed: The spacing of the setting is generally inconsistent, #428
* Fixed: Menu visbility issues remain when editing shortlinks, #425
* Removed: Remove Shortlinks label and notes suggestions, #426

## [1.10.1] - 16 September, 2026

* Fixed: Preserve legacy shortlink URLs and normalize source prefixes during migration, #407
* Update: Add Copy Action to the Shortlinks List, #411
* Update: Add Per-User Favorites for Shortlinks, #412

## [1.10.0] - 08 September, 2026

* Update: Move Activation and Expiration to a separate tab, #377
* Update: Referrer Domains field, #379
* Update: Update WP "Requires at least" and "Requires PHP" fields in readme header, #391
* Update: Update the metabox to be ready for WordPress visual revisions, #393
* Update: Announce asynchronous admin updates, #387
* Improve: Improve accessibility of admin form controls, #384
* Improve: Improve QR code accessibility, #388
* Improve: Improve accessibility of admin semantics, #390
* Fixed: Remove extra spaces in settings, #378
* Fixed: Some settings tab have an issue with the left sidebar menu, #392
* Security: Harden CSV import upload validation, #397
* Security: Harden WPDK privileged writes, #398

= [1.9.0] - 04 August, 2026 =

* Fixed: License tab does not reflect proper license status on save, #354
* Fixed: Metabox design issue in WordPress 7.1, #363
* Fixed: This plugin can be deleted, #366
* Update: Consistency between Analytics and Reports screens, #355
* Update: Scheduled Link Health and email digest, #357
* Update: Dynamic redirect engine, #358
* Update: Improve Shortlinks Expiration, #360

= [1.8.0] - 14 July, 2026 =

* Update: Suggest Label and description from target url while adding shortlinks, #345
* Update: Need a post type selector, #343
* Update: Redesign settings UI, #344
* Added: Search box on the Link Health screen, #337
* Fixed: Prevent auto-drafts from creating shortlink entries, #335
* Fixed: Clarify tooltip message: Redirect loop, #338
* Fixed: Edit Shortlinks design issue with some admin themes, #336
* Feature: Reports feature, #321
* Feature: Detect other plugins and offer a migration, #317


= [1.7.0] - 09 June, 2026 =

* Feature: Add a broken link scanner, #247
* Update: Expand the import / export options, #246
* Update: Move Import / Export to the Free version, #245
* Update: Allow alt text for autolink keywords, #244
* Update: Expand Auto-link settings, #241
* Update: Update descriptions for security settings, #242
* Update: Improve the import feature, #240
* Update: Add an easy link tool to Gutenberg. #186
* Update: Change shortlink page tabs to vertical layout, #72
* Update: Add a frontend message for unpublished posts, #67
* Update: Provide global settings for security and redirection settings, #63
* Fixed: Expiration Pro features not working, #243
* Fixed: Remove double descriptions for settings, #265

= [1.6.0] - 29 April, 2026 =

* Fixed: Mismatching in Weblate, #206
* Fixed: Draft preview don't work with Elementor #218
* Feature: Support for PublishPress Statuses, #86
* Feature: Auto-link keywords, #123
* Update: Allow users to customize the expiry message, #92
* Update: Show Expiration Notice, #189
* Update: Make a single data point bigger, #210
* Update: Update the readme file from WordPress.org, #217
* Update: Add Bundled Translations library, #219
* Update: Add loco.xml file, #220
* Update: Increase supported language to 34

= [1.5.0] - 07 April, 2026 =

* Fixed: Issue with Target URL characters, #193
* Fixed: Changelog lacks formatting, #187
* Fixed: Tooltip on the analytics charts is unclear, #165
* Fixed: Last 7 Days includes tomorrow, #164
* Fixed: Primary key for tinypress_reports table?, #163
* Removed: Remove support box from Pro version, #188
* Update: Save the analytics tab in memory, #166
* Update: Make "Last 1 Month" the default in Analytics charts, #153
* Update: Add tracking to our Pro links #147

= [1.4.1] - 27 March, 2026 =

* Fixed: Unable to activate 1.4.0, #171
* Update: Add "Free" to name of the Free plugin in the "Plugins" area, #139

= [1.4.0] - 26 March, 2026 =

* Fixed: Analytics subtabs aren't clickable, #74
* Fixed: Custom URL doesn't update, #96
* Feature: Add support for PublishPress Revisions, #32
* Feature: Allow Users to import/export shortlinks in bulk, #110
* Feature: Allow users to choose a redirect URL for expired shortlinks, #111
* Removed: Someone from earth text, #73
* Update: Improve description text for Redirection options, #75
* Update: Improve Logs screen, #76
* Update: Improve Shortlinks screen, #77
* Update: Improve the modal, #78
* Update: Short String box design, #84
* Update: Change permissions for low level users, #79
* Update: Complete the Roles feature, #12
* Update: Add the new readme file, #89
* Update: Add PublishPress Upgrade banner, #90
* Update: Enhance auto-list behavior options, #97
* Update: Add a column on the "All Shortlinks" screen to distinguish between Internal vs External links, #98
* Update: Translation Updates ES-FR-IT, #87

= [1.3.0] - 16 February, 2026 =

* Removed: Remove the General tab, #38
* Update: Make the Metabox a normal wordpress metabox, #17
* Update: Allow links to be automatically listed on the Links screen, #19
* Update: Add PublishPress Footer, #33
* Update: Add PublishPress Review Banners, #34
* Update: Move support box to the sidebar, #36
* Update: Add post status access control for shortlinks, #18
* Update: tinypress-1.2.6-Translation Updates ES-FR-IT, #41

= [1.2.6] - 27 January, 2026 =

* Fixed: Function _load_textdomain_just_in_time error, #10
* Fixed: PHP 8.2+ dynamic property deprecation warnings in WPDK framework, #11
* Removed: Remove the Browser extension feature, #15
* Removed: Remove the Upcoming column, #16
* Removed: Remove brand logo, #14
* Update: Update the Help and Supports feature, #13
* Update: Use PublishPress colors and design, #20
* Update: tinypress-1.2.5-Translation Updates ES-FR-IT, #30

= [1.2.5] - 14 March, 2025 =

* Fixed: Readme updated with more content.

= [1.2.4] - 14 March, 2025 =

* New: Added keyboard shortcut functionality.
* New: Released the pro version.

= [1.2.3] - 09 May, 2024 =

* Fixed: WordPress version update.

= [1.2.2] - 23 January, 2024 =

* Fixed: WordPress version update.

= [1.2.1] - 11 November, 2023 =

* Fixed: Plugin feature check.

= [1.2.0] - 11 November, 2023 =

* Fixed: WordPress version update.

= [1.1.10] - 02 November, 2023 =

* Fixed: Check all features.

= [1.1.9] - 28 October, 2023 =

* Fixed: WordPress version update.

= [1.1.8] - 12 October, 2023 =

* Fixed: Readme text update.

= [1.1.7] - 05 October, 2023 =

* Fixed: Security check.

= [1.1.6] - 30 September, 2023 =

* Fixed: Readme text update.

= [1.1.5] - 17 September, 2023 =

* Fixed: Plugin security check.

= [1.1.4] - 07 September, 2023 =

* Fixed: Readme text update.

= [1.1.3] - 31 August, 2023 =

* Fixed: Security update.

= [1.1.2] - 24 August, 2023 =

* Fixed: Check all features.

= [1.1.1] - 17 August, 2023 =

* Fixed: Security check.

= [1.1.0] - 10 August, 2023 =

* Fixed: WordPress new version.

= [1.0.9] - 01 August, 2023 =

* Fixed: Readme text update.

= [1.0.8] - 15 July, 2023 =

* Fixed: Readme text update.

= [1.0.7] - 05 June, 2023 =

* Fixed: Readme text update.

= [1.0.6] - 07 May, 2023 =

* Fixed: New readme text update.

= [1.0.5] - 15 April, 2023 =

* Fixed: New WordPress version update.

= [1.0.3] - 27 March, 2023 =

* Fixed: New readme text update.

= [1.0.2] - 20 March, 2023 =

* Fixed: Readme text update.

= [1.0.1] - 12 March, 2023 =

* Fixed: Empty input fields validation.

= [1.0.0] - 12 November, 2022 =

* New: Initial release.
