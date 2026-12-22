<nav class="pagination" aria-label="Страницы категории">
    {if $page->number > 1}
        <a rel="prev" href="?sort={$sort}&amp;page={$page->number - 1}" aria-label="Предыдущая страница">←</a>
    {/if}
    {foreach $numbers as $number}
        {if $number == $page->number}
            <span aria-current="page">{$number}</span>
        {else}
            <a href="?sort={$sort}&amp;page={$number}" aria-label="Страница {$number}">{$number}</a>
        {/if}
    {/foreach}
    {if $page->number < $page->totalPages}
        <a rel="next" href="?sort={$sort}&amp;page={$page->number + 1}" aria-label="Следующая страница">→</a>
    {/if}
</nav>
