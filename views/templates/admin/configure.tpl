{*
 * Nexera Pay - admin configuration page.
 *}
<div class="panel">
  <div class="panel-heading">
    <i class="icon-cogs"></i> {l s='Configuration Nexera Pay' d='Modules.Nexerapay.Admin'}
  </div>

  <form action="{$form_action|escape:'html':'UTF-8'}" method="post" class="form-horizontal">

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Activer Nexera Pay' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <span class="switch prestashop-switch fixed-width-lg">
          <input type="radio" name="NEXERAPAY_ENABLED" id="nexerapay_enabled_on" value="1" {if $cfg.NEXERAPAY_ENABLED}checked="checked"{/if}>
          <label for="nexerapay_enabled_on">{l s='Oui' d='Modules.Nexerapay.Admin'}</label>
          <input type="radio" name="NEXERAPAY_ENABLED" id="nexerapay_enabled_off" value="0" {if !$cfg.NEXERAPAY_ENABLED}checked="checked"{/if}>
          <label for="nexerapay_enabled_off">{l s='Non' d='Modules.Nexerapay.Admin'}</label>
          <a class="slide-button btn"></a>
        </span>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Mode' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <select name="NEXERAPAY_MODE" class="form-control">
          <option value="test" {if $cfg.NEXERAPAY_MODE eq 'test'}selected{/if}>{l s='Test (sandbox)' d='Modules.Nexerapay.Admin'}</option>
          <option value="live" {if $cfg.NEXERAPAY_MODE eq 'live'}selected{/if}>{l s='Live (production)' d='Modules.Nexerapay.Admin'}</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Titre affiche au checkout' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <input type="text" name="NEXERAPAY_TITLE" class="form-control" value="{$cfg.NEXERAPAY_TITLE|escape:'html':'UTF-8'}">
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Description' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <textarea name="NEXERAPAY_DESCRIPTION" class="form-control" rows="2">{$cfg.NEXERAPAY_DESCRIPTION|escape:'html':'UTF-8'}</textarea>
      </div>
    </div>

    <hr>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Cle API (X-Nexera-Key)' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <input type="text" name="NEXERAPAY_API_KEY" class="form-control" value="{$cfg.NEXERAPAY_API_KEY|escape:'html':'UTF-8'}" placeholder="nx_live_...">
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Secret API (HMAC signing)' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <input type="password" name="NEXERAPAY_API_SECRET" class="form-control" value="{$cfg.NEXERAPAY_API_SECRET|escape:'html':'UTF-8'}" placeholder="nx_secret_...">
        <p class="help-block">{l s='Ne partagez jamais ce secret. Utilise pour signer chaque requete API.' d='Modules.Nexerapay.Admin'}</p>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Secret Webhook' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        <input type="password" name="NEXERAPAY_WEBHOOK_SECRET" class="form-control" value="{$cfg.NEXERAPAY_WEBHOOK_SECRET|escape:'html':'UTF-8'}" placeholder="whsec_...">
        <p class="help-block">
          {l s='URL de callback a configurer dans le dashboard Nexera :' d='Modules.Nexerapay.Admin'}
          <br><code>{$webhook_url|escape:'html':'UTF-8'}</code>
        </p>
      </div>
    </div>

    <hr>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Operateurs Mobile Money autorises' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        {foreach from=$all_mm_operators item=op}
          <label class="checkbox-inline">
            <input type="checkbox" name="NEXERAPAY_ALLOWED_MM[]" value="{$op|escape:'html':'UTF-8'}" {if in_array($op, $cfg.NEXERAPAY_ALLOWED_MM)}checked{/if}>
            {$op|upper}
          </label>
        {/foreach}
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Devises autorisees' d='Modules.Nexerapay.Admin'}</label>
      <div class="col-lg-6">
        {foreach from=$all_currencies item=ccy}
          <label class="checkbox-inline">
            <input type="checkbox" name="NEXERAPAY_ALLOWED_CURRENCIES[]" value="{$ccy|escape:'html':'UTF-8'}" {if in_array($ccy, $cfg.NEXERAPAY_ALLOWED_CURRENCIES)}checked{/if}>
            {$ccy}
          </label>
        {/foreach}
      </div>
    </div>

    <div class="panel-footer">
      <button type="submit" name="{$submit_name|escape:'html':'UTF-8'}" class="btn btn-default pull-right">
        <i class="process-icon-save"></i> {l s='Enregistrer' d='Modules.Nexerapay.Admin'}
      </button>
    </div>
  </form>
</div>
