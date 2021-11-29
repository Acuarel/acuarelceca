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

$order_estado_ok = Configuration::get( AcuarelCeca::_PREFIX_ . 'ORDER_STATE_OK');
$usar_locktables = Configuration::get( AcuarelCeca::_PREFIX_ . 'LOCK_TABLES_MYSQL');

$merchantID = Tools::getValue('MerchantID');
$acquirerBIN = Tools::getValue('AcquirerBIN');
$terminalID = Tools::getValue('TerminalID');
$amount = Tools::getValue('Importe');
$tipoMoneda = Tools::getValue('TipoMoneda');
$exponente = Tools::getValue('Exponente');
$referencia = Tools::getValue('Referencia');
$firma = Tools::getValue('Firma');
$num_aut = Tools::getValue('Num_aut');
$idioma = Tools::getValue('Idioma');
$pais = Tools::getValue('Pais');
$descripcion = Tools::getValue('Descripcion');


$tmpOrderId = Tools::getValue('Num_operacion'); // Para a firma vai tal cuál
$ownFirma = AcuarelCeca::getFirmaIPN($tmpOrderId, $amount, $tipoMoneda, $exponente, $referencia);

if ((bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED')) {
    $orderId = substr($tmpOrderId, 0, -6); // Pero para Prestashop quita os,ultimos 6 chars que se meteron como aleatorios
}else {
    $orderId =$tmpOrderId;
}

// 0º : lock tables
if((int)$usar_locktables)
Db::getInstance()->execute('LOCK TABLES  `' . _DB_PREFIX_ . 'orders WRITE'); // mmmmmmm NO SÉ

if ($firma != $ownFirma) {
    AcuarelValidate::dieWithMsg('Firmas does not match(' . $tmpOrderId . ', ' . $orderId . ')');
}

if ($merchantID != Configuration::get(AcuarelCeca::_PREFIX_ . 'MERCHANT_ID')) {
    AcuarelValidate::dieWithMsg('MerchantID does not match');
}

if ($acquirerBIN != Configuration::get(AcuarelCeca::_PREFIX_ . 'ACQUIRER_BIN')) {
    AcuarelValidate::dieWithMsg('AcquirerBIN does not match');
}

if ($terminalID != Configuration::get(AcuarelCeca::_PREFIX_ . 'TERMINAL_ID')) {
    AcuarelValidate::dieWithMsg('TerminalID does not match');
}

if (!$orderId) {
    AcuarelValidate::dieWithMsg("Transaction with no order id");
}

$cart = new Cart((int) ($orderId));

/*Validates previos*/
if (!Validate::isLoadedObject($cart)) {
    AcuarelValidate::dieWithMsg(1);

} else if ($cart->OrderExists()) {
    AcuarelValidate::dieWithMsg(2);

} else if (!AcuarelValidate::checkStock($cart)) {
	// Falta comproba si está activada comunicaicon online no módulo
    AcuarelValidate::dieWithMsg(3);
}

//FIN VALIDACIONES.

$mensaje = "DATOS RELEVANTES\n";
$mensaje .= "Precio: " . $amount . "\n";
$mensaje .= "Order: " . $orderId . "\n";
$mensaje .= "Codigo Comercio: " . $merchantID . "\n";
$mensaje .= "Codigo Entidad: " . $acquirerBIN . "\n";
$mensaje .= "Terminal Id: " . $terminalID . "\n";
$mensaje .= "Moneda: " . $tipoMoneda . "\n";
$mensaje .= "Firma Servidor: " . $firma . "\n";
$mensaje .= "Idioma: " . $idioma . "\n";
$mensaje .= "Exponente: " . $exponente . "\n";
$mensaje .= "Referencia: " . $referencia . "\n";
$mensaje .= "Num aut: " . $num_aut . "\n";
$mensaje .= "Pais: " . $pais . "\n";
$mensaje .= "Descripcion: " . $descripcion . "\n";

if (Context::getContext()->link == null) {
    Context::getContext()->link = new Link();
}

Context::getContext()->currency = new Currency($cart->id_currency);
Context::getContext()->customer = new Customer($cart->id_customer);
Context::getContext()->cart = $cart;

$acuarelceca = new AcuarelCeca();


$acuarelceca->validateOrder((int) ($orderId), $order_estado_ok, (float) ($cart->getOrderTotal(true, Cart::BOTH)), $acuarelceca->displayName, $mensaje, array(), null, false, $cart->secure_key);

// Unlock tables
if((int)$usar_locktables)
Db::getInstance()->execute('UNLOCK TABLES');

// Si  resposta requerida DESACTIVADA esta cadena ignorase!
?>
<HTML>
<HEAD>
<TITLE>Respuesta correcta a la comunicación ON-LINE</TITLE>
</HEAD>
<BODY>
$*$OKY$*$
</BODY>
</HTML>
