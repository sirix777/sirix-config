<?php

declare(strict_types=1);

namespace SirixTest\Config\Functions;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sirix\Config\EnvType;

use function castEnvValue;
use function env;
use function formatEnvVarValue;
use function formatEnvVarValueOrNull;
use function getenv;
use function loadEnvVarsFromConfig;
use function parseEnvVar;
use function putenv;
use function putNotYetDefinedEnv;

class EnvTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        putenv('TRUE_VALUE=true');
        putenv('TRUE_VALUE_SPACES=true ');
        putenv('TRUE_VALUE_PARENTHESES=(true)');
        putenv('FALSE_VALUE=false');
        putenv('FALSE_VALUE_PARENTHESES=(false)');
        putenv('EMPTY_VALUE=empty');
        putenv('EMPTY_VALUE_PARENTHESES=(empty)');
        putenv('EMPTY_VALUE_PARENTHESES_SPACES= (empty)  ');
        putenv('NULL_VALUE=null');
        putenv('NULL_VALUE_PARENTHESES=(null)');
        putenv('REGULAR_VALUE=   foo  ');
        putenv('INT_VALUE=100');
        putenv('INT_VALUE_SPACES=  80');
        putenv('NUMERIC_VALUE=58.68');
    }

    public static function tearDownAfterClass(): void
    {
        putenv('TRUE_VALUE');
        putenv('TRUE_VALUE_SPACES');
        putenv('TRUE_VALUE_PARENTHESES');
        putenv('FALSE_VALUE');
        putenv('FALSE_VALUE_PARENTHESES');
        putenv('EMPTY_VALUE');
        putenv('EMPTY_VALUE_PARENTHESES');
        putenv('EMPTY_VALUE_PARENTHESES_SPACES');
        putenv('NULL_VALUE');
        putenv('NULL_VALUE_PARENTHESES');
        putenv('REGULAR_VALUE');
        putenv('INT_VALUE');
        putenv('INT_VALUE_SPACES');
        putenv('NUMERIC_VALUE');
    }

    #[Test]
    public function envReturnsDefaultValueForUndefinedEnvVars(): void
    {
        self::assertEquals(null, env('THIS_DOES_NOT_EXIST'));
        self::assertEquals('default', env('THIS_DOES_NOT_EXIST', 'default'));
    }

    #[Test]
    public function specificValueKeywordsAreParsed(): void
    {
        self::assertTrue(env('TRUE_VALUE'));
        self::assertTrue(env('TRUE_VALUE_PARENTHESES'));
        self::assertFalse(env('FALSE_VALUE'));
        self::assertFalse(env('FALSE_VALUE_PARENTHESES'));
        self::assertEmpty(env('EMPTY_VALUE'));
        self::assertEmpty(env('EMPTY_VALUE_PARENTHESES'));
        self::assertNull(env('NULL_VALUE'));
        self::assertNull(env('NULL_VALUE_PARENTHESES'));
    }

    #[Test]
    public function numbersAreParsed(): void
    {
        self::assertSame(100, env('INT_VALUE'));
        self::assertSame(58.68, env('NUMERIC_VALUE'));
        self::assertSame(-5, parseEnvVar('-5'));
        self::assertSame(-0.5, parseEnvVar('-0.5'));
    }

    #[Test]
    public function valuesAreTrimmed(): void
    {
        self::assertEquals('foo', env('REGULAR_VALUE'));
        self::assertTrue(env('TRUE_VALUE_SPACES'));
        self::assertEquals('', env('EMPTY_VALUE_PARENTHESES_SPACES'));
        self::assertEquals(80, env('INT_VALUE_SPACES'));
    }

    #[Test]
    public function typeCastingToInt(): void
    {
        self::assertSame(100, env('INT_VALUE', null, 'int'));
        self::assertSame(100, env('INT_VALUE', null, 'integer'));
    }

    #[Test]
    public function typeCastingToFloat(): void
    {
        self::assertSame(100.0, env('INT_VALUE', null, 'float'));
        self::assertSame(58.68, env('NUMERIC_VALUE', null, 'float'));
        self::assertSame(58.68, env('NUMERIC_VALUE', null, 'double'));
    }

    #[Test]
    public function typeCastingToString(): void
    {
        self::assertSame('100', env('INT_VALUE', null, 'string'));
        self::assertSame('true', env('TRUE_VALUE', null, 'string'));
        self::assertSame('foo', env('REGULAR_VALUE', null, 'string'));
    }

    #[Test]
    public function typeCastingToBool(): void
    {
        putenv('BOOL_TRUE=true');
        putenv('BOOL_FALSE=false');
        putenv('BOOL_ONE=1');
        self::assertTrue(env('BOOL_TRUE', null, 'bool'));
        self::assertTrue(env('BOOL_ONE', null, 'bool'));
        self::assertTrue(env('BOOL_TRUE', null, 'boolean'));
        self::assertFalse(env('BOOL_FALSE', null, 'bool'));
        self::assertFalse(env('INT_VALUE', null, 'bool'));
        putenv('BOOL_TRUE');
        putenv('BOOL_FALSE');
        putenv('BOOL_ONE');
    }

    #[Test]
    public function typeCastingToArray(): void
    {
        putenv('COMMA_VALUES=foo,bar,baz');
        putenv('EMPTY_ARRAY=');
        self::assertSame(['foo', 'bar', 'baz'], env('COMMA_VALUES', null, 'array'));
        self::assertSame([], env('EMPTY_ARRAY', null, 'array'));
        putenv('COMMA_VALUES');
        putenv('EMPTY_ARRAY');
    }

    #[Test]
    public function typeCastingReturnsDefaultForUndefinedEnv(): void
    {
        self::assertSame(42, env('UNDEFINED_ENV', 42, 'int'));
        self::assertSame(['a', 'b'], env('UNDEFINED_ENV', ['a', 'b'], 'array'));
    }

    #[Test]
    #[DataProvider('provideEnumTypes')]
    public function typeCastingAcceptsEnum(string $value, EnvType $type, mixed $expected): void
    {
        putenv('ENUM_TYPED_VALUE=' . $value);

        try {
            self::assertSame($expected, env('ENUM_TYPED_VALUE', null, $type));
            self::assertSame($expected, castEnvValue($value, $type));
        } finally {
            putenv('ENUM_TYPED_VALUE');
        }
    }

    /**
     * @return iterable<string, array{string, EnvType, mixed}>
     */
    public static function provideEnumTypes(): iterable
    {
        yield 'int' => ['100', EnvType::Int, 100];

        yield 'float' => ['58.68', EnvType::Float, 58.68];

        yield 'string' => ['100', EnvType::String, '100'];

        yield 'bool' => ['1', EnvType::Bool, true];

        yield 'bool yes' => ['Yes', EnvType::Bool, true];

        yield 'bool on' => ['on', EnvType::Bool, true];

        yield 'bool no' => ['no', EnvType::Bool, false];

        yield 'bool off' => ['off', EnvType::Bool, false];

        yield 'array' => ['foo,bar', EnvType::Array, ['foo', 'bar']];

        yield 'array keeps items as is' => ['foo, bar,,0', EnvType::Array, ['foo', ' bar', '', '0']];

        yield 'list trims items and drops empty ones' => [' foo, bar ,, ,0,', EnvType::List, ['foo', 'bar', '0']];

        yield 'list without items' => [' , ', EnvType::List, []];

        yield 'list from empty value' => ['', EnvType::List, []];
    }

    #[Test]
    public function stringTypesAreCaseInsensitiveAndUnknownOnesAreAutoDetected(): void
    {
        self::assertSame(100, castEnvValue('100', 'INT'));
        self::assertTrue(castEnvValue('true', 'unknown'));
    }

    #[Test]
    public function floatsAreFormatted(): void
    {
        self::assertSame('1.5', formatEnvVarValue(1.5));
        self::assertSame('1.5', formatEnvVarValueOrNull(1.5));
    }

    #[Test]
    public function floatsSurviveEnvRoundTrip(): void
    {
        try {
            putNotYetDefinedEnv('FLOAT_ROUND_TRIP', 1.5);
            self::assertSame(1.5, env('FLOAT_ROUND_TRIP'));
        } finally {
            putenv('FLOAT_ROUND_TRIP');
        }
    }

    #[Test]
    #[DataProvider('provideNumberLikeStrings')]
    public function onlyPlainNumbersAreAutoDetected(string $value, mixed $expected): void
    {
        self::assertSame($expected, parseEnvVar($value));
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function provideNumberLikeStrings(): iterable
    {
        yield 'zero' => ['0', 0];

        yield 'decimal' => ['0.5', 0.5];

        yield 'decimal with zero fraction' => ['8.0', 8.0];

        yield 'max int' => [(string) PHP_INT_MAX, PHP_INT_MAX];

        yield 'leading zeros' => ['007', '007'];

        yield 'phone number' => ['+37120000000', '+37120000000'];

        yield 'exponent' => ['123e456', '123e456'];

        yield 'integer overflow' => ['12345678901234567890', '12345678901234567890'];
    }

    #[Test]
    public function arraysAreFormattedOnlyWhenFlat(): void
    {
        self::assertSame('true,false,1,foo', formatEnvVarValue([true, false, 1, 'foo']));
        self::assertNull(formatEnvVarValueOrNull([
            'a' => [
                'b' => 1,
            ],
        ]));
        self::assertSame('', formatEnvVarValueOrNull([]));
    }

    #[Test]
    public function configValuesWhichCannotBeEnvVarsAreSkipped(): void
    {
        try {
            loadEnvVarsFromConfig(__DIR__ . '/../../test-resources/mixed_config.php');

            self::assertFalse(getenv('CLOSURE'));
            self::assertFalse(getenv('NESTED'));
            self::assertFalse(getenv('5'));
            self::assertSame('true,false,1,foo', getenv('FLAGS'));
        } finally {
            putenv('FLAGS');
        }
    }

    #[Test]
    public function envVarDefinedAsNullIsNotOverwritten(): void
    {
        putNotYetDefinedEnv('NULL_VALUE', 'foo');

        self::assertSame('null', getenv('NULL_VALUE'));
    }
}
