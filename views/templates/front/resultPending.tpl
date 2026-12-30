{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}{l s='CECA payment result' mod='acuarelceca'}{/capture}

<h1 id="cart_title">{l s='Payment result' mod='acuarelceca'}</h1>

<div class="col-xs-12 acuarelceca-payment-result">
    <p>
        <img src="{$module_dir}/img/ok.png" alt="OK" class="payment-ok" />
        {l s='We are waiting for payment confirmation. This may take a few minutes. If your order does not appear as paid, please contact the store and provide this cart reference: %s' sprintf=[$cart_id] mod='acuarelceca'}
    </p>
    <p>
        {l s='Do not pay again: if the payment has been made, the order will appear in a few minutes.' mod='acuarelceca'}
    </p>
    <p>
        <a href="{$link->getPageLink('history', true)|escape:'html':'UTF-8'}">{l s='Go to my orders' mod='acuarelceca'}</a>
    </p>
</div>
