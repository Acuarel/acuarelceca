{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}{l s='CECA payment result' mod='acuarelceca'}{/capture}

<h1 id="cart_title">{l s='Payment result' mod='acuarelceca'}</h1>

<div class="col-xs-12 acuarelceca-payment-result" >
    <p>
        <img src="{$module_dir|escape:'html':'UTF-8'}/img/ko.png" alt="KO" class="payment-ko" />
        {l s='The payment has not been completed. Your cart is still saved.' mod='acuarelceca'}
    </p>
    <a class="button btn btn-default button-medium" href="{$link->getPageLink('order', true)|escape:'html':'UTF-8'}">
        <span>{l s='Try again' mod='acuarelceca'}</span>
    </a>
</div>
