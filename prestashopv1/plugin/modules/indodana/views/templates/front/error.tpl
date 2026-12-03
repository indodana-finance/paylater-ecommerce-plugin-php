{*
 * Error page for the Indodana payment controllers. The messages in $errors are shown by the
 * theme's notifications block.
 *}
{extends file='page.tpl'}

{block name='page_content'}
  <h3>{l s='Indodana PayLater payment could not be completed' mod='indodana'}</h3>
  <p>
    <a class="btn btn-primary" href="{$urls.pages.cart|escape:'htmlall':'UTF-8'}?action=show">
      {l s='Back to cart' mod='indodana'}
    </a>
  </p>
{/block}
