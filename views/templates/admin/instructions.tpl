{*
 * 
*}
{capture name=link_prefs}<a href="{$url_prefs}">{l s='Preferences' mod='acuarelceca'}</a>{/capture}

<div class="panel" id="acuarelceca-info">

	<div class="panel-heading"><i class="icon icon-info"></i> {l s='Setup Instructions' mod='acuarelceca'} <span>{l s='(Click to show more info)'  mod='acuarelceca'}</span><span class="oculta">{l s='(Click to hide info)'  mod='acuarelceca'}</span></div>
	<div class="toggle">
		<ol class="info">
			<li>{l s='1. Access the configuration of your TPV through the following address:'  mod='acuarelceca'} <a href="https://comercios.ceca.es/" target="_blank">https://comercios.ceca.es/</a></li>
			<li>{l s='2. Configure the following fields: (On both: TESTING and PRODUCTION)'  mod='acuarelceca'}
				<ul>
					<li>{l s='[1]OK Online comunication:[/1] YES' tags=['<strong>']  mod='acuarelceca'}</li>
					<li>{l s='[1]OK Online URL:[/1] %s' sprintf=[$url_ipn] tags=['<strong>'] mod='acuarelceca'}</li>
					<li>{l s='[1]Response Required:[/1]' tags=['<strong>'] mod='acuarelceca'}
						<ul>
						<li>{l s='[1]NO:[/1] After checking for credit card details, the virtual TPV [2]will process the payment[/2] and will send a request to the online store to place the order. [3]NO stock validation will be done[/3].' tags=['<strong>','<span>','<em>'] mod='acuarelceca'}</li>
						<li>{l s='[1]YES:[/1] After checking for credit card details, the virtual TPV [2]will request the online store to place the order[/2] and, if everything worked fine, the payment will be processed. In case of an error during the order validation process, the card will not be charged' tags=['<strong>','<span>'] mod='acuarelceca'}</li>
						</ul>
					</li>
				</ul>
			</li>
		</ol>

		{*l s='%dpx by %dpx' sprintf=[$type.width, $type.height]  mod='acuarelceca'*}
		{*l s='Un texto con sprintf %s' sprintf='vamos '  mod='acuarelceca'*}
		{*
			Info dos tags e etiquetas html e sprint en smarty ostia!
			http://stackoverflow.com/a/40660141 

		*}
		<h6>{l s='Remember that for your TPV to work properly you must configure the SSL protocol Prestashop through' mod='acuarelceca'} {$smarty.capture.link_prefs}</h6>
		<p class="logoceca"><img src="{$path}/logo.png"/></p>
	</div>
</div>
