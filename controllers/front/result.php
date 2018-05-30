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

		$result = (int)(Tools::getValue('result'));
		$cartId = (int)(Tools::getValue('cartId'));

		if($result == 0){
			// Venta correcta
			$orderId = Order::getOrderByCartId($cartId);
			$order = new Order($orderId);
			$customer = new Customer($order->id_customer);

			Tools::redirect('index.php?controller=order-confirmation&id_cart='.$cartId.'&id_module='.$this->module->id.'&id_order='.$orderId.'&key='.$customer->secure_key);

		}
		else{
			// Tarejta non aceptada/Error
			//$this->addCSS( _THEME_CSS_DIR_.'acuarel-order.css', 'screen' );
			$this->context->controller->addCSS( $this->module->path .'/views/css/public.css' ); 
			$this->context->smarty->assign(array(
				'module_dir' => _MODULE_DIR_.$this->module->name,
				'ps_module_dir' => _PS_MODULE_DIR_
			));

			$this->setTemplate('resultErr.tpl');

		}

	}
}
