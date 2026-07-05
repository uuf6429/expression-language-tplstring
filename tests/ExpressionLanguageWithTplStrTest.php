<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguageTests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\ExpressionFunction;
use Symfony\Component\ExpressionLanguage\ExpressionFunctionProviderInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage as SymfonyExpressionLanguage;
use Symfony\Component\ExpressionLanguage\ParsedExpression as SymfonyParsedExpression;
use uuf6429\ExpressionLanguage\ExpressionLanguageWithTplStr;

/**
 * @internal
 */
final class ExpressionLanguageWithTplStrTest extends TestCase
{
	public function testConstructorWithNullUsesDefaultBase(): void
	{
		$el = new ExpressionLanguageWithTplStr();

		$this->assertSame('"hello"', $el->compile('`hello`'));
	}

	public function testCompileForwarding(): void
	{
		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('compile')
			->with('("hello " ~ (name) ~ "")', ['name'])
			->willReturn('compiled_output');

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$result = $el->compile('`hello ${name}`', ['name']);

		$this->assertSame('compiled_output', $result);
	}

	public function testEvaluateForwarding(): void
	{
		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('evaluate')
			->with('("hello " ~ (name) ~ "")', ['name' => 'world'])
			->willReturn('evaluated_output');

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$result = $el->evaluate('`hello ${name}`', ['name' => 'world']);

		$this->assertSame('evaluated_output', $result);
	}

	public function testParseForwarding(): void
	{
		$parsedExpressionMock = $this->createMock(SymfonyParsedExpression::class);

		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('parse')
			->with('("hello " ~ (name) ~ "")', ['name'])
			->willReturn($parsedExpressionMock);

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$result = $el->parse('`hello ${name}`', ['name']);

		$this->assertSame($parsedExpressionMock, $result);
	}

	public function testLintForwarding(): void
	{
		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('lint')
			->with('("hello " ~ (name) ~ "")', ['name']);

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$el->lint('`hello ${name}`', ['name']);
	}

	public function testRegisterForwarding(): void
	{
		$compiler = static fn() => 'compiled';
		$evaluator = static fn() => 'evaluated';

		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('register')
			->with('my_func', $compiler, $evaluator);

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$el->register('my_func', $compiler, $evaluator);
	}

	public function testAddFunctionForwarding(): void
	{
		$function = new ExpressionFunction('my_func', static function () {}, static function () {});

		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('addFunction')
			->with($function);

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$el->addFunction($function);
	}

	public function testRegisterProviderForwarding(): void
	{
		$providerMock = $this->createMock(ExpressionFunctionProviderInterface::class);

		$baseMock = $this->createMock(SymfonyExpressionLanguage::class);
		$baseMock->expects(self::once())
			->method('registerProvider')
			->with($providerMock);

		$el = new ExpressionLanguageWithTplStr($baseMock);
		$el->registerProvider($providerMock);
	}

	public function testIntegrationWithRealSymfonyExpressionLanguageRegister(): void
	{
		$base = new SymfonyExpressionLanguage();
		$el = new ExpressionLanguageWithTplStr($base);

		$el->register(
			'uppercase',
			static fn(string $str): string => sprintf('strtoupper(%s)', $str),
			static fn(array $arguments, string $str): string => strtoupper($str)
		);

		$this->assertSame('strtoupper("hello")', $el->compile('uppercase("hello")'));
		$this->assertSame('HELLO', $el->evaluate('uppercase("hello")'));
	}

	public function testIntegrationWithRealSymfonyExpressionLanguageAddFunction(): void
	{
		$base = new SymfonyExpressionLanguage();
		$el = new ExpressionLanguageWithTplStr($base);

		$fn = new ExpressionFunction(
			'lowercase',
			static fn(string $str): string => sprintf('strtolower(%s)', $str),
			static fn(array $arguments, string $str): string => strtolower($str)
		);
		$el->addFunction($fn);

		$this->assertSame('strtolower("HELLO")', $el->compile('lowercase("HELLO")'));
		$this->assertSame('hello', $el->evaluate('lowercase("HELLO")'));
	}

	public function testIntegrationWithRealSymfonyExpressionLanguageRegisterProvider(): void
	{
		$base = new SymfonyExpressionLanguage();
		$el = new ExpressionLanguageWithTplStr($base);

		$provider = new class implements ExpressionFunctionProviderInterface {
			/**
			 * @return list<ExpressionFunction>
			 */
			public function getFunctions(): array
			{
				return [
					new ExpressionFunction(
						'add_one',
						static fn(string $val): string => sprintf('(%s + 1)', $val),
						static fn(array $arguments, int $val): int => $val + 1
					),
				];
			}
		};
		$el->registerProvider($provider);

		$this->assertSame('(5 + 1)', $el->compile('add_one(5)'));
		$this->assertSame(6, $el->evaluate('add_one(5)'));
	}

	public function testIntegrationWithRealSymfonyExpressionLanguageParseAndLint(): void
	{
		$base = new SymfonyExpressionLanguage();
		$el = new ExpressionLanguageWithTplStr($base);

		$parsed = $el->parse('`hello ${name}`', ['name']);

		$this->assertSame('(("hello " . $name) . "")', $base->compile($parsed, ['name']));

		$el->lint('`hello ${name}`', ['name']);
	}
}
