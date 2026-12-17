<?php
defined('ABSPATH') || exit;
$signin_url = spinach_system_login_url(spinach_system_tab());
if (spinach_system_tab() === 'learning' && isset($_GET['course']) && is_scalar($_GET['course'])) {
    $signin_url = add_query_arg('course', absint($_GET['course']), $signin_url);
}
if(spinach_system_tab()==='library'&&!empty($_GET['sn_claim']))$signin_url=add_query_arg('sn_claim',absint($_GET['sn_claim']),$signin_url);
$register_url = add_query_arg('sn_auth', 'register', $signin_url);
$mode = $_GET['sn_auth'] ?? '';
$register = $mode === 'register';
$registration_error = $GLOBALS['spinach_registration_error'] ?? null;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('spinach-signin'); ?>>
<?php wp_body_open(); ?>
<main class="spinach-auth">
    <div class="spinach-auth-art" aria-hidden="true"></div>
    <section class="spinach-auth-content" aria-labelledby="spinach-auth-title">
        <a class="spinach-auth-brand" href="<?php echo esc_url(home_url('/')); ?>">
            <img src="<?php echo esc_url(function_exists('sn_asset') ? sn_asset('logo.webp') : plugins_url('panel-assets/logo.webp', __FILE__)); ?>" width="40" height="40" alt="">
            آکادمی اسپیناچ
        </a>
        <header class="spinach-auth-heading">
            <h1 id="spinach-auth-title"><?php echo $register ? 'حساب دانش‌آموزی بساز' : 'خوش اومدی!'; ?></h1>
            <p><?php echo $register ? 'لینک ساخت رمز به ایمیلت فرستاده می‌شود.' : 'برای ادامه وارد حساب خودت شو.'; ?></p>
        </header>
        <nav class="spinach-auth-tabs" aria-label="حساب کاربری">
            <a href="<?php echo esc_url($register_url); ?>" <?php if ($register) echo 'aria-current="page"'; ?>>ثبت‌نام</a>
            <a href="<?php echo esc_url($signin_url); ?>" <?php if (!$register) echo 'aria-current="page"'; ?>>ورود</a>
        </nav>
        <?php if ($registration_error) : ?>
            <p class="spinach-auth-status" role="alert"><?php echo esc_html(wp_strip_all_tags($registration_error->get_error_message())); ?></p>
        <?php elseif (!empty($GLOBALS['spinach_signin_failed'])) : ?>
            <p class="spinach-auth-status" role="alert">اطلاعات ورود درست نیست. دوباره تلاش کن.</p>
        <?php elseif ($mode === 'registered') : ?>
            <p class="spinach-auth-status" role="status">حساب ساخته شد. برای تعیین رمز، ایمیلت را بررسی کن.</p>
        <?php endif; ?>
        <?php if ($register) : ?>
            <form method="post" action="<?php echo esc_url($register_url); ?>">
                <?php wp_nonce_field('spinach_register_' . spinach_system_tab()); ?>
                <label for="spinach-register-name">نام کاربری</label>
                <input id="spinach-register-name" name="log" dir="ltr" autocomplete="username" maxlength="60" required>
                <label for="spinach-register-email">ایمیل</label>
                <input id="spinach-register-email" name="email" type="email" dir="ltr" autocomplete="email" maxlength="100" required>
                <button type="submit">ثبت‌نام</button>
            </form>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url($signin_url); ?>">
                <?php wp_nonce_field('spinach_signin_' . spinach_system_tab()); ?>
                <label for="spinach-log">نام کاربری یا ایمیل</label>
                <input id="spinach-log" name="log" dir="ltr" autocomplete="username" required>
                <label for="spinach-pwd">رمز عبور</label>
                <input id="spinach-pwd" name="pwd" type="password" dir="ltr" autocomplete="current-password" required>
                <div class="spinach-auth-options">
                    <label><input type="checkbox" name="rememberme" value="1"> مرا به خاطر بسپار</label>
                    <a href="<?php echo esc_url(wp_lostpassword_url($signin_url)); ?>">بازیابی رمز</a>
                </div>
                <button type="submit">ورود</button>
            </form>
        <?php endif; ?>
        <footer><a href="<?php echo esc_url(home_url('/')); ?>">بازگشت</a></footer>
    </section>
</main>
<?php wp_footer(); ?>
</body>
</html>
