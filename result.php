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
include _PS_ROOT_DIR_ . '/header.php';
include dirname(__FILE__) . '/acuarelceca.php';

$acuarelceca = new AcuarelCeca();

$result = (int) (Tools::getValue('result'));
$cartId = (int) (Tools::getValue('cartId'));

$acuarelceca::debug(__FILE__);

$acuarelceca::debug('Resultado carrito ' . $cartId);


// Display all and exit
$orderLink = "";

if ($result == 0) {

    $orderId = Order::getOrderByCartId($cartId);
    $order = new Order($orderId);
    $customer = new Customer($order->id_customer);

    $acuarelceca::debug('ACEPTADO {cartId:'.$cartId .', orderID:'.$orderId.')');

    Tools::redirectLink(__PS_BASE_URI__ . 'order-confirmation.php?id_cart=' . $cartId . '&id_module=' . $acuarelceca->id . '&id_order=' . $orderId . '&key=' . $customer->secure_key); // Lanza  a hookPaymentReturn do modulo

} else {

    $acuarelceca::debug('DENEGADO (cartId:'.$cartId .')');


    if (false) {
        $smarty = new Smarty();
    }

    $smarty->assign(array(
        'order_id' => $orderId,
        'link' => new Link(),
        'module_dir' => _MODULE_DIR_ . $acuarelceca->name,
    ));

    $acuarelceca->context->controller->addCSS($acuarelceca->path . '/views/css/public.css');

    $smarty->display(_PS_MODULE_DIR_ . $acuarelceca->name . '/views/templates/front/resultErr.tpl');

}

// Display all and exit
include _PS_ROOT_DIR_ . '/footer.php';
