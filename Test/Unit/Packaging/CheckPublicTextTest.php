<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Packaging;

use PHPUnit\Framework\TestCase;

/** bin/check-public-text.sh: one case that blocks per kind, a clean one, and the warnings that do not block. */
final class CheckPublicTextTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        if (!is_executable('/bin/bash') && !is_executable('/usr/bin/bash')) {
            self::markTestSkipped('bash not available');
        }
        $this->dir = sys_get_temp_dir() . '/cpt-' . bin2hex(random_bytes(6));
        mkdir($this->dir . '/Test/fixtures', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->remove($this->dir);
    }

    private function remove(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (scandir($path) ?: [] as $e) {
                $e === '.' || $e === '..' || $this->remove($path . '/' . $e);
            }
            @rmdir($path);
        } elseif (file_exists($path)) {
            @unlink($path);
        }
    }

    /** @return array{0:int,1:string} */
    private function run_(string $relPath, string $content, array $env = []): array
    {
        @mkdir(dirname($this->dir . '/' . $relPath), 0777, true);
        file_put_contents($this->dir . '/' . $relPath, $content);
        return $this->exec([$this->dir], $env);
    }

    /** @param list<string> $args @return array{0:int,1:string} */
    private function exec(array $args, array $env = []): array
    {
        $script = dirname(__DIR__, 3) . '/bin/check-public-text.sh';
        $proc = proc_open(
            ['bash', $script, ...$args],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['PATH' => (string)getenv('PATH')] + $env
        );
        $out = (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
        return [proc_close($proc), $out];
    }

    public function testCleanTreePasses(): void
    {
        [$rc, $out] = $this->run_('Test/fixtures/a.json', '{"id":"v1","expected":"ALLOW"}');
        self::assertSame(0, $rc, $out);
        self::assertStringContainsString('NOT checked', $out);
    }

    /** @return array<string, array{0:string,1:string,2:string}> */
    public static function blocking(): array
    {
        $jwt = 'eyJhbGciOiJFZERTQSJ9.eyJzdWIiOiJ4In0.c2ln';
        return [
            'owner decision' => ['Test/fixtures/a.json', '{"_comment":"decisión del usuario: se acepta"}', 'decision of the owner'],
            'open weakness in a fixture' => ['Test/fixtures/a.json', '{"_comment":"this path is fail-open today"}', 'open weakness'],
            'open weakness in a document' => ['notes.md', 'Sin verificar todavía.', 'open weakness'],
            'tunnel domain' => ['notes.md', 'see https://demo.ngrok.app/x', 'hosting or tunnel domain'],
            'ngrok' => ['notes.md', 'run ngrok http 80', 'hosting or tunnel domain'],
            'railway' => ['notes.md', 'api-prod.up.railway.app', 'hosting or tunnel domain'],
            'tailscale' => ['notes.md', 'host.tail1234.ts.net', 'hosting or tunnel domain'],
            'internal doc path' => ['notes.md', 'details in wiki/gotchas/x.md', 'internal documentation path'],
            'superpowers docs' => ['notes.md', 'see docs/superpowers/plans/x.md', 'internal documentation path'],
            'specs folder' => ['notes.md', 'vector in specs/050-x/fixtures/y.json', 'internal documentation path'],
            'ticket number' => ['notes.md', 'fixed under SEC-777', 'ticket number'],
            'live key' => ['notes.md', 'key ' . 'sk_' . 'live_' . 'abcdefghijklmnop0123', 'secret'],
            'jwt' => ['notes.md', 'token ' . $jwt, 'secret'],
            'private key' => ['notes.md', '-----' . 'BEGIN PRIVATE ' . "KEY-----\nabc", 'secret'],
            'email' => ['notes.md', 'write to jane@somecompany.io', 'e-mail address'],
            'uuid' => ['notes.md', 'store 3f2a9c1e-5b7d-4e86-a0c4-9d1b6e8f2a75', 'UUID'],
            'home directory' => ['notes.md', 'cd /home/somebody/project', 'home directory'],
            'whsec key' => ['notes.md', 'k ' . 'whs' . 'ec_' . 'abcdefghij12', 'secret'],
            'github token' => ['notes.md', 't ' . 'gh' . 'p_' . 'abcdefghijklmnop12', 'secret'],
            'cloud access key' => ['notes.md', 'id ' . 'AK' . 'IA' . 'ABCDEFGHIJKLMNOP', 'secret'],
            'root home' => ['notes.md', 'cat /root/.bashrc', 'home directory'],
            'session link' => ['notes.md', 'see https://claude.ai/code/session_abc123', 'claude.ai session link'],
            'decided by the user' => ['notes.md', 'Decidido por el usuario.', 'decision of the owner'],
            'the user decided' => ['notes.md', 'El usuario decidió esperar.', 'decision of the owner'],
            'decision with double spaces' => ['notes.md', 'una decisión  del   usuario', 'decision of the owner'],
            'decision over a line break' => ['notes.md', "una decisión del\nusuario", 'decision of the owner'],
            'decision of the owner, feminine' => ['notes.md', 'Decisión de la propietaria.', 'decision of the owner'],
            'decision split over two comment lines' => ['a.php', "<?php\n// una decisión del\n// usuario\n", 'decision of the owner'],
            'real address next to an example one' => ['notes.md', 'someone@example.com o a juan@empresa.es', 'e-mail address'],
            'real uuid next to an example one' => ['notes.md', 'id 00000000-0000-4000-8000-000000000000 y 7c1d2e3f-4a5b-4c6d-8e7f-90a1b2c3d4e5', 'UUID'],
            'internal path as a file name' => ['docs/superpowers/plans/a.md', 'clean text', 'file name'],
            'its own test is not skipped' => ['Test/Unit/Packaging/CheckPublicTextTest.php', 'see ngrok', 'hosting or tunnel domain'],
            'its own script is not skipped' => ['bin/check-public-text.sh', 'see ngrok', 'hosting or tunnel domain'],
            'escaped unicode in json' => ['Test/fixtures/a.json', '{"t":"\\u00e9xito"}', 'escaped unicode in JSON'],
        ];
    }

    /** @dataProvider blocking */
    public function testBlocks(string $path, string $content, string $label): void
    {
        [$rc, $out] = $this->run_($path, $content);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] ' . $label, $out);
    }

    public function testForbiddenNamesFromTheEnvironmentBlock(): void
    {
        [$rc, $out] = $this->run_('notes.md', 'sold at Acme Cheese', ['PUBLIC_TEXT_FORBIDDEN' => 'acme cheese|jane doe']);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] forbidden name', $out);
        self::assertStringNotContainsString('NOT checked', $out);
    }

    public function testForbiddenNamesNotInTheTextPass(): void
    {
        [$rc, $out] = $this->run_('notes.md', 'plain text', ['PUBLIC_TEXT_FORBIDDEN' => 'acme cheese']);
        self::assertSame(0, $rc, $out);
    }

    public function testCodeCommentsAndCodePathsOnlyWarn(): void
    {
        [$rc, $out] = $this->run_('Code.php', "<?php\n// fail-open on error; see packages/shared/x.ts, Task 38\n");
        self::assertSame(0, $rc, $out);
        self::assertStringContainsString('[warn] open weakness in code', $out);
        self::assertStringContainsString('[warn] code path of another repository', $out);
        self::assertStringContainsString('[warn] task number', $out);
    }

    /** @return array<string, array{0:string,1:string}> */
    public static function harmless(): array
    {
        return [
            'example email' => ['notes.md', 'write to someone@example.com'],
            'example uuid' => ['notes.md', 'id 00000000-0000-4000-8000-000000000000'],
            'git hash is not a uuid' => ['notes.md', 'commit 3f2a9c1e5b7d4e86a0c49d1b6e8f2a75'],
            'plain unicode in json' => ['Test/fixtures/a.json', '{"t":"éxito"}'],
            'git remote' => ['notes.md', 'git clone git@github.com:org/repo.git'],
            'doubled backslash is not an escape' => ['Test/fixtures/a.json', '{"t":"\\\\u00e9"}'],
            'specs word in a sentence' => ['notes.md', 'it respects the specs of the protocol'],
        ];
    }

    /** @dataProvider harmless */
    public function testHarmlessTextPasses(string $path, string $content): void
    {
        [$rc, $out] = $this->run_($path, $content);
        self::assertSame(0, $rc, $out);
    }

    public function testInvalidForbiddenExpressionFails(): void
    {
        [$rc, $out] = $this->run_('notes.md', 'plain text', ['PUBLIC_TEXT_FORBIDDEN' => 'acme(']);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('not a valid regular expression', $out);
    }

    public function testExceptionWithReasonLetsALegitimateLinePass(): void
    {
        file_put_contents($this->dir . '/.public-text-allow', "notes.md :: sin verificar la firma :: normal wording about signatures\n");
        [$rc, $out] = $this->run_('notes.md', 'El comprador entra sin verificar la firma del enlace.');
        self::assertSame(0, $rc, $out);
    }

    public function testExceptionOnlyCoversItsOwnFileAndText(): void
    {
        file_put_contents($this->dir . '/.public-text-allow', "notes.md :: sin verificar la firma :: normal wording about signatures\n");
        [$rc, $out] = $this->run_('other.md', 'El comprador entra sin verificar la firma del enlace.');
        self::assertSame(1, $rc, $out);
        [$rc2, $out2] = $this->run_('notes.md', 'Esto queda sin verificar todavía.');
        self::assertSame(1, $rc2, $out2);
    }

    public function testExceptionWithoutReasonIsAnError(): void
    {
        file_put_contents($this->dir . '/.public-text-allow', "notes.md :: sin verificar la firma\n");
        [$rc, $out] = $this->run_('notes.md', 'plain');
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('needs', $out);
    }

    private function gitRepoWithCommit(string $message): void
    {
        if (!is_executable('/usr/bin/git') && !is_executable('/bin/git')) {
            self::markTestSkipped('git not available');
        }
        $run = fn (string $cmd) => shell_exec('cd ' . escapeshellarg($this->dir) . ' && ' . $cmd . ' 2>&1');
        $run('git init -q . && git config user.name t && git config user.email t@example.test');
        $run('git commit -q --allow-empty -m ' . escapeshellarg('first'));
        $run('git commit -q --allow-empty -m ' . escapeshellarg($message));
    }

    public function testCommitMessagesWithInternalNotesBlock(): void
    {
        $this->gitRepoWithCommit("feat: x\n\nsee wiki/gotchas/y.md and ask jane@somecompany.io");
        [$rc, $out] = $this->exec(['--commits', 'HEAD~1..HEAD', $this->dir]);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('commit-messages', $out);
    }

    public function testCleanCommitMessagesPass(): void
    {
        $this->gitRepoWithCommit('fix: cache the agent card for five minutes');
        [$rc, $out] = $this->exec(['--commits', 'HEAD~1..HEAD', $this->dir]);
        self::assertSame(0, $rc, $out);
    }

    public function testCommitRangeThatDoesNotExistFails(): void
    {
        $this->gitRepoWithCommit('fix: x');
        [$rc, $out] = $this->exec(['--commits', 'nope..HEAD', $this->dir]);
        self::assertSame(2, $rc, $out);
    }

    public function testExceptionKeepsLookingAtTheRestOfTheLine(): void
    {
        file_put_contents($this->dir . '/.public-text-allow', "notes.md :: sin verificar la firma :: normal wording about signatures\n");
        [$rc, $out] = $this->run_('notes.md', 'sin verificar la firma, y esto es fail-open');
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('open weakness', $out);
    }

    private function namesFile(string $content): string
    {
        $f = $this->dir . '-names.txt';
        file_put_contents($f, $content);
        return $f;
    }

    public function testForbiddenNamesFromAFileBlockAndAreNeverPrinted(): void
    {
        $list = $this->namesFile("# names\n\nzorbax[0-9]+\n");
        [$rc, $out] = $this->run_('notes.md', "ok\nthe shop zorbax42 sells it", ['PUBLIC_TEXT_FORBIDDEN_FILE' => $list]);
        unlink($list);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] forbidden name: ./notes.md:2', $out);
        self::assertStringNotContainsString('zorbax', $out);
        self::assertStringNotContainsString('NOT checked', $out);
    }

    public function testForbiddenNameInAFileNameIsReportedWithoutTheName(): void
    {
        $list = $this->namesFile("zorbax\n");
        [$rc, $out] = $this->run_('zorbax-notes.md', 'clean', ['PUBLIC_TEXT_FORBIDDEN_FILE' => $list]);
        unlink($list);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] forbidden name', $out);
        self::assertStringNotContainsString('zorbax', $out);
    }

    public function testInvalidExpressionInTheNamesFileFails(): void
    {
        $list = $this->namesFile("zorbax(\n");
        [$rc, $out] = $this->run_('notes.md', 'clean', ['PUBLIC_TEXT_FORBIDDEN_FILE' => $list]);
        unlink($list);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('not a valid regular expression', $out);
        self::assertStringNotContainsString('zorbax', $out);
    }

    public function testMissingNamesFileFails(): void
    {
        [$rc, $out] = $this->run_('notes.md', 'clean', ['PUBLIC_TEXT_FORBIDDEN_FILE' => $this->dir . '/nope.txt']);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('cannot be read', $out);
    }

    public function testForbiddenNameTypedWithTwoSpacesIsFound(): void
    {
        [$rc, $out] = $this->run_('notes.md', 'sold at Acme   Cheese', ['PUBLIC_TEXT_FORBIDDEN' => 'acme cheese']);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] forbidden name', $out);
        self::assertStringNotContainsString('Acme', $out);
    }

    public function testForbiddenNameSplitOverTwoCommentLinesIsFound(): void
    {
        [$rc, $out] = $this->run_('a.php', "<?php\n// made for Acme\n// Cheese\n", ['PUBLIC_TEXT_FORBIDDEN' => 'acme cheese']);
        self::assertSame(1, $rc, $out);
        self::assertStringContainsString('[block] forbidden name', $out);
    }
}
