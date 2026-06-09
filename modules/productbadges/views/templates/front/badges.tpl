{**
 * Product Badges - Frontend Badge Display Template
 *
 * @author Jorge Muñoz Huércano
 *}
{if isset($badges) && count($badges) > 0}
    <div class="product-badges-container">
        {foreach from=$badges item=badge}
            <span class="product-badge product-badge-{$badge.position|escape:'html':'UTF-8'}" 
                  style="background-color: {$badge.color_bg|escape:'html':'UTF-8'}; 
                         color: {$badge.color_text|escape:'html':'UTF-8'};">
                {$badge.text|escape:'html':'UTF-8'}
            </span>
        {/foreach}
    </div>
{/if}
