=== Form Block ===
Contributors: epiphyt, kittmedia
Tags: form, contact form, gutenberg, block editor, accessibility
Requires at least: 6.7
Stable tag: 1.9.1
Tested up to: 7.2
Requires PHP: 7.4
License: GPL2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An extensive yet user-friendly form block.

== Description ==

WordPress offers several (contact) form plugins, but most of them are not up-to-date anymore when it comes to creating forms. Form Block tackles this problem by utilizing the block editor's power. It enables you to create a form effortlessly within the block editor itself, which makes the process of creating a form much more enjoyable and similar to creating other types of blocks. This innovative approach to form creation ensures that Form Block stands out from other WordPress form plugins.

= Features =

* Fully support of the block editor
* Built with accessibility in mind
* Create forms with an unlimited number of fields
* Select from a wide variety of field types
* Use a predefined form or start from scratch
* Store form submissions in the WordPress backend
* Integrated honeypot for spam protection
* Integrated knowledge base for field types
* Client-side and server-side validation

= Getting started =

1. Add the "Form Block" block anywhere you want to enable a form in your block editor.
1. Select a predefined form or start from scratch.
1. Add/Edit/Remove fields to your form as you like. You can select from input, select and textarea fields.

After submission, the form data will be sent to the email address you have set in the settings.

= Coming soon =

There is much more planned for Form Block. Here is a small selection of features that are coming soon:

