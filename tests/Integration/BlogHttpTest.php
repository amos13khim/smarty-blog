<?php

declare(strict_types=1);

namespace Tests\Integration;

use CurlHandle;

final class BlogHttpTest extends MySqlTestCase
{
    /** @var resource|null */
    private $server;
    private int $port;
    private CurlHandle $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->insertFixtures();
        $this->startServer();
        $client = curl_init();
        self::assertInstanceOf(CurlHandle::class, $client);
        $this->client = $client;
        curl_setopt_array($client, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
        parent::tearDown();
    }

    protected function clearFixtures(): void
    {
        $this->db->exec('DELETE FROM articles WHERE id BETWEEN 501 AND 507');
        $this->db->exec('DELETE FROM categories WHERE id = 501');
    }

    public function testReaderCanOpenAnArticleFromPageTwoAndReturnHome(): void
    {
        $home = $this->request('/');
        $category = $this->follow($home, '/categories/501');
        $popular = $this->follow($category, '?sort=views', '/categories/501');
        $second = $this->follow($popular, '?sort=views&page=2', '/categories/501');

        self::assertStringContainsString('Статьи, страница 2 из 2', $second);
        self::assertSame(1, substr_count($second, 'href="/articles/'));
        $article = $this->follow($second, '/articles/507');
        self::assertStringContainsString('<h1>Статья 507</h1>', $article);
        self::assertStringContainsString('Похожие статьи', $article);
        self::assertSame(3, substr_count($article, 'href="/articles/'));

        $back = $this->follow($article, '/categories/501');
        self::assertSame($home, $this->follow($back, '/'));
    }

    public function testViewsAreCountedOncePerCookieAndOnlyForGet(): void
    {
        $this->request('/');
        self::assertNotEmpty(curl_getinfo($this->client, CURLINFO_COOKIELIST));
        self::assertSame('', $this->request('/articles/507', method: 'HEAD'));
        self::assertSame(0, $this->views());

        $this->request('/articles/507');
        $this->request('/articles/507');
        self::assertSame(1, $this->views());

        curl_setopt($this->client, CURLOPT_COOKIELIST, 'ALL');
        $this->request('/articles/507');
        self::assertSame(2, $this->views());
    }

    public function testHtmlInTextAndAttributesIsEscaped(): void
    {
        $this->db->exec(<<<'SQL'
            UPDATE articles SET title = 'Кофе "дома" <b>утром</b>', body = '<em>Текст</em>' WHERE id = 507
            SQL);
        $escaped = 'Кофе &quot;дома&quot; &lt;b&gt;утром&lt;/b&gt;';
        foreach (['/', '/categories/501'] as $path) {
            $listing = $this->request($path);
            self::assertStringContainsString("<h3>$escaped</h3>", $listing);
            self::assertStringContainsString('aria-label="Читать далее — ' . $escaped . '"', $listing);
        }

        $article = $this->request('/articles/507');
        self::assertStringContainsString("<h1>$escaped</h1>", $article);
        self::assertStringContainsString('<p>&lt;em&gt;Текст&lt;/em&gt;</p>', $article);
        self::assertStringNotContainsString('<b>утром</b>', $article);
    }

    public function testInvalidRequestsReturnHttpErrorsWithoutCountingViews(): void
    {
        $this->request('/categories/501?sort[]=date', 400);
        $this->request('/categories/501?page=3', 404);
        $this->request('/articles/507/extra', 404);
        curl_setopt($this->client, CURLOPT_HEADER, true);
        $response = $this->request('/articles/507', 405, 'POST');
        self::assertStringContainsString('Allow: GET, HEAD', $response);
        self::assertSame(0, $this->views());
    }

    public function testDatabaseErrorsAreHiddenFromReaders(): void
    {
        // При следующем просмотре счётчик выйдет за пределы INT UNSIGNED.
        $this->db->exec('UPDATE articles SET views = 4294967295 WHERE id = 507');

        $body = $this->request('/articles/507', 500);
        self::assertSame('Страница временно недоступна. Попробуйте обновить её позже.', $body);
    }

    private function startServer(): void
    {
        // Порт выбирает ОС. Сервер наследует настройки тестовой базы от PHPUnit.
        $server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:0', '-t', 'public'],
            [2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 2),
        );
        self::assertIsResource($server);
        $this->server = $server;
        $line = fgets($pipes[2]);
        self::assertIsString($line);
        if (preg_match('~http://127\.0\.0\.1:(\d+)~', $line, $matches) !== 1) {
            self::fail("Не удалось запустить тестовый сервер: $line");
        }
        $this->port = (int) $matches[1];
    }

    /** @param 'GET'|'HEAD'|'POST' $method */
    private function request(string $path, int $status = 200, string $method = 'GET'): string
    {
        curl_setopt_array($this->client, [
            CURLOPT_URL => "http://127.0.0.1:{$this->port}$path",
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_CUSTOMREQUEST => $method,
        ]);
        $body = curl_exec($this->client);
        self::assertIsString($body, curl_error($this->client));
        self::assertSame($status, curl_getinfo($this->client, CURLINFO_RESPONSE_CODE), "$method $path");

        return $body;
    }

    private function follow(string $html, string $href, string $basePath = ''): string
    {
        self::assertStringContainsString('href="' . htmlspecialchars($href) . '"', $html);

        return $this->request($basePath . $href);
    }

    private function views(): int
    {
        $views = $this->query('SELECT views FROM articles WHERE id = 507')->fetchColumn();
        self::assertIsInt($views);

        return $views;
    }

    private function insertFixtures(): void
    {
        $this->db->exec("INSERT INTO categories (id, name, description) VALUES (501, 'Кофе', 'Напитки')");
        $article = $this->db->prepare(<<<'SQL'
            INSERT INTO articles (id, title, description, body, image_path, published_at, views)
            VALUES (?, ?, '', 'Текст', '/images/beans.jpg', '2022-01-01', ?)
            SQL);
        $link = $this->db->prepare('INSERT INTO article_category (article_id, category_id) VALUES (?, 501)');

        // При одинаковой дате статья 507 первая по ID и последняя по просмотрам.
        for ($id = 501; $id <= 507; $id++) {
            $article->execute([$id, "Статья $id", 507 - $id]);
            $link->execute([$id]);
        }
    }
}
