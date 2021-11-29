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

    static $debug_enabled,
    $LOGFILE;

    protected $_hooks = array(
        'actionAdminControllerSetMedia',
        'payment',
        'paymentReturn',
    );


    /*
    * Debug de clase
    * Uso:   self::debug('error aqui');
    */
    static function debug($msg = "", $use_microtime = false){
        if (static::$debug_enabled && $msg != "") {
           $hora =  date("H:i:s.u");
           if($use_microtime) $hora .=  " (" . microtime() . ")\r\n";
           file_put_contents( self::$LOGFILE, $hora .' ' . $msg . "\r\n ", FILE_APPEND );
        }
    }

    public function __construct()
    {
        $this->name = 'acuarelceca';
        $this->tab = 'payments_gateways';
        $this->version = '1.6.1';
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

        //  TO-DO: usar fecha para xerar diferentes logs, comprobando si none existe
        $date = date('Y-m-d');
        self::$LOGFILE = _PS_MODULE_DIR_ .  basename(__FILE__,'.php') . '/logs/debug_'.$date.'.log';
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
        Configuration::updateValue(self::_PREFIX_ . 'SHOW_AS_IFRAME', '0');
        Configuration::updateValue(self::_PREFIX_ . 'IFRAME_WIDTH', '420');
        Configuration::updateValue(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED', 1);
        Configuration::updateValue(self::_PREFIX_ . 'REQUIRED_RESPONSE', 1);
        Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_OK', _PS_OS_PAYMENT_);
        Configuration::updateValue(self::_PREFIX_ . 'LOCK_TABLES_MYSQL', 0);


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
            Configuration::deleteByName(self::_PREFIX_ . 'REQUIRED_RESPONSE');
            Configuration::deleteByName(self::_PREFIX_ . 'ORDER_STATE_OK');
            Configuration::deleteByName(self::_PREFIX_ . 'LOCK_TABLES_MYSQL');

            Configuration::deleteByName(self::_PREFIX_ . 'DEBUG_ENABLED');
            Configuration::deleteByName(self::_PREFIX_ . 'REMOVE_DATA');
        }

        return true;
    }

    public function getContent()
    {

        $html = '';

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
            Configuration::updateValue(self::_PREFIX_ . 'SANDBOX', (int) (Tools::getValue('sandbox_mode')));
            Configuration::updateValue(self::_PREFIX_ . 'MERCHANT_ID', (Tools::getValue('merchant_id')));
            Configuration::updateValue(self::_PREFIX_ . 'ACQUIRER_BIN', (Tools::getValue('acquirer_bin')));
            Configuration::updateValue(self::_PREFIX_ . 'TERMINAL_ID', (Tools::getValue('terminal_id')));
            Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR', (Tools::getValue('crypt_key_simulador')));
            Configuration::updateValue(self::_PREFIX_ . 'CRYPT_KEY_PROD', (Tools::getValue('crypt_key_prod')));
            Configuration::updateValue(self::_PREFIX_ . 'SHOW_AS_IFRAME', (Tools::getValue('show_as_iframe')));
            Configuration::updateValue(self::_PREFIX_ . 'IFRAME_WIDTH', (Tools::getValue('iframe_width')));
            Configuration::updateValue(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED', (Tools::getValue('repeat_orders_allowed')));
            Configuration::updateValue(self::_PREFIX_ . 'REQUIRED_RESPONSE', (Tools::getValue('required_response')));

            Configuration::updateValue(self::_PREFIX_ . 'ORDER_STATE_OK', (Tools::getValue('order_state_ok')));
            Configuration::updateValue( self::_PREFIX_ . 'LOCK_TABLES_MYSQL',(Tools::getValue('lock_tables_mysql')));

            Configuration::updateValue(self::_PREFIX_ . 'DEBUG_ENABLED', (Tools::getValue('debug_enabled')));
            Configuration::updateValue(self::_PREFIX_ . 'REMOVE_DATA', (Tools::getValue('remove_data')));

            if (!sizeof($this->_errors)) {

                $html = $this->displayConfirmation($this->l('Settings updated'));

            } else {
                $error_msg = '';
                foreach ($this->_errors as $error) {
                    $error_msg .= $error . '<br />';
                }

                $html = $this->displayError($error_msg);
            }

        }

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
            'sandbox_mode' => Configuration::get(self::_PREFIX_ . 'SANDBOX'),
            'acquirer_bin' => Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN'),
            'merchant_id' => Configuration::get(self::_PREFIX_ . 'MERCHANT_ID'),
            'terminal_id' => Configuration::get(self::_PREFIX_ . 'TERMINAL_ID'),
            'crypt_key_simulador' => Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR'),
            'crypt_key_prod' => Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_PROD'),
            'show_as_iframe' => Configuration::get(self::_PREFIX_ . 'SHOW_AS_IFRAME'),
            'iframe_width' => Configuration::get(self::_PREFIX_ . 'IFRAME_WIDTH'),
            'repeat_orders_allowed' => Configuration::get(self::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED'),
            'required_response' => Configuration::get(self::_PREFIX_ . 'REQUIRED_RESPONSE'),

            'order_state_ok' => Configuration::get(self::_PREFIX_ . 'ORDER_STATE_OK'),
            'lock_tables_mysql'=> Configuration::get(self::_PREFIX_ . 'LOCK_TABLES_MYSQL'),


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
                        'label' => $this->l('SandBox Mode'),
                        'desc' => $this->l('If set to no, system will connect with REAL enviroment'),
                        'name' => 'sandbox_mode', // Si false amosa true, e viceversa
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
                        'col' => 2,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_simulador',
                        'label' => $this->l('Encription key'),
                        'desc' => $this->l('TEST ENVIROMENT'),
                        'hint' => $this->l('Data provided by your bank'),
                        'class' => 'center',
                    ),

                    array(
                        'col' => 2,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'crypt_key_prod',
                        'label' => $this->l('Encription key'),
                        'desc' => $this->l('PRODUCTION ENVIROMENT'),
                        'hint' => $this->l('Data provided by your bank'),
                        'class' => 'center',
                    ),

                    array(
                        'type' => 'switch',
                        'label' => $this->l('Required Response'),
                        'desc' => $this->l('If Required Response is set to ON in the CECABANK terminal.'),
                        'name' => 'required_response', // Si false amosa true, e viceversa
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
                        'label' => $this->l('iFrame Mode'),
                        'desc' => $this->l('If set to no, system will open TPV on new window'),
                        'name' => 'show_as_iframe', // Si false amosa true, e viceversa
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
                        'col' => 1,
                        'type' => 'text',
                        'required' => true,
                        'prefix' => '<i class="icon  icon-gear"></i>',
                        'name' => 'iframe_width',
                        'label' => $this->l('iFrame Width'),
                        'hint' => $this->l('Only in case iframe mode on'),
                        'class' => 'center',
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
                        'label' => $this->l('Usr Lock tables MySQL'),
                        'desc' => $this->l('* Experimental!!!'),
                        'name' => 'lock_tables_mysql', // Si false amosa true, e viceversa
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'lock_tables_mysql_on',
                                'value' => true,
                                'label' => $this->l('Yes'),
                            ),
                            array(
                                'id' => 'lock_tables_mysql_off',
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
                        'desc' => sprintf('%s <b>%s</b>',
                            $this->l('If enabled, sistem will log errors and results on txt file in .'),
                            $this->path . 'logs/' ),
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
        //return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/instructions.tpl');
    }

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

    private static function getCryptKey()
    {
        if (Configuration::get(self::_PREFIX_ . 'SANDBOX')) {
            return Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_SIMULADOR');
        } else {
            return Configuration::get(self::_PREFIX_ . 'CRYPT_KEY_PROD');
        }

    }

    public static function getFirma($orderId, $importe, $tipoMondea, $exponente, $urlOK, $urlNOK)
    {
        //Clave_encriptacion+MerchantID+AcquirerBIN+TerminalID+Num_operacion+Importe+Tipo Moneda+Exponente+'SHA2'+URL_OK+URL_NOK

        $cryptKey = self::getCryptKey();
        $merchantId = Configuration::get(self::_PREFIX_ . 'MERCHANT_ID');
        $acquirerBIN = Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN');
        $terminalId = Configuration::get(self::_PREFIX_ . 'TERMINAL_ID');
        //self::debug($cryptKey.$merchantId.$acquirerBIN.$terminalId.$orderId.$importe.$tipoMondea.$exponente.'SHA2'.$urlOK.$urlNOK);
        return hash('sha256', $cryptKey . $merchantId . $acquirerBIN . $terminalId . $orderId . $importe . $tipoMondea . $exponente . 'SHA2' . $urlOK . $urlNOK);
    }

    public static function getFirmaIPN($orderId, $importe, $tipoMondea, $exponente, $referencia)
    {
        //Clave_encriptacion+MerchantID+AcquirerBIN+TerminalID+Num_operacion+Importe+TipoMoneda+Exponente+Referencia
        //Clave_encriptacion+MerchantID+AcquirerBIN+TerminalID+Num_operacion+Importe+TipoMoneda+Exponente+Referencia

        $cryptKey = self::getCryptKey();
        $merchantId = Configuration::get(self::_PREFIX_ . 'MERCHANT_ID');
        $acquirerBIN = Configuration::get(self::_PREFIX_ . 'ACQUIRER_BIN');
        $terminalId = Configuration::get(self::_PREFIX_ . 'TERMINAL_ID');

        return hash('sha256', $cryptKey . $merchantId . $acquirerBIN . $terminalId . $orderId . $importe . $tipoMondea . $exponente . $referencia);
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
