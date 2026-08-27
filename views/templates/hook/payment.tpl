{*
*
* 2007-2016 Acuarel Lab
*
*}
{foreach from=$ceca_payment_methods item=method}
<div class="row">
    <div class="col-xs-12">
        <p class="payment_module">
            <a class="acuarel-ceca {$method.css|escape:'html':'UTF-8'}" href="{$method.url|escape:'html':'UTF-8'}" title="{$method.label|escape:'html':'UTF-8'}">{$method.label|escape:'html':'UTF-8'}
            </a>
        </p>
    </div>
</div>
{/foreach}
