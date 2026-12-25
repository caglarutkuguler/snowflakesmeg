<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The seasonal themes and the calendar behind the "Automatic" choice.
 * No PrestaShop calls - see tests/SeasonsTest.php. PHP 5.6 compatible.
 */
class SnowflakesmegSeasons
{
    /** Themes a merchant can pick by hand, besides "auto". */
    public static function themes()
    {
        return array('classic', 'christmas', 'autumn', 'halloween', 'valentine', 'blackfriday');
    }

    /**
     * Black Friday is the day after the fourth Thursday of November.
     *
     * @param int $year
     *
     * @return string Y-m-d
     */
    public static function blackFriday($year)
    {
        $weekday = (int) date('N', mktime(12, 0, 0, 11, 1, (int) $year));
        $firstThursday = 1 + ((4 - $weekday + 7) % 7);

        return sprintf('%04d-11-%02d', (int) $year, $firstThursday + 22);
    }

    /**
     * The windows of one year, most specific first: the first one that
     * contains a day wins, so Halloween and Black Friday week sit on top of
     * the autumn leaves.
     *
     * @param int $year
     *
     * @return array[] array(first day, last day, theme)
     */
    public static function calendar($year)
    {
        $year = (int) $year;
        $friday = mktime(12, 0, 0, 11, (int) substr(self::blackFriday($year), 8, 2), $year);

        return array(
            array($year . '-02-07', $year . '-02-14', 'valentine'),
            array($year . '-10-24', $year . '-10-31', 'halloween'),
            // Monday of Black Friday week to Cyber Monday.
            array(date('Y-m-d', $friday - 4 * 86400), date('Y-m-d', $friday + 3 * 86400), 'blackfriday'),
            array($year . '-12-01', $year . '-12-26', 'christmas'),
            array($year . '-12-27', $year . '-12-31', 'classic'),
            array($year . '-01-01', $year . '-02-06', 'classic'),
            array($year . '-09-23', $year . '-11-30', 'autumn'),
        );
    }

    /**
     * @param string $day Y-m-d
     *
     * @return string theme of that day, '' when the calendar shows nothing
     */
    public static function themeOn($day)
    {
        $day = (string) $day;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
            return '';
        }
        foreach (self::calendar((int) substr($day, 0, 4)) as $window) {
            if ($day >= $window[0] && $day <= $window[1]) {
                return $window[2];
            }
        }

        return '';
    }

    /**
     * The next day on which the calendar switches to another theme.
     *
     * @param string $day Y-m-d
     *
     * @return array array('date' => Y-m-d, 'theme' => string), both '' when $day is not a date
     */
    public static function next($day)
    {
        $current = self::themeOn($day);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $day, $m)) {
            return array('date' => '', 'theme' => '');
        }
        $time = mktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
        for ($i = 1; $i <= 366; ++$i) {
            $candidate = date('Y-m-d', $time + $i * 86400);
            $theme = self::themeOn($candidate);
            if ($theme !== '' && $theme !== $current) {
                return array('date' => $candidate, 'theme' => $theme);
            }
        }

        return array('date' => '', 'theme' => '');
    }

    /**
     * What falls in a theme.
     *
     * @param string $theme
     *
     * @return array 'snow' (glyphs tinted with the merchant's color), 'extra' (glyphs with their own colors),
     *               'extra_share' (one piece in this many is an extra; 1 = extras only),
     *               'colors' (when set, each extra gets one of these), 'tumble' (pieces turn while they fall)
     */
    public static function recipe($theme)
    {
        $snow = array("\xE2\x9D\x85", "\xE2\x9D\x86", "\xE2\x9D\x84");
        switch ($theme) {
            case 'christmas':
                return array('snow' => $snow, 'extra' => array("\xF0\x9F\x94\x94", "\xF0\x9F\x8E\xB5", "\xF0\x9F\x8E\x84", "\xE2\x9B\x84", "\xF0\x9F\x8E\x81"), 'extra_share' => 3, 'colors' => array(), 'tumble' => false);
            case 'autumn':
                return array('snow' => array(), 'extra' => array("\xF0\x9F\x8D\x82", "\xF0\x9F\x8D\x81", "\xF0\x9F\x8D\x83"), 'extra_share' => 1, 'colors' => array(), 'tumble' => true);
            case 'halloween':
                return array('snow' => array(), 'extra' => array("\xF0\x9F\x8E\x83", "\xF0\x9F\x91\xBB", "\xF0\x9F\xA6\x87", "\xF0\x9F\x8D\xAC", "\xF0\x9F\x95\xB8"), 'extra_share' => 1, 'colors' => array(), 'tumble' => false);
            case 'valentine':
                return array('snow' => array(), 'extra' => array("\xF0\x9F\x92\x95", "\xF0\x9F\x92\x96", "\xF0\x9F\x92\x98", "\xF0\x9F\x92\x97", "\xF0\x9F\x8C\xB9"), 'extra_share' => 1, 'colors' => array(), 'tumble' => false);
            case 'blackfriday':
                // Plain shapes, each in one of the colors: confetti. No white or black piece,
                // which would vanish on a light or a dark theme.
                return array('snow' => array(), 'extra' => array("\xE2\x96\xA0", "\xE2\x97\x8F", "\xE2\x96\xB2", "\xE2\x97\x86", "\xE2\x96\xAC"), 'extra_share' => 1, 'colors' => array('#f5c518', '#e63946', '#8e44ad', '#2a9d8f', '#ff6fb5', '#4d9de0'), 'tumble' => true);
            default:
                return array('snow' => $snow, 'extra' => array(), 'extra_share' => 0, 'colors' => array(), 'tumble' => false);
        }
    }
}
