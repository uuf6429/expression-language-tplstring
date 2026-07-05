<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguageTests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use Throwable;
use uuf6429\ExpressionLanguage\ExpressionLanguageWithTplStr;
use uuf6429\ExpressionLanguage\TemplateStringTranslatorTrait;

/**
 * @internal
 */
final class TemplateStringTest extends TestCase
{
	/**
	 * @dataProvider validStringTemplateDataProvider
	 * @param array<string, mixed> $vars
	 * @param mixed $expectedData
	 */
	public function testValidStringTemplateScenario(string $expr, array $vars, string $expectedExpr, $expectedData): void
	{
		$el = new ExpressionLanguageWithTplStr();

		$actualExpr = $el->compile($expr, array_keys($vars));
		$actualData = $el->evaluate($expr, $vars);

		$this->assertSame(
			['expr' => $expectedExpr, 'data' => $expectedData],
			['expr' => $actualExpr, 'data' => $actualData]
		);
	}

	/**
	 * @return iterable<string, array{0: string, 1: array<string, mixed>, 2: string, 3: mixed}>
	 */
	public static function validStringTemplateDataProvider(): iterable
	{
		yield 'simple string template' => [
			'v1 ~ ` + ${v2} is ${v3}`',
			['v1' => 1, 'v2' => 2, 'v3' => 3],
			'($v1 . ((((" + " . $v2) . " is ") . $v3) . ""))',
			'1 + 2 is 3',
		];

		yield 'template in template' => [
			'v1 ~ ` + ${v2} is ${v3 ? `${v3}` : "false"}`',
			['v1' => 1, 'v2' => 2, 'v3' => 3],
			'($v1 . ((((" + " . $v2) . " is ") . (($v3) ? ((("" . $v3) . "")) : ("false"))) . ""))',
			'1 + 2 is 3',
		];

		yield 'closing bracket in string in template should be allowed' => [
			'`${v1 ~ "}"}`',
			['v1' => '1'],
			'(("" . ($v1 . "}")) . "")',
			'1}',
		];

		yield 'backtick in string is ignored' => [
			'" ` "',
			[],
			'" ` "',
			' ` ',
		];

		yield 'backticks can be escaped' => [
			'` \` `',
			[],
			'" ` "',
			' ` ',
		];

		yield 'opening interpolation can can be escaped' => [
			'` \${} `',
			[],
			'" \${} "',
			' ${} ',
		];

		yield 'closing interpolation is lazy' => [
			'` ${v1}} `',
			['v1' => 'a'],
			'((" " . $v1) . "} ")',
			' a} ',
		];

		yield 'expression with string literals' => [
			'"hello" ~ \'world\'',
			[],
			'("hello" . "world")',
			'helloworld',
		];
	}

	/**
	 * @dataProvider invalidStringTemplateDataProvider
	 */
	public function testInvalidStringTemplateScenario(string $expr, Throwable $expectedException): void
	{
		$el = new ExpressionLanguageWithTplStr();

		$this->expectException(get_class($expectedException));
		$this->expectExceptionMessage($expectedException->getMessage());

		$el->compile($expr, []);
	}

	/**
	 * @return iterable<string, array{0: string, 1: Throwable}>
	 */
	public static function invalidStringTemplateDataProvider(): iterable
	{
		yield 'missing final backtick' => [
			$expr = 'v1 ~ ` + ${v2}',
			new SyntaxError('Expected "`"', 14, $expr),
		];

		yield 'missing final quote' => [
			$expr = "'`",
			new SyntaxError('Expected "\'"', 2, $expr),
		];

		yield 'missing final double quote' => [
			$expr = '"hello',
			new SyntaxError('Expected """', 6, $expr),
		];

		yield 'missing final single quote' => [
			$expr = "'world",
			new SyntaxError('Expected "\'"', 6, $expr),
		];

		yield 'missing final brace in template interpolation' => [
			$expr = '`hello ${name',
			new SyntaxError('Expected "}"', 13, $expr),
		];
	}

	public function testExpressionObjectPassedDirectly(): void
	{
		$el = new ExpressionLanguageWithTplStr();
		$expr = new Expression('1 + 2');

		$this->assertSame('(1 + 2)', $el->compile($expr));
		$this->assertSame(3, $el->evaluate($expr));
	}
}
