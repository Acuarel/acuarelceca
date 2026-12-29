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

include dirname(__FILE__) . '/../../config/config.inc.php';
include dirname(__FILE__) . '/acuarelceca.php';
include dirname(__FILE__) . '/classes/AcuarelValidate.php';
AcuarelCeca::debug('Conexion con IPN...');

$order_estado_ok = Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_OK');

// Campos de firma desde $_POST crudo (Tools::getValue hace urlencode/urldecode y puede alterar Base64)
$merchantID = isset($_POST['MerchantID']) ? (string) $_POST['MerchantID'] : '';
$acquirerBIN = isset($_POST['AcquirerBIN']) ? (string) $_POST['AcquirerBIN'] : '';
$terminalID = isset($_POST['TerminalID']) ? (string) $_POST['TerminalID'] : '';
$amount = isset($_POST['Importe']) ? (string) $_POST['Importe'] : '';
$tipoMoneda = isset($_POST['TipoMoneda']) ? (string) $_POST['TipoMoneda'] : '';
$exponente = isset($_POST['Exponente']) ? (string) $_POST['Exponente'] : '';
$referencia = isset($_POST['Referencia']) ? trim((string) $_POST['Referencia']) : '';
// Base64 HMAC: el '+' del body a veces llega como espacio
$firma = isset($_POST['Firma']) ? str_replace(' ', '+', trim((string) $_POST['Firma'])) : '';
$tmpOrderId = isset($_POST['Num_operacion']) ? (string) $_POST['Num_operacion'] : '';
$num_aut = Tools::getValue('Num_aut');
$idioma = Tools::getValue('Idioma');
$pais = Tools::getValue('Pais');
$descripcion = Tools::getValue('Descripcion');

// Visita GET sin datos (p. ej. abrir la URL en el navegador) no es un callback CECA
if ($tmpOrderId === false || $tmpOrderId === '' || $firma === '') {
    AcuarelCeca::debug('IPN sin POST CECA (Num_operacion/Firma vacíos)');
    header('Content-Type: text/plain; charset=utf-8');
    die('acuarelceca IPN: esperando POST de Cecabank');
}

if ((bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED') && Tools::strlen($tmpOrderId) > 6) {
    $orderId = substr($tmpOrderId, 0, -6);
} else {
    $orderId = $tmpOrderId;
}

// Firma IPN (prueba importe tal cual y a 12 dígitos)
if (!AcuarelCeca::checkFirmaIPN($firma, $tmpOrderId, $amount, $tipoMoneda, $exponente, $referencia, $merchantID, $acquirerBIN, $terminalID)) {
    AcuarelCeca::debug(
        'IPN firma KO num=' . $tmpOrderId
        . ' importe=' . $amount
        . ' moneda=' . $tipoMoneda
        . ' exp=' . $exponente
        . ' ref=' . $referencia
        . ' merchant=' . $merchantID
        . ' acquirer=' . $acquirerBIN
        . ' terminal=' . $terminalID
        . ' firma_len=' . strlen($firma)
        . ' firma_head=' . Tools::substr($firma, 0, 8),
        false,
        3
    );
    AcuarelValidate::dieWithMsg('Firmas does not match(' . $tmpOrderId . ', ' . $orderId . ')');
}

if (AcuarelCeca::padCecaId($merchantID, 9) != AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'MERCHANT_ID'), 9)) {
    AcuarelValidate::dieWithMsg('MerchantID does not match');
}

if (AcuarelCeca::padCecaId($acquirerBIN, 10) != AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'ACQUIRER_BIN'), 10)) {
    AcuarelValidate::dieWithMsg('AcquirerBIN does not match');
}

if (AcuarelCeca::padCecaId($terminalID, 8) != AcuarelCeca::padCecaId(Configuration::get(AcuarelCeca::_PREFIX_ . 'TERMINAL_ID'), 8)) {
    AcuarelValidate::dieWithMsg('TerminalID does not match');
}

// payment.php envía siempre EUR (978) con exponente 2
if ((int) $tipoMoneda !== 978 || (int) $exponente !== 2) {
    AcuarelValidate::dieWithMsg('TipoMoneda o Exponente no validos (TipoMoneda=' . $tipoMoneda . ', Exponente=' . $exponente . ')');
}

