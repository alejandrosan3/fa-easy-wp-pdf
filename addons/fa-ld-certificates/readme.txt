=== FA Certificates for LearnDash ===
Contributors: Frantic Ape
Tags: learndash, certificates, protocol, pdf, training
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Professional LearnDash certificates with progressive protocol numbers, employer data from LearnDash Groups and a syllabus page. Add-on for Easy WP To PDF 3.0.

== Description ==

Built for training providers that must issue formal certificates (e.g. Italian health and safety courses under D.Lgs. 81/2008):

* **Protocol register**: every certificate gets a protocol number such as `2026SL-LAV-052`. The format is configurable with tokens ({YYYY}, {YY}, {CODE}, {NNN}, {N}); numbering is progressive per prefix, so it restarts every year. The number is assigned when the course is completed (or the first time the certificate is opened) and never changes on reprints. Admins can generate, correct, delete and export protocols (CSV).
* **Organisation from LearnDash Groups**: each group can hold the organisation's name, address, ATECO code, logo, employer signature and place of issue. Students get the data of their group automatically; an admin can force a group per student.
* **Student data**: place and date of birth on the user profile.
* **Course data**: title for the certificate, legal reference, course code, modules (dates, hours, delivery) with automatic total, outcome, and a syllabus printed on page 2.
* **Design**: A4 landscape, brand colours, issuer logo and contacts, Inter and Plus Jakarta Sans fonts. Override the template by copying `templates/certificate.php` to `yourtheme/faeasypdf/fa-ld-certificate.php`.
* **Links**: replaces the LearnDash certificate link on enabled courses, shortcode `[fa_certificate_link course_id="123" label="Download certificate"]`, admin preview with sample data from the course edit screen.
* Translations: Italian included.

== Installation ==

1. Install and activate **Easy WP To PDF 3.0+** (with its `vendor` folder, see `composer install`) and **LearnDash**.
2. Upload the `fa-ld-certificates` folder to `/wp-content/plugins/` and activate it.
3. LearnDash LMS > FA Certificates: set protocol format, issuer data, logo, signature.
4. Groups: fill in "Organisation for certificates".
5. Courses: tick "Issue FA certificates" and fill in the course data. Use "Preview certificate" to check it.

== Developers ==

Filters: `faldc_certificate_data`, `faldc_certificate_sample_data`, `faldc_certificate_template`, `faldc_protocol_series`, `faldc_protocol_start`, `faldc_user_group_id`, `faldc_can_view_certificate`.
Action: `faldc_protocol_assigned` (row).
Render a sample outside WordPress: `php addons/fa-ld-certificates/tests/render-sample.php /tmp/sample.pdf logo-white.png org-logo.png [our-signature.png] [org-signature.png]`.

== Changelog ==

= 1.0.0 =
* First release.
