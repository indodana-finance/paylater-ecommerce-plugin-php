{*
 * Form to be displayed in the payment step
 *}
<form method="post" action="{$action|escape:'htmlall':'UTF-8'}" class="form-indodana">
  <p>{$description|escape:'htmlall':'UTF-8'}</p>
  <div class="indodana-payment-option">
    {foreach from=$installmentOptions item=option}
      <div class="form-check">
        <input
          class="form-check-input"
          type="radio"
          name="indodana_selection"
          id="indodana_selection_{$option.id|escape:'htmlall':'UTF-8'}"
          value="{$option.id|escape:'htmlall':'UTF-8'}"
          style="margin-left: 0;"
          required>
        <label class="form-check-label label-type" for="indodana_selection_{$option.id|escape:'htmlall':'UTF-8'}">
          {$option.paymentType|escape:'htmlall':'UTF-8'}
        </label>
        <div class="filler"></div>
        <label class="form-check-label label-amount" for="indodana_selection_{$option.id|escape:'htmlall':'UTF-8'}">
          {$option.monthlyInstallmentFormatted|escape:'htmlall':'UTF-8'}/bulan
        </label>
      </div>
    {/foreach}
  </div>
</form>

<style>
  .form-indodana {
    padding-left: 2.5rem;
    padding-right: 0.5rem;
    background: #F6F6F6;
  }

  .indodana-payment-option {
    display: flex;
    flex-direction: column;
  }

  .form-check {
    display: flex;
  }

  .form-check-input:checked ~ label {
    font-weight: bold;
  }

  .filler {
    flex-grow: 1;
  }

  .label-type {
    padding-left: 1.5rem;
    text-align: left;
  }

  .payment-disabled {
    opacity: 0.5;
  }

  .payment-disabled label{
    text-align: left;
  }
</style>

{if !$isAmountAllowed}
  <script>
    // disable the payment method when the total is outside Indodana's limits (Indodana::MINIMUM_TOTAL_AMOUNT and MAXIMUM_TOTAL_AMOUNT)
    document.addEventListener("DOMContentLoaded", function() {
      var input = document.querySelector('[data-module-name="{$displayName|escape:'javascript':'UTF-8'}"]');
      var paymentOption = input.closest('.payment-option');

      input.setAttribute('disabled', '');
      paymentOption.classList.add('payment-disabled');
      // display message
      paymentOption.querySelector('label').innerHTML += '<br><span style="float: left; font-size: 0.8rem;">Nilai transaksi Anda tidak sesuai dengan ketentuan penggunaan Indodana Paylater<\/span>';
    });
  </script>
{/if}
