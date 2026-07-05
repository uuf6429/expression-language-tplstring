<?php declare(strict_types=1);

namespace uuf6429\ExpressionLanguageTests;

use uuf6429\ExpressionLanguage\TemplateStringTranslatorTrait;

/**
 * @internal
 */
final class TemplateStringTranslatorFake
{
	use TemplateStringTranslatorTrait {
		processTemplateStrings as public;
	}
}
