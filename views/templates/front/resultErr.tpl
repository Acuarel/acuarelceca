{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}{l s='Credit card payment result' mod='acuarelceca'}{/capture}
{include file="$tpl_dir./breadcrumb.tpl"}

<h1 id="cart_title">{l s='Payment result' mod='acuarelceca'}</h1>

<div class="col-xs-12 acuarelceca-payment-result" >
    <p>
    <img  src="{$module_dir}/img/ko.png" alt="OK" class="payment-ko" />{l s='There has been an error in the payment process.' mod='acuarelceca'}<a href="{$link->getPageLink('order', true, NULL, 'multi-shipping=')|escape:'html':'UTF-8'}" title="{l s='Please try again clicking here' mod='acuarelceca'}"> {l s='Please try again clicking here' mod='acuarelceca'}</a>.</p>
</div>