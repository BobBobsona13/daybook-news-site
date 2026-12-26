<h1>Search</h1>
<form class="find" action="<?= e(url('/search')) ?>" role="search"><?php if (!(app()->config['pretty'] ?? false)) { ?><input type="hidden" name="site_at" value="/search"><?php } ?><input type="search" name="q" value="<?= e($q) ?>" aria-label="Search" maxlength="100"<?= $q === '' ? ' autofocus' : '' ?>><button class="btn solid">Search</button></form>
