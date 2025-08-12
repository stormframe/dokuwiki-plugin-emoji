<?php
/**
 * @license     GPL 2 (http://www.gnu.org/licenses/gpl.html
 * @author      Patrick Brown <ptbrown@whoopdedo.org>
 */
// must be run within Dokuwiki
if(!defined('DOKU_INC')) die();

/*
 * --- JSON Polyfill for legacy plugins on PHP 7/8 ---
 * Stellt eine globale Klasse 'JSON' mit statischen encode/decode-Methoden bereit.
 * Instance-Aufrufe werden per __call auf die statischen Methoden umgebogen.
 */
if (!class_exists('JSON')) {
    class JSON {
        public static function encode($value, $options = 0, $depth = 512) {
            return json_encode($value, $options, $depth);
        }
        public static function decode($json, $assoc = true, $depth = 512, $flags = 0) {
            return json_decode($json, $assoc, $depth, $flags);
        }
        // Erlaubt (new JSON())->encode(...) und ->decode(...)
        public function __call($name, $arguments) {
            if ($name === 'encode') {
                // $arguments: [value, options?, depth?]
                $value   = $arguments[0] ?? null;
                $options = $arguments[1] ?? 0;
                $depth   = $arguments[2] ?? 512;
                return self::encode($value, $options, $depth);
            }
            if ($name === 'decode') {
                // $arguments: [json, assoc?, depth?, flags?]
                $json   = $arguments[0] ?? '';
                $assoc  = $arguments[1] ?? true;
                $depth  = $arguments[2] ?? 512;
                $flags  = $arguments[3] ?? 0;
                return self::decode($json, $assoc, $depth, $flags);
            }
            trigger_error('Call to undefined method JSON::'.$name.'()', E_USER_ERROR);
            return null;
        }
    }
}
// --- End JSON Polyfill ---

class action_plugin_emoji extends DokuWiki_Action_Plugin {

    public function register(Doku_Event_Handler $controller) {
        $controller->register_hook('TPL_METAHEADER_OUTPUT', 'BEFORE', $this, 'tplMetaheaderOutput');
    }

    public function tplMetaheaderOutput(Doku_Event &$event, $param) {
        $assetsrc = DOKU_BASE.'lib/plugins/emoji/';
        switch($this->getConf('assetsrc')) {
            case 'cdn':
                $assetsrc = '//cdn.jsdelivr.net/emojione/';
                break;
            case 'external':
                $asseturi = $this->getConf('asseturi');
                if($asseturi) $assetsrc = $asseturi;
                break;
        }

        /* Insert JS variable for CDN server. */
        $event->data['script'][] = array(
            'type'  => 'text/javascript',
            '_data' => 'var emoji_assetsrc = ' . json_encode($assetsrc) . ';'
        );
    }

}
