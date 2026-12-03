<?php
$mode = ($_GET['mode'] ?? 'common') === 'generated' ? 'generated' : 'common';
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vérification mobile temporaire</title>
<link rel="stylesheet" href="assets/css/palette.css"><link rel="stylesheet" href="assets/css/dashboard.css"><link rel="stylesheet" href="assets/css/responsive.css">
<style>body{min-height:100vh}.main-content,.pgd-main{padding:24px}.test-button{position:relative;z-index:1;margin:12px;padding:16px;background:#eee;border:1px solid #777}.sidebar-admin{width:280px;position:fixed;inset:0 auto 0 0;background:#14532d;color:white;z-index:1050;transform:translateX(-100%);transition:transform .3s ease;padding:25px}.sidebar-admin.open{transform:translateX(0)}.pgd-sidebar{z-index:1050}.pgd-overlay{z-index:1040}.pgd-burger{position:fixed;top:12px;right:12px;z-index:1060}</style></head><body class="pgd-body">
<?php if ($mode === 'generated'): ?>
<aside class="sidebar-admin" id="sidebar"><a href="#" class="nav-item">Lien du menu</a></aside>
<div class="main-content"><h1>Tiroir responsive</h1><button class="test-button" id="actionA">Action A</button><button class="test-button" id="actionB">Action B</button><p id="result">A=0 B=0</p></div>
<?php else: ?>
<aside class="pgd-sidebar" id="sidebar"><nav><a class="pgd-nav__item" href="#">Lien du menu</a></nav></aside>
<div class="pgd-overlay" id="sidebarOverlay" hidden></div><main class="pgd-main"><header class="pgd-topbar"><button class="pgd-burger" id="toggleSidebar" aria-expanded="false">Menu</button><h1>Tiroir commun</h1></header><button class="test-button" id="actionA">Action A</button><button class="test-button" id="actionB">Action B</button><p id="result">A=0 B=0</p></main>
<?php endif; ?>
<script>for(const id of ['actionA','actionB']) document.getElementById(id).addEventListener('click',()=>{const el=document.getElementById('result'); const n=Number(el.dataset[id]||0)+1;el.dataset[id]=n;el.textContent='A='+ (el.dataset.actionA||0)+' B='+ (el.dataset.actionB||0)});</script>
<?php if ($mode === 'generated'): ?><script src="assets/js/responsive.js"></script><?php else: ?><script src="assets/js/dashboard.js"></script><?php endif; ?>
</body></html>
