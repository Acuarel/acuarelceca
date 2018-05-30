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

/* SSL Management */
$useSSL = true;

include dirname(__FILE__) . '/../../config/config.inc.php';
include _PS_ROOT_DIR_ . '/header.php';
include dirname(__FILE__) . '/acuarelceca.php';

$acuarelceca = new AcuarelCeca();

if (false) {
    $smarty = new Smarty();
}

if (false) {
    $cookie = new Cookie();
}

$cart = new Cart((int) ($cookie->id_cart));
$idCart = (int) ($cookie->id_cart);
$products = $cart->getProducts();
$locale = Language::getIsoById($cookie->id_lang);
$sandbox_mode = Configuration::get(AcuarelCeca::_PREFIX_ . 'SANDBOX');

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

// Display all and exit
$amount = (float) ($cart->getOrderTotal(true, Cart::BOTH)) * 100;
$tipoMondea = '978';
$exponente = '2';
$urlOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=0&cartId=' . $idCart . (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1 ? '&content_only=1' : '');
$urlNOK = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/acuarelceca/resultRedirect.php?result=1&cartId=' . $idCart . (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1 ? '&content_only=1' : '');

$smarty->assign(array(
    'id_cart' => $idCart,
    'url_tpvv' => $url_tpvv,
    'MerchantID' => Configuration::get(AcuarelCeca::_PREFIX_ . 'MERCHANT_ID'),
    'AcquirerBIN' => Configuration::get(AcuarelCeca::_PREFIX_ . 'ACQUIRER_BIN'),
    'TerminalID' => Configuration::get(AcuarelCeca::_PREFIX_ . 'TERMINAL_ID'),
    'url_OK' => $urlOK,
    'url_NOK' => $urlNOK,
    'Firma' => AcuarelCeca::getFirma($idCart, $amount, $tipoMondea, $exponente, $urlOK, $urlNOK),
    'orderId' => $idCart,
    'Importe' => $amount,
    'TipoMoneda' => $tipoMondea,
    'Exponente' => $exponente,
    'locale' => $locale,
    'cart_products' => $cartProducts,
    'showInIframe' => (Configuration::get(AcuarelCeca::_PREFIX_ . 'SHOW_AS_IFRAME') == 1),
));

$smarty->display(_PS_MODULE_DIR_ . $acuarelceca->name . '/views/templates/front/redirect.tpl');

include _PS_ROOT_DIR_ . '/footer.php';
