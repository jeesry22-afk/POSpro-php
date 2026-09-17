<main class="login-page">
    <section class="login-hero">
        <img class="login-logo login-logo-hero" src="assets/images/branding/pospro-logo.png" alt="POSPro — Sell Smarter" width="360" height="144">
        <h1>Everything you need<br>to run your store.</h1>
        <p>Fast. Reliable. Easy to use.<br>Built for businesses that move forward.</p>
        <img class="pos-illustration" src="assets/images/pos-terminal.svg" alt="Point of sale terminal and receipt printer" width="530" height="330">
    </section>
    <section>
        <div class="login-card">
            <img class="login-logo login-logo-card" src="assets/images/branding/pospro-logo.png" alt="POSPro — Sell Smarter" width="250" height="100">
            <?php if($page==='setup'): ?>
                <h2>Set up your store</h2>
                <p class="login-intro">Create your owner account to get started.</p>
                <?php if($flash): ?><p class="form-error" role="alert"><?= e($flash['message']) ?></p><?php endif ?>
                <form method="post" action="<?= e(url('setup')) ?>">
                    <?= action_field('setup') ?>
                    <?php field('Your Name','name','','text','required maxlength="200" autocomplete="name"'); ?>
                    <?php field('Store Name','store_name','','text','required maxlength="200" autocomplete="organization"'); ?>
                    <?php field('Email Address','email','','email','required maxlength="200" autocomplete="username"'); ?>
                    <div class="field"><label for="setup-password">Password</label><input id="setup-password" type="password" name="password" required minlength="10" maxlength="1000" autocomplete="new-password" aria-describedby="password-help"><p id="password-help" class="payment-note">Use at least 10 characters.</p></div>
                    <div class="field"><label for="setup-confirm">Confirm Password</label><input id="setup-confirm" type="password" name="password_confirmation" required minlength="10" maxlength="1000" autocomplete="new-password"></div>
                    <button class="button primary wide" type="submit">Create Store</button>
                </form>
            <?php elseif($page==='forgot'): ?>
                <h2>Reset your password</h2>
                <p class="login-intro">Ask your store manager to reset your password in Staff → Edit Staff Member.</p>
                <a class="button primary wide" href="<?= e(url('login')) ?>">Back to Sign In</a>
            <?php else: ?>
                <h2>Sign in to your account</h2>
                <p class="login-intro">Welcome back! Please enter your credentials<br>to continue.</p>
                <?php if($flash): ?><p class="form-error" role="alert"><?= e($flash['message']) ?></p><?php endif ?>
                <form method="post" action="<?= e(url('login')) ?>" id="login-form">
                    <?= action_field('login') ?>
                    <div class="field"><label for="login-email">Email address</label><div class="input-icon"><?= icon('mail') ?><input id="login-email" name="email" type="email" placeholder="you@example.com" value="<?= e(old('email')) ?>" autocomplete="username" required></div></div>
                    <div class="field"><label for="login-password">Password</label><div class="input-icon"><?= icon('lock') ?><input id="login-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required></div></div>
                    <div class="login-options"><label class="remember"><input type="checkbox" name="remember" value="1" checked> Remember me</label><a href="<?= e(url('forgot')) ?>">Forgot password?</a></div>
                    <button class="button primary wide sign-in" type="submit">Sign In</button>
                </form>
                <div class="login-secure">Secure. Reliable. Always on.</div>
            <?php endif ?>
        </div>
    </section>
    <footer class="site-footer login-footer"><img src="assets/images/branding/jstack-solutions.png" alt="JStack Solutions" width="104" height="61"><span>&copy; 2026 JStack Solutions. All rights reserved.</span></footer>
</main>
