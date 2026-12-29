<?php
/*************************************************************************
 *
 *  Prepara formulario de datos de pago e presentaos nunha pantalla cun redirect JS
 *
 */

/**
 * @since 1.5.0
 *
 * @property AcuarelCeca $module
 */
class AcuarelCecaPaymentModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;

    /**
     * @see FrontController::initContent()
     */
    public function initContent()
    {
        parent::initContent();

        $cart = $this->context->cart;
        $cecaMethod = Tools::getValue('ceca_method', 'card');

        // Carrito, moneda, método y total: si algo falla, volver al checkout
        if (!$this->module->active
            || !Validate::isLoadedObject($cart)
            || !$cart->nbProducts()
            || (int) $cart->id_customer == 0
            || (int) $cart->id_address_delivery == 0
            || (int) $cart->id_address_invoice == 0
            || $cart->OrderExists()
            || !$this->module->checkCurrency($cart)
            || !AcuarelCeca::isPaymentMethodEnabled($cecaMethod)
            || $cart->getOrderTotal(true, Cart::BOTH) <= 0
        ) {
            Tools::redirect('index.php?controller=order');
        }

        // Stock antes de enviar a CECA (el checkout de PS muestra el producto no disponible)
        require_once dirname(__FILE__) . '/../../classes/AcuarelValidate.php';
        if (!AcuarelValidate::checkStock($cart)) {
            AcuarelCeca::debug('Sin stock en carrito ' . (int) $cart->id, false, 2);
            Tools::redirect('index.php?controller=order');
        }

        $idPending = (int) Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
        if ($idPending <= 0) {
            AcuarelCeca::debug('ORDER_STATE_PENDING no configurado', false, 3);
            Tools::redirect('index.php?controller=order');
        }

        // Mismo bloqueo que la IPN: un doble clic no crea dos pedidos
        $lockName = 'acuarelceca_' . (int) $cart->id;
        $gotLock = (int) Db::getInstance()->getValue('SELECT GET_LOCK(\'' . pSQL($lockName) . '\', 10)');
        if (!$gotLock) {
            AcuarelCeca::debug('No se pudo adquirir GET_LOCK para cart ' . (int) $cart->id, false, 2);
            Tools::redirect('index.php?controller=order');
        }

        // OrderExists() cachea el resultado: hay que invalidarlo dentro del bloqueo
        Cache::clean('Cart::orderExists_' . (int) $cart->id);
        if ($cart->OrderExists()) {
            Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
            Tools::redirect('index.php?controller=order');
        }

        // validateOrder() sustituye el cliente del contexto; el hook vacía su email
        $clienteOriginal = $this->context->customer;
        try {
            $this->module->validateOrder(
                (int) $cart->id,
                $idPending,
                $cart->getOrderTotal(true, Cart::BOTH),
                AcuarelCeca::getPaymentMethodOrderLabel($cecaMethod),
                null,
                array(),
                null,
                false,
                $cart->secure_key
            );
        } catch (Exception $e) {
            $this->context->customer = $clienteOriginal;
            Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
            AcuarelCeca::debug(
                'validateOrder excepcion cart=' . (int) $cart->id . ' ' . $e->getMessage(),
                false,
                3
            );
            Tools::redirect('index.php?controller=order');
        }
        $this->context->customer = $clienteOriginal;
        Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');

        $idOrder = (int) $this->module->currentOrder;
        if ($idOrder <= 0) {
            AcuarelCeca::debug('validateOrder no dejo currentOrder cart=' . (int) $cart->id, false, 3);
            Tools::redirect('index.php?controller=order');
        }

        $order = new Order($idOrder);
        $importePedidosCentimos = (int) round((float) $order->getOrdersTotalPaid() * 100);
        $importeCarritoCentimos = (int) round((float) $cart->getOrderTotal(true, Cart::BOTH) * 100);
        if ($importePedidosCentimos !== $importeCarritoCentimos) {
            AcuarelCeca::debug(
                'Importe pedidos distinto del carrito cart=' . (int) $cart->id
                . ' pedidos=' . $importePedidosCentimos
                . ' carrito=' . $importeCarritoCentimos,
                false,
                2
            );
        }

        // El método queda en el pedido; cookie y CART_METHOD_ ya no hacen falta
        unset($this->context->cookie->acuarelceca_method);
        $this->context->cookie->write();
        Configuration::deleteByName(AcuarelCeca::_PREFIX_ . 'CART_METHOD_' . (int) $cart->id);

        $cecaPostExtra = AcuarelCeca::getPaymentMethodPostFields($cecaMethod);

        $locale = Language::getIsoById($cart->id_lang);
        $sandbox_mode = Configuration::get(AcuarelCeca::_PREFIX_ . 'SANDBOX');
        $idCart = $cart->id;

        if ($sandbox_mode == '1') {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_SIMULADOR');
        } else {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_PROD');
        }

        // Importe de los pedidos creados, entero en céntimos (evita errores de firma por float)
        $amount = sprintf('%d', $importePedidosCentimos);
        $tipoMondea = '978';
        $exponente = '2';
        $urlOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=0&cartId=' . $idCart;
        $urlNOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=1&cartId=' . $idCart;

        if ((bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED')) {
            $idorder = $idCart . $this->module->xeneraString(6);
        } else {
            $idorder = $idCart;
        }

        $cifrado = AcuarelCeca::getCifrado();
        $idorder = (string) $idorder;
        $merchantId = AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'MERCHANT_ID'), 9);
        $acquirerBin = AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'ACQUIRER_BIN'), 10);
        $terminalId = AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'TERMINAL_ID'), 8);
        $firma = AcuarelCeca::getFirma($idorder, $amount, $tipoMondea, $exponente, $urlOK, $urlNOK);

        AcuarelCeca::debug(
            'Pago CECA cifrado=' . $cifrado
            . ' metodo=' . $cecaMethod
            . ' key_len=' . strlen(AcuarelCeca::getCryptKey())
            . ' num_op=' . $idorder
            . ' importe=' . $amount
            . ' firma_len=' . strlen($firma)
        );

        // Idioma CECA según ISO del carrito
        $idiomaCeca = '1';
        switch ($locale) {
            case 'ca':
                $idiomaCeca = '2';
                break;
            case 'eu':
                $idiomaCeca = '3';
                break;
            case 'gl':
                $idiomaCeca = '4';
                break;
            case 'en':
                $idiomaCeca = '6';
                break;
            case 'fr':
                $idiomaCeca = '7';
                break;
            case 'de':
                $idiomaCeca = '8';
                break;
            case 'pt':
                $idiomaCeca = '9';
                break;
            case 'it':
                $idiomaCeca = '10';
                break;
            default:
                $idiomaCeca = '1';
                break;
        }

        $this->context->smarty->assign(array(
            'id_cart' => $idCart,
            'url_tpvv' => $url_tpvv,
            'MerchantID' => $merchantId,
            'AcquirerBIN' => $acquirerBin,
            'TerminalID' => $terminalId,
            'url_OK' => $urlOK,
            'url_NOK' => $urlNOK,
            'Firma' => $firma,
            'Cifrado' => $cifrado,
            'orderId' => $idorder,
            'Importe' => $amount,
            'TipoMoneda' => $tipoMondea,
            'Exponente' => $exponente,
            'Idioma' => $idiomaCeca,
            'locale' => $locale,
            'path' => $this->module->path,
            'ceca_method' => $cecaMethod,
            'ceca_post_extra' => $cecaPostExtra,
        ));

        $this->context->controller->addCSS($this->module->path . '/views/css/public.css');

        $this->setTemplate('redirect.tpl');
    }
}
