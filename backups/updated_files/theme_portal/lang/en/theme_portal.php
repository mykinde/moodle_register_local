<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * English language pack for theme_portal.
 *
 * @package    theme_portal
 * @copyright  2026 Moodle Portal Integration
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Portal (Purple & Lemon Green)';
$string['choosereadme'] = '
<div class="clearfix">
    <h2>Portal Theme (Purple #6C006D &amp; Lemon Green #8BC34A)</h2>
    <p>A modern, responsive Moodle child theme built on Boost, compatible with <strong>Moodle 4.1 through Moodle 5.0+</strong>. Features integrated support for the Custom Registration Portal (<code>/register/</code>), Matric / ID Number login guidance, interactive password visibility toggle, and the signature Purple (<code>#6C006D</code>) &amp; Lemon Green (<code>#8BC34A</code>) color set.</p>
</div>';

$string['configtitle'] = 'Portal Theme Settings';
$string['generalsettings'] = 'General & Colors';
$string['advancedsettings'] = 'Advanced SCSS';

$string['brandcolor'] = 'Primary Brand Color (Purple)';
$string['brandcolor_desc'] = 'Primary brand color used across buttons, links, navigation bars, and headers. Default: <code>#6C006D</code>.';

$string['accentcolor'] = 'Secondary Accent Color (Lemon Green)';
$string['accentcolor_desc'] = 'Accent highlight color used for registration actions, badges, active borders, and highlights. Default: <code>#8BC34A</code>.';

$string['registerurl'] = 'Registration Portal URL';
$string['registerurl_desc'] = 'URL path to the custom member/student registration portal (default: <code>/register/</code>).';

$string['loginbackgroundimage'] = 'Login Page Background Image';
$string['loginbackgroundimage_desc'] = 'An optional background image to display on the Moodle login page.';

$string['rawscsspre'] = 'Raw Initial SCSS';
$string['rawscsspre_desc'] = 'In this field you can provide initializing SCSS code, it will be injected before everything else.';

$string['rawscss'] = 'Raw SCSS';
$string['rawscss_desc'] = 'Use this field to provide SCSS or CSS code which will be injected at the end of the style sheet.';

$string['region-side-pre'] = 'Right';
$string['privacy:metadata'] = 'The Portal theme does not store any personal data about any user.';
