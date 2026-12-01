<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Portal Theme configuration (Child theme of Boost, compatible with Moodle 4.1+ and 5.0+).
 *
 * @package    theme_portal
 * @copyright  2026 Moodle Portal Integration
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'portal';
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->editor_scss = ['editor'];
$THEME->usefallback = true;

// Inherit all layouts and templates from theme_boost (Moodle 4.x & 5.x standard base).
$THEME->parents = ['boost'];

$THEME->scss = function($theme) {
    return theme_portal_get_main_scss_content($theme);
};

$THEME->prescsscallback = 'theme_portal_get_pre_scss';
$THEME->extrascsscallback = 'theme_portal_get_extra_scss';
$THEME->precompiledcsscallback = 'theme_portal_get_precompiled_css';

$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = [
    'notitle' => true,
];
