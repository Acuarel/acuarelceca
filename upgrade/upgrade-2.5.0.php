<?php
/**
* 2007-2017 PrestaShop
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
*  @author    Daniel "Cancrexo" Prol <cancrexo@gmail.com>
*  @copyright 2015-2026 Acuarel Lab
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*  International Registered Trademark & Property of PrestaShop SA
*/

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade 2.5.0: el pedido se crea al confirmar el pago.
 * Vale tanto si se viene de 2.0.x como de 2.4.0. No toca ningún pedido.
 */
function upgrade_module_2_5_0($object)
{
    if ($object->isRegisteredInHook('actionValidateOrder')) {
        if (!$object->unregisterHook('actionValidateOrder')) {
            return false;
        }
    }

    $idPending = (int) Configuration::get(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
    if ($idPending > 0) {
        $orderState = new OrderState($idPending);
        if (Validate::isLoadedObject($orderState) && $orderState->module_name === 'acuarelceca') {
            // No borrar el estado: hay pedidos antiguos que lo usan
            $orderState->deleted = 1;
            if (!$orderState->update()) {
                return false;
            }
        }
    }

    Configuration::deleteByName(AcuarelCeca::_PREFIX_ . 'ORDER_STATE_PENDING');
    Configuration::deleteByName(AcuarelCeca::_PREFIX_ . 'CRON_TOKEN');

    // Escapar _ : en LIKE es comodín de un carácter
    $like = str_replace('_', '\\_', AcuarelCeca::_PREFIX_ . 'CART_METHOD_') . '%';
    $filas = Db::getInstance()->executeS(
        'SELECT DISTINCT `name`
        FROM `' . _DB_PREFIX_ . 'configuration`
        WHERE `name` LIKE \'' . pSQL($like) . '\''
    );
    if (is_array($filas)) {
        foreach ($filas as $fila) {
            if (!empty($fila['name'])) {
                Configuration::deleteByName($fila['name']);
            }
        }
    }

    return true;
}
