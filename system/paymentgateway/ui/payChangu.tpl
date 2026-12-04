{include file="sections/header.tpl"}

<div class="row">

    <div class="col-sm-12 col-md-12">

        <div class="panel panel-primary panel-hovered panel-stacked mb30">

            <div class="panel-heading">
                <i class="fa fa-mobile"></i>
                PayChangu Direct Mobile Money
            </div>

            <div class="panel-body">

                <form
                    class="form-horizontal"
                    method="post"
                    action=""
                    role="form"
                >

                    <input
                        type="hidden"
                        name="gateway"
                        value="PayChangu"
                    >

                    <input
                        type="hidden"
                        name="save"
                        value="1"
                    >

                    <!-- BASE URL -->
                    <div class="form-group">

                        <label class="col-md-3 control-label">
                            PayChangu Base URL
                        </label>

                        <div class="col-md-6">

                            <input
                                type="url"
                                class="form-control"
                                name="paychangu_base_url"
                                value="{$paychangu_base_url|escape}"
                                placeholder="https://api.PayChangu.com"
                                required
                            >

                            <p class="help-block">
                                Override the API base URL if your PayChangu
                                backend uses a different endpoint.
                            </p>

                        </div>

                    </div>


                    <!-- SECRET KEY -->
                    <div class="form-group">

                        <label class="col-md-3 control-label">
                            PayChangu Secret Key
                        </label>

                        <div class="col-md-6">

                            <input
                                type="password"
                                class="form-control"
                                name="paychangu_secret_key"
                                value="{$paychangu_secret_key|escape}"
                                placeholder="sec-live-xxxxxxxxxxxx"
                                autocomplete="new-password"
                                required
                            >

                            <p class="help-block">
                                Enter the PayChangu API key used by PayChangu.
                                Keep this key private.
                            </p>

                        </div>

                    </div>


                    <!-- AIRTEL -->
                    <div class="form-group">

                        <label class="col-md-3 control-label">
                            Airtel Money Operator Ref ID
                        </label>

                        <div class="col-md-6">

                            <input
                                type="text"
                                class="form-control"
                                name="paychangu_airtel_id"
                                value="{$paychangu_airtel_id|escape}"
                                placeholder="Airtel operator reference ID"
                                required
                            >

                            <p class="help-block">
                                PayChangu Mobile Money operator reference
                                ID for Airtel Money.
                            </p>

                        </div>

                    </div>


                    <!-- TNM -->
                    <div class="form-group">

                        <label class="col-md-3 control-label">
                            TNM Mpamba Operator Ref ID
                        </label>

                        <div class="col-md-6">

                            <input
                                type="text"
                                class="form-control"
                                name="paychangu_mpamba_id"
                                value="{$paychangu_mpamba_id|escape}"
                                placeholder="TNM operator reference ID"
                                required
                            >

                            <p class="help-block">
                                PayChangu Mobile Money operator reference
                                ID for TNM Mpamba.
                            </p>

                        </div>

                    </div>


                    <!-- INFORMATION -->
                    <div class="form-group">

                        <div class="col-md-offset-3 col-md-6">

                            <div class="alert alert-info">

                                <strong>
                                    <i class="fa fa-info-circle"></i>
                                    Direct Mobile Money Payments
                                </strong>

                                <p style="margin-top:8px;">
                                    Customers will receive a Mobile Money
                                    authorization prompt directly on their
                                    phone.
                                </p>

                                <p style="margin-bottom:0;">
                                    They will not be redirected to a
                                    PayChangu hosted checkout page.
                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- BUTTON -->
                    <div class="form-group">

                        <div class="col-md-offset-3 col-md-6">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="fa fa-save"></i>

                                Save PayChangu Settings

                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

{include file="sections/footer.tpl"}

