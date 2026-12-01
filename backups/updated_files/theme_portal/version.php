<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Portal Theme version specification (Compatible with Moodle 4.1 through Moodle 5.x+).
 *
 * @package    theme_portal
 * @copyright  2026 Moodle Portal Integration
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026110200;          // YYYYMMDDXX version date.
$plugin->requires  = 2022111800;          // Requires Moodle 4.1+ (compatible with 4.x and 5.0+).
$plugin->supported = [401, 502];          // Explicitly supports Moodle 4.1 up to Moodle 5.2+.
$plugin->component = 'theme_portal';      // Full frankenstyle component name.
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.0 (Purple & Lemon Green Edition - Moodle 4.x & 5.x)';

$plugin->dependencies = [
    'theme_boost' => 2022111800,
];
