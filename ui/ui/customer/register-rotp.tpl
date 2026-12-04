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
                        <div class="registration-info">
                            <strong>{Lang::T('Registration Info')}</strong>
                            {include file="$_path/../pages/Registration_Info.html"}
                        </div>
                        <div class="form-container">
                            <form action="{Text::url('register')}" method="post">
                                <input type="hidden" name="csrf_token" value="{$csrf_token}">
                                <div class="form-group">
                                    <label class="auth-label" for="phone_number">{Lang::T('Phone Number')}</label>
                                    <input type="tel" class="form-control" id="phone_number" name="phone_number"
                                        placeholder="{if $_c['country_code_phone']!= '' || $_c['registration_username'] == 'phone'}{$_c['country_code_phone']} {Lang::T('Phone Number')}{else}{Lang::T('Phone Number')}{/if}"
                                        autocomplete="tel" inputmode="tel" required>
                                </div>
                                <button class="submit-btn" type="submit">{Lang::T('Request OTP')}</button>
                            </form>
                        </div>
                        <p class="auth-links"><a href="{Text::url('login')}">{Lang::T('Cancel')}</a></p>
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