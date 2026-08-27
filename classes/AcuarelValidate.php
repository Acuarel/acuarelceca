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

class AcuarelValidate
{


    public static function checkStock($cart)
    {
        AcuarelCeca::debug('Chamando a control stock para --- cart->id: ' . $cart->id . ' ---');
        //$volcado = var_export($cart, true);
        //AcuarelCeca::debug($volcado);

        $id_shop = $cart->id_shop;

        // 1º: Sacamos listado de productos do cart
        $productos = $cart->getProducts(); // id_product, id_product_attribute, cart_quantity, 'description_short' => '', etc

        foreach ($productos as $linea=>$producto_in_cart) {
            $id_product = (int) $producto_in_cart['id_product'];
            $id_product_attribute = (int) $producto_in_cart['id_product_attribute'];
            $qty = (int) $producto_in_cart['cart_quantity'];
            $disponible = Product::getQuantity($id_product, $id_product_attribute);

            AcuarelCeca::debug('Comprobando linea '.$linea.' de carrito. ip:'.$id_product.' , ipa:'.$id_product_attribute.', qty:'.$qty.', existencias:'.$disponible);

            $prod = new Product($id_product);

            $prod->id_product_attribute = $id_product_attribute;

            if (Pack::isPack((int) $prod->id) && !Pack::isInStock((int) $prod->id)) {
                AcuarelCeca::debug('Rotura de stock en un PACK');
                AcuarelCeca::debug('Cantidad deseada :: ' . $qty);
                AcuarelCeca::debug('Deseado:' . $qty . ' Disponible: ' . $disponible);

                return false;
            }

            $esta_disponible = ($qty <= StockAvailable::getQuantityAvailableByProduct($id_product, $id_product_attribute));

            if (!$prod->isAvailableWhenOutOfStock(StockAvailable::outOfStock($id_product)) && !$esta_disponible) {
                AcuarelCeca::debug('Rotura de stock en producto simple');
                AcuarelCeca::debug('Cantidad deseada :: ' . $qty);
                AcuarelCeca::debug('Deseado:' . $qty . ' Disponible: ' . $disponible);
                return false;
            }
        }
        AcuarelCeca::debug('Venta sin problema. Stock suficiente. ');
        return true;

        /*if ( !$prod->checkQty() ){
    AcuarelCeca::debug('Rotura de stock .Salindo...Esta falla ostia ');
    return false;

    }*/

    }

    public static function dieWithMsg($msg = '')
    {

        $option = (int) $msg;

        switch ($option) {

            case 1:$msg = 'Error en isLoadedObject Cart';
                break;
            case 2:$msg = 'Error en OrderExists';
                break;
            case 3:$msg = 'Error stock no disponible';
                break;
            default:$msg = strip_tags($msg);
                break; // usa msqg

        }

        AcuarelCeca::debug('===========================================', false, 3);
        AcuarelCeca::debug('Error (option: ' . $option . '): ' . $msg, false, 3);
        AcuarelCeca::debug('===========================================', false, 3);

        die('<HTML><HEAD><TITLE>' . $msg . '</TITLE></HEAD><BODY>KO</BODY></HTML>');

    }

}
