{*
 * Nexera Pay - shown on order confirmation page (paymentReturn hook).
 *}
<div class="box">
  <h3>{l s='Merci pour votre commande.' d='Modules.Nexerapay.Shop'}</h3>
  <p>
    {l s='Votre commande %reference% chez %shop% a ete enregistree.' sprintf=['%reference%' => $reference, '%shop%' => $shop_name] d='Modules.Nexerapay.Shop'}
  </p>
  <p>
    {l s='Un email de confirmation vous a ete envoye. Vous pouvez suivre votre commande depuis votre espace client.' d='Modules.Nexerapay.Shop'}
  </p>
</div>
