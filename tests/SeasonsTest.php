<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * The seasonal calendar and theme recipes of 2.2.0. Plain PHP, no shop:
 *
 *   php tests/SeasonsTest.php
 */
if (PHP_SAPI === 'cli' && !defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '8.1.0'); // standalone run outside PrestaShop
}
if (!defined('_PS_VERSION_')) {
    exit;
}
date_default_timezone_set('UTC');
$root = dirname(__DIR__);
require $root . '/classes/SnowflakesmegSeasons.php';

$pass = 0;
$fail = 0;
function check($label, $ok, $extra = '')
{
    global $pass, $fail;
    if ($ok) {
        ++$pass;
    } else {
        ++$fail;
        echo "FAIL $label $extra\n";
    }
}

// Day after the fourth Thursday of November.
foreach (array(2024 => '2024-11-29', 2025 => '2025-11-28', 2026 => '2026-11-27', 2027 => '2027-11-26', 2028 => '2028-11-24', 2029 => '2029-11-23', 2030 => '2030-11-29') as $year => $day) {
    check('Black Friday ' . $year, SnowflakesmegSeasons::blackFriday($year) === $day, SnowflakesmegSeasons::blackFriday($year));
    check('Black Friday ' . $year . ' is a Friday', date('N', strtotime($day . ' 12:00:00')) === '5');
}

$days = array(
    '2027-01-01' => 'classic', '2027-02-06' => 'classic',
    '2027-02-07' => 'valentine', '2027-02-14' => 'valentine',
    '2027-02-15' => '', '2027-06-21' => '', '2027-09-22' => '',
    '2027-09-23' => 'autumn', '2027-10-23' => 'autumn',
    '2027-10-24' => 'halloween', '2027-10-31' => 'halloween',
    '2027-11-01' => 'autumn', '2027-11-21' => 'autumn',
    '2027-11-22' => 'blackfriday', '2027-11-26' => 'blackfriday', '2027-11-29' => 'blackfriday',
    '2027-11-30' => 'autumn',
    '2027-12-01' => 'christmas', '2027-12-26' => 'christmas',
    '2027-12-27' => 'classic', '2027-12-31' => 'classic',
    // 2030: Black Friday on 29 November, Cyber Monday on 2 December wins over the Christmas mix.
    '2030-11-25' => 'blackfriday', '2030-12-02' => 'blackfriday', '2030-12-03' => 'christmas',
);
foreach ($days as $day => $theme) {
    check('calendar ' . $day, SnowflakesmegSeasons::themeOn($day) === $theme, '[' . SnowflakesmegSeasons::themeOn($day) . ']');
}
check('not a date', SnowflakesmegSeasons::themeOn('soon') === '' && SnowflakesmegSeasons::themeOn('') === '');

check('next after a quiet day', SnowflakesmegSeasons::next('2027-06-21') === array('date' => '2027-09-23', 'theme' => 'autumn'));
check('next during autumn is Halloween', SnowflakesmegSeasons::next('2027-10-01') === array('date' => '2027-10-24', 'theme' => 'halloween'));
check('next after Halloween is autumn again', SnowflakesmegSeasons::next('2027-10-31') === array('date' => '2027-11-01', 'theme' => 'autumn'));
check('next across the new year', SnowflakesmegSeasons::next('2027-12-30') === array('date' => '2028-02-07', 'theme' => 'valentine'));
check('next during the Christmas mix is classic snow', SnowflakesmegSeasons::next('2027-12-24') === array('date' => '2027-12-27', 'theme' => 'classic'));
check('next of nonsense', SnowflakesmegSeasons::next('x') === array('date' => '', 'theme' => ''));

// Every day of four years resolves, and every theme of the calendar exists.
$themes = SnowflakesmegSeasons::themes();
$seen = array();
$bad = 0;
for ($time = mktime(12, 0, 0, 1, 1, 2027); $time < mktime(12, 0, 0, 1, 1, 2031); $time += 86400) {
    $theme = SnowflakesmegSeasons::themeOn(date('Y-m-d', $time));
    if ($theme !== '' && !in_array($theme, $themes, true)) {
        ++$bad;
    }
    $seen[$theme] = true;
}
check('four years: only known themes', $bad === 0);
check('four years: every theme and quiet days occur', count($seen) === count($themes) + 1, implode(',', array_keys($seen)));

foreach ($themes as $theme) {
    $recipe = SnowflakesmegSeasons::recipe($theme);
    check('recipe ' . $theme . ': shape', array_keys($recipe) === array('snow', 'extra', 'extra_share', 'colors', 'tumble'));
    check('recipe ' . $theme . ': something falls', count($recipe['snow']) + count($recipe['extra']) > 0);
    check('recipe ' . $theme . ': share matches its glyphs', ($recipe['extra_share'] === 0) === (count($recipe['extra']) === 0) && ($recipe['extra_share'] === 1) === (count($recipe['snow']) === 0));
    foreach (array_merge($recipe['snow'], $recipe['extra']) as $glyph) {
        check('recipe ' . $theme . ': glyph is valid UTF-8', $glyph !== '' && preg_match('//u', $glyph) === 1);
    }
    foreach ($recipe['colors'] as $color) {
        check('recipe ' . $theme . ': color', preg_match('/^#[0-9a-f]{6}$/', $color) === 1);
    }
}
check('classic has no extras, christmas keeps its snow', SnowflakesmegSeasons::recipe('classic')['extra'] === array() && count(SnowflakesmegSeasons::recipe('christmas')['snow']) === 3);
check('unknown theme falls back to classic snow', SnowflakesmegSeasons::recipe('nope') === SnowflakesmegSeasons::recipe('classic'));
check('confetti has colors and tumbles', count(SnowflakesmegSeasons::recipe('blackfriday')['colors']) >= 4 && SnowflakesmegSeasons::recipe('blackfriday')['tumble'] === true);

$main = str_replace("\r\n", "\n", (string) file_get_contents($root . '/snowflakesmeg.php'));
check('module: auto is a valid theme beside the six', strpos($main, "const THEMES = array('auto', 'classic', 'christmas', 'autumn', 'halloween', 'valentine', 'blackfriday');") !== false);
check('module: a fresh install keeps classic snow', strpos($main, "'SNOWFLAKESMEG_THEME' => 'classic',") !== false);
check('module: nothing is rendered on a quiet day', strpos($main, "return \$this->effectiveTheme() !== '';") !== false);
$css = (string) file_get_contents($root . '/views/css/snowflakes.css');
check('css: no script, no outside file', stripos($css, 'url(') === false && stripos($css, '@import') === false);
check('css: reduced motion still hides everything', (bool) preg_match('/prefers-reduced-motion: reduce\)\s*\{\s*\.snowflakesmeg\s*\{\s*display: none;/', $css));
$tpl = (string) file_get_contents($root . '/views/templates/front/snowflakes.tpl');
check('template: no script tag', stripos($tpl, '<script') === false);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
