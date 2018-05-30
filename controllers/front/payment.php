<?php
/*************************************************************************
 *
 *  Prepara formulario de datos de pago e presentaos nunha pantalla cun redirect JS
 *
 */

/**
 * @since 1.5.0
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
        if (!$this->module->checkCurrency($cart)) {
            Tools::redirect('index.php?controller=order');
        }

        $products = $cart->getProducts();
        $locale = Language::getIsoById($cart->id_lang);
        $sandbox_mode = Configuration::get(AcuarelCeca::_PREFIX_ . 'SANDBOX');
        $idCart = $cart->id;

        if ($sandbox_mode == '1') {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_SIMULADOR');
        } else {
            $url_tpvv = Configuration::get(AcuarelCeca::_PREFIX_ . 'URL_TPVV_PROD');
        }

        $cartProducts = "";
        foreach ($products as $product) {
            $cartProducts .= '- ' . $product['name'];
            if (isset($product['attributes']) && $product['attributes'] != '') {
                $arrayAttributes = preg_split('/, /', $product['attributes']);
                foreach ($arrayAttributes as $attribute) {
                    $cartProducts .= ' - ' . $attribute;
                }
            }

            $cartProducts .= "<br/><br/>";

        }

        $amount = (float) ($cart->getOrderTotal(true, Cart::BOTH)) * 100;
        $tipoMondea = '978';
        $exponente = '2';
        $urlOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=0&cartId=' . $idCart . (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1 ? '&content_only=1' : '');
        $urlNOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=1&cartId=' . $idCart . (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1 ? '&content_only=1' : '');

        // Repeat payment with same idCart?
        if ((bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED')) {
            $idorder = $idCart . $this->module->xeneraString(6);
        } else {
            $idorder = $idCart;
        }

        $firma = AcuarelCeca::getFirma($idorder, $amount, $tipoMondea, $exponente, $urlOK, $urlNOK);
        // Display all and exit
        $this->context->smarty->assign(array(
            'id_cart' => $idCart,
            'url_tpvv' => $url_tpvv,
            'MerchantID' => Configuration::get(AcuarelCeca::_PREFIX_ . 'MERCHANT_ID'),
            'AcquirerBIN' => Configuration::get(AcuarelCeca::_PREFIX_ . 'ACQUIRER_BIN'),
            'TerminalID' => Configuration::get(AcuarelCeca::_PREFIX_ . 'TERMINAL_ID'),
            'frameWidth' => Configuration::get(AcuarelCeca::_PREFIX_ . 'IFRAME_WIDTH'),
            'url_OK' => $urlOK,
            'url_NOK' => $urlNOK,
            'Firma' => $firma,
            'orderId' => $idorder,
            'Importe' => $amount,
            'TipoMoneda' => $tipoMondea,
            'Exponente' => $exponente,
            'locale' => $locale,
            'cart_products' => $cartProducts,
            'showInIframe' => (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1),
            'path' => $this->module->path,
        ));

        $this->context->controller->addCSS($this->module->path . '/views/css/public.css');

        $this->setTemplate('redirect.tpl');
    }
}
