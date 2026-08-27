{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}{l s='Credit card payment result' mod='acuarelceca'}{/capture}
{include file="$tpl_dir./breadcrumb.tpl"}

<h1 id="cart_title">{l s='Payment result' mod='acuarelceca'}</h1>

<div class="col-xs-12 acuarelceca-payment-result">
    <p>
        <img src="{$module_dir}/img/ok.png" alt="OK" class="payment-ok" />
        {l s='The payment gateway reported a successful payment, but the order is not registered in the shop yet (online notification pending or failed). Please contact the store and provide this cart reference: %s' sprintf=[$cart_id] mod='acuarelceca'}
    </p>
    <p>
        <a href="{$link->getPageLink('history', true)|escape:'html':'UTF-8'}">{l s='Go to my orders' mod='acuarelceca'}</a>
    </p>
</div>
