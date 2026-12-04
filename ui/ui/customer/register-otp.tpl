<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$_title} - {$_c['CompanyName']}</title>
    <link rel="shortcut icon" href="./{$favicon}" type="image/x-icon" />
    <link rel="stylesheet" href="{$app_url}/ui/ui/styles/bootstrap-4.5.2.min.css">
    <link rel="stylesheet" href="{$app_url}/ui/ui/fonts/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="{$app_url}/ui/ui/styles/sweetalert2.min.css">
    <link rel="stylesheet" href="{$app_url}/ui/ui/styles/auth-moon-registration.css">
    <script src="{$app_url}/ui/ui/scripts/sweetalert2.all.min.js"></script>
</head>

<body>
    {if isset($notify)}
        <script>
            Swal.fire({
                icon: '{if $notify_t == "s"}success{else}warning{/if}',
                title: '{if $notify_t == "s"}Success{else}Error{/if}',
                text: '{$notify}',
                backdrop: 'rgba(0, 0, 0, 0.5)'
            });
        </script>
    {/if}
    <div class="login-fg registration-auth">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-8 col-lg-7 col-md-12 bg"
                    style="background-image:url('./{$wallpaper}'); background-attachment:fixed">
                    <div class="info">
                        <h1>{$_c['login_page_head']}</h1>
                        <p>{$_c['login_page_description']}</p>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-5 col-md-12 login">
                    <main class="login-section">
                        <div class="logo">
                            <a href="./{$login_logo}" target="_blank"><img src="./{$login_logo}" alt="Logo"></a>
                        </div>
                        <h4>{Lang::T('Create your account')}</h4>
                        <div class="form-container">
                            <form enctype="multipart/form-data" action="{Text::url('register/post')}" method="post">
                                <input type="hidden" name="csrf_token" value="{$csrf_token}">
                                <div class="form-group">
                                    <label class="auth-label" for="phone_number">{Lang::T('Phone Number')}</label>
                                    <input type="text" class="form-control" id="phone_number" name="phone_number"
                                        value="{$phone_number}" readonly
                                        placeholder="{if $_c['country_code_phone']!= '' || $_c['registration_username'] == 'phone'}{$_c['country_code_phone']} {Lang::T('Phone Number')}{else}{Lang::T('Phone Number')}{/if}">
                                </div>
                                <div class="form-group">
                                    <label class="auth-label" for="otp_code">{Lang::T('SMS Verification Code')}</label>
                                    <input type="text" required class="form-control" id="otp_code" name="otp_code"
                                        inputmode="numeric" autocomplete="one-time-code"
                                        placeholder="{Lang::T('Verification Code')}">
                                </div>
                                {if $_c['photo_register'] == 'yes'}
                                    <div class="form-group">
                                        <label class="auth-label" for="photo">{Lang::T('Photo')}</label>
                                        <input type="file" required class="form-control" id="photo" name="photo"
                                            accept="image/*">
                                    </div>
                                {/if}
                                <div class="form-group">
                                    <label class="auth-label" for="fullname">{Lang::T('Full Name')}</label>
                                    <input type="text" {if $_c['man_fields_fname'] neq 'no'}required{/if}
                                        class="form-control" id="fullname" value="{$fullname}" name="fullname">
                                </div>
                                <div class="form-group">
                                    <label class="auth-label" for="email">{Lang::T('Email')}</label>
                                    <input type="text" class="form-control"
                                        {if $_c['man_fields_email'] neq 'no'}required{/if}
                                        placeholder="xxxxxx@xxx.xx" id="email" value="{$email}" name="email">
                                </div>
                                <div class="form-group">
                                    <label class="auth-label" for="address">{Lang::T('Home Address')}</label>
                                    <input type="text" name="address"
                                        {if $_c['man_fields_address'] neq 'no'}required{/if}
                                        id="address" value="{$address}" class="form-control">
                                </div>
                                {$customFields}
                                <div class="form-group">
                                    <label class="auth-label" for="username">{Lang::T('Usernames')}</label>
                                    <input type="text" required class="form-control" id="username" name="username"
                                        value="{$username}" placeholder="{Lang::T('Choose a Usernames')}">
                                </div>
                                <div class="form-group">
                                    <label class="auth-label" for="password">{Lang::T('Password')}</label>
                                    <input type="password" required class="form-control" id="password" name="password">
                                </div>
                                <div class="form-group">
                                    <label class="auth-label" for="cpassword">{Lang::T('Confirm Password')}</label>
                                    <input type="password" required class="form-control" id="cpassword" name="cpassword">
                                </div>
                                <button class="submit-btn" type="submit">{Lang::T('Register')}</button>
                            </form>
                        </div>
                        <p class="auth-links"><a href="{Text::url('register')}">{Lang::T('Cancel')}</a></p>
                        <footer>
                            © {$smarty.now|date_format:"%Y"} {$_c['CompanyName']}. All rights reserved.<br>
                            <a href="pages/Privacy_Policy.html">Privacy</a> |
                            <a href="pages/Terms_and_Conditions.html">Terms &amp; Conditions</a>
                        </footer>
                    </main>
                </div>
            </div>
        </div>
    </div>
    {if $_c['tawkto'] != ''}
        <script type="text/javascript">
            var Tawk_API = Tawk_API || {},
                Tawk_LoadStart = new Date();
            (function() {
                var s1 = document.createElement("script"),
                    s0 = document.getElementsByTagName("script")[0];
                s1.async = true;
                s1.src = 'https://embed.tawk.to/{$_c['tawkto']}';
                s1.charset = 'UTF-8';
                s1.setAttribute('crossorigin', '*');
                s0.parentNode.insertBefore(s1, s0);
            })();
        </script>
    {/if}
</body>

</html>