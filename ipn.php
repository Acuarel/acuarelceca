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

$idOrder = Order::getOrderByCartId((int) $orderId);
$order = $idOrder ? new Order((int) $idOrder) : null;

if ($idOrder) {
    // Pedido de otro módulo: no crear ni tocar nada
    if (!Validate::isLoadedObject($order) || $order->module !== 'acuarelceca') {
        Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
        AcuarelCeca::debug(
            'IPN pedido de otro modulo cart=' . $orderId
            . ' ref=' . $referencia
            . ' importe=' . $amount
            . ($order && Validate::isLoadedObject($order) ? ' module=' . $order->module : ''),
            false,
            3
        );
        AcuarelValidate::dieWithMsg(
            'IPN pedido de otro modulo cart=' . $orderId
            . ' ref=' . $referencia
            . ' importe=' . $amount
        );
    }

    $pagos = $order->getOrderPayments();
    $hayPagoMismaRef = false;
    $refPagoExistente = '';
    if ($pagos) {
        foreach ($pagos as $pago) {
            $tx = isset($pago->transaction_id) ? (string) $pago->transaction_id : '';
            if ($tx === (string) $referencia) {
                $hayPagoMismaRef = true;
            }
            if ($refPagoExistente === '' && $tx !== '') {
                $refPagoExistente = $tx;
            }
        }
    }

    if ($hayPagoMismaRef) {
        // Notificación repetida: no hacer nada
        AcuarelCeca::debug('IPN repetida cart=' . $orderId . ' ref=' . $referencia);
    } else {
        // Otro cobro del mismo carrito: no crear otro pedido ni tocar el existente
        AcuarelCeca::debug(
            'IPN segundo cobro cart=' . $orderId
            . ' ref_nueva=' . $referencia
            . ' ref_existente=' . $refPagoExistente
            . ' importe=' . $amount,
            false,
            3
        );
    }
} else {
    // Contexto antes de calcular el total del carrito
    if (Context::getContext()->link == null) {
        Context::getContext()->link = new Link();
    }
    Context::getContext()->language = new Language((int) $cart->id_lang);
    Context::getContext()->currency = new Currency($cart->id_currency);
    Context::getContext()->customer = new Customer($cart->id_customer);
    Context::getContext()->cart = $cart;

    $importeCobradoCentimos = (int) $amount;
    $importeCarritoCentimos = (int) round((float) $cart->getOrderTotal(true, Cart::BOTH) * 100);
    if ($importeCobradoCentimos !== $importeCarritoCentimos) {
        // El cobro ya está hecho: validateOrder() dejará el pedido en «Error en el pago»
        AcuarelCeca::debug(
            'IPN importe distinto cart=' . (int) $cart->id
            . ' cobrado=' . $importeCobradoCentimos
            . ' carrito=' . $importeCarritoCentimos,
            false,
            3
        );
    }

    if (!AcuarelValidate::checkStock($cart)) {
        AcuarelCeca::debug(
            'IPN cobrado sin stock suficiente cart=' . (int) $cart->id
            . ' ref=' . $referencia
            . ' importe=' . $amount,
            false,
            3
        );
    }

    // Método: inicial del sufijo de 6 caracteres, si REPEAT_ORDERS_ALLOWED está activo
    $cecaMethod = '';
    if ((bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED')
        && Tools::strlen($tmpOrderId) > 6
    ) {
        $inicialMetodo = Tools::substr($tmpOrderId, -6, 1);
        foreach (array_keys(AcuarelCeca::getPaymentMethodsDefinition()) as $idMetodo) {
            if (Tools::substr($idMetodo, 0, 1) === $inicialMetodo) {
                $cecaMethod = $idMetodo;
                break;
            }
        }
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

    $acuarelceca = new AcuarelCeca();
    try {
        $acuarelceca->validateOrder(
            (int) $orderId,
            $order_estado_ok,
            $importeCobradoCentimos / 100,
            $paymentMethodLabel,
            $mensaje,
            array('transaction_id' => $referencia),
            null,
            false,
            $cart->secure_key
        );
    } catch (Exception $e) {
        Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
        AcuarelCeca::debug(
            'IPN validateOrder excepcion cart=' . (int) $cart->id
            . ' ref=' . $referencia
            . ' importe=' . $amount
            . ' cobro sin pedido: ' . $e->getMessage(),
            false,
            3
        );
        AcuarelValidate::dieWithMsg(
            'IPN cobro sin pedido cart=' . (int) $cart->id
            . ' ref=' . $referencia
            . ' importe=' . $amount
        );
    }
}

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
