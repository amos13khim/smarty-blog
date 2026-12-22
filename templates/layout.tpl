<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{block name=title}Blogy{/block}</title>
    <link rel="stylesheet" href="/blog.css">
</head>
<body>
    <a class="skip-link" href="#content">Перейти к содержанию</a>
    <header class="site-header">
        <div class="container">
            <a class="logo" href="/" aria-label="Blogy, главная">Blogy.</a>
        </div>
    </header>
    <main class="container" id="content" tabindex="-1">
        {block name=content}{/block}
    </main>
    <footer class="site-footer">
        <small>© {$year} Blogy. Все права защищены.</small>
    </footer>
</body>
</html>
