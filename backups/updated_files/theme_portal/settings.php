<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Portal Theme administration settings (Moodle 4.1+ through Moodle 5.x+).
 *
 * @package    theme_portal
 * @copyright  2026 Moodle Portal Integration
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettingportal', get_string('configtitle', 'theme_portal'));

    // =========================================================================
    // TAB 1: General & Brand Color Settings
    // =========================================================================
    $page = new admin_settingpage('theme_portal_general', get_string('generalsettings', 'theme_portal'));

    // Primary Brand Color (#6C006D - Purple).
    $name = 'theme_portal/brandcolor';
    $title = get_string('brandcolor', 'theme_portal');
    $description = get_string('brandcolor_desc', 'theme_portal');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '#6C006D');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Secondary / Accent Brand Color (#8BC34A - Lemon Green).
    $name = 'theme_portal/accentcolor';
    $title = get_string('accentcolor', 'theme_portal');
    $description = get_string('accentcolor_desc', 'theme_portal');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '#8BC34A');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Custom Registration Portal URL (/register/).
    $name = 'theme_portal/registerurl';
    $title = get_string('registerurl', 'theme_portal');
    $description = get_string('registerurl_desc', 'theme_portal');
    $setting = new admin_setting_configtext($name, $title, $description, '/register/', PARAM_RAW_TRIMMED);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Login background image.
    $name = 'theme_portal/loginbackgroundimage';
    $title = get_string('loginbackgroundimage', 'theme_portal');
    $description = get_string('loginbackgroundimage_desc', 'theme_portal');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'loginbackgroundimage');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    // =========================================================================
    // TAB 2: Advanced SCSS Settings
    // =========================================================================
    $page = new admin_settingpage('theme_portal_advanced', get_string('advancedsettings', 'theme_portal'));

    // Raw initial SCSS.
    $setting = new admin_setting_scsscode(
        'theme_portal/scsspre',
        get_string('rawscsspre', 'theme_portal'),
        get_string('rawscsspre_desc', 'theme_portal'),
        '',
        PARAM_RAW
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Raw SCSS.
    $setting = new admin_setting_scsscode(
        'theme_portal/scss',
        get_string('rawscss', 'theme_portal'),
        get_string('rawscss_desc', 'theme_portal'),
        '',
        PARAM_RAW
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);
}
