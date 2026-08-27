{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}<a href="{$link->getPageLink('order.php', true)}">{l s='Processing Payment....' mod='acuarelceca'}</a><span class="navigation-pipe">{$navigationPipe}</span>{l s='CECA payment' mod='acuarelceca'}{/capture}
<h1 id="cart_title">{l s='Connecting...' mod='acuarelceca'}</h1>
<div id="payment-wrapper">
    <img src="{$path}/img/loader.gif" id="loder-img"/>

    <form action="{$url_tpvv}" name="conexionceca" id="conexionceca" method="post" enctype="application/x-www-form-urlencoded">
    <input name="MerchantID" type="hidden" value="{$MerchantID|escape:'html':'UTF-8'}">
    <input name="AcquirerBIN" type="hidden" value="{$AcquirerBIN|escape:'html':'UTF-8'}">
    <input name="TerminalID" type="hidden" value="{$TerminalID|escape:'html':'UTF-8'}">
    <input name="URL_OK" type="hidden" value="{$url_OK|escape:'html':'UTF-8'}">
    <input name="URL_NOK" type="hidden" value="{$url_NOK|escape:'html':'UTF-8'}">
    <input name="Firma" type="hidden" value="{$Firma}">
    <input name="Cifrado" type="hidden" value="{$Cifrado|escape:'html':'UTF-8'}">
    <input name="Num_operacion" type="hidden" value="{$orderId|escape:'html':'UTF-8'}">
    <input name="Importe" type="hidden" value="{$Importe|escape:'html':'UTF-8'}">
    <input name="TipoMoneda" type="hidden" value="{$TipoMoneda|escape:'html':'UTF-8'}">
    <input name="Exponente" type="hidden" value="{$Exponente|escape:'html':'UTF-8'}">
    <input name="Pago_soportado" type="hidden" value="SSL">
    <input name="Idioma" type="hidden" value="{$Idioma|escape:'html':'UTF-8'}">
    {if isset($ceca_post_extra) && $ceca_post_extra|@count}
    {foreach from=$ceca_post_extra key=fieldName item=fieldValue}
    <input name="{$fieldName|escape:'html':'UTF-8'}" type="hidden" value="{$fieldValue|escape:'html':'UTF-8'}">
    {/foreach}
    {/if}
    </form>
    <script>jQuery('#conexionceca').submit();</script>
</div>
<div class="clear"></div>
