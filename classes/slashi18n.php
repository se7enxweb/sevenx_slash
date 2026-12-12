<?php
/**
 * File containing the SlashI18n class.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */

/**
 * Translates a text of sevenx_slash into a given language, independent of the siteaccess locale.
 *
 * The project portal serves its German pages (a subtree) from the same eng-US siteaccess as the English ones, so the
 * i18n operator, which always uses the siteaccess locale, cannot give German there. The texts stay ordinary i18n
 * texts in translations/<locale>/translation.ts (a German siteaccess gets them through i18n as usual); this class
 * reads the file of the locale asked for directly. An empty language means the siteaccess locale (plain i18n).
 */
class SlashI18n
{
    /** locale => context => source => translation */
    private static $catalogues = array();

    /**
     * @param string $context    the i18n context, e.g. "sevenx_slash/releases"
     * @param string $source     the English text
     * @param string $language   a locale code (ger-DE) or '' for the siteaccess locale
     * @param array  $arguments  %name => value, inserted after translating
     */
    public static function tr( $context, $source, $language = '', array $arguments = array() )
    {
        if ( $language === '' || $language === null )
            return ezpI18n::tr( $context, $source, null, $arguments );
        $catalogue = self::catalogue( $language );
        $text = isset( $catalogue[$context][$source] ) && $catalogue[$context][$source] !== '' ? $catalogue[$context][$source] : $source;
        return $arguments ? strtr( $text, $arguments ) : $text;
    }

    /** The finished translations of one locale, read once per process. */
    public static function catalogue( $language )
    {
        if ( isset( self::$catalogues[$language] ) )
            return self::$catalogues[$language];
        $result = array();
        if ( preg_match( '/^[a-z]{3}-[A-Z]{2}$/', $language ) )
        {
            $file = __DIR__ . '/../translations/' . $language . '/translation.ts';
            $xml = is_file( $file ) ? @simplexml_load_file( $file ) : false;
            if ( $xml )
            {
                foreach ( $xml->context as $context )
                {
                    $name = (string)$context->name;
                    foreach ( $context->message as $message )
                    {
                        $translation = $message->translation;
                        if ( (string)$translation === '' || (string)$translation['type'] === 'unfinished' || (string)$translation['type'] === 'obsolete' )
                            continue;
                        $result[$name][(string)$message->source] = (string)$translation;
                    }
                }
            }
        }
        return self::$catalogues[$language] = $result;
    }
}
