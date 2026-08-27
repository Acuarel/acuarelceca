<?php
/**
 * Stubs PrestaShop 1.6 autocontenidos para Intelephense (acuarelceca).
 * No dependen de clases *Core ni se cargan en runtime.
 *
 * @author Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

class ObjectModel
{
    /** @var int|null */
    public $id;

    public function __construct($id = null) {}
}

class Module
{
    /** @var int|null */
    public $id;
    /** @var string */
    public $name;
    /** @var string */
    public $tab;
    /** @var string */
    public $version;
    /** @var string */
    public $author;
    /** @var string */
    public $module_key;
    /** @var bool */
    public $bootstrap;
    /** @var bool */
    public $lang;
    /** @var string */
    public $page;
    /** @var string */
    public $displayName;
    /** @var string */
    public $description;
    /** @var string */
    public $confirmUninstall;
    /** @var bool */
    public $active;
    /** @var string */
    public $_path;
    /** @var string ruta pública del módulo (uso custom acuarelceca) */
    public $path;
    /** @var Context */
    public $context;
    /** @var string */
    public $table;
    /** @var string */
    public $identifier;
    /** @var array formulario HelperForm (PS modules) */
    public $fields_form;
    /** @var array */
    protected $_errors = array();

    public function __construct() {}
    public function install() { return true; }
    public function uninstall() { return true; }
    public function registerHook($hook) { return true; }
    public function unregisterHook($hook) { return true; }
    /**
     * @param string $string
     * @param bool|false $specific
     * @param string|null $locale
     * @return string
     */
    public function l($string, $specific = false, $locale = null) { return (string) $string; }
    public function display($file, $template, $cache_id = null, $compile_id = null) { return ''; }
    /**
     * @param string $msg
     * @return string
     */
    public function displayConfirmation($msg) { return ''; }
    /**
     * @param string $msg
     * @return string
     */
    public function displayError($msg) { return ''; }
    /**
     * @param string $msg
     * @return string
     */
    public function displayWarning($msg) { return ''; }
    public function getCurrency($id_currency = null) { return array(); }
    public function uninstallOverrides() { return true; }
    public function installOverrides() { return true; }
}

class PaymentModule extends Module
{
    /** @var int */
    public $currentOrder;

    public function validateOrder(
        $id_cart,
        $id_order_state,
        $amount_paid,
        $payment_method = 'Unknown',
        $message = null,
        $extra_vars = array(),
        $currency_special = null,
        $dont_touch_amount = false,
        $secure_key = false,
        Shop $shop = null
    ) {
        return true;
    }
}

class FrontController
{
    /** @var Context */
    public $context;
    /** @var Module */
    public $module;
    /** @var bool */
    public $ssl;
    /** @var bool */
    public $display_column_left;

    public function initContent() {}
    public function setTemplate($template) {}
    public function addCSS($css_uri, $css_media_type = 'all') {}
    public function addJS($js) {}
    public function getLanguages() { return array(); }
}

class ModuleFrontController extends FrontController
{
}

class Configuration
{
    public static function get($key, $id_lang = null) { return null; }
    public static function updateValue($key, $value) { return true; }
    public static function deleteByName($key) { return true; }
    public static function hasKey($key) { return false; }
}

class Tools
{
    public static function getValue($key, $default = false) { return $default; }
    public static function getAdminTokenLite($tab) { return ''; }
    public static function getShopDomainSsl($http = false, $entities = false) { return ''; }
    public static function redirect($url) {}
    public static function redirectLink($url) {}
}

class Validate
{
    public static function isLoadedObject($object) { return true; }
}

class Db
{
    /**
     * @param bool $master
     * @return Db
     */
    public static function getInstance($master = true)
    {
        return null;
    }

    public function execute($sql, $use_cache = true) { return true; }
    public function getValue($sql) { return null; }
}

class Context
{
    /** @var Link */
    public $link;
    /** @var Cart */
    public $cart;
    /** @var Customer */
    public $customer;
    /** @var Currency */
    public $currency;
    /** @var Language */
    public $language;
    /** @var Smarty */
    public $smarty;
    /** @var Controller|FrontController|null */
    public $controller;

    /** @return Context */
    public static function getContext() { return new self(); }
}

class Link
{
    public function getAdminLink($controller, $with_token = true) { return ''; }
    public function getModuleLink($module, $controller = 'default', array $params = array(), $ssl = null) { return ''; }
    public function getPageLink($controller, $ssl = null, $id_lang = null) { return ''; }
}

class Cart extends ObjectModel
{
    const BOTH = 3;
    /** @var int */
    public $id_currency;
    /** @var int */
    public $id_lang;
    /** @var int */
    public $id_customer;
    /** @var int */
    public $id_shop;
    /** @var string */
    public $secure_key;

    public function getProducts($refresh = false) { return array(); }
    public function getOrderTotal($with_taxes = true, $type = 3) { return 0.0; }
    public function OrderExists() { return false; }
}

class Order extends ObjectModel
{
    /** @var int */
    public $id_customer;

    public static function getOrderByCartId($id_cart) { return false; }
}

class OrderState extends ObjectModel
{
    public static function getOrderStates($id_lang) { return array(); }
}

class OrderStateCore
{
    public static function getOrderStates($id_lang) { return array(); }
}

class Customer extends ObjectModel
{
    /** @var string */
    public $secure_key;

    public function isLogged() { return false; }
}

class Currency extends ObjectModel
{
}

class Language extends ObjectModel
{
    public static function getIsoById($id_lang) { return 'es'; }
}

class Shop
{
    public static function getContextShopID($null_value_without_multishop = false) { return 1; }
}

class Product extends ObjectModel
{
    /** @var int */
    public $id_product_attribute;

    public static function getQuantity($id_product, $id_product_attribute = null) { return 0; }
    public function isAvailableWhenOutOfStock($out_of_stock) { return false; }
}

class Pack
{
    public static function isPack($id_product) { return false; }
    public static function isInStock($id_product) { return true; }
}

class StockAvailable
{
    public static function getQuantityAvailableByProduct($id_product, $id_product_attribute = null, $id_shop = null) { return 0; }
    public static function outOfStock($id_product, $id_shop = null) { return 0; }
}

class HelperForm
{
    /** @var bool */
    public $show_toolbar;
    /** @var string */
    public $table;
    /** @var int */
    public $default_form_language;
    /** @var int|bool */
    public $allow_employee_form_lang;
    /** @var string */
    public $identifier;
    /** @var string */
    public $currentIndex;
    /** @var string */
    public $token;
    /** @var array */
    public $tpl_vars = array();
    /** @var string */
    public $submit_action;

    public function generateForm($fields_form) { return ''; }
}

class Helper
{
}

class PrestaShopLogger
{
    public static function addLog($message, $severity = 1, $error_code = null, $object_type = null, $object_id = null, $allow_duplicate = false, $id_employee = null)
    {
        return true;
    }
}

class Cookie
{
    /** @var int */
    public $id_cart;
    /** @var int */
    public $id_lang;
}

class Smarty
{
    public function assign($tpl_var, $value = null) {}
    public function fetch($template) { return ''; }
    public function display($template) {}
}

class Controller
{
    public function getLanguages() { return array(); }
    public function addCSS($css) {}
    public function addJS($js) {}
}
