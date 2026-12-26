=== REM - Guest Submission ===
Contributors: webcodingplace
Tags: real estate, property, listings,  wp property
Donate link: https://www.paypal.me/webcodingplace
Requires at least: 3.5
Tested up to: 7.2
Stable tag: 1.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Enables visitors/non-logged-in users to submit listings.

== Description ==
Enables visitors/non-logged-in users to submit listings.

== Changelog ==

= 1.3 - 26 December 26 =
- Important: The shared Google Maps API key was removed. Add your own key in Real Estate Manager > Settings > Maps Settings
- Security: Visitors can no longer add properties to an existing account by typing its email address. They are asked to log in first
- Security: New users get a link to set their own password. Passwords are no longer sent by email
- Security: Added a security token, a hidden spam field and a limit of 10 submissions per hour for each visitor
- Security: Fields that visitors cannot see in the form, such as Featured Property, are no longer accepted
- Security: Unsafe HTML is removed from the submitted fields, and the upload limits are checked on the server
- Feature Added: Optional captcha on the guest submission form, in Settings > reCAPTCHA V2
- Feature Added: `%set_password_link%` for the register email
- Enhancement: Clear success and error messages in the form

= 1.2 - 4 September 25 =
- Feature Added: Inline updates option added
- Bug Fixed: Required parameter $data follows optional parameter $property_id...
- Bug Fixed: Custom sections are not appearing