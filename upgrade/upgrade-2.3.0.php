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
 * Upgrade 2.3.0: token de la tarea que anula pedidos sin pagar.
 */
function upgrade_module_2_3_0($object)
{
    $clave = AcuarelCeca::_PREFIX_ . 'CRON_TOKEN';
    if (!Configuration::hasKey($clave) || (string) Configuration::get($clave) === '') {
        if (!Configuration::updateValue($clave, Tools::passwdGen(32))) {
            return false;
        }
    }

    return true;
}
