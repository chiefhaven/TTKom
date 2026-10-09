{include file="customer/header.tpl"}

<div class="row">
    {if file_exists("$PAGES_PATH/Payment_Info.html")}
        <div class="col-md-6">
            <div class="panel panel-warning panel-hovered">
                <div class="panel-heading">{Lang::T('Payment Info')}</div>
                <div class="panel-body">{include file="$PAGES_PATH/Payment_Info.html"}</div>
            </div>
        </div>
    {/if}
    <div class="{if file_exists("$PAGES_PATH/Payment_Info.html")}col-md-6{else}col-md-6 col-md-offset-3{/if}">
        <div class="panel panel-success panel-hovered">
            <div class="panel-heading">{Lang::T('Make Payment')}</div>

            <div class="panel-body">
                <center><b>{Lang::T('Package Details')}</b></center>
                {if !$custom}
                    <ul class="list-group list-group-unbordered">
                        <li class="list-group-item">
                            <b>{Lang::T('Package Name')}</b>
                            <span class="pull-right">{$plan['name_plan']}</span>
                        </li>

                        {if $plan['is_radius'] or $plan['routers']}
                            <li class="list-group-item">
                                <b>{Lang::T('Location')}</b>
                                <span class="pull-right">{if $plan['is_radius']}Radius{else}{$plan['routers']}{/if}</span>
                            </li>
                        {/if}

                        <li class="list-group-item">
                            <b>{Lang::T('Type')}</b>
                            <span class="pull-right">
                                {if $plan['prepaid'] eq 'yes'}{Lang::T('Prepaid')}{else}{Lang::T('Postpaid')}{/if}
                                {$plan['type']}
                            </span>
                        </li>

                        <li class="list-group-item">
                            <b>{Lang::T('Package Price')}</b>
                            <span class="pull-right">
                                {if !empty($plan['price_old'])}
                                    <sup style="text-decoration: line-through; color: red">
                                        {Lang::moneyFormat($plan['price_old'])}
                                    </sup>
                                {/if}
                                {Lang::moneyFormat($plan['price'])}
                            </span>
                        </li>

                        {if $plan['validity']}
                            <li class="list-group-item">
                                <b>{Lang::T('Validity Period')}</b>
                                <span class="pull-right">{$plan['validity']} {$plan['validity_unit']}</span>
                            </li>
                        {/if}
                    </ul>
                {else}
                    <ul class="list-group list-group-unbordered">
                        <li class="list-group-item">
                            <b>{Lang::T('Package Name')}</b>
                            <span class="pull-right">{Lang::T('Custom Balance')}</span>
                        </li>

                        <li class="list-group-item">
                            <b>{Lang::T('Amount')}</b>
                            <span class="pull-right">
                                {Lang::moneyFormat($amount)}
                            </span>
                        </li>
                    </ul>
                {/if}
                {if $discount == '' && $plan['type'] neq 'Balance' && $custom == '' && $_c['enable_coupons'] == 'yes'}
                    <!-- Coupon Code Form -->
                    <form action="{Text::url('order/gateway/')}{$route2}/{$route3}" method="post">
                        <div class="form-group row">
                            <label class="col-md-4 control-label">{Lang::T('Coupon Code')}</label>
                            <div class="col-md-8">
                                <div class="input-group">
                                    <input type="text" class="form-control" name="coupon" id="coupon" maxlength="50"
                                        required placeholder="{Lang::T('Enter your coupon code')}">
                                    <span class="input-group-btn">
                                        <button type="submit" name="add_coupon"
                                            class="btn btn-info btn-flat">{Lang::T('Apply Coupon')}</button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </form>
                {/if}
                <br>
                <center><b>{Lang::T('Summary')}</b></center>
                <ul class="list-group list-group-unbordered">

                    {if $add_cost != 0}
                        {foreach $bills as $k => $v}
                            <li class="list-group-item">
                                <b>{$k}</b>
                                <span class="pull-right">{Lang::moneyFormat($v)}</span>
                            </li>
                        {/foreach}
                        <li class="list-group-item">
                            <b>{Lang::T('Additional Cost')}</b>
                            <span class="pull-right">{Lang::moneyFormat($add_cost)}</span>
                        </li>
                    {/if}
                    {if $discount}
                        <li class="list-group-item">
                            <b>{Lang::T('Discount Applied')}</b>
                            <span class="pull-right">{Lang::moneyFormat($discount)}</span>
                        </li>
                    {/if}

                    {if $amount neq '' && $custom == '1'}
                        <li class="list-group-item">
                            <b>{Lang::T('Total')}</b>
                            <span class="pull-right" style="font-size: large; font-weight: bolder;">
                                {Lang::moneyFormat($amount)}
                            </span>
                        </li>
                    {elseif $plan['type'] eq 'Balance'}
                        <li class="list-group-item">
                            <b>{Lang::T('Total')}</b>
                            <span class="pull-right" style="font-size: large; font-weight: bolder;">
                                {Lang::moneyFormat($plan['price'] + $add_cost)}
                            </span>
                        </li>
                    {else}
                        {if $tax}
                            <li class="list-group-item">
                                <b>{Lang::T('Tax')}</b>
                                <span class="pull-right">{Lang::moneyFormat($tax)}</span>
                            </li>
                        {/if}
                        <li class="list-group-item">
                            <b>{Lang::T('Total')}</b>
                            <span class="pull-right" style="font-size: large; font-weight: bolder;">
                                {Lang::moneyFormat($plan['price'] + $add_cost + $tax)}
                            </span>
                        </li>
                    {/if}
                </ul>

                <!-- Payment Gateway Form -->
                <form id="payment-method-form" method="post" action="{Text::url('order/buy/')}{$route2}/{$route3}">
                    <input type="hidden" name="gateway" id="gateway" value="">
                    <input type="hidden" name="paychangu_phone" id="payment-phone" value="">
                    <input type="hidden" name="discount" value="{$discount|escape}">
                    {if $custom == '1' && $amount neq ''}
                        <input type="hidden" name="custom" value="1">
                        <input type="hidden" name="amount" value="{$amount}">
                    {/if}
                    <h4>{Lang::T('Select Payment Method')}</h4>
                    <div class="payment-cards">
                        {if $_c['enable_balance'] neq 'no' && $plan['type'] neq 'Balance' && $custom == '' &&
                        $_user['balance'] >= $plan['price'] + $add_cost + $tax}
                            <button type="button" class="payment-card" data-gateway="balance" data-label="{Lang::T('Balance')|escape}">
                                <span class="payment-card-icon"><i class="fa fa-wallet" aria-hidden="true"></i></span>
                                <strong>{Lang::T('Balance')}</strong>
                                <small>{Lang::moneyFormat($_user['balance'])}</small>
                            </button>
                        {/if}
                        {foreach $payment_options as $option}
                            <button type="button" class="payment-card {if preg_match('/_airtel$/i', $option['value'])}payment-card-airtel{elseif preg_match('/_mpamba$/i', $option['value'])}payment-card-mpamba{/if}"
                                data-gateway="{$option['value']|escape}" data-label="{$option['label']|escape}">
                                <span class="payment-card-icon"><i class="fa fa-mobile" aria-hidden="true"></i></span>
                                <strong>{$option['label']|escape}</strong>
                                <small>{Lang::T('Click to pay')} <i class="fa fa-arrow-right" aria-hidden="true"></i></small>
                            </button>
                        {/foreach}
                    </div>
                    <div class="text-center"><a href="{Text::url('home')}" class="btn btn-default">{Lang::T('Cancel')}</a></div>
                </form>
            </div>
        </div>
    </div>

