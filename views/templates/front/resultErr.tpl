{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}{l s='CECA payment result' mod='acuarelceca'}{/capture}
{include file="$tpl_dir./breadcrumb.tpl"}

<h1 id="cart_title">{l s='Payment result' mod='acuarelceca'}</h1>

<div class="col-xs-12 acuarelceca-payment-result" >
    {if $can_retry}
        <p>
            <img src="{$module_dir|escape:'html':'UTF-8'}/img/ko.png" alt="KO" class="payment-ko" />
            {l s='The payment has not been completed. Your order remains reserved for a few minutes.' mod='acuarelceca'}
        </p>
        <div class="acuarelceca-retry-actions">
            {foreach from=$ceca_payment_methods item=method}
                <form action="{$retry_action|escape:'html':'UTF-8'}" method="post">
                    <input type="hidden" name="retry_cart" value="{$cart_id|intval}" />
                    <input type="hidden" name="ceca_method" value="{$method.id|escape:'html':'UTF-8'}" />
                    <input type="hidden" name="token" value="{$static_token|escape:'html':'UTF-8'}" />
                    <button type="submit" class="button btn btn-default button-medium">
                        <span>{$method.label|escape:'html':'UTF-8'}</span>
                    </button>
                </form>
            {/foreach}
            {if $can_restore_cart}
                <form action="{$restore_action|escape:'html':'UTF-8'}" method="post">
                    <input type="hidden" name="modify_cart" value="{$cart_id|intval}" />
                    <input type="hidden" name="token" value="{$static_token|escape:'html':'UTF-8'}" />
                    <button type="submit" class="button btn btn-default button-medium">
                        <span>{l s='Modify the cart' mod='acuarelceca'}</span>
                    </button>
                </form>
            {/if}
        </div>
    {elseif $can_restore_cart}
        <p>
            <img src="{$module_dir|escape:'html':'UTF-8'}/img/ko.png" alt="KO" class="payment-ko" />
            {if $order_in_error}
                {l s='The order has been cancelled.' mod='acuarelceca'}
            {else}
                {l s='There has been an error in the payment process.' mod='acuarelceca'}
            {/if}
        </p>
        <div class="acuarelceca-retry-actions">
            <form action="{$restore_action|escape:'html':'UTF-8'}" method="post">
                <input type="hidden" name="modify_cart" value="{$cart_id|intval}" />
                <input type="hidden" name="token" value="{$static_token|escape:'html':'UTF-8'}" />
                <button type="submit" class="button btn btn-default button-medium">
                    <span>{l s='Modify the cart' mod='acuarelceca'}</span>
                </button>
            </form>
        </div>
    {else}
        <p>
        <img  src="{$module_dir|escape:'html':'UTF-8'}/img/ko.png" alt="KO" class="payment-ko" />{l s='There has been an error in the payment process.' mod='acuarelceca'}<a href="{$link->getPageLink('order', true, NULL, 'multi-shipping=')|escape:'html':'UTF-8'}" title="{l s='Please try again clicking here' mod='acuarelceca'}"> {l s='Please try again clicking here' mod='acuarelceca'}</a>.</p>
    {/if}
</div>
