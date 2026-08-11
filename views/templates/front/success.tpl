{extends file='page.tpl'}

{block name='page_title'}
  {l s='Paiement en cours' d='Modules.Nexerapay.Shop'}
{/block}

{block name='page_content'}
  <div class="nexerapay-pending">
    {if $pending}
      <h2>{l s='Confirmez votre paiement Mobile Money' d='Modules.Nexerapay.Shop'}</h2>
      <p>
        {l s='Un message a ete envoye sur votre telephone. Composez votre code PIN pour confirmer.' d='Modules.Nexerapay.Shop'}
      </p>
      <p>
        {l s='Cette page va se rafraichir automatiquement.' d='Modules.Nexerapay.Shop'}
      </p>
      <script>
        setTimeout(function() { window.location.reload(); }, 8000);
      </script>
    {else}
      <h2>{l s='Traitement de votre paiement' d='Modules.Nexerapay.Shop'}</h2>
      <p>{l s='Merci de patienter, votre paiement est en cours de finalisation.' d='Modules.Nexerapay.Shop'}</p>
    {/if}
  </div>
{/block}