* [Antispam Bee](https://wordpress.org/plugins/antispam-bee/) integration
* More customization options

= Pro version =

There is also a Pro version of Form Block available. It offers additional features, such as:

* Extended server-side validation
* Advanced functionality for accessibility
* Custom recipient(s) for each form
* Custom form action
* Upload via drag and drop
* Field dependencies
* Multi-step forms with sections
* Form submission statistics

You can find more information at [https://formblock.pro/en/](https://formblock.pro/en/).

= Contribution =

Feel free to contribute. The code is available at [GitHub](https://github.com/epiphyt/form-block).

= Documentation =

You can find the documentation for Form Block at [docs.epiph.yt](https://docs.epiph.yt/form-block/).


== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/form-block` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress.
1. Add the 'Form Block' block anywhere you want to enable a form in your block editor.


== Frequently Asked Questions ==

= Where can I find the settings? =

The settings can be found in **Settings > Form Block**. After at least one form was submitted, you can find the form submissions in **Tools > Form Submissions**.

= Where will submitted forms be sent to? =

All submitted forms will be sent to the administration email address you have set in the settings (**Settings > General > Administration Email Address**).

If you want to use another email address as recipient, you can use the filter `form_block_recipients` to change the recipient email address.

= Is there a Pro version? =

Yes, there is a Pro version with enhanced functionality. Lean more at [https://formblock.pro/en/](https://formblock.pro/en/).

= How can I contribute? =

The code is open source and hosted on [GitHub](https://github.com/epiphyt/form-block). Read the [contributing guide](https://github.com/epiphyt/form-block/blob/main/CONTRIBUTING.md) for detailed information.

= Is Form Block accessible? =

Yes. During development, I test each feature against the Web Content Accessibility Guidelines (WCAG). You can find the [Accessibility Conformance Report](https://docs.epiph.yt/form-block/acr/free.html) in the documentation.

If you find an issue, please don't hesitate to contact me via the support forums or via my [contact page](https://epiph.yt/en/contact/).

= Who are you, folks? =

[Epiphyt](https://epiph.yt/en/) is your friendly neighborhood WordPress plugin shop from southern Germany.

= How can I report security bugs? =

You can report security bugs through the Patchstack Vulnerability Disclosure Program. The Patchstack team help validate, triage and handle any security vulnerabilities. [Report a security vulnerability.](https://patchstack.com/database/vdp/form-block)

== Changelog ==

= 1.9.2 =
* Fixed: Percent-encoded characters, e.g. in URLs, are no longer removed from submitted values
* Fixed: Submitted values of fields with multiple values were missing in emails and form submissions
* Fixed: Values containing multiple consecutive spaces were rejected in single-line fields

= 1.9.1 =
* Security: Form submissions no longer break the submissions page if the name of a field has been changed afterwards
* Security: Replies are only sent to the address that is displayed in the form submission
* Security: Limit the size of form submissions, since huge ones could make a form unusable
* Security: Flood control and disallowed comment keys can no longer be bypassed by changing the user agent or with percent-encoded characters
* Security: Selected options and the accepted file types of upload fields are now also validated by the server
* Fixed: Uploaded files were missing in emails if form submissions are not stored or if multiple files have the same name
* Fixed: Forms created by users who are not allowed to use unfiltered HTML could not be submitted
* Fixed: Removed forms and forms of deleted content could still be submitted
* Fixed: Saving content with a synced pattern that contains itself ended in a fatal error
* Fixed: Sorting form submissions by date in languages other than English
* Fixed: The option for the number of submissions per page is now displayed on the submissions page instead of the settings page
* Fixed: A fatal error in PHP 7.4

= 1.9.0 =
* Added: Radio group block to connect multiple radio buttons
* Added: Optional date picker for date fields with separate inputs (with and without time)
* Added: Suggested values for input fields, which are displayed while filling out the field ("data list")
* Added: Input, select and textarea fields can automatically adjust their size to their content
* Added: Custom label color for input, select and textarea fields
* Added: Reject submissions containing words from the **Disallowed Comment Keys** in **Settings > Discussion** (enabled by default, can be disabled in the settings)
* Added: Link to the form submissions in the settings
* Improved: Dates in emails and form submissions are now displayed in the common format of your language instead of a technical one like 2026-12-31
* Improved: Date fields with separate inputs now display the current date as example instead of abbreviations like DD or YYYY
* Improved: Newly uploaded files are now stored in a separate folder for each form
* Improved: Buttons in forms now match the rounded button design in the theme Twenty Twenty-Five
* Improved: The PHP extension "Document Object Model" (php-dom) is no longer required
* Fixed: Deleting multiple form submissions in a row could delete the wrong submission
* Fixed: The form submissions page could stop working after a form has been submitted on a category or tag page
* Fixed: Textareas with a custom line wrap setting were displayed as invalid after reloading the editor
* Fixed: Required fields with a custom pattern rejected valid values
* Fixed: Special characters like & in labels were displayed incorrectly in emails
* Fixed: HTML code was added to the value of a field if its label contained formatting like bold text
* Security: Files can now only be uploaded via file upload fields
* Security: Uploaded files are now also deleted if their form submission is deleted automatically
* Security: Users can no longer overwrite forms they are not allowed to edit
* Security: Submitted values of fields inside of groups are now also validated by the server
* Security: Stricter handling of redirects, custom error messages, responses of custom form actions and displayed form submissions to prevent executing malicious code

= 1.8.3 =
* Security: Possible stored cross-site scripting via attributes of form fields ([CVE-2026-147298](https://www.cve.org/CVERecord?id=CVE-2026-147298))

= 1.8.2 =
* Security: Escaping of label data in the form submission list in the backend ([CVE-2026-104814](https://www.cve.org/CVERecord?id=CVE-2026-104814))

= 1.8.1 =
* Fixed: Announcing inline validation errors to screen readers
* Fixed: Naming the invalid fields in the form error summary for screen readers
* Fixed: Stripped ARIA attributes and custom option labels in form markup for users without the unfiltered_html capability
* Fixed: Table header semantics and responsive layout of the feature comparison table
* Fixed: Associating the descriptions of the maximum upload size and uninstall settings with their fields
* Fixed: Busy state of the delete button for submissions and lost focus after deleting a submission
* Fixed: Respect the reduced motion preference for the loading indicator and the snackbar
* Fixed: Announcing decorative separators of a date with separate fields to screen readers
* Fixed: Submissions rejected by the time-based spam protection are reported as an error instead of a success

= 1.8.0 =
* Added: Time-based honeypot to reject spam submissions that are sent implausibly fast or that match common bot timing patterns (can be disabled in the settings)
* Added: Flood control to only allow one request every X seconds (default: 30 seconds)
* Added: Allow sorting select options
* Added: Notice if a form has no/too many "reply-to" email input fields
* Added: Download of files now require the same capability as viewing submissions
* Added: Unit tests
* Fixed: Announcing form errors to screen readers
* Fixed: Validation if not every input for date with separate fields is filled
* Fixed: Focus on date with separate fields if it's the only invalid field
* Fixed: Potentially broken textarea blocks in the editor
* Fixed: Many smaller bugs

= 1.7.3 =
* Fixed: Visibility of checkboxes/radio buttons in the editor in WordPress 7.0
* Fixed: Visibility of hidden input field in the editor
* Fixed: Output of hidden fields

= 1.7.2 =
* Fixed: Getting name by label is more reliable
* Fixed: Output of checkboxes/radio buttons with custom values

= 1.7.1 =
* Fixed: Attachments were missing from emails (but still available through the form submissions in the backend)

= 1.7.0 =
* Added: Support for block variations for inputs and block transforms for all types of form fields
* Added: Support for global form styles
* Added: Support for border, color and shadow styles for form fields
* Added: Support for literal 0 as field value
* Fixed: A form block without form fields is now completely hidden in the frontend, as it does not work without any field
* Developer: New actions/filters before/after a form submission is created

= 1.6.1 =
* Fixed: Deleting form submissions manually

= 1.6.0 =
* Added: Form submissions can now be stored in the WordPress backend in **Tools > Form Submissions**
* Added: Support for columns, rows and the `wrap` attribute in textareas
* Added: Indicator if label has a different value than the name of the field
* Improved: Registering blocks is now faster
* Improved: Settings are now in a dedicated page in **Settings > Form Block**
* Fixed: Clicking on a file input in the backend does no more open the system's file selection dialog
* Fixed: Re-added missing `autocomplete` attribute setting
* Fixed: Error if no label is defined

= 1.5.6 =
* Security: Validating uploaded files against the file type they claim to be ([CVE-2025-54693](https://patchstack.com/database/wordpress/plugin/form-block/vulnerability/wordpress-form-block-plugin-1-5-5-arbitrary-file-upload-vulnerability))

= 1.5.5 =
* Fixed: A cleared name value of a field now properly uses the auto-generated one to properly check for its value on form submissions

= 1.5.4 =
* Fixed: Displaying the value of a select option in the backend if no label is defined

= 1.5.3 =
* Fixed: Broken blocks after inserting them into the editor

= 1.5.2 =
* Added: Design for Twenty Twenty-Five
* Added: Support for new features in Form Block Pro 1.3
* Fixed: Broken textarea after saving
* Fixed: Various non-critical React-related issues

= 1.5.1 =
* Fixed: Support for PHP 7.4

= 1.5.0 =
* Added: Support for input groups based on HTML `fieldset` element
* Added: Support for lists in the output
* Added: Support for adding a form label
* Added: Support for `autocomplete` attribute
* Added: Support for the `spellcheck` attribute
* Removed: Default added consent checkbox (since it’s not legally required)

= 1.4.2 =
* Fixed: Validation issues for separated date fields
* Fixed: Line breaks in labels are no more removed in the email
* Fixed: Error text for a field too large to upload does not indicate anymore that it has been uploaded

= 1.4.1 =
* Improved: The notice for required fields is now above the form for enhanced accessibility
* Fixed: Gaps in certain browsers from hidden input fields
* Fixed: The value of hidden input fields is now populated in the frontend
* Fixed: Options without a label now correctly show the value in the select
* Fixed: Potential PHP warning for split date and time fields

= 1.4.0 =
* Added: Custom separated date fields (read [the announcement for more information](https://epiph.yt/en/blog/2024/form-block-1-4-0-release-and-opinions-on-date-pickers/))
* Added: All supported input types that were previously only part of the Pro version
* Added: Design for Twenty Twenty-Four
* Added: More recognized field names for the form wizard
* Improved: Input type selection is now more descriptive and translatable
* Fixed: `aria-describedby` for error fields is no more added multiple times
* Fixed: Form wizard now returns the proper input fields

= 1.3.0 =
* Added: Support block settings like font size, line height and dimensions
* Added: By selecting an invalid field, the error message will now be announced to screen readers
* Fixed: Improved resetting a form after successful submit
* Notice: This version requires at least WordPress 6.3
* For developers: Each `<form>` element has now its validator object attached to it

= 1.2.0 =
* Added: Form creation wizard for even easier form creation
* Added: Ability to set a custom subject for each form
* Added: Error message summary if multiple form fields are invalid for screen readers
* Added: Checks to prohibit multiple form submissions while clicking multiple times on the submit button
* Added: Check for PHP DOM extension
* Added: A new filter to add custom controls in the primary panel of the form block
* Added: A new class for the notice below the field stating how required fields are marked for easier customization
* Fixed: After re-validating an invalid form, it can now be sent successfully
* Fixed: Line breaks for checkbox labels in Twenty Twenty-Three

= 1.1.4 =
* Fixed: Sending potentially the wrong checkbox/radio button value if multiple fields have the same name. There is now a new "value" field available for these input types. Please review your forms and adjust the value for your inputs to fix this issue.

= 1.1.3 =
* Fixed: Invalid fields are now marked via `aria-invalid` for better accessibility
* Fixed: Added `aria-hidden="true"` to the asterisk, marking a field as required, for better accessibility

= 1.1.2 =
* Fixed: Issue storing form data for forms when they are in another block (e.g. in a column)

= 1.1.1 =
* Fixed: Design issue with labels of checkboxes and radio buttons

= 1.1.0 =
* Added: Rich text editor for labels
* Added: Option to set an email field as "reply-to" in the email notification
* Added: Preparation to fully support Form Block Pro version 1.0.0
* Improved: Displaying of values from checkboxes and radio buttons
* Improved: Design of reset and submit buttons (thanks [@zu](https://github.com/zu) for reporting)
* Fixed: Getting correct values for form field name attributes

= 1.0.2 =
* Fixed: Security issue regarding an CSRF (thanks [@DanielRuf](https://github.com/DanielRuf) for reporting)
* Fixed: Changing value of reset/submit buttons is not possible (thanks [@zu](https://github.com/zu) for reporting)
* Fixed: Allowing multiple radio buttons with identical name
* Fixed: Submitting an empty form with required fields shows the loading indicator

= 1.0.1 =
* Added: Missing loading information/animation after submit
* Fixed: Potential PHP warning on uninstallation
* Fixed: Design for Twenty Twenty-Three
* Fixed: Design for Twenty Twenty-Two

= 1.0.0 =
* Initial release


== Screenshots ==
1. The form in the frontend
2. The form block variation picker
3. The form creation wizard to create form fields without them creating manually
4. The form block in the backend
5. The form block settings
