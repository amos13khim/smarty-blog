<article class="article-card">
    {assign var=cover value=$article->imagePath|local_image}
    <div class="article-cover">
        {if $cover}
            <img src="{$cover}" alt="" width="1080" height="675" loading="lazy">
        {/if}
    </div>
    <h3>{$article->title}</h3>
    {include file='components/article-meta.tpl'}
    <p>{$article->description}</p>
    <a href="/articles/{$article->id}" aria-label="Читать далее — {$article->title}">Читать далее</a>
</article>
