<?php
/**
 * 2007-2015 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    PrestaShop SA <contact@prestashop.com>
 *  @copyright 2007-2015 PrestaShop SA
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AcuarelCeca extends PaymentModule
{
    const _PREFIX_ = 'ACUARELCECA_';

    /** Minutos de espera antes de anular un pedido sin pagar */
    const UNPAID_CANCEL_MINUTES = 15;

    /** Máximo de carritos caducados por ejecución de la tarea */
    const UNPAID_CANCEL_LIMIT = 50;

    /** @var bool */
    static $debug_enabled;

    protected $_hooks = array(
        'actionAdminControllerSetMedia',
        'displayAdminAfterHeader',
        'payment',
        'paymentReturn',
        'actionValidateOrder',
    );


    /*
    * Debug de clase → PrestaShopLogger (Avanzado → Logs)
    * Uso:   self::debug('error aqui');
    *        self::debug('fallo grave', false, 3);
    */
    static function debug($msg = '', $use_microtime = false, $severity = 1){
        // Severity >= 3 (errores): siempre a log PS, aunque el modo desarrollo esté off
        if ($msg == '' || (!static::$debug_enabled && (int) $severity < 3)) {
            return;
        }
        if ($use_microtime) {
            $msg .= ' (' . microtime() . ')';
        }
        PrestaShopLogger::addLog('[acuarelceca] ' . $msg, (int) $severity);
    }

    public function __construct()
    {
        $this->name = 'acuarelceca';
        $this->tab = 'payments_gateways';
        $this->version = '2.4.0';
        $this->author = 'Acuarel.es';
        $this->module_key = '';
        $this->bootstrap = true;
        $this->lang = false;

        parent::__construct();

        $this->_errors = array();

        $this->page = basename(__FILE__, '.php');
        $this->displayName = $this->l('Acuarel Ceca Payment');
        $this->description = $this->l('This modules accepts payments by Ceca TPV Virtual checking the stock availability just before process payment. Just for stores with low stock and high demand.');
        $this->confirmUninstall = $this->l('Are you sure you want to delete Acuarel Ceca Payment ?');
        $this->path = $this->_path; // Protected polo visto, log uso unha public para os templates!

        self::$debug_enabled = (bool) Configuration::get(self::_PREFIX_.'DEBUG_ENABLED');
    }

    public function install()
    {
        self::debug("INSTALL");

        if (!($flagInstall = parent::install())) {
            return false;
        }

        foreach ($this->_hooks as $hook) {
            if (!$this->registerHook($hook)) {
                self::debug("Error en Hook $hook");
                return false;
            }
        }
        if (!$this->createPendingOrderState()) {
            self::debug('Error creando estado pendiente CECA');
            return false;
        }
        if (!$this->defaultValues()) {
            return false;
        }

        // Token de la tarea: no regenerar si ya existe (la URL programada no debe cambiar)
        if (!Configuration::hasKey(self::_PREFIX_ . 'CRON_TOKEN')
            || (string) Configuration::get(self::_PREFIX_ . 'CRON_TOKEN') === ''
        ) {
            if (!Configuration::updateValue(self::_PREFIX_ . 'CRON_TOKEN', Tools::passwdGen(32))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Crea o reutiliza el estado «Pendiente de pago CECA» y guarda su id.
     * Público: también lo llama el upgrade.
     *
     * @return bool
     */
    public function createPendingOrderState()
    {
        // Reutilizar si ya existe (reinstalación / upgrade) para no duplicarlo
        $id_order_state = (int) Db::getInstance()->getValue(
            'SELECT `id_order_state`
            FROM `' . _DB_PREFIX_ . 'order_state`
            WHERE `module_name` = \'' . pSQL($this->name) . '\'
            AND `deleted` = 0'
        );

        if ($id_order_state <= 0) {
            $order_state = new OrderState();
            $order_state->name = array();
            foreach (Language::getLanguages(false) as $language) {
                if (isset($language['iso_code']) && $language['iso_code'] === 'gl') {
                    $order_state->name[(int) $language['id_lang']] = 'Pendente de pagamento CECA';
                } else {
                    $order_state->name[(int) $language['id_lang']] = 'Pendiente de pago CECA';
                }
            }
            $order_state->color = '#F0AD4E';
            $order_state->module_name = $this->name;
            $order_state->unremovable = true;
            $order_state->send_email = false;
            $order_state->invoice = false;
            $order_state->logable = false;
            $order_state->paid = false;
            $order_state->shipped = false;
            $order_state->delivery = false;
            $order_state->hidden = false;
            $order_state->pdf_invoice = false;
            $order_state->pdf_delivery = false;

            if (!$order_state->add() || !(int) $order_state->id) {
                return false;
            }
            $id_order_state = (int) $order_state->id;
        }

        if (!Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_PENDING', $id_order_state)) {
            return false;
        }

        return true;
    }

    /********************************************************************************************************************
     * Valores por defecto
     ********************************************************************************************************************/
    protected function defaultValues()
    {

        Configuration::updateValue(self::_PREFIX_ . 'SANDBOX', 1);

        Configuration::updateValue(self::_PREFIX_ . 'URL_TPVV_SIMULADOR', 'https://tpv.ceca.es/tpvweb/tpv/compra.action');
        //Configuration::updateValue(self::_PREFIX_ . 'URL_TPVV_SIMULADOR', 'http://tpv.ceca.es:8000/cgi-bin/tpv');
        Configuration::updateValue(self::_PREFIX_ . 'URL_TPVV_PROD', 'https://pgw.ceca.es/tpvweb/tpv/compra.action');
        //Configuration::updateValue(self::_PREFIX_ . 'URL_TPVV_PROD', 'https://pgw.ceca.es/cgi-bin/tpv');

        Configuration::updateValue(self::_PREFIX_ . 'MERCHANT_ID', '');
        Configuration::updateValue(self::_PREFIX_ . 'ACQUIRER_BIN', '');
        Configuration::updateValue(self::_PREFIX_ . 'TERMINAL_ID', '00000003');
        Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR', '');
        Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_PROD', '');
        Configuration::updateValue(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED', 1);
        Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_OK', _PS_OS_PAYMENT_);

        Configuration::updateValue(self::_PREFIX_ . 'DEBUG_ENABLED', 1);
        Configuration::updateValue(self::_PREFIX_ . 'REMOVE_DATA', 0);

        // Métodos independientes (2.0): tarjeta ON; resto OFF
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_CARD', 1);
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_BIZUM', 0);
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_GOOGLEPAY', 0);
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_APPLEPAY', 0);

        return true;
    }

    public function uninstall()
    {
        if (!parent::uninstall()) {
            return false;
        }

        foreach ($this->_hooks as $hook) {
            $this->unregisterHook($hook);
        }

        /* Clean configuration table */
        if (Configuration::hasKey(self::_PREFIX_ . 'REMOVE_DATA') && (bool) Configuration::get(self::_PREFIX_ . 'REMOVE_DATA')) {
            Configuration::deleteByName(self::_PREFIX_ . 'SANDBOX');
            Configuration::deleteByName(self::_PREFIX_ . 'URL_TPVV_SIMULADOR');
            Configuration::deleteByName(self::_PREFIX_ . 'URL_TPVV_PROD');
            Configuration::deleteByName(self::_PREFIX_ . 'MERCHANT_ID');
            Configuration::deleteByName(self::_PREFIX_ . 'ACQUIRER_BIN');
            Configuration::deleteByName(self::_PREFIX_ . 'TERMINAL_ID');
            Configuration::deleteByName(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR');
            Configuration::deleteByName(self::_PREFIX_ . 'CRYPT_KEY_PROD');
            Configuration::deleteByName(self::_PREFIX_ . 'SHOW_AS_IFRAME');
            Configuration::deleteByName(self::_PREFIX_ . 'IFRAME_WIDTH');
            Configuration::deleteByName(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED');
            Configuration::deleteByName(self::_PREFIX_ . 'ORDER_STATE_OK');
            Configuration::deleteByName(self::_PREFIX_ . 'ORDER_STATE_PENDING');
            Configuration::deleteByName(self::_PREFIX_ . 'LOCK_TABLES_MYSQL');
            Configuration::deleteByName(self::_PREFIX_ . 'REQUIRED_RESPONSE');

            Configuration::deleteByName(self::_PREFIX_ . 'DEBUG_ENABLED');
            Configuration::deleteByName(self::_PREFIX_ . 'REMOVE_DATA');
            Configuration::deleteByName(self::_PREFIX_ . 'ENABLE_CARD');
            Configuration::deleteByName(self::_PREFIX_ . 'ENABLE_BIZUM');
            Configuration::deleteByName(self::_PREFIX_ . 'ENABLE_GOOGLEPAY');
            Configuration::deleteByName(self::_PREFIX_ . 'ENABLE_APPLEPAY');
            Configuration::deleteByName(self::_PREFIX_ . 'CRON_TOKEN');
        }

        return true;
    }

    public function getContent()
    {
        if (Tools::getValue('acuarelceca_ajax') === '1') {
            $this->processAjaxConfigSave();
        }

        $html = '';

        // Aviso nativo PS al inicio si el TPV está en entorno real
        if (!Configuration::get(self::_PREFIX_ . 'SANDBOX')) {
            $html .= $this->displayWarning(
                (string) $this->l('WARNING: the module is in REAL / production mode. Payments will be charged on the live CECA terminal.')
            );
        }

        $html .= $this->getInstructions();
        $html .= $this->renderForm();

        return $html;
    }

    /**
     * Guardado AJAX de un bloque de configuración (tpv | methods | extra).
     */
    protected function processAjaxConfigSave()
    {
        header('Content-Type: application/json; charset=utf-8');
        $this->_errors = array();
        $section = (string) Tools::getValue('acuarelceca_section');

        switch ($section) {
            case 'tpv':
                $this->validateAndSaveTpvSettings();
                break;
            case 'methods':
                $this->savePaymentMethodsSettings();
                break;
            case 'extra':
                $this->saveExtraSettings();
                break;
            default:
                die(Tools::jsonEncode(array(
                    'success' => false,
                    'message' => $this->l('Unknown configuration block.'),
                )));
        }

        if (count($this->_errors)) {
            die(Tools::jsonEncode(array(
                'success' => false,
                'message' => implode('<br />', $this->_errors),
            )));
        }

        die(Tools::jsonEncode(array(
            'success' => true,
            'message' => $this->l('Settings updated'),
        )));
    }

    /**
     * Valida y guarda ajustes TPV CECA.
     */
    protected function validateAndSaveTpvSettings()
    {
        // Una sola lectura, recortada, para validar y guardar
        $merchantId = trim((string) Tools::getValue('merchant_id'));
        $acquirerBin = trim((string) Tools::getValue('acquirer_bin'));
        $terminalId = trim((string) Tools::getValue('terminal_id'));
        $cryptKeySimulador = trim((string) Tools::getValue('crypt_key_simulador'));
        $cryptKeyProd = trim((string) Tools::getValue('crypt_key_prod'));
        $realMode = (bool) Tools::getValue('real_mode');

        if ($merchantId === '') {
            $this->_errors[] = $this->l('Merchant ID is required.');
        } elseif (!ctype_digit($merchantId) || strlen($merchantId) > 9) {
            $this->_errors[] = $this->l('Merchant ID must contain only digits and be at most 9 characters.');
        }
        if ($acquirerBin === '') {
            $this->_errors[] = $this->l('Acquirer BIN is required.');
        } elseif (!ctype_digit($acquirerBin) || strlen($acquirerBin) > 10) {
            $this->_errors[] = $this->l('Acquirer BIN must contain only digits and be at most 10 characters.');
        }
        if ($terminalId === '') {
            $this->_errors[] = $this->l('Terminal ID is required (default 00000003).');
        } elseif (!ctype_digit($terminalId) || strlen($terminalId) > 8) {
            $this->_errors[] = $this->l('Terminal ID must contain only digits and be at most 8 characters.');
        }

        // Solo es obligatoria la clave del entorno que se está guardando
        if ($realMode) {
            if ($cryptKeyProd === '') {
                $this->_errors[] = $this->l('Production Crypt Key is empty.');
            } elseif (!$this->isValidCryptKey($cryptKeyProd)) {
                $this->_errors[] = $this->l('Production Crypt Key is not valid. Expected 8 characters or a Base64 HMAC key.');
            }
            if ($cryptKeySimulador !== '' && !$this->isValidCryptKey($cryptKeySimulador)) {
                $this->_errors[] = $this->l('Simulation Crypt Key is not valid. Expected 8 characters or a Base64 HMAC key.');
            }
        } else {
            if ($cryptKeySimulador === '') {
                $this->_errors[] = $this->l('Simulation Crypt Key is empty.');
            } elseif (!$this->isValidCryptKey($cryptKeySimulador)) {
                $this->_errors[] = $this->l('Simulation Crypt Key is not valid. Expected 8 characters or a Base64 HMAC key.');
            }
            if ($cryptKeyProd !== '' && !$this->isValidCryptKey($cryptKeyProd)) {
                $this->_errors[] = $this->l('Production Crypt Key is not valid. Expected 8 characters or a Base64 HMAC key.');
            }
        }

        if (count($this->_errors)) {
            return;
        }

        Configuration::updateValue(self::_PREFIX_ . 'SANDBOX', $realMode ? 0 : 1);
        Configuration::updateValue(self::_PREFIX_ . 'MERCHANT_ID', $merchantId);
        Configuration::updateValue(self::_PREFIX_ . 'ACQUIRER_BIN', $acquirerBin);
        Configuration::updateValue(self::_PREFIX_ . 'TERMINAL_ID', $terminalId);
        Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR', $cryptKeySimulador);
        Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_PROD', $cryptKeyProd);
    }

    /**
     * Guarda switches de métodos de pago.
     */
    protected function savePaymentMethodsSettings()
    {
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_CARD', (int) Tools::getValue('enable_card'));
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_BIZUM', (int) Tools::getValue('enable_bizum'));
        Configuration::updateValue(self::_PREFIX_ . 'ENABLE_GOOGLEPAY', (int) Tools::getValue('enable_googlepay'));
    }

    /**
     * Guarda ajustes adicionales del módulo.
     */
    protected function saveExtraSettings()
    {
        Configuration::updateValue(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED', (int) Tools::getValue('repeat_orders_allowed'));
        Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_OK', Tools::getValue('order_state_ok'));
        Configuration::updateValue(self::_PREFIX_ . 'DEBUG_ENABLED', (int) Tools::getValue('debug_enabled'));
        Configuration::updateValue(self::_PREFIX_ . 'REMOVE_DATA', (int) Tools::getValue('remove_data'));
    }

    public function renderForm()
    {
        $html = '';
        $forms = array(
            $this->getFormAjustesTPVFields(),
            $this->getFormMetodosPagoFields(),
            $this->getFormAjustesModuloFields(),
        );

        foreach ($forms as $index => $formDefinition) {
            $helper = new HelperForm();
            $helper->show_toolbar = ($index === 0);
            $helper->table = $this->table;
            $lang = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
            $helper->default_form_language = $lang->id;
            $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG')
                ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG')
                : 0;
            $helper->identifier = $this->identifier;
            $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
                . '&configure=' . $this->name
                . '&tab_module=' . $this->tab
                . '&module_name=' . $this->name;
            $helper->token = Tools::getAdminTokenLite('AdminModules');
            $helper->first_call = ($index === 0);
            $helper->tpl_vars = array(
                'fields_value' => $this->getFormsValues(),
                'languages' => $this->context->controller->getLanguages(),
                'id_language' => $this->context->language->id,
            );
            $html .= $helper->generateForm(array($formDefinition));
        }

        return $html;
    }

    public function getFormsValues()
    {

        $fields_values = array(
            'real_mode' => !Configuration::get(self::_PREFIX_ . 'SANDBOX'),
            'acquirer_bin' => Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN'),
            'merchant_id' => Configuration::get(self::_PREFIX_ . 'MERCHANT_ID'),
            'terminal_id' => Configuration::get(self::_PREFIX_ . 'TERMINAL_ID'),
            'crypt_key_simulador' => Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR'),
            'crypt_key_prod' => Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_PROD'),
            'repeat_orders_allowed' => Configuration::get(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED'),
            'order_state_ok' => Configuration::get(self::_PREFIX_ . 'ORDER_STATE_OK'),
            'remove_data' => Configuration::get(self::_PREFIX_ . 'REMOVE_DATA'),
            'debug_enabled' => Configuration::get(self::_PREFIX_ . 'DEBUG_ENABLED'),
            'enable_card' => Configuration::get(self::_PREFIX_ . 'ENABLE_CARD'),
            'enable_bizum' => Configuration::get(self::_PREFIX_ . 'ENABLE_BIZUM'),
            'enable_googlepay' => Configuration::get(self::_PREFIX_ . 'ENABLE_GOOGLEPAY'),
        );
        //var_dump($fields_values);
        return $fields_values;

    }

    /**
     * Devolve campos para formulario de ajustes TPV
     */
    protected function getFormAjustesTPVFields()
    {

        return array(
            'form' => array(
                'id_form' => 'acuarelceca_form_tpv',
                'legend' => array(
                    'title' => $this->l('CECA TPV Settings'),
                    'icon' => 'icon-credit-card',
                    //'image' =>'../img/admin/tab-categories.gif' // Como usar un icono¿?
                ),

                'input' => array(

                    array(
                        'col' => 2,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'acquirer_bin',
                        'label' => $this->l('Acquirer Bin'),
                        'hint' => $this->l('Acquirer BIN value. Data provided by your bank.'),
                        'class' => 'center',
                    ),

                    array(
                        'col' => 2,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'merchant_id',
                        'label' => $this->l('Merchant ID'),
                        'hint' => $this->l('Merchant ID value. Data provided by your bank.'),
                        'class' => 'center',
                    ),

                    array(
                        'col' => 2,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'terminal_id',
                        'label' => $this->l('Terminal ID'),
                        'hint' => $this->l('Terminal ID value. Data provided by your bank.'),
                        'class' => 'center',
                    ),

                    array(
                        'type' => 'switch',
                        'label' => $this->l('Mode'),
                        'desc' => $this->l('Real: payments are charged on the live CECA terminal. Test: CECA test environment, no real charges.'),
                        'name' => 'real_mode',
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'real_mode_on',
                                'value' => true,
                                'label' => $this->l('Yes'),
                            ),
                            array(
                                'id' => 'real_mode_off',
                                'value' => false,
                                'label' => $this->l('No'),
                            ),
                        ),
                    ),

                    array(
                        'col' => 6,
                        'type' => 'text',
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_simulador',
                        'label' => $this->l('Encryption key (HMAC)'),
                        'desc' => $this->l('TEST: current CECA key is HMAC (32 characters). Legacy SHA2 keys had 8 characters. Required only when Test mode is active; it may be left empty in Real mode.'),
                        'hint' => $this->l('HMAC key from comercios.ceca.es (typically 32 characters). The module uses SHA2 only if the key length is exactly 8.'),
                        'class' => 'acuarelceca-crypt-key',
                    ),

                    array(
                        'col' => 6,
                        'type' => 'text',
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_prod',
                        'label' => $this->l('Encryption key (HMAC)'),
                        'desc' => $this->l('PRODUCTION: current CECA key is HMAC (32 characters). Legacy SHA2 keys had 8 characters. Required only when Real mode is active; it may be left empty in Test mode.'),
                        'hint' => $this->l('HMAC key from comercios.ceca.es (typically 32 characters). The module uses SHA2 only if the key length is exactly 8.'),
                        'class' => 'acuarelceca-crypt-key',
                    ),

                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submitAcuarelcecaTpv',
                ),
            ),
        );
    }

    /**
     * Formulario BO: activar métodos de pago independientes en checkout.
     */
    protected function getFormMetodosPagoFields()
    {
        $switchValues = array(
            array(
                'id' => 'active_on',
                'value' => true,
                'label' => $this->l('Yes'),
            ),
            array(
                'id' => 'active_off',
                'value' => false,
                'label' => $this->l('No'),
            ),
        );

        return array(
            'form' => array(
                'id_form' => 'acuarelceca_form_methods',
                'legend' => array(
                    'title' => $this->l('Payment methods'),
                    'icon' => 'icon-money',
                ),
                'description' => $this->l('Activate each CECA payment method in checkout. You must also enable them in the CECA merchant console.'),
                'input' => array(
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Enable card payment'),
                        'name' => 'enable_card',
                        'is_bool' => true,
                        'values' => $switchValues,
                    ),
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Enable Bizum payment'),
                        'name' => 'enable_bizum',
                        'is_bool' => true,
                        'values' => $switchValues,
                    ),
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Enable Google Pay payment'),
                        'name' => 'enable_googlepay',
                        'is_bool' => true,
                        'values' => $switchValues,
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submitAcuarelcecaMethods',
                ),
            ),
        );
    }

    /**
     * ¿Hay al menos un método CECA activo en BO?
     *
     * @return bool
     */
    public static function hasAnyPaymentMethodEnabled()
    {
        foreach (self::getPaymentMethodsDefinition() as $def) {
            if ((bool) Configuration::get(self::_PREFIX_ . $def['config'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Definición de métodos de pago (config BO + campos extra al TPV).
     *
     * @return array
     */
    protected static function getPaymentMethodsDefinition()
    {
        return array(
            'card' => array(
                'config' => 'ENABLE_CARD',
                'post' => array(),
                'css' => 'acuarel-ceca-card',
            ),
            'bizum' => array(
                'config' => 'ENABLE_BIZUM',
                'post' => array('inicioBizum' => '1'),
                'css' => 'acuarel-ceca-bizum',
            ),
            'googlepay' => array(
                'config' => 'ENABLE_GOOGLEPAY',
                'post' => array('inicioGoogle' => '1'),
                'css' => 'acuarel-ceca-googlepay',
            ),
        );
    }

    /**
     * ¿Está activo y es válido el método indicado?
     *
     * @param string $methodId
     * @return bool
     */
    public static function isPaymentMethodEnabled($methodId)
    {
        $defs = self::getPaymentMethodsDefinition();
        if (!isset($defs[$methodId])) {
            return false;
        }
        return (bool) Configuration::get(self::_PREFIX_ . $defs[$methodId]['config']);
    }

    /**
     * Campos ocultos extra del formulario CECA según método.
     *
     * @param string $methodId
     * @return array
     */
    public static function getPaymentMethodPostFields($methodId)
    {
        $defs = self::getPaymentMethodsDefinition();
        if (!isset($defs[$methodId])) {
            return array();
        }
        return $defs[$methodId]['post'];
    }

    /**
     * Etiqueta del método para el pedido (payment_method en BO).
     *
     * @param string $methodId card|bizum|googlepay|…
     * @return string
     */
    public static function getPaymentMethodOrderLabel($methodId)
    {
        $labels = array(
            'card' => 'CECA tarjeta',
            'bizum' => 'CECA Bizum',
            'googlepay' => 'CECA Google Pay',
            'applepay' => 'CECA Apple Pay',
        );
        if ($methodId === '' || $methodId === null || !isset($labels[$methodId])) {
            return 'CECA';
        }
        return $labels[$methodId];
    }

    /**
     * Métodos activos para mostrar en checkout.
     *
     * @return array
     */
    public function getCheckoutPaymentMethods()
    {
        $labels = array(
            'card' => $this->l('Pay with your credit/debit card'),
            'bizum' => $this->l('Pay with Bizum'),
            'googlepay' => $this->l('Pay with Google Pay'),
        );
        $methods = array();
        foreach (self::getPaymentMethodsDefinition() as $id => $def) {
            if (!(bool) Configuration::get(self::_PREFIX_ . $def['config'])) {
                continue;
            }
            $methods[] = array(
                'id' => $id,
                'label' => $labels[$id],
                'css' => $def['css'],
                'url' => $this->context->link->getModuleLink(
                    $this->name,
                    'payment',
                    array('ceca_method' => $id),
                    true
                ),
            );
        }
        return $methods;
    }

    /**
     * Aviso BO cuando no hay ningún método de pago activo.
     *
     * @return string
     */
    protected function renderNoPaymentMethodsWarning()
    {
        $configureUrl = $this->context->link->getAdminLink('AdminModules', true)
            . '&configure=' . $this->name
            . '&tab_module=' . $this->tab
            . '&module_name=' . $this->name;

        return $this->displayWarning(
            $this->l('Acuarel CECA: no payment method is enabled. Customers cannot pay with CECA.')
            . ' <a href="' . htmlspecialchars($configureUrl, ENT_QUOTES, 'UTF-8') . '">'
            . $this->l('Configure module')
            . '</a>'
        );
    }

    /**
     * Aviso en todo el backoffice (debajo del header, dentro del contenido).
     * No usar displayBackOfficeTop: en PS 1.6 se renderiza dentro de la barra nav.
     *
     * @param array $params
     * @return string
     */
    public function hookDisplayAdminAfterHeader($params)
    {
        if (!$this->active || self::hasAnyPaymentMethodEnabled()) {
            return '';
        }
        return $this->renderNoPaymentMethodsWarning();
    }

    /**
     * Devolve campos para formulario de ajustes extra
     */
    public function getFormAjustesModuloFields()
    {
    	// Salidas
		$tmp = OrderStateCore::getOrderStates( $this->context->language->id);
		$estados_pedido_ok = array();
		foreach($tmp as $M){
            $estados_pedido_ok[] = array( 'id_order_state'  => $M['id_order_state'], 'label' => $M['name']);
		}


        return array(
            'form' => array(
                'id_form' => 'acuarelceca_form_extra',
                'legend' => array(
                    'title' => $this->l('Extra Settings'),
                    'icon' => 'icon-cogs',
                    //'image' =>'../img/admin/tab-categories.gif' // Como usar un icono¿?
                ),

                'input' => array(

                     array(
                        'type'     => 'select', // This is a <select> tag.
                        'label'    => $this->l('Estado de los pedidos tras pago correcto '), // The <label> for this <select> tag.
                        'col' => 2,
                        'name'     => 'order_state_ok', // The content of the 'id' attribute of the <select> tag.
                        //'required' => true, // Se pos true, non pode ir a 0
                        'options'  => array(
                            'id'    => 'id_order_state',
                            'name'  => 'label',
                            'query' => $estados_pedido_ok,
                        ),
                        'class'=>'fixed-width-xxl text-center'
                    ),

                    array(
                        'type' => 'switch',
                        'label' => $this->l('Allow Repeated Orders'),
                        'desc' => $this->l('In case there is an error with the payment, this will allow to try again with the same Cart Id.'),
                        'name' => 'repeat_orders_allowed', // Si false amosa true, e viceversa
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Yes'),
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('No'),
                            ),
                        ),
                    ),

                    array(
                        'type' => 'switch',
                        'label' => $this->l('Remove on uninstall'),
                        'desc' => $this->l('Delete data on uninstall.'),
                        'name' => 'remove_data', // Si false amosa true, e viceversa
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Yes'),
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('No'),
                            ),
                        ),
                    ),

                    array(
                        'type' => 'switch',
                        'label' => $this->l('Development Mode'),
                        'desc' => $this->l('If enabled, the module will write messages to PrestaShop logs (Advanced Parameters > Logs).'),
                        'name' => 'debug_enabled', // Si false amosa true, e viceversa
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Yes'),
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('No'),
                            ),
                        ),
                    ),

                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submitAcuarelcecaExtra',
                ),
            ),
        );

    }

    public function getInstructions()
    {
        $url_ipn = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/ipn.php';
        $url_cron = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/cron.php'
            . '?token=' . rawurlencode((string) Configuration::get(self::_PREFIX_ . 'CRON_TOKEN'));
        $url_prefs = $this->context->link->getAdminLink('AdminPreferences');
        $this->context->smarty->assign(array(
            'url_ipn' => $url_ipn,
            'url_cron' => $url_cron,
            'url_prefs' => $url_prefs,
            'path' => $this->_path,
        ));
        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/instructions.tpl');
    }

    /**
     * Opción de pago en checkout.
     *
     * @param array $params Datos del hook (incluye 'cart')
     * @return string|void
     */
    public function hookPayment($params)
    {
        /*
         * Mostra este modulo como unha opcion a hora de escoller os metodos de pago
         */
        if (!Configuration::get(self::_PREFIX_ . 'URL_TPVV_SIMULADOR') ||
            !Configuration::get(self::_PREFIX_ . 'URL_TPVV_PROD') ||
            !Configuration::get(self::_PREFIX_ . 'MERCHANT_ID') ||
            !Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN') ||
            !Configuration::get(self::_PREFIX_ . 'TERMINAL_ID') ||
            self::getCryptKey() === '') {
            return;
        }

        // Solo EUR: TipoMoneda se envía siempre como 978
        if ($this->checkCurrency($params['cart'])) {
            $paymentMethods = $this->getCheckoutPaymentMethods();
            if (empty($paymentMethods)) {
                return;
            }
            $this->context->smarty->assign(array(
                'ceca_payment_methods' => $paymentMethods,
            ));
            $this->context->controller->addCSS($this->path . '/views/css/public.css');
            return $this->display(__FILE__, 'payment.tpl');
        }
    }

    public function hookPaymentReturn()
    {
        $link = $this->context->link;

        if (!$this->context->customer->isLogged()) {
            $orderLink = $link->getPageLink('guest-tracking.php', true);
        } else {
            $orderLink = $link->getPageLink('history.php', true);
        }

        $this->context->smarty->assign(array(
            'order_link' => $orderLink,
            'module_dir' => _MODULE_DIR_ . $this->name,
        ));

        $this->context->controller->addCSS($this->path . '/views/css/public.css');

        return $this->display(__FILE__, 'views/templates/front/resultOK.tpl');
    }

    public function hookActionAdminControllerSetMedia()
    {
        // css ONLY on settings page!
        if (Tools::getValue('controller') == 'AdminModules' && Tools::getValue('configure') == $this->name) {
            $this->context->controller->addCSS($this->_path . 'views/css/acuarel-efectos.css'); // Comúns
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
            $this->context->controller->addJS($this->_path . 'views/js/admin.js');
            Media::addJsDef(array(
                'acuarelceca_admin_forms' => array(
                    'acuarelceca_form_tpv' => 'tpv',
                    'acuarelceca_form_methods' => 'methods',
                    'acuarelceca_form_extra' => 'extra',
                ),
                'acuarelceca_admin_msg_error' => $this->l('Could not save settings. Please try again.'),
                'acuarelceca_mode_real' => $this->l('Real'),
                'acuarelceca_mode_test' => $this->l('Test'),
            ));
        }
    }

    /**
     * Evita el correo order_conf al crear un pedido en «Pendiente de pago CECA».
     *
     * @param array $params
     */
    public function hookActionValidateOrder($params)
    {
        if (!isset($params['order'], $params['orderStatus'], $params['customer'])) {
            return;
        }

        $id_pending = (int) Configuration::get(self::_PREFIX_ . 'ORDER_STATE_PENDING');
        if ($id_pending <= 0) {
            return;
        }
        if ($params['order']->module !== $this->name) {
            return;
        }
        if ((int) $params['orderStatus']->id !== $id_pending) {
            return;
        }

        // Vaciar el email solo en memoria: validateOrder() pasa este mismo objeto
        // y comprueba Validate::isEmail() justo antes de enviar order_conf.
        // Quien llame a validateOrder() debe restaurar después el email del cliente en el contexto.
        $params['customer']->email = '';
    }

    /**
     * Clave de cifrado activa (sandbox o producción).
     *
     * @return string
     */
    public static function getCryptKey()
    {
        if (Configuration::get(self::_PREFIX_ . 'SANDBOX')) {
            return trim((string) Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR'));
        }
        return trim((string) Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_PROD'));
    }

    /**
     * Clave CECA válida: 8 caracteres (SHA2 antigua) o Base64 estricto de 24 bytes (HMAC).
     *
     * @param string $key
     * @return bool
     */
    protected function isValidCryptKey($key) {
        $key = (string) $key;
        if (strlen($key) === 8) {
            return true;
        }
        $decoded = base64_decode($key, true);
        return ($decoded !== false && strlen($decoded) === 24);
    }

    /**
     * Tipo de cifrado CECA según longitud de clave (8 chars → SHA2, resto → HMAC).
     *
     * @return string SHA2|HMAC
     */
    public static function getCifrado()
    {
        return (strlen(self::getCryptKey()) === 8) ? 'SHA2' : 'HMAC';
    }

    /**
     * Normaliza IDs CECA a la longitud fija del manual (padding izquierda con 0).
     *
     * @param string $value
     * @param int $length
     * @return string
     */
    public static function padCecaId($value, $length)
    {
        return str_pad((string) $value, (int) $length, '0', STR_PAD_LEFT);
    }

    /**
     * Calcula firma CECA (SHA2 hex o HMAC Base64), misma lógica que Cecabank\Client::makeHash.
     *
     * @param string $message Cadena sin la clave (MerchantID+… o datos ACS, etc.)
     * @param string $numOperacion Necesario para derivar clave HMAC
     * @param bool $replace Normalizar &amp; en la cadena (URLs)
     * @return string
     */
    private static function makeCecaHash($message, $numOperacion, $replace = true)
    {
        $cryptKey = self::getCryptKey();
        $cifrado = self::getCifrado();
        $cadena = $cryptKey . $message;
        if ($replace) {
            $cadena = str_replace(array('&amp;', '#038;'), array('&', ''), $cadena);
        }

        if ($cifrado === 'HMAC') {
            $key3des = base64_decode($cryptKey);
            if ($key3des === false || $key3des === '') {
                self::debug('Clave HMAC no es Base64 válido', false, 3);
                return '';
            }
            $blockSize = 8;
            $numOperacion = (string) $numOperacion;
            $remainder = strlen($numOperacion) % $blockSize;
            $padded = $numOperacion;
            if ($remainder !== 0) {
                $padded .= str_repeat("\0", $blockSize - $remainder);
            }
            $iv = str_repeat("\0", 8);
            $hmacKey = openssl_encrypt(
                $padded,
                'des-ede3-cbc',
                $key3des,
                OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
                $iv
            );
            if ($hmacKey === false) {
                self::debug('Fallo al derivar clave HMAC (3DES)', false, 3);
                return '';
            }
            return base64_encode(hash_hmac('sha256', $cadena, $hmacKey, true));
        }

        return hash('sha256', $cadena);
    }

    /**
     * Firma de envío al TPV (formulario de compra).
     *
     * @param string $orderId Num_operacion
     * @param string $importe Importe en céntimos
     * @param string $tipoMondea Código moneda CECA (ej. 978)
     * @param string $exponente Exponente (normalmente 2)
     * @param string $urlOK URL retorno OK
     * @param string $urlNOK URL retorno NOK
     * @return string
     */
    public static function getFirma($orderId, $importe, $tipoMondea, $exponente, $urlOK, $urlNOK)
    {
        // MerchantID+AcquirerBIN+TerminalID+Num_operacion+Importe+TipoMoneda+Exponente+Cifrado+URL_OK+URL_NOK
        $merchantId = self::padCecaId(Configuration::get(self::_PREFIX_ . 'MERCHANT_ID'), 9);
        $acquirerBIN = self::padCecaId(Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN'), 10);
        $terminalId = self::padCecaId(Configuration::get(self::_PREFIX_ . 'TERMINAL_ID'), 8);
        $orderId = (string) $orderId;
        $cifrado = self::getCifrado();
        $message = $merchantId . $acquirerBIN . $terminalId . $orderId . $importe . $tipoMondea . $exponente . $cifrado . $urlOK . $urlNOK;
        return self::makeCecaHash($message, $orderId, true);
    }

    /**
     * Valida firma IPN como Cecabank\Client::checkTransaction (POST tal cual + HMAC),
     * con variantes de padding/importe y SHA2 por si el terminal aún firma a la antigua.
     *
     * @return bool
     */
    public static function checkFirmaIPN($firmaRecibida, $orderId, $importe, $tipoMondea, $exponente, $referencia, $merchantId, $acquirerBIN, $terminalId)
    {
        $cryptKey = self::getCryptKey();
        // Sin clave no hay secreto: cualquiera podría firmar la IPN
        if ($cryptKey === '') {
            self::debug('IPN rechazada: no hay clave configurada para el entorno activo', false, 3);
            return false;
        }

        $firmaRecibida = str_replace(' ', '+', trim((string) $firmaRecibida));
        $orderId = (string) $orderId;
        $tipoMondea = (string) $tipoMondea;
        $exponente = (string) $exponente;
        $referencia = trim((string) $referencia);

        $importes = array_values(array_unique(array(
            (string) $importe,
            str_pad((string) ((int) $importe), 12, '0', STR_PAD_LEFT),
            (string) ((int) $importe),
        )));

        $idSets = array(
            // Cliente oficial: valores del POST sin normalizar
            array((string) $merchantId, (string) $acquirerBIN, (string) $terminalId),
            array(
                self::padCecaId($merchantId, 9),
                self::padCecaId($acquirerBIN, 10),
                self::padCecaId($terminalId, 8),
            ),
            array(
                self::padCecaId(Configuration::get(self::_PREFIX_ . 'MERCHANT_ID'), 9),
                self::padCecaId(Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN'), 10),
                self::padCecaId(Configuration::get(self::_PREFIX_ . 'TERMINAL_ID'), 8),
            ),
        );

        $candidatas = array();

        foreach ($idSets as $ids) {
            foreach ($importes as $imp) {
                $message = $ids[0] . $ids[1] . $ids[2] . $orderId . $imp . $tipoMondea . $exponente . $referencia;

                // HMAC (cliente oficial Cecabank; replace=false: IPN no lleva URLs)
                $hmac = self::makeCecaHash($message, $orderId, false);
                if ($hmac !== '') {
                    $candidatas[] = $hmac;
                    if (hash_equals($hmac, $firmaRecibida)) {
                        self::debug('IPN firma OK (HMAC) importe=' . $imp);
                        return true;
                    }
                }

                // SHA2 hex (manual clásico)
                $sha2hex = hash('sha256', $cryptKey . $message);
                $candidatas[] = $sha2hex;
                if (hash_equals($sha2hex, $firmaRecibida)) {
                    self::debug('IPN firma OK (SHA2-hex) importe=' . $imp);
                    return true;
                }

                // SHA2 en Base64 (misma longitud 44 que HMAC; por si CECA lo envía así)
                $sha2b64 = base64_encode(hash('sha256', $cryptKey . $message, true));
                $candidatas[] = $sha2b64;
                if (hash_equals($sha2b64, $firmaRecibida)) {
                    self::debug('IPN firma OK (SHA2-b64) importe=' . $imp);
                    return true;
                }
            }
        }

        // Ayuda diagnóstico: primera candidata HMAC vs recibida (sin volcar firma completa)
        if (!empty($candidatas[0])) {
            self::debug(
                'IPN firma calc_head=' . Tools::substr($candidatas[0], 0, 8)
                . ' recv_head=' . Tools::substr($firmaRecibida, 0, 8)
                . ' calc_len=' . strlen($candidatas[0])
                . ' recv_len=' . strlen($firmaRecibida),
                false,
                3
            );
        }

        return false;
    }

    /**
     * Firma del campo datos_acs_20 (cliente oficial: makeHash; con HMAC usa HMAC, no SHA2 hex).
     *
     * @param string $datosAcs20 Valor Base64 de datos_acs_20
     * @param string $numOperacion Num_operacion
     * @return string
     */
    public static function getFirmaAcs20($datosAcs20, $numOperacion)
    {
        return self::makeCecaHash((string) $datosAcs20, (string) $numOperacion, false);
    }

    /**
     * Anula los pedidos sin pagar de un carrito (pasa a PS_OS_ERROR, sin correo).
     *
     * @param int $idCart
     * @return bool true si ha anulado algún pedido
     */
    public function cancelUnpaidOrders($idCart)
    {
        $idCart = (int) $idCart;
        if ($idCart <= 0) {
            return false;
        }

        $lockName = 'acuarelceca_' . $idCart;
        $gotLock = (int) Db::getInstance()->getValue('SELECT GET_LOCK(\'' . pSQL($lockName) . '\', 10)');
        if (!$gotLock) {
            return false;
        }

        $anulado = false;
        try {
            // result.php ya cargó el pedido: hay que invalidar las copias Order en memoria
            Cache::clean('objectmodel_Order_*');
            $idOrder = Order::getOrderByCartId($idCart);
            $order = $idOrder ? new Order((int) $idOrder) : null;
            if (!$idOrder || !Validate::isLoadedObject($order) || $order->module !== $this->name) {
                return false;
            }

            // Un pedido con algún pago no se anula nunca, aunque siga pendiente
            $pagos = $order->getOrderPayments();
            if ((is_array($pagos) || is_object($pagos)) && count($pagos) > 0) {
                return false;
            }

            $idPending = (int) Configuration::get(self::_PREFIX_ . 'ORDER_STATE_PENDING');
            $idOutUnpaid = (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID');
            $idError = (int) Configuration::get('PS_OS_ERROR');
            $anulados = array();

            $pedidos = Order::getByReference($order->reference);
            foreach ($pedidos as $pedidoRef) {
                if ((int) $pedidoRef->id === (int) $order->id) {
                    $pedido = $order;
                } else {
                    $pedido = $pedidoRef;
                }
                if ($pedido->module !== $this->name) {
                    continue;
                }
                $actual = (int) $pedido->current_state;
                if ($actual !== $idPending && $actual !== $idOutUnpaid) {
                    continue;
                }

                $history = new OrderHistory();
                $history->id_order = (int) $pedido->id;
                $history->changeIdOrderState($idError, $pedido);
                // add(true) y no addWithemail(): no enviar correo al cliente
                if ($history->add(true)) {
                    $anulados[] = $pedido;
                    if (Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT')) {
                        foreach ($pedido->getProducts() as $product) {
                            if (StockAvailable::dependsOnStock($product['product_id'])) {
                                StockAvailable::synchronize($product['product_id'], (int) $product['id_shop']);
                            }
                        }
                    }
                }
            }

            if (count($anulados)) {
                $this->restoreVouchers($anulados);
                self::debug('Pedidos sin pagar anulados cart=' . $idCart . ' n=' . count($anulados));
                $anulado = true;
            }
        } finally {
            Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
        }

        return $anulado;
    }

    /**
     * Devuelve la cantidad de los vales usados en los pedidos anulados.
     * validateOrder() resta 1 una sola vez por carrito, aunque haya varios pedidos.
     *
     * @param array $orders Pedidos anulados
     */
    protected function restoreVouchers($orders)
    {
        if (!is_array($orders) || !count($orders)) {
            return;
        }

        $vales = array();
        foreach ($orders as $pedido) {
            if (!Validate::isLoadedObject($pedido)) {
                continue;
            }
            $reglas = $pedido->getCartRules();
            if (!is_array($reglas)) {
                continue;
            }
            foreach ($reglas as $regla) {
                $idRule = (int) $regla['id_cart_rule'];
                if ($idRule <= 0) {
                    continue;
                }
                if (!isset($vales[$idRule])) {
                    $vales[$idRule] = array(
                        'value' => 0.0,
                        'value_tax_excl' => 0.0,
                        'id_order' => (int) $pedido->id,
                    );
                }
                $vales[$idRule]['value'] += isset($regla['value']) ? (float) $regla['value'] : 0.0;
                $vales[$idRule]['value_tax_excl'] += isset($regla['value_tax_excl']) ? (float) $regla['value_tax_excl'] : 0.0;
            }
        }

        foreach ($vales as $idRule => $uso) {
            // Sin idioma, igual que validateOrder(), para poder actualizar quantity
            $cartRule = new CartRule((int) $idRule);
            if (!Validate::isLoadedObject($cartRule)) {
                continue;
            }

            $usado = ((int) $cartRule->reduction_tax) ? (float) $uso['value'] : (float) $uso['value_tax_excl'];
            // Uso parcial con resto: PS ya creó otro vale; no devolver el original
            if ((int) $cartRule->partial_use === 1
                && (float) $cartRule->reduction_amount > 0
                && $usado < (float) $cartRule->reduction_amount
            ) {
                self::debug(
                    'Vale de uso parcial no restaurado id_cart_rule=' . (int) $idRule
                    . ' usado=' . $usado
                    . ' pedido=' . (int) $uso['id_order'],
                    false,
                    3
                );
                continue;
            }

            $cartRule->quantity = (int) $cartRule->quantity + 1;
            $cartRule->update();
        }
    }

    /**
     * Carritos de este módulo con pedidos pendientes caducados y sin pagos.
     *
     * @return int[]
     */
    public function getExpiredCartIds()
    {
        $idPending = (int) Configuration::get(self::_PREFIX_ . 'ORDER_STATE_PENDING');
        $idOutUnpaid = (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID');
        $estados = array();
        if ($idPending > 0) {
            $estados[] = $idPending;
        }
        if ($idOutUnpaid > 0) {
            $estados[] = $idOutUnpaid;
        }
        if (!count($estados)) {
            return array();
        }

        // date_upd lo escribe PHP y se renueva en cada reintento: el límite también se calcula en PHP, no con NOW()
        $limite = date('Y-m-d H:i:s', time() - (self::UNPAID_CANCEL_MINUTES * 60));

        $filas = Db::getInstance()->executeS(
            'SELECT o.`id_cart`
            FROM `' . _DB_PREFIX_ . 'orders` o
            WHERE o.`module` = \'' . pSQL($this->name) . '\'
            AND o.`current_state` IN (' . implode(',', array_map('intval', $estados)) . ')
            AND o.`date_upd` < \'' . pSQL($limite) . '\'
            AND NOT EXISTS (
                SELECT 1
                FROM `' . _DB_PREFIX_ . 'order_payment` op
                WHERE op.`order_reference` = o.`reference`
            )
            GROUP BY o.`id_cart`
            ORDER BY MIN(o.`date_upd`) ASC
            LIMIT ' . (int) self::UNPAID_CANCEL_LIMIT
        );

        $ids = array();
        if (is_array($filas)) {
            foreach ($filas as $fila) {
                $ids[] = (int) $fila['id_cart'];
            }
        }

        return $ids;
    }

    public function checkCurrency($cart)
    {
        $currency_order = new Currency($cart->id_currency);

        // CECA cobra en euros (978): otra moneda o moneda no cargada no es válida
        if (!Validate::isLoadedObject($currency_order) || $currency_order->iso_code != 'EUR') {
            return false;
        }

        $currencies_module = $this->getCurrency($cart->id_currency);

        if (is_array($currencies_module)) {
            foreach ($currencies_module as $currency_module) {
                if ($currency_order->id == $currency_module['id_currency']) {
                    return true;
                }
            }
        }

        return false;
    }

    public function xeneraString($lonx = 6)
    {

        $keys = array_merge(range(0, 9), range('a', 'z'));

        $key = "";
        for ($i = 0; $i < $lonx; $i++) {
            $key .= $keys[mt_rand(0, count($keys) - 1)];
        }
        return $key;
    }

}
