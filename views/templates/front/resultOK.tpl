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
    <img  src="{$module_dir}img/ok.png" alt="OK" class="payment-ok" />{l s='Payment of your order has been successful. Check the status of your order by clicking ' mod='acuarelceca'}<a href="{$order_link}">{l s='here' mod='acuarelceca'}</a>.</p>
</div>