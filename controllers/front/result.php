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
                // El pedido lo crea la IPN: al volver de CECA puede no existir todavía
                AcuarelCeca::debug(
                    'Retorno OK: aun no hay pedido para cartId=' . $cartId . ' (puede no existir todavia; IPN pendiente)',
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

        // result=1: solo mostrar el error; el carrito no se modifica
        $this->context->smarty->assign(array(
            'module_dir' => _MODULE_DIR_ . $this->module->name,
        ));
        $this->setTemplate('resultErr.tpl');
    }
}
