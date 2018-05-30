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
include dirname(__FILE__) . '/../../init.php';
include_once dirname(__FILE__) . '/acuarelceca.php';

$acuarelceca = new AcuarelCeca();

//$smarty = new Smarty();

/* Resultado do proceso de pago:
 * resultRedirect.php?result=0         EXITO
 * resultRedirect.php?result=1     FALLO
 */
$result = (int) (Tools::getValue('result'));

$cartId = (int) (Tools::getValue('cartId'));

$domain = Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__;

$link = new Link();

$url = $link->getModuleLink('acuarelceca', 'result', array("result" => $result, "cartId" => $cartId));

$smarty->assign(array(
    'url' => $url,
));

$smarty->display(_PS_MODULE_DIR_ . $acuarelceca->name . '/views/templates/front/resultRedirect.tpl');
