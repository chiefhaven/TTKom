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
    <link rel="stylesheet" href="{$app_url}/ui/ui/styles/auth-moon.css">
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
    <div class="login-fg auth-moon-page">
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
                        {if $step == 1}
                            <h4>{Lang::T('Verification Code')}</h4>
                        {elseif $step == 2}
                            <h4>{Lang::T('Success')}</h4>
                        {elseif $step == 6}
                            <h4>{Lang::T('Forgot Username')}</h4>
                        {else}
                            <h4>{Lang::T('Forgot Password')}</h4>
                        {/if}
                        <div class="form-container">
                            <form action="{Text::url('forgot&step=')}{$step+1}" method="post">
                                {if $step == 1}
                                    <div class="form-group">
                                        <label class="auth-label">
                                            {if $_c['country_code_phone']!= ''}{Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}
                                        </label>
                                        <input type="text" readonly class="form-control" name="username"
                                            value="{$username}"
                                            placeholder="{if $_c['country_code_phone']!= ''}{$_c['country_code_phone']} {Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}">
                                    </div>
                                    <div class="form-group">
                                        <label class="auth-label" for="otp_code">{Lang::T('Verification Code')}</label>
                                        <input type="text" required class="form-control" id="otp_code" name="otp_code"
                                            inputmode="numeric" autocomplete="one-time-code"
                                            placeholder="{Lang::T('Verification Code')}">
                                    </div>
                                    <button type="submit" class="submit-btn">{Lang::T('Validate')}</button>
                                    <p class="auth-links"><a href="{Text::url('forgot&step=-1')}">{Lang::T('Cancel')}</a></p>
                                {elseif $step == 2}
                                    <div class="form-group">
                                        <label class="auth-label">
                                            {if $_c['country_code_phone']!= ''}{Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}
                                        </label>
                                        <input type="text" readonly class="form-control" name="username"
                                            value="{$username}"
                                            placeholder="{if $_c['country_code_phone']!= ''}{$_c['country_code_phone']} {Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}">
                                    </div>
                                    <div class="form-group">
                                        <label class="auth-label">{Lang::T('Your Password has been change to')}</label>
                                        <input type="text" readonly class="form-control" value="{$passsword}"
                                            onclick="this.select()">
                                    </div>
                                    <p>{Lang::T('Use the password to login, and change the password from password change page')}</p>
                                    <a href="{Text::url('login')}" class="submit-btn btn d-block">{Lang::T('Back')}</a>
                                {elseif $step == 6}
                                    <div class="form-group">
                                        <label class="auth-label" for="find">{Lang::T('Please input your Email or Phone number')}</label>
                                        <input type="text" name="find" id="find" class="form-control" required value="">
                                    </div>
                                    <button type="submit" class="submit-btn">{Lang::T('Validate')}</button>
                                    <p class="auth-links"><a href="{Text::url('forgot')}">{Lang::T('Back')}</a></p>
                                {else}
                                    <div class="form-group">
                                        <label class="auth-label">
                                            {if $_c['country_code_phone']!= ''}{Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}
                                        </label>
                                        <input type="text" class="form-control" name="username" required
                                            placeholder="{if $_c['country_code_phone']!= ''}{$_c['country_code_phone']} {Lang::T('Phone Number')}{else}{Lang::T('Usernames')}{/if}">
                                    </div>
                                    <button type="submit" class="submit-btn">{Lang::T('Validate')}</button>
                                    <p class="auth-links">
                                        <a href="{Text::url('forgot&step=6')}">{Lang::T('Forgot Usernames')}</a>
                                    </p>
                                    <p class="auth-links"><a href="{Text::url('login')}">{Lang::T('Back')}</a></p>
                                {/if}
                            </form>
                        </div>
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
