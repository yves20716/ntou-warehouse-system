<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/partials/layout.php';
$user = current_user();
if ($user) {
    $home = ['client' => 'client.php', 'employee' => 'employee.php', 'admin' => 'admin.php'];
    header('Location: '.$home[$user['role']]);
    exit;
}
ui_head('帳號登入', 'assets/login.css?v=20261210b');
?>
<main class="login-page">
    <div class="login-layout">
        <section class="login-story" aria-label="NEXUS WMS 公共倉儲管理系統">
            <?php ui_brand(); ?>
            <div class="login-story-content">
                <p class="login-product-title">公共倉儲管理系統</p>
                <img class="login-warehouse" src="assets/warehouse-plan.svg" width="640" height="490" alt="倉庫與貨物進出動線示意" fetchpriority="high">
            </div>
        </section>
        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel-content">
                <h1 id="login-title">帳號登入</h1>
                <?php ui_flash(); ?>
                <form class="login-form" method="post" action="actions.php">
                    <?php ui_fields('login'); ?>
                    <label for="login-username">帳號
                        <input id="login-username" name="username" required maxlength="80" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="輸入帳號">
                    </label>
                    <div class="password-group">
                        <label for="login-password">密碼</label>
                        <span class="password-field">
                            <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="輸入密碼">
                            <button class="password-toggle" type="button" aria-controls="login-password" aria-pressed="false">顯示密碼</button>
                        </span>
                    </div>
                    <button type="submit" class="button primary">登入</button>
                </form>
            </div>
        </section>
    </div>
</main>
</body></html>
