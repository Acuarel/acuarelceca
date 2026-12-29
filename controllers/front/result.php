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

        // Pago fallido: anular solo el pedido del cliente de la sesión y sin pagos
        if ($pedidoCargado && $pedidoDelCliente && !$pedidoPagado) {
            $this->module->cancelUnpaidOrders($cartId);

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

        // Tarjeta no aceptada / error
        $this->context->smarty->assign(array(
            'module_dir' => _MODULE_DIR_ . $this->module->name,
            'ps_module_dir' => _PS_MODULE_DIR_,
        ));
        $this->setTemplate('resultErr.tpl');
    }
}
