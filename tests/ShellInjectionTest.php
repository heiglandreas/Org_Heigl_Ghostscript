<?php
/**
 * Copyright (c) Andreas Heigl<andreas@heigl.org>
 *
 * Licensed under the MIT-license. For details see the included file LICENSE.md
 */

namespace Org_Heigl\GhostscriptTest;

use Org_Heigl\Ghostscript\Ghostscript;
use PHPUnit\Framework\TestCase;

/**
 * Checks that file paths passed to Ghostscript::render() are not
 * evaluated by the shell (see bug.md: OS command injection).
 *
 * The fake Ghostscript executable from tests/_assets is used, so the
 * test does not need a real Ghostscript installation. The injected
 * command runs in the shell before the executable starts, so a fake
 * executable is enough to show the problem.
 */
class ShellInjectionTest extends TestCase
{
    private string $dir;

    private string $marker;

    public function setUp(): void
    {
        $this->dir = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . uniqid('gs-injection-', true);
        mkdir($this->dir);
        $this->marker = $this->dir . DIRECTORY_SEPARATOR . 'PWNED';

        Ghostscript::setGsPath(__DIR__ . '/_assets/executableGs');
    }

    public function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') as $file) {
            unlink($file);
        }
        rmdir($this->dir);

        Ghostscript::setGsPath();
    }

    /**
     * @dataProvider providePayloads
     */
    public function testInputFileIsNotEvaluatedByShell(string $payload)
    {
        $payload = sprintf($payload, $this->marker);

        $gs = new Ghostscript();
        $gs->setInputFile($this->dir . '/evil' . $payload . '.pdf');
        $gs->setOutputFile($this->dir . '/out');
        $gs->render();

        $this->assertFileDoesNotExist($this->marker);
    }

    /**
     * @dataProvider providePayloads
     */
    public function testOutputFileIsNotEvaluatedByShell(string $payload)
    {
        $payload = sprintf($payload, $this->marker);

        $gs = new Ghostscript();
        $gs->setInputFile(__DIR__ . '/support/test.pdf');
        $gs->setOutputFile($this->dir . '/out' . $payload);
        $gs->render();

        $this->assertFileDoesNotExist($this->marker);
    }

    /**
     * Each payload contains "%s" which is replaced by the marker path.
     * If the shell evaluates the payload, the marker file is created.
     */
    public function providePayloads(): array
    {
        return [
            'command substitution' => ['$(touch %s)'],
            'backticks' => ['`touch %s`'],
            'break out of single quotes' => ['\'$(touch %s)\''],
            'break out of double quotes' => ['"$(touch %s)"'],
            'command separator' => ['\';touch %s;\''],
        ];
    }
}
