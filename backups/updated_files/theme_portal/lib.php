<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Theme Portal library functions and SCSS compilers (Moodle 4.1+ and 5.0+ compatible).
 *
 * @package    theme_portal
 * @copyright  2026 Moodle Portal Integration
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the main SCSS content for theme_portal.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_portal_get_main_scss_content($theme) {
    global $CFG;

    $scss = '';

    // Load parent Boost default preset SCSS.
    $boostdefault = $CFG->dirroot . '/theme/boost/scss/preset/default.scss';
    if (file_exists($boostdefault)) {
        $scss .= file_get_contents($boostdefault);
    }

    // Append our Portal post.scss rules (compatible with Bootstrap 4 & Bootstrap 5 / Moodle 4.x & 5.x).
    $portalpost = $CFG->dirroot . '/theme/portal/scss/post.scss';
    if (file_exists($portalpost)) {
        $scss .= "\n" . file_get_contents($portalpost);
    }

    return $scss;
}

/**
 * Get SCSS variables to prepend before Boost SCSS compilation.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_portal_get_pre_scss($theme) {
    global $CFG;

    $scss = '';

    // Default Color Set: Purple (#6C006D) and Lemon Green (#8BC34A).
    $brandcolor  = !empty($theme->settings->brandcolor) ? $theme->settings->brandcolor : '#6C006D';
    $accentcolor = !empty($theme->settings->accentcolor) ? $theme->settings->accentcolor : '#8BC34A';

    $scss .= '$primary: ' . $brandcolor . ";\n";
    $scss .= '$portal-primary: ' . $brandcolor . ";\n";
    $scss .= '$portal-accent: ' . $accentcolor . ";\n";

    $portalpre = $CFG->dirroot . '/theme/portal/scss/pre.scss';
    if (file_exists($portalpre)) {
        $scss .= "\n" . file_get_contents($portalpre);
    }

    if (!empty($theme->settings->scsspre)) {
        $scss .= "\n" . $theme->settings->scsspre;
    }

    return $scss;
}

/**
 * Inject extra SCSS and CSS custom properties after main SCSS compilation.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_portal_get_extra_scss($theme) {
    $brandcolor  = !empty($theme->settings->brandcolor) ? $theme->settings->brandcolor : '#6C006D';
    $accentcolor = !empty($theme->settings->accentcolor) ? $theme->settings->accentcolor : '#8BC34A';

    $content = ":root {\n";
    $content .= "    --portal-primary: {$brandcolor};\n";
    $content .= "    --portal-accent: {$accentcolor};\n";
    $content .= "}\n";

    $loginbg = $theme->setting_file_url('loginbackgroundimage', 'loginbackgroundimage');
    if (!empty($loginbg)) {
        $content .= "body.pagelayout-login #page { background-image: url('$loginbg'); background-size: cover; }\n";
    }

    if (!empty($theme->settings->scss)) {
        $content .= "\n" . $theme->settings->scss;
    }

    return $content;
}

/**
 * Fallback precompiled CSS so the theme works immediately even before SCSS cache builds.
 *
 * @return string
 */
function theme_portal_get_precompiled_css() {
    global $CFG;

    $css = '';
    $boostcss = $CFG->dirroot . '/theme/boost/style/moodle.css';
    if (file_exists($boostcss)) {
        $css .= file_get_contents($boostcss);
    }
    $portalcss = $CFG->dirroot . '/theme/portal/style/portal-fallback.css';
    if (file_exists($portalcss)) {
        $css .= "\n" . file_get_contents($portalcss);
    }
    return $css;
}

/**
 * Serves any files associated with the theme settings.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_portal_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM &&
        ($filearea === 'logo' || $filearea === 'backgroundimage' || $filearea === 'loginbackgroundimage')) {
        $theme = theme_config::load('portal');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    } else {
        send_file_not_found();
    }
}
