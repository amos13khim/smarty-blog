{extends file='layout.tpl'}

{block name=title}{$page->category->name}{if $page->number > 1} — страница {$page->number}{/if} — Blogy{/block}

{block name=content}
    <a class="back-link" href="/"><span aria-hidden="true">←</span> На главную</a>
    <header class="category-intro">
        <div>
            <h1>{$page->category->name}</h1>
            <p>{$page->category->description}</p>
        </div>
        {if $page->articles}
            <nav class="sorting" aria-label="Сортировка статей">
                <a href="?sort=date"{if $sort == 'date'} aria-current="true"{/if}>По дате</a>
                <a href="?sort=views"{if $sort == 'views'} aria-current="true"{/if}>По просмотрам</a>
            </nav>
        {/if}
    </header>
    {if $page->articles}
        <h2 class="visually-hidden">Статьи, страница {$page->number} из {$page->totalPages}</h2>
        {include file='components/article-grid.tpl' articles=$page->articles showViews=true}
        {if $page->totalPages > 1}
            {include file='components/pagination.tpl'}
        {/if}
    {else}
        <div class="empty-state">
            <h2>В этой категории пока нет статей</h2>
            <p>Загляните в другие разделы на <a href="/">главной странице</a>.</p>
        </div>
    {/if}
{/block}
