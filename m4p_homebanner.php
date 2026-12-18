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
    private const MAX_TILES = 8;
    private const DEFAULT_TILES = 3;
    private const TILES_KEY = 'M4P_HB_TILES';
    private const ORDER_FIELD = 'M4P_HB_TILE_ORDER';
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
    private const PAGE_ID = 'm4p-homebanner';
    private const SUBMIT = 'submitM4pHomebanner';

    public function __construct()
    {
        $this->name = 'm4p_homebanner';
        $this->tab = 'front_office_features';
        $this->version = '2.3.0';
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
        $keys[] = self::TILES_KEY;
        foreach (range(1, self::MAX_TILES) as $i) {
            foreach (self::TILE_FIELDS as $field) {
                $keys[] = "M4P_HB_TILE_{$i}_{$field}";
            }
        }

        return $keys;
    }

    /** Tiles in use: three until the employee saves another number, at least one, at most eight. */
    private function tileCount(): int
    {
        if (!Configuration::hasKey(self::TILES_KEY)) {
            return self::DEFAULT_TILES;
        }

        return max(1, min(self::MAX_TILES, (int) Configuration::get(self::TILES_KEY)));
    }

    /** @return string[] */
    private function langKeys(): array
    {
        $keys = array_map(fn (string $field): string => 'M4P_HB_' . $field, self::LANG_BANNER_FIELDS);
        foreach (range(1, self::MAX_TILES) as $i) {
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
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $this->saveSettings();
            $error = $this->saveUploadedImage();
            if ($error === '') {
                Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
            }
            $alerts[] = ['type' => 'danger', 'text' => $error . ' ' . $this->trans('The other settings were saved.', [], 'Modules.M4phomebanner.Admin')];
        }
        if (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4phomebanner.Admin')];
        }

        $controller = $this->context->controller;
        foreach (['m4p-admin', 'back'] as $file) {
            $controller->addCSS($this->_path . 'views/css/' . $file . '.css?v=' . filemtime(__DIR__ . '/views/css/' . $file . '.css'), 'all');
            $controller->addJS($this->_path . 'views/js/' . $file . '.js?v=' . filemtime(__DIR__ . '/views/js/' . $file . '.js'));
        }
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    private function saveSettings(): void
    {
        foreach (self::LANG_BANNER_FIELDS as $field) {
            Configuration::updateValue('M4P_HB_' . $field, $this->postedLangValues('M4P_HB_' . $field));
        }
        $this->saveTiles();
    }

    /** Saves the posted tiles in the order of the order field as tiles 1..n and removes the ones after them. */
    private function saveTiles(): void
    {
        if (!Tools::getIsset(self::ORDER_FIELD)) {
            return;
        }
        $slots = array_slice(array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string) Tools::getValue(self::ORDER_FIELD))),
            static function (int $slot): bool {
                return $slot >= 1 && $slot <= self::MAX_TILES;
            },
        ))), 0, self::MAX_TILES);
        if ($slots === []) {
            return;
        }

        $tiles = [];
        foreach ($slots as $slot) {
            $tile = [];
            foreach (self::TILE_FIELDS as $field) {
                $tile[$field] = in_array($field, self::LANG_TILE_FIELDS, true)
                    ? $this->postedLangValues("M4P_HB_TILE_{$slot}_{$field}")
                    : $this->postedTileValue($field, trim((string) Tools::getValue("M4P_HB_TILE_{$slot}_{$field}")));
            }
            $tiles[] = $tile;
        }

        foreach (range(1, self::MAX_TILES) as $position) {
            foreach (self::TILE_FIELDS as $field) {
                $key = "M4P_HB_TILE_{$position}_{$field}";
                if (isset($tiles[$position - 1])) {
                    Configuration::updateValue($key, $tiles[$position - 1][$field]);
                } else {
                    Configuration::deleteByName($key);
                }
            }
        }
        Configuration::updateValue(self::TILES_KEY, count($tiles));
    }

    /** @return int|string */
    private function postedTileValue(string $field, string $value)
    {
        switch ($field) {
            case 'AUDIENCE':
                return in_array($value, self::AUDIENCES, true) ? $value : 'all';
            case 'VIEW':
                return in_array($value, self::VIEWS, true) ? $value : self::VIEW_BOTH;
            case 'DARK':
                return (int) (bool) $value;
            case 'PLACEMENT':
                return substr((string) preg_replace('/[^a-z0-9_-]/', '', strtolower($value)), 0, 40);
            default:
                return $value;
        }
    }

    /** @return array<int, string> */
    private function postedLangValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
        }

        return $values;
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

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;

        $page = [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'multipart' => true,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HB',
                'name' => $this->displayName,
                'purpose' => $this->trans('A large banner with a photo and up to eight tiles with links on the home page.', [], 'Modules.M4phomebanner.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4phomebanner.Admin') : $this->trans('Disabled', [], 'Modules.M4phomebanner.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4phomebanner.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4phomebanner.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4phomebanner.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4phomebanner.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4phomebanner.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4phomebanner.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4phomebanner.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4phomebanner.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4phomebanner.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4phomebanner.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4phomebanner.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4phomebanner.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4phomebanner.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4phomebanner.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4phomebanner.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4phomebanner.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4phomebanner.Admin'),
                'file_pending' => $this->trans('saved with the settings', [], 'Modules.M4phomebanner.Admin'),
            ],
        ];
        $page['tabs'] = [
            ['id' => 'banner', 'label' => $this->trans('Large banner', [], 'Modules.M4phomebanner.Admin'), 'cards' => $this->bannerCards()],
            ['id' => 'tiles', 'label' => $this->trans('Tiles', [], 'Modules.M4phomebanner.Admin'), 'cards' => [[
                'title' => $this->trans('Tiles next to the banner', [], 'Modules.M4phomebanner.Admin'),
                'desc' => $this->trans('From 1 to %max% tiles, shown in this order. A tile without a title is hidden.', ['%max%' => self::MAX_TILES], 'Modules.M4phomebanner.Admin'),
                'fields' => [['type' => 'html', 'html' => $this->tilesHtml($page)]],
            ]]],
        ];

        return $page;
    }

    /** @return array<int, string> */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
        }

        return $values;
    }

    private function urlHelp(): string
    {
        return $this->trans('A full address or a path from the shop address, e.g. /new-products.', [], 'Modules.M4phomebanner.Admin');
    }

    /** @return array<int, array<string, mixed>> */
    private function bannerCards(): array
    {
        $this->context->smarty->assign('m4p_hb_image', ['url' => $this->imageSources()['src'] ?? '']);

        return [
            [
                'title' => $this->trans('Section heading', [], 'Modules.M4phomebanner.Admin'),
                'fields' => [[
                    'type' => 'ml_text', 'name' => 'M4P_HB_SECTION_TITLE', 'value' => $this->langValues('M4P_HB_SECTION_TITLE'),
                    'label' => $this->trans('Section title', [], 'Modules.M4phomebanner.Admin'),
                    'help' => $this->trans('Empty: the section has no title.', [], 'Modules.M4phomebanner.Admin'),
                ]],
            ],
            [
                'title' => $this->trans('Banner', [], 'Modules.M4phomebanner.Admin'),
                'desc' => $this->trans('Without a banner title only the tiles are shown.', [], 'Modules.M4phomebanner.Admin'),
                'fields' => [
                    ['type' => 'ml_text', 'name' => 'M4P_HB_KICKER', 'value' => $this->langValues('M4P_HB_KICKER'), 'label' => $this->trans('Kicker', [], 'Modules.M4phomebanner.Admin'), 'help' => $this->trans('One word above the title, e.g. "Season".', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_text', 'name' => 'M4P_HB_TITLE', 'value' => $this->langValues('M4P_HB_TITLE'), 'label' => $this->trans('Banner title', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_textarea', 'name' => 'M4P_HB_TEXT', 'value' => $this->langValues('M4P_HB_TEXT'), 'rows' => 3, 'label' => $this->trans('Text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_text', 'name' => 'M4P_HB_CTA_TEXT', 'value' => $this->langValues('M4P_HB_CTA_TEXT'), 'label' => $this->trans('Button text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_text', 'name' => 'M4P_HB_CTA_URL', 'value' => $this->langValues('M4P_HB_CTA_URL'), 'label' => $this->trans('Button address', [], 'Modules.M4phomebanner.Admin'), 'help' => $this->urlHelp()],
                ],
            ],
            [
                'title' => $this->trans('Banner photo', [], 'Modules.M4phomebanner.Admin'),
                'fields' => [['type' => 'html', 'html' => $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/image.tpl')]],
            ],
        ];
    }

    private function tilesHtml(array $page): string
    {
        $audiences = $this->audienceOptions();
        $views = $this->viewOptions();
        $audienceLabels = array_column($audiences, 'label', 'value');
        $viewLabels = array_column($views, 'label', 'value');
        $idLang = (int) $page['lang_id'];
        $count = $this->tileCount();
        $tiles = [];
        foreach (range(1, self::MAX_TILES) as $i) {
            $audience = (string) Configuration::get("M4P_HB_TILE_{$i}_AUDIENCE") ?: 'all';
            $tiles[] = [
                'id' => $i,
                'used' => $i <= $count,
                'label' => $this->trans('Tile %number%', ['%number%' => $i], 'Modules.M4phomebanner.Admin'),
                'name' => trim((string) Configuration::get("M4P_HB_TILE_{$i}_TITLE", $idLang)),
                'who' => ($audienceLabels[$audience] ?? '') . ' – ' . ($viewLabels[$this->tileView($i)] ?? ''),
                'fields' => [
                    ['type' => 'ml_text', 'name' => "M4P_HB_TILE_{$i}_TITLE", 'value' => $this->langValues("M4P_HB_TILE_{$i}_TITLE"), 'label' => $this->trans('Title', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_text', 'name' => "M4P_HB_TILE_{$i}_LINK_TEXT", 'value' => $this->langValues("M4P_HB_TILE_{$i}_LINK_TEXT"), 'label' => $this->trans('Link text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_textarea', 'wide' => true, 'name' => "M4P_HB_TILE_{$i}_TEXT", 'value' => $this->langValues("M4P_HB_TILE_{$i}_TEXT"), 'rows' => 2, 'label' => $this->trans('Text', [], 'Modules.M4phomebanner.Admin')],
                    ['type' => 'ml_text', 'wide' => true, 'name' => "M4P_HB_TILE_{$i}_LINK_URL", 'value' => $this->langValues("M4P_HB_TILE_{$i}_LINK_URL"), 'label' => $this->trans('Link address', [], 'Modules.M4phomebanner.Admin'), 'help' => $this->urlHelp()],
                    ['type' => 'select', 'name' => "M4P_HB_TILE_{$i}_AUDIENCE", 'value' => $audience, 'options' => $audiences, 'label' => $this->trans('Who sees the tile', [], 'Modules.M4phomebanner.Admin')],
                    [
                        'type' => 'select', 'name' => "M4P_HB_TILE_{$i}_VIEW", 'value' => $this->tileView($i), 'options' => $views,
                        'label' => $this->trans('Shop view', [], 'Modules.M4phomebanner.Admin'),
                        'help' => $this->trans('E.g. a tile about the account manager only in the company view. Works together with "Who sees the tile".', [], 'Modules.M4phomebanner.Admin'),
                    ],
                    ['type' => 'switch', 'name' => "M4P_HB_TILE_{$i}_DARK", 'value' => (int) Configuration::get("M4P_HB_TILE_{$i}_DARK"), 'label' => $this->trans('Dark background', [], 'Modules.M4phomebanner.Admin')],
                    [
                        'type' => 'text', 'name' => "M4P_HB_TILE_{$i}_PLACEMENT", 'value' => (string) Configuration::get("M4P_HB_TILE_{$i}_PLACEMENT"),
                        'label' => $this->trans('Contact place in statistics', [], 'Modules.M4phomebanner.Admin'),
                        'help' => $this->trans('Optional. The name of the contact place your analytics counts, e.g. account_manager. Empty: the tile is not counted.', [], 'Modules.M4phomebanner.Admin'),
                    ],
                ],
            ];
        }
        $this->context->smarty->assign([
            'm4p_page' => $page,
            'm4p_hb_tiles' => [
                'tiles' => $tiles,
                'max' => self::MAX_TILES,
                'order_name' => self::ORDER_FIELD,
                'order' => implode(',', range(1, $count)),
                'i18n' => [
                    'untitled' => $this->trans('No title – the tile is hidden', [], 'Modules.M4phomebanner.Admin'),
                    'changed' => $this->trans('Changed', [], 'Modules.M4phomebanner.Admin'),
                    'tile' => $this->trans('Tile %number%', [], 'Modules.M4phomebanner.Admin'),
                    'count' => $this->trans('Tiles: %count% of %total%', [], 'Modules.M4phomebanner.Admin'),
                    'up' => $this->trans('Move up', [], 'Modules.M4phomebanner.Admin'),
                    'down' => $this->trans('Move down', [], 'Modules.M4phomebanner.Admin'),
                    'remove' => $this->trans('Remove tile', [], 'Modules.M4phomebanner.Admin'),
                    'add' => $this->trans('Add tile', [], 'Modules.M4phomebanner.Admin'),
                ],
            ],
        ]);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/tiles.tpl');
    }

    /** @return array<int, array{value: string, label: string}> */
    private function audienceOptions(): array
    {
        return [
            ['value' => 'all', 'label' => $this->trans('Everyone', [], 'Modules.M4phomebanner.Admin')],
            ['value' => 'guest', 'label' => $this->trans('Guests only', [], 'Modules.M4phomebanner.Admin')],
            ['value' => 'customer', 'label' => $this->trans('Signed-in customers only', [], 'Modules.M4phomebanner.Admin')],
        ];
    }

    /** @return array<int, array{value: string, label: string}> */
    private function viewOptions(): array
    {
        return [
            ['value' => self::VIEW_BOTH, 'label' => $this->trans('Both views', [], 'Modules.M4phomebanner.Admin')],
            ['value' => 'b2b', 'label' => $this->trans('Company view (B2B)', [], 'Modules.M4phomebanner.Admin')],
            ['value' => 'b2c', 'label' => $this->trans('Consumer view (B2C)', [], 'Modules.M4phomebanner.Admin')],
            ['value' => self::VIEW_B2C_GUESTS, 'label' => $this->trans('Consumer view (B2C) and guests', [], 'Modules.M4phomebanner.Admin')],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4phomebanner.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4phomebanner.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4phomebanner.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $info = $this->trans('Information', [], 'Modules.M4phomebanner.Admin');
        $banner = trim((string) Configuration::get('M4P_HB_TITLE', $idLang)) !== '';
        $photo = $this->imageSources() !== [];
        $count = $this->tileCount();
        $tiles = count(array_filter(range(1, $count), static function (int $i) use ($idLang): bool {
            return trim((string) Configuration::get("M4P_HB_TILE_{$i}_TITLE", $idLang)) !== '';
        }));
        $shown = $banner || $tiles > 0;

        return [
            [
                'label' => $this->trans('Home page', [], 'Modules.M4phomebanner.Admin'),
                'value' => $shown ? $this->trans('Section shown', [], 'Modules.M4phomebanner.Admin') : $this->trans('Section hidden', [], 'Modules.M4phomebanner.Admin'),
                'note' => $shown ? '' : $this->trans('Fill in the banner title or a tile title', [], 'Modules.M4phomebanner.Admin'),
                'state' => $shown ? 'ok' : 'warning',
                'state_label' => $shown ? $this->trans('Fine', [], 'Modules.M4phomebanner.Admin') : $this->trans('The section is not shown', [], 'Modules.M4phomebanner.Admin'),
            ],
            [
                'label' => $this->trans('Large banner', [], 'Modules.M4phomebanner.Admin'),
                'value' => $banner ? $this->trans('Shown', [], 'Modules.M4phomebanner.Admin') : $this->trans('Hidden', [], 'Modules.M4phomebanner.Admin'),
                'note' => $banner ? ($photo ? $this->trans('With a photo', [], 'Modules.M4phomebanner.Admin') : $this->trans('No photo', [], 'Modules.M4phomebanner.Admin')) : '',
                'state' => $banner && !$photo ? 'warning' : ($banner ? 'ok' : 'empty'),
                'state_label' => $banner && !$photo ? $this->trans('The banner has no photo', [], 'Modules.M4phomebanner.Admin') : $info,
            ],
            [
                'label' => $this->trans('Tiles', [], 'Modules.M4phomebanner.Admin'), 'value' => $tiles,
                'suffix' => $this->trans('of %total%', ['%total%' => $count], 'Modules.M4phomebanner.Admin'),
                'state' => $tiles ? 'ok' : 'empty', 'state_label' => $info,
            ],
        ];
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
        foreach (range(1, $this->tileCount()) as $i) {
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
        $tiles = $this->tileLayout($tiles, $title !== '');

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

    /**
     * Layout classes: beside the banner two tiles, then rows of three; a last row of one or two tiles fills the width.
     * On a tablet the tiles go in pairs and an odd last tile takes the whole row.
     *
     * @param array<int, array<string, mixed>> $tiles
     *
     * @return array<int, array<string, mixed>>
     */
    private function tileLayout(array $tiles, bool $banner): array
    {
        $total = count($tiles);
        $rowStart = $banner ? min(2, $total) : 0;
        $rest = ($total - $rowStart) % 3;
        foreach ($tiles as $index => $tile) {
            $fromEnd = $total - $index;
            $classes = [];
            if ($index >= $rowStart && $rest === 1 && $fromEnd === 1) {
                $classes[] = 'm4p-hb__tile--row';
            } elseif ($index >= $rowStart && $rest === 2 && $fromEnd <= 2) {
                $classes[] = 'm4p-hb__tile--half';
            }
            if ($total % 2 === 1 && $fromEnd === 1) {
                $classes[] = 'm4p-hb__tile--last-odd';
            }
            $tiles[$index]['layout'] = implode(' ', $classes);
        }

        return $tiles;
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
