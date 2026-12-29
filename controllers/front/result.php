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

        if ($result == 0) {
            // El pedido ya existe; solo está pagado si hay algún pago registrado
            $orderId = Order::getOrderByCartId($cartId);
            $order = null;
            $pedidoCargado = false;
            if ($orderId) {
                $order = new Order((int) $orderId);
                $pedidoCargado = Validate::isLoadedObject($order);
            }

            if ($pedidoCargado) {
                $idClienteSesion = (int) $this->context->customer->id;
                // Registrados e invitados: ambos tienen id en sesión; isLogged() excluye invitados.
                $pedidoDelCliente = $idClienteSesion > 0
                    && (int) $order->id_customer === $idClienteSesion;

                $pagosPedido = $order->getOrderPayments();
                $pedidoPagado = (is_array($pagosPedido) || is_object($pagosPedido)) && count($pagosPedido) > 0;

                if ($pedidoDelCliente && $pedidoPagado && $order->secure_key) {
                    Tools::redirect(
                        'index.php?controller=order-confirmation&id_cart=' . $cartId
                        . '&id_module=' . (int) $this->module->id
                        . '&id_order=' . (int) $orderId
                        . '&key=' . $order->secure_key
                    );
                }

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

        // Tarjeta no aceptada / error
        $this->context->smarty->assign(array(
            'module_dir' => _MODULE_DIR_ . $this->module->name,
            'ps_module_dir' => _PS_MODULE_DIR_,
        ));
        $this->setTemplate('resultErr.tpl');
    }
}
