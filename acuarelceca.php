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

    /** @var bool */
    static $debug_enabled;

    protected $_hooks = array(
        'actionAdminControllerSetMedia',
        'payment',
        'paymentReturn',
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
        $this->version = '1.7.0';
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
        return $this->defaultValues(); // trivial!
    }

    public static function getIdShop()
    {
        $shop_id = 1;
        if (!is_null(Shop::getContextShopID())) {
            $shop_id = Shop::getContextShopID();
        }
        return $shop_id;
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
            Configuration::deleteByName(self::_PREFIX_ . 'LOCK_TABLES_MYSQL');
            Configuration::deleteByName(self::_PREFIX_ . 'REQUIRED_RESPONSE');

            Configuration::deleteByName(self::_PREFIX_ . 'DEBUG_ENABLED');
            Configuration::deleteByName(self::_PREFIX_ . 'REMOVE_DATA');
        }

        return true;
    }

    public function getContent()
    {

        $html = '';
        $flash = '';

        if (Tools::getValue('submitUpdate')) {

            if (Tools::getValue('merchant_id') == null) {
                $this->_errors[] = $this->l('Merchant ID is required.');
            }

            if (Tools::getValue('acquirer_bin') == null) {
                $this->_errors[] = $this->l('Acquirer BIN is required.');
            }

            if (Tools::getValue('terminal_id') == null) {
                $this->_errors[] = $this->l('Terminal ID is required (default 00000003).');
            }

            if (Tools::getValue('crypt_key_simulador') == null) {
                $this->_errors[] = $this->l('Simulation Crypt Key is empty.');
            }

            if (Tools::getValue('crypt_key_prod') == null) {
                $this->_errors[] = $this->l('Production Crypt Key is empty.');
            }

            // Solo guardar si la validación pasa (evita TPV a medias)
            if (!count($this->_errors)) {
                Configuration::updateValue(self::_PREFIX_ . 'SANDBOX', Tools::getValue('real_mode') ? 0 : 1);
                Configuration::updateValue(self::_PREFIX_ . 'MERCHANT_ID', Tools::getValue('merchant_id'));
                Configuration::updateValue(self::_PREFIX_ . 'ACQUIRER_BIN', Tools::getValue('acquirer_bin'));
                Configuration::updateValue(self::_PREFIX_ . 'TERMINAL_ID', Tools::getValue('terminal_id'));
                Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR', Tools::getValue('crypt_key_simulador'));
                Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_PROD', Tools::getValue('crypt_key_prod'));
                Configuration::updateValue(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED', Tools::getValue('repeat_orders_allowed'));
                Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_OK', Tools::getValue('order_state_ok'));
                Configuration::updateValue(self::_PREFIX_ . 'DEBUG_ENABLED', Tools::getValue('debug_enabled'));
                Configuration::updateValue(self::_PREFIX_ . 'REMOVE_DATA', Tools::getValue('remove_data'));
                $flash = $this->displayConfirmation($this->l('Settings updated'));
            } else {
                $error_msg = '';
                foreach ($this->_errors as $error) {
                    $error_msg .= $error . '<br />';
                }
                $flash = $this->displayError($error_msg);
            }

        }

        // Aviso nativo PS al inicio si el TPV está en entorno real
        if (!Configuration::get(self::_PREFIX_ . 'SANDBOX')) {
            $html .= $this->displayWarning(
                (string) $this->l('WARNING: the module is in REAL / production mode. Payments will be charged on the live CECA terminal.')
            );
        }

        $html .= $flash;
        $html .= $this->getInstructions();
        $html .= $this->renderForm();

        return $html;
    }

    public function renderForm()
    {

        $helper = new HelperForm();
        $helper->show_toolbar = true;
        $helper->table = $this->table; // SERÁ PS_CONFIGURATION CHAVAL
        $lang = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
        $helper->default_form_language = $lang->id; //$this->context->anguage->id
        $helper->allow_employee_form_lang =
        Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;

        $this->fields_form = array();

        $helper->identifier = $this->identifier; // indice de this->table, neste caso  id_configuration

        //$helper->submit_action = 'submitUpdate'; //
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        //$helper->token = Tools::getAdminTokenLite( 'AdminAcuarelPosConfig' ); // redundante pois uso TRUE en getAdminLink

        $helper->tpl_vars = array(
            'fields_value' => $this->getFormsValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        );

        return $helper->generateForm(array($this->getFormAjustesTPVFields(), $this->getFormAjustesModuloFields())); //
        //return $helper->generateForm( array( $this->getFormPreferenciasFields(), $this->getFormClientesFields(), $this->getFormWarehousesFields() ) );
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
                        'label' => $this->l('Real / production mode'),
                        'desc' => $this->l('If enabled, the module connects to the REAL CECA environment. If disabled (default), it uses the TEST environment.'),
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
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_simulador',
                        'label' => $this->l('Encryption key (HMAC)'),
                        'desc' => $this->l('TEST: current CECA key is HMAC (32 characters). Legacy SHA2 keys had 8 characters.'),
                        'hint' => $this->l('HMAC key from comercios.ceca.es (typically 32 characters). The module uses SHA2 only if the key length is exactly 8.'),
                        'class' => 'acuarelceca-crypt-key',
                    ),

                    array(
                        'col' => 6,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_prod',
                        'label' => $this->l('Encryption key (HMAC)'),
                        'desc' => $this->l('PRODUCTION: current CECA key is HMAC (32 characters). Legacy SHA2 keys had 8 characters.'),
                        'hint' => $this->l('HMAC key from comercios.ceca.es (typically 32 characters). The module uses SHA2 only if the key length is exactly 8.'),
                        'class' => 'acuarelceca-crypt-key',
                    ),

                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submitUpdate', // ou se queres no helper:::>> $helper->submit_action = 'submitAcuarelPosConfig'; //

                ),
            ),
        );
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
                    'name' => 'submitUpdate', // ou se queres no helper:::>> $helper->submit_action = 'submitAcuarelPosConfig'; //

                ),
            ),
        );

    }

    public function getInstructions()
    {
        $url_ipn = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/ipn.php';
        $url_prefs = $this->context->link->getAdminLink('AdminPreferences');
        $this->context->smarty->assign(array(
            'url_ipn' => $url_ipn,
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
            !Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR') ||
            !Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_PROD')) {
            return;
        }

        $this->context->smarty->assign(array(
            'this_path' => $this->_path,
            'module_dir' => _MODULE_DIR_,
        ));

        $flag = false;
        $allowedCurrencies = $this->getCurrency((int) $params['cart']->id_currency);
        foreach ($allowedCurrencies as $allowedCurrency) {
            if ($allowedCurrency['id_currency'] == $params['cart']->id_currency) {
                $flag = true;
                break;
            }
        }

        if ($flag) {
            $this->context->controller->addCSS($this->path . '/views/css/public.css');
            $tpl = 'payment.tpl';
            return $this->display(__FILE__, $tpl);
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
        }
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
     * Firma de validación IPN (comunicación online).
     * Manual CECA: Clave+MerchantID+AcquirerBIN+TerminalID+Num_operacion+Importe(12)+TipoMoneda+Exponente+Referencia
     *
     * @param string $orderId Num_operacion
     * @param string $importe Importe en céntimos (se normaliza a 12 dígitos)
     * @param string $tipoMondea Código moneda CECA
     * @param string $exponente Exponente
     * @param string $referencia Referencia CECA
     * @param string|null $merchantId Si null, usa configuración del módulo
     * @param string|null $acquirerBIN Si null, usa configuración del módulo
     * @param string|null $terminalId Si null, usa configuración del módulo
     * @return string
     */
    public static function getFirmaIPN($orderId, $importe, $tipoMondea, $exponente, $referencia, $merchantId = null, $acquirerBIN = null, $terminalId = null)
    {
        if ($merchantId === null) {
            $merchantId = Configuration::get(self::_PREFIX_ . 'MERCHANT_ID');
        }
        if ($acquirerBIN === null) {
            $acquirerBIN = Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN');
        }
        if ($terminalId === null) {
            $terminalId = Configuration::get(self::_PREFIX_ . 'TERMINAL_ID');
        }
        $merchantId = self::padCecaId($merchantId, 9);
        $acquirerBIN = self::padCecaId($acquirerBIN, 10);
        $terminalId = self::padCecaId($terminalId, 8);
        $orderId = (string) $orderId;
        $importe = (string) $importe;
        $message = $merchantId . $acquirerBIN . $terminalId . $orderId . $importe . $tipoMondea . $exponente . $referencia;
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

        $cryptKey = self::getCryptKey();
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

    public function checkCurrency($cart)
    {
        $currency_order = new Currency($cart->id_currency);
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

    public static function staticXeneraString($lonx = 6)
    {
        return self::xeneraString($lonx);
    }

}