</div>

<div class="modal fade" id="mobile-money-modal" tabindex="-1" role="dialog" aria-labelledby="mobile-money-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="mobile-money-form">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{Lang::T('Close')|escape}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="mobile-money-title">{Lang::T('Mobile Money Payment')}</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="paychangu-phone">{Lang::T('Mobile Money Number')}</label>
                        <input type="tel" id="paychangu-phone" class="form-control" autocomplete="tel" required
                            data-customer-phone="{$_user['phonenumber']|escape}" aria-describedby="mobile-money-help">
                        <p class="help-block" id="mobile-money-help">{Lang::T('Enter the number registered for the selected Mobile Money service. Authorize the PayChangu payment request on your phone.')}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{Lang::T('Cancel')}</button>
                    <button type="submit" class="btn btn-primary">{Lang::T('Pay Now')}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{literal}
<style>
    .payment-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 18px 0 24px; }
    .payment-card { display: flex; flex-direction: column; align-items: center; gap: 8px; min-height: 150px; padding: 20px 12px; border: 2px solid #dce3eb; border-radius: 14px; background: #fff; color: #243449; cursor: pointer; transition: border-color .2s, box-shadow .2s, transform .2s; }
    .payment-card:hover, .payment-card:focus { border-color: #337ab7; box-shadow: 0 6px 18px rgba(0,0,0,.1); transform: translateY(-2px); }
    .payment-card:focus { outline: 2px solid #337ab7; outline-offset: 3px; }
    .payment-card strong { font-size: 17px; }
    .payment-card small { color: #64748b; }
    .payment-card-icon { font-size: 30px; line-height: 1; }
    .payment-card-airtel { border-color: #f4c5ca; background: #fff7f8; }
    .payment-card-airtel .payment-card-icon, .payment-card-airtel strong { color: #d71920; }
    .payment-card-mpamba { border-color: #bfe2cf; background: #f3fcf7; }
    .payment-card-mpamba .payment-card-icon, .payment-card-mpamba strong { color: #148447; }
    @media (max-width: 380px) { .payment-cards { grid-template-columns: 1fr; } }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('payment-method-form');
        var gateway = document.getElementById('gateway');
        var paymentPhone = document.getElementById('payment-phone');
        var phone = document.getElementById('paychangu-phone');
        var modal = $('#mobile-money-modal');
        document.querySelectorAll('.payment-card').forEach(function (card) {
            card.addEventListener('click', function () {
                gateway.value = card.dataset.gateway;
                paymentPhone.value = '';
                if (!/^paychangu_(airtel|mpamba)$/i.test(gateway.value)) {
                    form.requestSubmit();
                    return;
                }
                var mpamba = /_mpamba$/i.test(gateway.value);
                var customerPhone = phone.dataset.customerPhone.trim();
                var digits = customerPhone.replace(/[\s()+-]/g, '');
                // Only prefill international numbers belonging to the chosen provider.
                var matchesProvider = (mpamba ? /^26588[0-9]{7}$/ : /^26599[0-9]{7}$/).test(digits);
                phone.value = matchesProvider ? customerPhone : '';
                phone.placeholder = mpamba ? '0888XXXXXX' : '0999XXXXXX';
                document.getElementById('mobile-money-title').textContent = card.dataset.label;
                modal.modal('show');
            });
        });
        modal.on('shown.bs.modal', function () { phone.focus(); });
        document.getElementById('mobile-money-form').addEventListener('submit', function (event) {
            event.preventDefault();
            if (!this.reportValidity()) { return; }
            paymentPhone.value = phone.value.trim();
            form.requestSubmit();
        });
    });
</script>
{/literal}
{include file="customer/footer.tpl"}