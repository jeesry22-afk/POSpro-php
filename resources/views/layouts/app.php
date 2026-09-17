<?php
$navigation=[['dashboard','Dashboard','home'],['pos','POS / Checkout','cart'],['products','Products','box'],['orders','Orders','file'],['inventory','Inventory','warehouse'],['reports','Reports','chart'],['staff','Staff','users'],['settings','Settings','settings']];
$activePage=$page==='payment'?'pos':($page==='receipt'?'orders':$page);
$lowStock=array_filter($snapshot['products'],fn($p)=>(int)$p['active'] && (int)$p['stock']<=(int)$p['reorder_level']);
?>
<a class="skip-link" href="#content">Skip to main content</a>
<input type="checkbox" class="nav-checkbox" id="nav-toggle" aria-label="Toggle navigation">
<label class="mobile-scrim" for="nav-toggle" aria-hidden="true"></label>
<aside class="sidebar">
    <a href="<?= e(url()) ?>" class="brand"><img class="brand-mark" src="assets/images/branding/pospro-mark.png" alt="" width="46" height="46"><div><div class="brand-name">POSPro</div><div class="brand-tagline">Sell Smarter</div></div></a>
    <label for="nav-toggle" class="icon-button sidebar-close" aria-label="Close navigation"><?= icon('close') ?></label>
    <nav class="nav-list" aria-label="Main navigation">
        <?php foreach($navigation as [$id,$label,$symbol]): if(!can_access_page($user,$id)) continue; ?>
        <a href="<?= e(url($id)) ?>" class="nav-link <?= $activePage===$id?'active':'' ?>" <?= $activePage===$id?'aria-current="page"':'' ?>><?= icon($symbol) ?><?= e($label) ?></a>
        <?php endforeach ?>
    </nav>
    <div class="sidebar-footer">Run your business<br>smarter, every day.</div>
</aside>
<div class="workspace">
    <header class="topbar">
        <label class="icon-button mobile-toggle" for="nav-toggle" aria-label="Open navigation"><?= icon('menu') ?></label>
        <form method="get" class="search-wrap global-search" action="index.php">
            <input type="hidden" name="page" value="products">
            <?= icon('search') ?><input name="q" placeholder="Search products by name, code, or category…" aria-label="Search the store" accesskey="k">
            <button type="submit" class="search-submit" aria-label="Search"><?= icon('arrow') ?></button>
        </form>
        <div class="topbar-right">
            <?php if(is_manager()): ?>
                <a class="store-context" href="<?= e(url('settings')) ?>" aria-label="Open settings for <?= e($settings['store_name'] ?: 'Main Store') ?>"><?= icon('store') ?><span><?= e($settings['store_name'] ?: 'Main Store') ?></span><?= icon('chevron') ?></a>
            <?php else: ?>
                <span class="store-context"><?= icon('store') ?><span><?= e($settings['store_name'] ?: 'Main Store') ?></span></span>
            <?php endif ?>
            <details class="header-menu"><summary class="icon-button notification-button" aria-label="Stock notifications"><?= icon('bell') ?><?php if($lowStock): ?><span class="notification-dot"></span><?php endif ?></summary>
                <div class="dropdown"><h3>Stock Notifications</h3>
                <?php foreach($lowStock as $p): ?><a href="<?= e(url('inventory',['q'=>$p['sku']])) ?>"><span class="red"><?= icon('alert') ?></span><div><?= e($p['name']) ?><p><?= (int)$p['stock'] ?> left · Reorder at <?= (int)$p['reorder_level'] ?></p></div></a><?php endforeach ?>
                <?php if(!$lowStock): ?><p>No low-stock notifications.</p><?php endif ?>
                </div>
            </details>
            <details class="header-menu"><summary class="profile-button"><span class="avatar"><?= icon('user') ?></span><span class="profile-text"><strong><?= e($user['name']) ?></strong><small><?= e($user['role']) ?></small></span><?= icon('chevron') ?></summary>
                <div class="dropdown"><h3><?= e($user['name']) ?></h3><p><?= e($user['email']) ?></p>
                    <?php if(is_manager()): ?><a href="<?= e(url('settings')) ?>"><?= icon('settings') ?> Store settings</a><?php endif ?>
                    <form method="post" action="<?= e(url()) ?>"><?= action_field('logout') ?><button type="submit"><?= icon('logout') ?> Sign out</button></form>
                </div>
            </details>
        </div>
    </header>
    <main class="content" id="content">
        <?php if($flash): ?><div class="flash <?= $flash['type']==='error'?'flash-error':'' ?>" role="<?= $flash['type']==='error'?'alert':'status' ?>"><?= icon($flash['type']==='error'?'alert':'checkCircle') ?><?= e($flash['message']) ?></div><?php endif ?>
        <?php if(in_array($page,['not-found','forbidden'],true)): ?>
            <?php page_heading($titles[$page],$page==='forbidden'?'Your account does not have access to this screen.':'The requested page could not be found.'); ?>
            <a class="button primary" href="<?= e(url()) ?>">Back to Dashboard</a>
        <?php else: require $config['views'].'/'.$routes[$page]['view']; endif ?>
    </main>
    <footer class="site-footer"><img src="assets/images/branding/jstack-solutions.png" alt="JStack Solutions" width="104" height="61"><span>&copy; 2026 JStack Solutions. All rights reserved.</span></footer>
</div>
