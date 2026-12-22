{extends file='layout.tpl'}

{block name=title}{$status} — Blogy{/block}

{block name=content}
    <div class="empty-state">
        <h1>{$status}</h1>
        <p>{$message}</p>
        <a href="/">Вернуться на главную</a>
    </div>
{/block}
