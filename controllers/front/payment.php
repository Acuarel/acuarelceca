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

        // Para identificar el método en IPN / pedido (tarea 5).
        // Cookie: útil en front; Configuration por cart: necesaria en IPN (POST de CECA sin cookie).
        $this->context->cookie->acuarelceca_method = $cecaMethod;
        $this->context->cookie->write();
        Configuration::updateValue(
            AcuarelCeca::_PREFIX_ . 'CART_METHOD_' . (int) $cart->id,
            $cecaMethod
        );

        $cecaPostExtra = AcuarelCeca::getPaymentMethodPostFields($cecaMethod);

        $products = $cart->getProducts();
        $locale = Language::getIsoById($cart->id_lang);
        $sandbox_mode = Configuration::get(AcuarelCeca::_PREFIX_ . 'SANDBOX');
        $idCart = $cart->id;

        if ($sandbox_mode == '1') {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_SIMULADOR');
        } else {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_PROD');
        }

        $cartProducts = '';
        foreach ($products as $product) {
            $cartProducts .= '- ' . $product['name'];
            if (isset($product['attributes']) && $product['attributes'] != '') {
                $arrayAttributes = preg_split('/, /', $product['attributes']);
                foreach ($arrayAttributes as $attribute) {
                    $cartProducts .= ' - ' . $attribute;
                }
            }
            $cartProducts .= '<br/><br/>';
        }

        // Importe siempre entero en céntimos (evita errores de firma por float)
        $amount = sprintf('%d', (int) round((float) $cart->getOrderTotal(true, Cart::BOTH) * 100));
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
            'cart_products' => $cartProducts,
            'path' => $this->module->path,
            'ceca_method' => $cecaMethod,
            'ceca_post_extra' => $cecaPostExtra,
        ));

        $this->context->controller->addCSS($this->module->path . '/views/css/public.css');

        $this->setTemplate('redirect.tpl');
    }
}
