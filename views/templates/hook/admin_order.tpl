{*
 * Nexera Pay - admin order details block.
 * Displays Nexera transaction metadata for the given order.
 *}
<div class="panel">
  <div class="panel-heading">
    <i class="icon-credit-card"></i> {l s='Nexera Pay' d='Modules.Nexerapay.Admin'}
  </div>
  <div class="panel-body">
    <table class="table">
      <tbody>
        <tr>
          <th>{l s='Payment ID' d='Modules.Nexerapay.Admin'}</th>
          <td><code>{$nx.nexera_payment_id|escape:'html':'UTF-8'}</code></td>
        </tr>
        <tr>
          <th>{l s='Reference' d='Modules.Nexerapay.Admin'}</th>
          <td>{$nx.reference|escape:'html':'UTF-8'}</td>
        </tr>
        <tr>
          <th>{l s='Statut' d='Modules.Nexerapay.Admin'}</th>
          <td><span class="label label-info">{$nx.status|escape:'html':'UTF-8'}</span></td>
        </tr>
        <tr>
          <th>{l s='Methode' d='Modules.Nexerapay.Admin'}</th>
          <td>{$nx.method|escape:'html':'UTF-8'}</td>
        </tr>
        <tr>
          <th>{l s='Montant' d='Modules.Nexerapay.Admin'}</th>
          <td>{($nx.amount / 100)|string_format:"%.2f"} {$nx.currency|escape:'html':'UTF-8'}</td>
        </tr>
        <tr>
          <th>{l s='Cree le' d='Modules.Nexerapay.Admin'}</th>
          <td>{$nx.created_at|escape:'html':'UTF-8'}</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
