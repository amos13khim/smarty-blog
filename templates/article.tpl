{extends file='layout.tpl'}

{block name=title}{$article->title} — Blogy{/block}

{block name=content}
    <article class="story">
        <nav class="story-nav" aria-label="Разделы блога">
            <a class="back-link" href="/"><span aria-hidden="true">←</span> На главную</a>
            <ul aria-label="Категории статьи">
                {foreach $article->categories as $category}
                    <li><a href="/categories/{$category->id}">{$category->name}</a></li>
                {/foreach}
            </ul>
        </nav>
        {assign var=cover value=$article->imagePath|local_image}
        <header class="story-intro">
            <div>
                <h1>{$article->title}</h1>
                <p>{$article->description}</p>
                {include file='components/article-meta.tpl' showViews=true}
            </div>
            {if $cover}
                <img src="{$cover->path}" alt="{$cover->alt}" width="1080" height="675" fetchpriority="high">
            {/if}
        </header>
        <div class="story-body">
            {foreach $paragraphs as $paragraph}
                <p>{$paragraph}</p>
            {/foreach}
        </div>
    </article>
    {if $related}
        <section class="related-articles" aria-labelledby="related-heading">
            <div class="section-heading">
                <h2 id="related-heading">Похожие статьи</h2>
            </div>
            {include file='components/article-grid.tpl' articles=$related showViews=false}
        </section>
    {/if}
{/block}
