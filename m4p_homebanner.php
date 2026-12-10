<?php

/**
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/M4pHomebannerSeed.php';

class M4p_Homebanner extends Module
{
    private const TILES = 3;
    private const BANNER_FIELDS = ['SECTION_TITLE', 'KICKER', 'TITLE', 'TEXT', 'CTA_TEXT', 'CTA_URL'];
    private const TILE_FIELDS = ['TITLE', 'TEXT', 'LINK_TEXT', 'LINK_URL', 'AUDIENCE', 'VIEW', 'DARK', 'PLACEMENT'];
    /** Fields with one value per language: the texts and the link addresses. */
    private const LANG_BANNER_FIELDS = ['SECTION_TITLE', 'KICKER', 'TITLE', 'TEXT', 'CTA_TEXT', 'CTA_URL'];
    private const LANG_TILE_FIELDS = ['TITLE', 'TEXT', 'LINK_TEXT', 'LINK_URL'];
    private const AUDIENCES = ['all', 'guest', 'customer'];
    private const VIEW_BOTH = 'both';
    private const VIEW_B2C_GUESTS = 'b2c_guests';
    private const VIEWS = [self::VIEW_BOTH, 'b2b', 'b2c', self::VIEW_B2C_GUESTS];
    private const CORE_MODULE = 'm4p_core';
    private const IMAGE_DIR = 'm4p_homebanner/';
    private const IMAGE_MAX_BYTES = 8388608;
    private const IMAGE_MAX_WIDTH = 2048;

    public function __construct()
    {
        $this->name = 'm4p_homebanner';
        $this->tab = 'front_office_features';
        $this->version = '2.2.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Home banners', [], 'Modules.M4phomebanner.Admin');
        $this->description = $this->trans('A large photo banner and link tiles on the home page, separately for guests and signed-in customers.', [], 'Modules.M4phomebanner.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'actionFrontControllerSetMedia'])
            && M4pHomebannerSeed::run($this);
    }

    public function uninstall(): bool
    {
        foreach ($this->configKeys() as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('M4P_HB_IMAGE');
        foreach (glob(_PS_IMG_DIR_ . self::IMAGE_DIR . 'banner-*') ?: [] as $file) {
            unlink($file);
        }

        return parent::uninstall();
    }

    /** @return string[] */
    private function configKeys(): array
    {
        $keys = array_map(fn (string $field): string => 'M4P_HB_' . $field, self::BANNER_FIELDS);
        foreach (range(1, self::TILES) as $i) {
            foreach (self::TILE_FIELDS as $field) {
                $keys[] = "M4P_HB_TILE_{$i}_{$field}";
            }
        }

        return $keys;
    }

    /** @return string[] */
    private function langKeys(): array
    {
        $keys = array_map(fn (string $field): string => 'M4P_HB_' . $field, self::LANG_BANNER_FIELDS);
        foreach (range(1, self::TILES) as $i) {
            foreach (self::LANG_TILE_FIELDS as $field) {
                $keys[] = "M4P_HB_TILE_{$i}_{$field}";
            }
        }

        return $keys;
    }

    private function text(string $key): string
    {
        return trim((string) Configuration::get($key, (int) $this->context->language->id));
    }

    /**
     * A path from the shop root ("/best-sales") gets the current address of the shop, so it survives a move to
     * another domain or folder; a full address is used as entered.
     */
    private function href(string $key): string
    {
        $url = $this->text($key);
        if ($url === '' || $url[0] !== '/' || substr($url, 0, 2) === '//') {
            return $url;
        }

        return rtrim($this->context->shop->getBaseURL(true), '/') . $url;
    }

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submitM4pHomebanner')) {
            $langKeys = $this->langKeys();
            foreach ($this->configKeys() as $key) {
                if (in_array($key, $langKeys, true)) {
                    $values = [];
                    foreach (Language::getIDs(false) as $idLang) {
                        $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
                    }
                    Configuration::updateValue($key, $values);
                    continue;
                }
                $value = trim((string) Tools::getValue($key));
                if (substr($key, -9) === '_AUDIENCE' && !in_array($value, self::AUDIENCES, true)) {
                    $value = 'all';
                }
                if (substr($key, -5) === '_VIEW' && !in_array($value, self::VIEWS, true)) {
                    $value = self::VIEW_BOTH;
                }
                if (substr($key, -10) === '_PLACEMENT') {
                    $value = substr((string) preg_replace('/[^a-z0-9_-]/', '', strtolower($value)), 0, 40);
                }
                Configuration::updateValue($key, substr($key, -5) === '_DARK' ? (int) $value : $value);
            }
            $error = $this->saveUploadedImage();
            $output .= $error !== '' ? $this->displayError($error) : $this->displayConfirmation($this->trans('Settings saved.', [], 'Modules.M4phomebanner.Admin'));
        }

        return $output . $this->renderForm();
    }

    /** Stores the uploaded banner photo in every format from PS_IMAGE_FORMAT; returns an error for the employee or ''. */
    private function saveUploadedImage(): string
    {
        $file = $_FILES['M4P_HB_IMAGE'] ?? null;
        if (!$file || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK || (int) $file['size'] > self::IMAGE_MAX_BYTES) {
            return $this->trans('The photo was not uploaded. Choose a JPG, PNG or WEBP file up to 8 MB.', [], 'Modules.M4phomebanner.Admin');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !getimagesize($file['tmp_name'])) {
            return $this->trans('This is not a photo. Choose a JPG, PNG or WEBP file.', [], 'Modules.M4phomebanner.Admin');
        }

        $name = $this->writeImage($file['tmp_name']);
        if ($name === '') {
            return $this->trans('The photo was not saved. Try another file.', [], 'Modules.M4phomebanner.Admin');
        }
        $this->deleteImage((string) Configuration::get('M4P_HB_IMAGE'));
        Configuration::updateValue('M4P_HB_IMAGE', $name);

        return '';
    }

    /** Writes banner-<time>.<format> for each configured format; returns the base name or '' on failure. */
    public function writeImage(string $source): string
    {
        $dir = _PS_IMG_DIR_ . self::IMAGE_DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return '';
        }
        [$width, $height] = getimagesize($source) ?: [0, 0];
        $targetWidth = min($width, self::IMAGE_MAX_WIDTH);
        $targetHeight = $width > 0 ? (int) round($height * $targetWidth / $width) : 0;
        $name = 'banner-' . time();
        foreach ($this->imageFormats() as $format) {
            if (!ImageManager::resize($source, $dir . $name . '.' . $format, $targetWidth, $targetHeight, $format, true)) {
                $this->deleteImage($name);

                return '';
            }
        }

        return $name;
    }

    private function deleteImage(string $name): void
    {
        if ($name === '') {
            return;
        }
        foreach (['jpg', 'png', 'webp', 'avif'] as $format) {
            $path = _PS_IMG_DIR_ . self::IMAGE_DIR . $name . '.' . $format;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /** @return string[] */
    private function imageFormats(): array
    {
        $formats = array_filter(array_map('trim', explode(',', (string) Configuration::get('PS_IMAGE_FORMAT'))));

        return array_values(array_intersect($formats ?: ['jpg'], ['jpg', 'png', 'webp', 'avif']));
    }

    private function renderForm(): string
    {
        $audiences = [
            ['id' => 'all', 'name' => $this->trans('Everyone', [], 'Modules.M4phomebanner.Admin')],
            ['id' => 'guest', 'name' => $this->trans('Guests only', [], 'Modules.M4phomebanner.Admin')],
            ['id' => 'customer', 'name' => $this->trans('Signed-in customers only', [], 'Modules.M4phomebanner.Admin')],
        ];
        $views = [
            ['id' => self::VIEW_BOTH, 'name' => $this->trans('Both views', [], 'Modules.M4phomebanner.Admin')],
            ['id' => 'b2b', 'name' => $this->trans('Company view (B2B)', [], 'Modules.M4phomebanner.Admin')],
            ['id' => 'b2c', 'name' => $this->trans('Consumer view (B2C)', [], 'Modules.M4phomebanner.Admin')],
            ['id' => self::VIEW_B2C_GUESTS, 'name' => $this->trans('Consumer view (B2C) and guests', [], 'Modules.M4phomebanner.Admin')],
        ];
        $image = (string) Configuration::get('M4P_HB_IMAGE');
        $forms = [[
            'form' => [
                'legend' => ['title' => $this->trans('Large banner', [], 'Modules.M4phomebanner.Admin'), 'icon' => 'icon-picture'],
                'input' => [
                    ['type' => 'text', 'name' => 'M4P_HB_SECTION_TITLE', 'lang' => true, 'label' => $this->trans('Section title', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HB_KICKER', 'lang' => true, 'label' => $this->trans('Kicker', [], 'Modules.M4phomebanner.Admin'), 'desc' => $this->trans('One word above the title, e.g. "Season".', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HB_TITLE', 'lang' => true, 'label' => $this->trans('Banner title', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'textarea', 'name' => 'M4P_HB_TEXT', 'lang' => true, 'label' => $this->trans('Text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HB_CTA_TEXT', 'lang' => true, 'label' => $this->trans('Button text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => 'M4P_HB_CTA_URL', 'lang' => true, 'label' => $this->trans('Button address', [], 'Modules.M4phomebanner.Admin'), 'desc' => $this->trans('A full address or a path from the shop address, e.g. /new-products.', [], 'Modules.M4phomebanner.Admin')],
                    [
                        'type' => 'file', 'name' => 'M4P_HB_IMAGE', 'label' => $this->trans('Photo', [], 'Modules.M4phomebanner.Admin'),
                        'desc' => $this->trans('JPG, PNG or WEBP up to 8 MB, landscape 21:9 or wider. Keep the subject on the right – the text sits on the left part.', [], 'Modules.M4phomebanner.Admin')
                            . ($image !== '' ? ' ' . $this->trans('The current photo stays until you choose a new one.', [], 'Modules.M4phomebanner.Admin') : ''),
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4phomebanner.Admin')],
            ],
        ]];
        foreach (range(1, self::TILES) as $i) {
            $forms[] = ['form' => [
                'legend' => ['title' => $this->trans('Tile %number%', ['%number%' => $i], 'Modules.M4phomebanner.Admin'), 'icon' => 'icon-th-large'],
                'input' => [
                    ['type' => 'text', 'name' => "M4P_HB_TILE_{$i}_TITLE", 'lang' => true, 'label' => $this->trans('Title', [], 'Modules.M4phomebanner.Admin'), 'desc' => $this->trans('Empty: the tile is hidden.', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'textarea', 'name' => "M4P_HB_TILE_{$i}_TEXT", 'lang' => true, 'label' => $this->trans('Text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => "M4P_HB_TILE_{$i}_LINK_TEXT", 'lang' => true, 'label' => $this->trans('Link text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'text', 'name' => "M4P_HB_TILE_{$i}_LINK_URL", 'lang' => true, 'label' => $this->trans('Link address', [], 'Modules.M4phomebanner.Admin'), 'desc' => $this->trans('A full address or a path from the shop address, e.g. /new-products.', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'select', 'name' => "M4P_HB_TILE_{$i}_AUDIENCE", 'label' => $this->trans('Who sees the tile', [], 'Modules.M4phomebanner.Admin'), 'options' => ['query' => $audiences, 'id' => 'id', 'name' => 'name']],
                    [
                        'type' => 'select', 'name' => "M4P_HB_TILE_{$i}_VIEW", 'label' => $this->trans('Shop view', [], 'Modules.M4phomebanner.Admin'),
                        'desc' => $this->trans('E.g. a tile about the account manager only in the company view. Works together with "Who sees the tile".', [], 'Modules.M4phomebanner.Admin'),
                        'options' => ['query' => $views, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text', 'name' => "M4P_HB_TILE_{$i}_PLACEMENT", 'label' => $this->trans('Contact place in statistics', [], 'Modules.M4phomebanner.Admin'),
                        'desc' => $this->trans('Optional. The name of the contact place your analytics counts, e.g. account_manager. Empty: the tile is not counted.', [], 'Modules.M4phomebanner.Admin'),
                    ],
                    [
                        'type' => 'switch', 'name' => "M4P_HB_TILE_{$i}_DARK", 'label' => $this->trans('Dark background', [], 'Modules.M4phomebanner.Admin'), 'is_bool' => true,
                        'values' => [['id' => "dark_{$i}_on", 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.M4phomebanner.Admin')], ['id' => "dark_{$i}_off", 'value' => 0, 'label' => $this->trans('No', [], 'Modules.M4phomebanner.Admin')]],
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4phomebanner.Admin')],
            ]];
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->submit_action = 'submitM4pHomebanner';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $langKeys = $this->langKeys();
        foreach ($this->configKeys() as $key) {
            if (!in_array($key, $langKeys, true)) {
                $helper->tpl_vars['fields_value'][$key] = Configuration::get($key);
                continue;
            }
            foreach (Language::getIDs(false) as $idLang) {
                $helper->tpl_vars['fields_value'][$key][(int) $idLang] = Configuration::get($key, (int) $idLang);
            }
        }
        foreach (range(1, self::TILES) as $i) {
            $helper->tpl_vars['fields_value']["M4P_HB_TILE_{$i}_VIEW"] = $this->tileView($i);
        }

        return $helper->generateForm($forms);
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-homebanner', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
    }

    public function hookDisplayHome(): string
    {
        $isCustomer = $this->context->customer->isLogged();
        $shopView = $this->shopView();
        $tiles = [];
        foreach (range(1, self::TILES) as $i) {
            $title = $this->text("M4P_HB_TILE_{$i}_TITLE");
            $audience = (string) Configuration::get("M4P_HB_TILE_{$i}_AUDIENCE") ?: 'all';
            $visible = $audience === 'all' || ($audience === 'customer') === $isCustomer;
            $view = $this->tileView($i);
            $inView = $view === $shopView || in_array(self::VIEW_BOTH, [$view, $shopView], true)
                || ($view === self::VIEW_B2C_GUESTS && (!$isCustomer || $shopView === 'b2c'));
            if ($title === '' || !$visible || !$inView) {
                continue;
            }
            $tiles[] = [
                'title' => $title,
                'text' => $this->text("M4P_HB_TILE_{$i}_TEXT"),
                'link_text' => $this->text("M4P_HB_TILE_{$i}_LINK_TEXT"),
                'link_url' => $this->href("M4P_HB_TILE_{$i}_LINK_URL"),
                'dark' => (bool) Configuration::get("M4P_HB_TILE_{$i}_DARK"),
                'placement' => (string) Configuration::get("M4P_HB_TILE_{$i}_PLACEMENT"),
            ];
        }
        $title = $this->text('M4P_HB_TITLE');
        if ($title === '' && $tiles === []) {
            return '';
        }

        $this->context->smarty->assign('m4p_hb', [
            'section_title' => $this->text('M4P_HB_SECTION_TITLE'),
            'kicker' => $this->text('M4P_HB_KICKER'),
            'title' => $title,
            'text' => $this->text('M4P_HB_TEXT'),
            'cta_text' => $this->text('M4P_HB_CTA_TEXT'),
            'cta_url' => $this->href('M4P_HB_CTA_URL'),
            'image' => $this->imageSources(),
            'tiles' => $tiles,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/banner.tpl');
    }

    private function tileView(int $tile): string
    {
        $view = (string) Configuration::get("M4P_HB_TILE_{$tile}_VIEW");

        return in_array($view, self::VIEWS, true) ? $view : self::VIEW_BOTH;
    }

    /** Current shop view from m4p_core, 'b2b' or 'b2c'; without m4p_core every tile shows in both views. */
    private function shopView(): string
    {
        if (!Module::isEnabled(self::CORE_MODULE) || !Module::getInstanceByName(self::CORE_MODULE) || !class_exists('M4pCoreShopMode')) {
            return self::VIEW_BOTH;
        }

        return M4pCoreShopMode::current($this->context) === M4pCoreShopMode::B2C ? 'b2c' : 'b2b';
    }

    /** @return array<string, string> format => URL of the stored banner photo plus 'src' for <img>, empty without one */
    private function imageSources(): array
    {
        $name = (string) Configuration::get('M4P_HB_IMAGE');
        if ($name === '') {
            return [];
        }
        $sources = [];
        foreach ($this->imageFormats() as $format) {
            if (is_file(_PS_IMG_DIR_ . self::IMAGE_DIR . $name . '.' . $format)) {
                $sources[$format] = _PS_IMG_ . self::IMAGE_DIR . $name . '.' . $format;
            }
        }

        if ($sources !== []) {
            $sources['src'] = $sources['jpg'] ?? $sources['png'] ?? reset($sources);
        }

        return $sources;
    }
}
