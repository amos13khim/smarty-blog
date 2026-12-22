<article class="article-card">
    {assign var=cover value=$article->imagePath|local_image}
    <div class="article-cover">
        {if $cover}
            <img src="{$cover}" alt="" width="1080" height="675" loading="lazy">
        {/if}
    </div>
    <h3>{$article->title}</h3>
    <div class="article-meta">
        <time datetime="{$article->publishedAt->format('Y-m-d')}">{$article->publishedAt|publication_date}</time>
        {if $showViews}
            <span class="view-count">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <span class="visually-hidden">Просмотры</span>
                {$article->views}
            </span>
        {/if}
    </div>
    <p>{$article->description}</p>
    <a href="/articles/{$article->id}" aria-label="Читать далее — {$article->title}">Читать далее</a>
</article>
