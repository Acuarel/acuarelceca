{*
 * 
*}
{capture name=link_prefs}<a href="{$url_prefs}" target="_blank" rel="noopener noreferrer">{l s='Preferences' mod='acuarelceca'}</a>{/capture}

<div class="panel" id="acuarelceca-info">

    <div class="panel-heading"><i class="icon icon-info"></i> {l s='Setup Instructions' mod='acuarelceca'} <span>{l s='(Click to show more info)'  mod='acuarelceca'}</span><span class="oculta">{l s='(Click to hide info)'  mod='acuarelceca'}</span></div>
    <div class="toggle">
        <ol class="info">
            <li>{l s='1. Access the configuration of your TPV through the following address:'  mod='acuarelceca'} <a href="https://comercios.ceca.es/" target="_blank">https://comercios.ceca.es/</a></li>
            <li>{l s='2. Configure the following fields: (On both: TESTING and PRODUCTION)'  mod='acuarelceca'}
                <ul>
                    <li>{l s='[1]OK Online comunication:[/1] YES' tags=['<strong>']  mod='acuarelceca'}</li>
                    <li>
                        {l s='[1]OK Online URL:[/1]' tags=['<strong>'] mod='acuarelceca'}
                        <code id="acuarelceca-url-ipn" class="acuarelceca-url-ipn">{$url_ipn|escape:'html':'UTF-8'}</code>
                        <button type="button" class="btn btn-default btn-xs acuarelceca-copy-url" title="{l s='Copy to clipboard' mod='acuarelceca'}" data-copied="{l s='Copied!' mod='acuarelceca'}">
                            <i class="icon-copy"></i> {l s='Copy' mod='acuarelceca'}
                        </button>
                    </li>
                    <li>{l s='[1]Encryption key:[/1] use the current HMAC key (32 characters). The old 8-character SHA2 key is no longer valid for migrated terminals.' tags=['<strong>'] mod='acuarelceca'}</li>
                </ul>
            </li>
            <li>{l s='3. Enable Bizum / Google Pay in the CECA merchant console before activating them in this module.' mod='acuarelceca'}</li>
            <li>
                {l s='4. Schedule this address every 5 minutes to cancel unpaid orders:' mod='acuarelceca'}
                <code id="acuarelceca-url-cron" class="acuarelceca-url-ipn">{$url_cron|escape:'html':'UTF-8'}</code>
                <button type="button" class="btn btn-default btn-xs acuarelceca-copy-url" title="{l s='Copy to clipboard' mod='acuarelceca'}" data-copied="{l s='Copied!' mod='acuarelceca'}">
                    <i class="icon-copy"></i> {l s='Copy' mod='acuarelceca'}
                </button>
            </li>
        </ol>

        <h6>{l s='Remember that for your TPV to work properly you must configure the SSL protocol Prestashop through' mod='acuarelceca'} {$smarty.capture.link_prefs}</h6>
        <p class="logoceca"><img src="{$path}/logo.png"/></p>
    </div>
</div>
