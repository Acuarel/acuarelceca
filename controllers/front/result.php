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
            // El pedido lo crea la IPN, no esta URL. Si aún no existe, no forzar order-confirmation.
            $orderId = Order::getOrderByCartId($cartId);
            if ($orderId) {
                $order = new Order((int) $orderId);
                if (Validate::isLoadedObject($order)) {
                    $customer = new Customer((int) $order->id_customer);
                    if (Validate::isLoadedObject($customer) && $customer->secure_key) {
                        Tools::redirect(
                            'index.php?controller=order-confirmation&id_cart=' . $cartId
                            . '&id_module=' . (int) $this->module->id
                            . '&id_order=' . (int) $orderId
                            . '&key=' . $customer->secure_key
                        );
                    }
                }
            }

            // Pago OK en CECA pero sin pedido en PS (IPN pendiente o fallida)
            AcuarelCeca::debug(
                'Retorno OK sin pedido para cartId=' . $cartId . ' (IPN no creó el pedido o aún no llegó)',
                false,
                2
            );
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
