<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguageTests;

use Exception;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\ExpressionLanguage\SyntaxError;

/**
 * @internal
 */
final class TemplateStringTranslatorTraitTest extends TestCase
{
	/**
	 * @dataProvider validStringTemplateDataProvider
	 */
	public function testValidStringTemplateScenario(string $originalExpr, string $expectedExpr): void
	{
		$el = new TemplateStringTranslatorFake();

		$actualExpr = $el->processTemplateStrings($originalExpr);

		$this->assertSame($expectedExpr, $actualExpr);
	}

	/**
	 * @return iterable<string, array{originalExpr: string, expectedExpr: string}>
	 */
	public static function validStringTemplateDataProvider(): iterable
	{
		yield 'simple string template' => [
			'originalExpr' => 'v1 ~ ` + ${v2} is ${v3}`',
			'expectedExpr' => 'v1 ~ (" + " ~ (v2) ~ " is " ~ (v3) ~ "")',
		];

		yield 'template in template' => [
			'originalExpr' => 'v1 ~ ` + ${v2} is ${v3 ? `${v3}` : "false"}`',
			'expectedExpr' => 'v1 ~ (" + " ~ (v2) ~ " is " ~ (v3 ? ("" ~ (v3) ~ "") : "false") ~ "")',
		];

		yield 'closing bracket in string in template should be allowed' => [
			'originalExpr' => '`${v1 ~ "}"}`',
			'expectedExpr' => '("" ~ (v1 ~ "}") ~ "")',
		];

		yield 'backtick in string is ignored' => [
			'originalExpr' => '" ` "',
			'expectedExpr' => '" ` "',
		];

		yield 'backticks can be escaped' => [
			'originalExpr' => '` \` `',
			'expectedExpr' => '(" ` ")',
		];

		yield 'opening interpolation can can be escaped' => [
			'originalExpr' => '` \${} `',
			'expectedExpr' => '(" ${} ")',
		];

		yield 'closing interpolation is lazy' => [
			'originalExpr' => '` ${v1}} `',
			'expectedExpr' => '(" " ~ (v1) ~ "} ")',
		];

		yield 'expression with string literals' => [
			'originalExpr' => '"hello" ~ `world`',
			'expectedExpr' => '"hello" ~ ("world")',
		];

		yield 'escaped single quote in standard single quoted string' => [
			'originalExpr' => "'hello \' world'",
			'expectedExpr' => "'hello \' world'",
		];

		yield 'escaped double quote in standard double quoted string' => [
			'originalExpr' => '"hello \" world"',
			'expectedExpr' => '"hello \" world"',
		];

		yield 'double escape inside standard single quoted string' => [
			'originalExpr' => "'hello \\\\' ~ 'world'",
			'expectedExpr' => "'hello \\\\' ~ 'world'",
		];
	}

	/**
	 * @dataProvider invalidStringTemplateDataProvider
	 */
	public function testInvalidStringTemplateScenario(string $originalExpr, Exception $expectedException): void
	{
		$el = new TemplateStringTranslatorFake();

		$this->expectExceptionObject($expectedException);

		$el->processTemplateStrings($originalExpr);
	}

	/**
	 * @return iterable<string, array{originalExpr: string, expectedException: Exception}>
	 */
	public static function invalidStringTemplateDataProvider(): iterable
	{
		yield 'missing final backtick' => [
			'originalExpr' => $expr = 'v1 ~ ` + ${v2}',
			'expectedException' => new SyntaxError('Expected "`"', 14, $expr),
		];

		yield 'missing final quote' => [
			'originalExpr' => $expr = "'`",
			'expectedException' => new SyntaxError('Expected "\'"', 2, $expr),
		];

		yield 'missing final double quote' => [
			'originalExpr' => $expr = '"hello',
			'expectedException' => new SyntaxError('Expected """', 6, $expr),
		];

		yield 'missing final single quote' => [
			'originalExpr' => $expr = "'world",
			'expectedException' => new SyntaxError('Expected "\'"', 6, $expr),
		];

		yield 'missing final brace in template interpolation' => [
			'originalExpr' => $expr = '`hello ${name',
			'expectedException' => new SyntaxError('Expected "}"', 13, $expr),
		];

		yield 'missing final double quote ending with backslash' => [
			'originalExpr' => $expr = '"hello \\',
			'expectedException' => new SyntaxError('Expected """', 8, $expr),
		];

		yield 'missing final single quote ending with backslash' => [
			'originalExpr' => $expr = "'world \\",
			'expectedException' => new SyntaxError('Expected "\'"', 8, $expr),
		];
	}

	public function testExpressionObjectPassedDirectly(): void
	{
		$el = new TemplateStringTranslatorFake();
		$expr = new Expression('1 + 2');

		$this->assertSame($expr, $el->processTemplateStrings($expr));
	}
}