if (!$orderId) {
    AcuarelValidate::dieWithMsg('Transaction with no order id');
}

$cart = new Cart((int) $orderId);

if (!Validate::isLoadedObject($cart)) {
    AcuarelValidate::dieWithMsg(1);
}

$lockName = 'acuarelceca_' . (int) $orderId;
$gotLock = (int) Db::getInstance()->getValue('SELECT GET_LOCK(\'' . pSQL($lockName) . '\', 10)');
if (!$gotLock) {
    AcuarelValidate::dieWithMsg('No se pudo adquirir GET_LOCK para cart ' . $orderId);
}

if ($cart->OrderExists()) {
    AcuarelCeca::debug('IPN idempotente: pedido ya existe para cart ' . $orderId . ' (Ref: ' . $referencia . ')');
    Configuration::deleteByName(AcuarelCeca::_PREFIX_ . 'CART_METHOD_' . (int) $orderId);
    Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
    die('<HTML><HEAD><TITLE>Respuesta correcta a la comunicación ON-LINE</TITLE></HEAD><BODY>$*$OKY$*$</BODY></HTML>');
}

if (!AcuarelValidate::checkStock($cart)) {
    Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
    AcuarelValidate::dieWithMsg(3);
}

// Método elegido en checkout (Configuration por cart; cookie solo si existiera en este request)
$methodConfigKey = AcuarelCeca::_PREFIX_ . 'CART_METHOD_' . (int) $orderId;
$cecaMethod = Configuration::get($methodConfigKey);
if (!$cecaMethod && isset(Context::getContext()->cookie->acuarelceca_method)) {
    $cecaMethod = Context::getContext()->cookie->acuarelceca_method;
}
$paymentMethodLabel = AcuarelCeca::getPaymentMethodOrderLabel($cecaMethod);

$mensaje = "DATOS RELEVANTES\n";
$mensaje .= 'Metodo: ' . $paymentMethodLabel . "\n";
$mensaje .= 'Precio: ' . $amount . "\n";
$mensaje .= 'Order: ' . $orderId . "\n";
$mensaje .= 'Codigo Comercio: ' . $merchantID . "\n";
$mensaje .= 'Codigo Entidad: ' . $acquirerBIN . "\n";
$mensaje .= 'Terminal Id: ' . $terminalID . "\n";
$mensaje .= 'Moneda: ' . $tipoMoneda . "\n";
$mensaje .= 'Firma Servidor: ' . $firma . "\n";
$mensaje .= 'Idioma: ' . $idioma . "\n";
$mensaje .= 'Exponente: ' . $exponente . "\n";
$mensaje .= 'Referencia: ' . $referencia . "\n";
$mensaje .= 'Num aut: ' . $num_aut . "\n";
$mensaje .= 'Pais: ' . $pais . "\n";
$mensaje .= 'Descripcion: ' . $descripcion . "\n";

if (Context::getContext()->link == null) {
    Context::getContext()->link = new Link();
}

Context::getContext()->currency = new Currency($cart->id_currency);
Context::getContext()->customer = new Customer($cart->id_customer);
Context::getContext()->cart = $cart;

// CECA envía el importe en céntimos (puede traer ceros a la izquierda)
$importeCobradoCentimos = (int) $amount;
$importeCarritoCentimos = (int) round((float) $cart->getOrderTotal(true, Cart::BOTH) * 100);
if ($importeCobradoCentimos !== $importeCarritoCentimos) {
    // El cobro ya está hecho: se registra y se crea el pedido con el importe real
    AcuarelCeca::debug(
        'IPN importe distinto cart=' . (int) $cart->id
        . ' ref=' . $referencia
        . ' cobrado=' . $importeCobradoCentimos
        . ' carrito=' . $importeCarritoCentimos,
        false,
        3
    );
}

$acuarelceca = new AcuarelCeca();
$acuarelceca->validateOrder(
    (int) $orderId,
    $order_estado_ok,
    $importeCobradoCentimos / 100,
    $paymentMethodLabel,
    $mensaje,
    array(),
    null,
    false,
    $cart->secure_key
);

Configuration::deleteByName($methodConfigKey);

Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
?>
<HTML>
<HEAD>
<TITLE>Respuesta correcta a la comunicación ON-LINE</TITLE>
</HEAD>
<BODY>
$*$OKY$*$
</BODY>
</HTML>
