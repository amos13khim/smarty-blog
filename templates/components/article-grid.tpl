<div class="article-grid">
    {foreach $articles as $article}
        {include file='components/article-card.tpl' article=$article}
    {/foreach}
</div>
