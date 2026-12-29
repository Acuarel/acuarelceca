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
if (!$idOrder || !Validate::isLoadedObject($order) || $order->module !== 'acuarelceca') {
    Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lockName) . '\')');
    AcuarelValidate::dieWithMsg(
        'IPN sin pedido acuarelceca cart=' . $orderId
        . ' ref=' . $referencia
        . ' importe=' . $amount
        . ($order && Validate::isLoadedObject($order) ? ' module=' . $order->module : '')
    );
}

$pedidos = Order::getByReference($order->reference);
$pagos = $order->getOrderPayments();
$hayPagoMismaRef = false;
$hayPagos = false;
$refPagoExistente = '';
if ($pagos) {
    foreach ($pagos as $pago) {
        $hayPagos = true;
        $tx = isset($pago->transaction_id) ? (string) $pago->transaction_id : '';
        if ($tx === (string) $referencia) {
            $hayPagoMismaRef = true;
        }
        if ($refPagoExistente === '' && $tx !== '') {
            $refPagoExistente = $tx;
        }
    }
}

$idPending = (int) Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
$idOutUnpaid = (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID');
$idOutPaid = (int) Configuration::get('PS_OS_OUTOFSTOCK_PAID');
$idCanceled = (int) Configuration::get('PS_OS_CANCELED');
$idError = (int) Configuration::get('PS_OS_ERROR');

$completarEstados = false;
$registrarPago = false;

if ($hayPagoMismaRef) {
    $algunoPendiente = false;
    foreach ($pedidos as $pedidoRef) {
        $actual = (int) $pedidoRef->current_state;
        if ($actual === $idPending || $actual === $idOutUnpaid) {
            $algunoPendiente = true;
            break;
        }
    }
    if ($algunoPendiente) {
        // La primera notificación se cortó a medias: completar estados sin otro pago
        AcuarelCeca::debug(
            'IPN repetida con pedido aun pendiente cart=' . $orderId . ' ref=' . $referencia,
            false,
            2
        );
        $completarEstados = true;
    } else {
        AcuarelCeca::debug('IPN repetida cart=' . $orderId . ' ref=' . $referencia);
    }
} elseif ($hayPagos) {
    AcuarelCeca::debug(
        'IPN segundo cobro cart=' . $orderId
        . ' ref_nueva=' . $referencia
        . ' ref_existente=' . $refPagoExistente
        . ' importe=' . $amount,
        false,
        3
    );
} else {
    $completarEstados = true;
    $registrarPago = true;
}

if ($completarEstados) {
    if (Context::getContext()->link == null) {
        Context::getContext()->link = new Link();
    }
    Context::getContext()->language = new Language((int) $order->id_lang);
    Context::getContext()->currency = new Currency($cart->id_currency);
    Context::getContext()->customer = new Customer($cart->id_customer);
    Context::getContext()->cart = $cart;

    if ($registrarPago) {
        $importeCobrado = ((int) $amount) / 100;
        if ($order->addOrderPayment($importeCobrado, null, $referencia) === false) {
            AcuarelCeca::debug(
                'IPN addOrderPayment fallo cart=' . (int) $cart->id
                . ' ref=' . $referencia
                . ' importe=' . $amount,
                false,
                3
            );
        }
    }

    $importeCobradoCentimos = (int) $amount;
    $importePedidosCentimos = (int) round((float) $order->getOrdersTotalPaid() * 100);
    $importeDistinto = ($importeCobradoCentimos !== $importePedidosCentimos);
    if ($importeDistinto) {
        AcuarelCeca::debug(
            'IPN importe distinto cart=' . (int) $cart->id
            . ' ref=' . $referencia
            . ' cobrado=' . $importeCobradoCentimos
            . ' pedidos=' . $importePedidosCentimos,
            false,
            3
        );
    }

    foreach ($pedidos as $pedidoRef) {
        // El pedido del pago debe ser el mismo objeto: update() pisaría total_paid_real
        if ((int) $pedidoRef->id === (int) $order->id) {
            $pedido = $order;
        } else {
            $pedido = $pedidoRef;
        }

        $estados = array();
        $actual = (int) $pedido->current_state;
        $veniaDeAnulado = ($actual === $idCanceled || $actual === $idError);
        if ($importeDistinto) {
            $estados[] = $idError;
        } else {
            if ($actual === $idPending) {
                $estados[] = (int) $order_estado_ok;
            } elseif ($actual === $idOutUnpaid) {
                $estados[] = (int) $order_estado_ok;
                $estados[] = $idOutPaid;
            } elseif ($veniaDeAnulado) {
                $estados[] = (int) $order_estado_ok;
                AcuarelCeca::debug(
                    'IPN pedido ' . (int) $pedido->id
                    . ' estaba en estado ' . $actual
                    . '; pasado a pagado, revisar stock cart=' . $orderId,
                    false,
                    3
                );
            } else {
                AcuarelCeca::debug(
                    'IPN pedido ' . (int) $pedido->id
                    . ' en estado ' . $actual
                    . ' no se cambia cart=' . $orderId,
                    false,
                    2
                );
            }
        }

        foreach ($estados as $idEstado) {
            $history = new OrderHistory();
            $history->id_order = (int) $pedido->id;
            $history->changeIdOrderState($idEstado, $pedido, !$pedido->hasInvoice());
            $history->addWithemail(true);
        }

        // Tras anular, al pasar a pagado hay que sincronizar stock avanzado
        if ($veniaDeAnulado && !$importeDistinto && Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT')) {
            foreach ($pedido->getProducts() as $product) {
                if (StockAvailable::dependsOnStock($product['product_id'])) {
                    StockAvailable::synchronize($product['product_id'], (int) $product['id_shop']);
                }
            }
        }
    }

    if ($registrarPago) {
        $mensaje = "DATOS RELEVANTES\n";
        $mensaje .= 'Metodo: ' . $order->payment . "\n";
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

        $mensaje = strip_tags($mensaje, '<br>');
        if (Validate::isCleanHtml($mensaje)) {
            $msg = new Message();
            $msg->message = $mensaje;
            $msg->id_cart = (int) $cart->id;
            $msg->id_customer = (int) $order->id_customer;
            $msg->id_order = (int) $order->id;
            $msg->private = 1;
            $msg->add();
        }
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
