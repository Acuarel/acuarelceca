{*
*
* 2007-2016 Acuarel Lab
*
*}
{capture name=path}<a href="{$link->getPageLink('order.php', true)}">{l s='Processing Payment....' mod='acuarelceca'}</a><span class="navigation-pipe">{$navigationPipe}</span>{l s='Credit card payment' mod='acuarelceca'}{/capture}
<h1 id="cart_title">{l s='Connecting...' mod='acuarelceca'}</h1>
<div id="payment-wrapper">
	{if $showInIframe}
	<iframe id="tpv-iframe" name="tpv-iframe" width="{$frameWidth}" height="700" scrolling="auto" frameborder="0" transparency>
		<noframes><p>{l s='Your browser does not support iframes' mod='acuarelceca'}</p></noframes>
	{/if}
	<img src="{$path}/img/loader.gif" id="loder-img"/>

	{if $showInIframe}</iframe>{/if}

	<form action="{$url_tpvv}" name="conexionceca" id="conexionceca" method="post" enctype="application/xwww-form-urlencoded" {if $showInIframe}target="tpv-iframe"{/if}>
	<input name="MerchantID" type="hidden" value="{$MerchantID}">
	<input name="AcquirerBIN" type="hidden" value="{$AcquirerBIN}">
	<input name="TerminalID" type="hidden" value="{$TerminalID}">
	<input name="URL_OK" type="hidden" value="{$url_OK}">
	<input name="URL_NOK" type="hidden" value="{$url_NOK}">
	<input name="Firma" type="hidden" value="{$Firma}">
	<input name="Cifrado" type="hidden" value="SHA2">
	<input name="Num_operacion" type="hidden" value="{$orderId}">
	<input name="Importe" type="hidden" value="{$Importe}">
	<input name="TipoMoneda" type="hidden" value="{$TipoMoneda}">
	<input name="Exponente" type="hidden" value="{$Exponente}">
	<input name="Pago_soportado" type="hidden" value="SSL">
	<input name="Idioma" type="hidden" value="1">
	{* Campos para 3dsecure 2.0 *}
	{* datos_acs_20 *}
	{* firma_acs_20 *}
	</form>
	<script>jQuery('#conexionceca').submit(); //document.conexionceca.submit();</script>
</div>
<div class="clear"></div>
