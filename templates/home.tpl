{extends file='layout.tpl'}

{block name=title}Blogy — последние статьи{/block}

{block name=content}
    <h1 class="visually-hidden">Последние статьи по категориям</h1>
    {foreach $sections as $section}
        <section class="category-section" aria-labelledby="category-{$section->id}">
            <div class="category-heading">
                <h2 id="category-{$section->id}">{$section->name}</h2>
                <a href="/categories/{$section->id}" aria-label="Все статьи в категории «{$section->name}»">Все статьи</a>
            </div>
            <div class="article-grid">
                {foreach $section->articles as $article}
                    {include file='components/article-card.tpl' article=$article}
                {/foreach}
            </div>
        </section>
    {foreachelse}
        <div class="empty-state">
            <h2>Пока нет статей</h2>
            <p>Первые публикации появятся здесь.</p>
        </div>
    {/foreach}
{/block}
