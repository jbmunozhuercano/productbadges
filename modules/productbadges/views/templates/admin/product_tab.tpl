{**
 * Product Badges - Admin Product Tab Template
 *
 * @author Jorge Muñoz Huércano
 *}
<div class="panel product-badges-panel">
    <h3><i class="icon-tag"></i> {l s='Product Badges' mod='productbadges'}</h3>
    <p class="description">{l s='Select badges to display on this product.' mod='productbadges'}</p>

    <div class="product-badges-assignment">
        <input type="hidden" name="product_badges[]" value="" />
        
        {if isset($badges) && count($badges) > 0}
            <div class="product-badges-list">
                {foreach from=$badges item=badge}
                    <div class="product-badge-item">
                        <label class="product-badge-label">
                            <input type="checkbox" 
                                   name="product_badges[]" 
                                   value="{$badge.id_productbadge|intval}"
                                   {if isset($assigned_badge_ids) && in_array($badge.id_productbadge, $assigned_badge_ids)}checked{/if} />
                            
                            <span class="product-badge-preview" 
                                  style="background-color: {$badge.color_bg|escape:'html':'UTF-8'}; 
                                         color: {$badge.color_text|escape:'html':'UTF-8'};">
                                {$badge.text|escape:'html':'UTF-8'}
                            </span>
                            
                            <span class="product-badge-position">
                                {if $badge.position == 'top-left'}
                                    {l s='(Top Left)' mod='productbadges'}
                                {else}
                                    {l s='(Top Right)' mod='productbadges'}
                                {/if}
                            </span>
                        </label>
                    </div>
                {/foreach}
            </div>
        {else}
            <p class="product-badges-empty">
                {l s='No badges available. Create badges in the' mod='productbadges'} 
                <a href="{$link->getAdminLink('AdminProductBadges')|escape:'html':'UTF-8'}">
                    {l s='Product Badges module' mod='productbadges'}
                </a>
            </p>
        {/if}
    </div>
</div>
