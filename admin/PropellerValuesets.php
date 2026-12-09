<?php

namespace Propeller\Admin;

if (! defined('ABSPATH')) exit;

use Gettext\Translation;
use Gettext\Translations;
use Propeller\Includes\Controller\ValuesetController;
use stdClass;

class PropellerValuesets extends PropellerTranslations
{
    const VALUESETS_CONTEXT = 'valuesets';

    public function __construct()
    {
        parent::__construct();
    }

    public function sync_valuesets()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_key($_POST['nonce']), 'propel-ajax-nonce') || !current_user_can('manage_options'))
            die(wp_json_encode(['success' => false, 'message' => __('Security check failed', 'propeller-ecommerce-v2')]));

        // Raise limits only for this handler, and only through WordPress's own
        // API so a host's configured ceiling is respected rather than overridden.
        wp_raise_memory_limit('admin');

        if (function_exists('set_time_limit') && false === strpos(ini_get('disable_functions'), 'set_time_limit'))
            set_time_limit(600);

        $valuesetsController = new ValuesetController();

        $pages = 1;
        $found = 0;
        // One [LANGUAGE => text] per valueset and per valueset item, from every page.
        $translatables = [];

        for ($page = 1; $page <= $pages; $page++) {
            $valuesets = $valuesetsController->get_valuesets(['page' => $page, 'offset' => 20]);

            // A failed page is not "no valuesets": writing now would delete the translations of every valueset on it.
            if (!is_object($valuesets) || !isset($valuesets->items) || !is_array($valuesets->items)) {
                propel_log('Valueset sync stopped at page ' . $page . ': ' . wp_json_encode($valuesets) . "\r\n");

                die(wp_json_encode(['success' => false, 'message' => __('Valuesets could not be loaded, nothing was changed', 'propeller-ecommerce-v2')]));
            }

            $pages = (int) $valuesets->pages;
            $found = (int) $valuesets->itemsFound;

            foreach ($valuesets->items as $valset) {
                $translatables[] = $this->texts_by_language($valset->descriptions ?? []);

                foreach ($valset->valuesetItems->items ?? [] as $item)
                    $translatables[] = $this->texts_by_language($item->descriptions ?? []);
            }
        }

        // msgid => texts. The msgid is the English text, else the Dutch, else the first language given.
        $entries = [];
        foreach ($translatables as $texts) {
            if (count($texts))
                $entries[(string) ($texts['EN'] ?? $texts['NL'] ?? reset($texts))] ??= $texts;
        }

        $return = new stdClass();
        $return->success = true;
        $return->message = __('Synchronized valuesets:', 'propeller-ecommerce-v2') . ' ' . $found;

        if (!count($entries))
            die(wp_json_encode($return));

        $domain        = PROPELLER_PLUGIN_NAME;
        $template_file = $this->translations_path . DIRECTORY_SEPARATOR . $domain . '.pot';
        // The .pot is not in $this->translations, so load_translation() cannot find it.
        $template = is_file($template_file) ? $this->loader->loadFile($template_file) : Translations::create($domain);

        $this->prune_valuesets($template, $entries);

        foreach (array_keys($entries) as $msgid) {
            $entry = Translation::create(self::VALUESETS_CONTEXT, (string) $msgid);

            if (!$template->has($entry))
                $template->add($entry);
        }

        $this->apply_headers($template);
        $this->po_generator->generateFile($template, $template_file);

        // $this->translations is already filled by the constructor; calling get_files() again appended every file twice.
        foreach ($this->translations as $translation_file) {
            $language = $this->get_file_language($translation_file);
            $po       = $this->load_translation($translation_file);

            if (!$po instanceof Translations)
                continue;

            // A clone: mergeWith() adds the template's own entry objects, so translating one leaked into the next file.
            $po = $po->mergeWith(clone $template);
            $this->prune_valuesets($po, $entries);

            // Each file gets its own language's text, found by the msgid; the msgid's own language needs none.
            foreach ($entries as $msgid => $texts) {
                $text  = $texts[$language] ?? '';
                $entry = $po->find(self::VALUESETS_CONTEXT, (string) $msgid);

                if ($entry && '' !== $text && $text !== (string) $msgid)
                    $entry->translate($text);
            }

            $this->po_generator->generateFile($po, $translation_file);
            $this->mo_generator->generateFile($po, $this->translations_path . DIRECTORY_SEPARATOR . sanitize_text_field(pathinfo($translation_file, PATHINFO_FILENAME)) . '.mo');
        }

        die(wp_json_encode($return));
    }

    /**
     * [LANGUAGE => text] from an API descriptions list, leaving out blanks and numbers.
     */
    private function texts_by_language($descriptions)
    {
        $texts = [];

        foreach ((array) $descriptions as $desc) {
            $value = isset($desc->language, $desc->value) ? stripslashes(htmlspecialchars_decode((string) $desc->value)) : '';

            if ('' !== trim($value) && !is_numeric($value))
                $texts[strtoupper($desc->language)] = $value;
        }

        return $texts;
    }

    /**
     * Drops valueset entries the API no longer has, including the empty msgid earlier syncs wrote.
     */
    private function prune_valuesets(Translations $translations, array $entries)
    {
        foreach ($translations->getTranslations() as $entry) {
            if ($entry->getContext() === self::VALUESETS_CONTEXT && !isset($entries[$entry->getOriginal()]))
                $translations->remove($entry);
        }
    }

    public function get_file_language($file_name)
    {
        // propeller-ecommerce-v2-nl_BE.po -> NL: the API speaks the locale's language, not its country.
        $locale = substr(strrchr('-' . pathinfo($file_name, PATHINFO_FILENAME), '-'), 1);

        return strtoupper(explode('_', $locale)[0]);
    }
}
