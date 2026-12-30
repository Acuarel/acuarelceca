<?php
 /*************************************************************************
*
*  2016-2017 Acuarel.es
*  All Rights Reserved.
*
* NOTICE:  All information contained herein is, and remains
* the property of Acuarel and its suppliers,
* if any.  The intellectual and technical concepts contained
* herein are proprietary to Acuarel
* and its suppliers and are protected by trade secret or copyright law.
* Dissemination of this information or reproduction of this material
* is strictly forbidden unless prior written permission is obtained
* from Acuarel
*/

/**
 * @since 1.5.0
 *
 * @property AcuarelCeca $module
 */
class AcuarelCecaResultModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    /**
     * @see FrontController::initContent()
     */
    public function initContent()
    {
        parent::initContent();

        $result = (int) Tools::getValue('result');
        $cartId = (int) Tools::getValue('cartId');

        $this->context->controller->addCSS($this->module->path . '/views/css/public.css');

        $orderId = Order::getOrderByCartId($cartId);
        $order = null;
        $pedidoCargado = false;
        if ($orderId) {
            $order = new Order((int) $orderId);
            $pedidoCargado = Validate::isLoadedObject($order);
        }

        $pedidoDelCliente = false;
        $pedidoPagado = false;
        if ($pedidoCargado) {
            $idClienteSesion = (int) $this->context->customer->id;
            // Registrados e invitados: ambos tienen id en sesión; isLogged() excluye invitados.
            $pedidoDelCliente = $idClienteSesion > 0
                && (int) $order->id_customer === $idClienteSesion;

            $pagosPedido = $order->getOrderPayments();
            $pedidoPagado = (is_array($pagosPedido) || is_object($pagosPedido)) && count($pagosPedido) > 0;

            // Pagado: confirmación también si CECA devolvió result=1
            if ($pedidoDelCliente && $pedidoPagado && $order->secure_key) {
                Tools::redirect(
                    'index.php?controller=order-confirmation&id_cart=' . $cartId
                    . '&id_module=' . (int) $this->module->id
                    . '&id_order=' . (int) $orderId
                    . '&key=' . $order->secure_key
                );
            }
        }

        if ($result == 0) {
            if ($pedidoCargado) {
                if ($pedidoDelCliente && !$pedidoPagado) {
                    AcuarelCeca::debug(
                        'Retorno OK: pedido del cartId=' . $cartId . ' aun sin pago registrado (IPN pendiente)',
                        false,
                        2
                    );
                }

                if (!$pedidoDelCliente) {
                    AcuarelCeca::debug(
                        'Retorno OK: el pedido del cartId=' . $cartId . ' no corresponde al cliente de la sesión',
                        false,
                        2
                    );
                }
            } else {
                AcuarelCeca::debug(
                    'Retorno OK sin pedido para cartId=' . $cartId,
                    false,
                    2
                );
            }

            $this->context->smarty->assign(array(
                'module_dir' => _MODULE_DIR_ . $this->module->name,
                'cart_id' => $cartId,
            ));
            $this->setTemplate('resultPending.tpl');
            return;
        }

        $pedidoDelModulo = $pedidoCargado && $order->module === $this->module->name;
        $puedeActuar = $pedidoCargado && $pedidoDelCliente && $pedidoDelModulo && !$pedidoPagado;

        // Modificar el carrito: solo POST, token y las mismas comprobaciones de cliente y pago
        $esPostModificar = (isset($_SERVER['REQUEST_METHOD'])
            && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST'
            && Tools::getValue('modify_cart'));
        if ($esPostModificar) {
            $idPendingPost = (int) Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
            $idOutUnpaidPost = (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID');
            $idErrorPost = (int) Configuration::get('PS_OS_ERROR');
            $estadoPost = $pedidoCargado ? (int) $order->current_state : 0;
            $estadoModificable = ($estadoPost === $idPendingPost
                || $estadoPost === $idOutUnpaidPost
                || $estadoPost === $idErrorPost);
            if ($this->isTokenValid() && $puedeActuar && $estadoModificable) {
                $this->module->cancelUnpaidOrders($cartId);

                $order = new Order((int) $orderId);
                $pagosPedido = $order->getOrderPayments();
                $pedidoPagado = (is_array($pagosPedido) || is_object($pagosPedido)) && count($pagosPedido) > 0;
                // Si mientras tanto llegó el pago, no recuperar el carrito: la página mostrará la confirmación
                if ($pedidoPagado) {
                    Tools::redirect(
                        $this->context->link->getModuleLink(
                            $this->module->name,
                            'result',
                            array('result' => 1, 'cartId' => $cartId),
                            true
                        )
                    );
                }

                $this->restoreOrderCart($cartId, (int) $orderId);
                Tools::redirect('index.php?controller=order');
            }
        }

        $puedeReintentar = false;
        $puedeModificarCarrito = false;
        $pedidoEnError = false;
        $metodosPago = array();
        if ($puedeActuar) {
            $idPending = (int) Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
            $idOutUnpaid = (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID');
            $idError = (int) Configuration::get('PS_OS_ERROR');
            $estadoPedido = (int) $order->current_state;
            $pedidoPendiente = ($estadoPedido === $idPending || $estadoPedido === $idOutUnpaid);
            $pedidoEnError = ($estadoPedido === $idError);

            $todosPendientes = true;
            $pedidosRef = Order::getByReference($order->reference);
            foreach ($pedidosRef as $pedidoRef) {
                $actual = (int) $pedidoRef->current_state;
                if ($actual !== $idPending && $actual !== $idOutUnpaid) {
                    $todosPendientes = false;
                    break;
                }
            }

            // Sin REPEAT_ORDERS_ALLOWED el número de operación se repetiría y CECA lo rechazaría
            if ($todosPendientes
                && (bool) Configuration::get(AcuarelCeca::_PREFIX_ . 'REPEAT_ORDERS_ALLOWED')
            ) {
                $metodosPago = $this->module->getCheckoutPaymentMethods();
                $puedeReintentar = is_array($metodosPago) && count($metodosPago) > 0;
            }

            // Pendiente, o ya anulado (p. ej. por el cron): se puede recuperar el carrito
            if ($pedidoPendiente || $estadoPedido === $idError) {
                $puedeModificarCarrito = true;
            }
        }

        // Visita normal con result=1: no anular ni duplicar; el pedido sigue pendiente
        $this->context->smarty->assign(array(
            'module_dir' => _MODULE_DIR_ . $this->module->name,
            'ps_module_dir' => _PS_MODULE_DIR_,
            'cart_id' => $cartId,
            'can_retry' => $puedeReintentar,
            'can_restore_cart' => $puedeModificarCarrito,
            'order_in_error' => $pedidoEnError,
            'ceca_payment_methods' => $metodosPago,
            'retry_action' => $this->context->link->getModuleLink(
                $this->module->name,
                'payment',
                array(),
                true
            ),
            'restore_action' => $this->context->link->getModuleLink(
                $this->module->name,
                'result',
                array('result' => 1, 'cartId' => $cartId),
                true
            ),
        ));
        $this->setTemplate('resultErr.tpl');
    }

    /**
     * Recupera el carrito del pedido anulado (duplicado + vales), sin pisar otro con productos.
     *
     * @param int $cartId
     * @param int $orderId
     */
    protected function restoreOrderCart($cartId, $orderId)
    {
        $order = new Order((int) $orderId);
        $pagosPedido = $order->getOrderPayments();
        $pedidoPagado = (is_array($pagosPedido) || is_object($pagosPedido)) && count($pagosPedido) > 0;
        $idError = (int) Configuration::get('PS_OS_ERROR');
        $carritoVacio = !Validate::isLoadedObject($this->context->cart)
            || !(int) $this->context->cart->nbProducts();

        // Recuperar el carrito después de anular: duplicate() comprueba el stock
        if ((int) $order->current_state === $idError && !$pedidoPagado && $carritoVacio) {
            $oldCart = new Cart((int) $cartId);
            if (Validate::isLoadedObject($oldCart)) {
                $duplication = $oldCart->duplicate();
                if (!$duplication || !Validate::isLoadedObject($duplication['cart'])) {
                    AcuarelCeca::debug(
                        'No se pudo recuperar el carrito cartId=' . $cartId,
                        false,
                        2
                    );
                } else {
                    if (empty($duplication['success'])) {
                        AcuarelCeca::debug(
                            'Carrito recuperado incompleto cart_origen=' . $cartId
                            . ' cart_nuevo=' . (int) $duplication['cart']->id,
                            false,
                            2
                        );
                    }
                    $this->context->cookie->id_cart = (int) $duplication['cart']->id;
                    $this->context->cart = $duplication['cart'];
                    if (CartRule::isFeatureActive()) {
                        foreach ($oldCart->getCartRules() as $reglaCarrito) {
                            $cartRule = new CartRule((int) $reglaCarrito['id_cart_rule']);
                            if (Validate::isLoadedObject($cartRule)
                                && $cartRule->checkValidity($this->context, false, false) === true
                            ) {
                                $this->context->cart->addCartRule((int) $cartRule->id);
                            }
                        }
                        CartRule::autoAddToCart($this->context);
                    }
                    $this->context->cookie->write();
                }
            }
        }
    }
}
