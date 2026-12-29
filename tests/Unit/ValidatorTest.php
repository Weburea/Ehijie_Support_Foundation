<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\Validator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidDataPassesAndIsTrimmed(): void
    {
        $validator = new Validator(
            ['name' => '  Ada  ', 'email' => 'ada@example.org', 'extra' => 'ignored'],
            ['name' => 'required|string|max:80', 'email' => 'required|email'],
        );

        $this->assertTrue($validator->passes());
        $this->assertSame(['name' => 'Ada', 'email' => 'ada@example.org'], $validator->validated());
    }

    public function testRequiredFieldsMustBePresent(): void
    {
        $validator = new Validator(['name' => '   '], ['name' => 'required', 'email' => 'required|email']);

        $this->assertTrue($validator->fails());
        $this->assertSame('Please enter your name.', $validator->errors()['name']);
        $this->assertArrayHasKey('email', $validator->errors());
    }

    public function testOptionalEmptyFieldsBecomeNull(): void
    {
        $validator = new Validator(['phone' => ''], ['phone' => 'nullable|string|max:20']);

        $this->assertTrue($validator->passes());
        $this->assertSame(['phone' => null], $validator->validated());
    }

    public function testEmailAndUrl(): void
    {
        $this->assertTrue((new Validator(['email' => 'not-an-email'], ['email' => 'email']))->fails());
        $this->assertTrue((new Validator(['site' => 'javascript:alert(1)'], ['site' => 'url']))->fails());
        $this->assertTrue((new Validator(['site' => 'https://example.org'], ['site' => 'url']))->passes());
    }

    public function testMinAndMaxCountCharactersForText(): void
    {
        $tooLong = new Validator(['message' => str_repeat('a', 11)], ['message' => 'max:10']);
        $this->assertSame('The message must be no more than 10 characters.', $tooLong->errors()['message']);

        // Multi-byte text counts characters, not bytes.
        $this->assertTrue((new Validator(['name' => 'Ọṣun'], ['name' => 'max:4']))->passes());
        $this->assertTrue((new Validator(['name' => 'Al'], ['name' => 'min:3']))->fails());
    }

    public function testMinAndMaxCompareValuesForNumbers(): void
    {
        $this->assertTrue((new Validator(['guests' => '5'], ['guests' => 'integer|min:1|max:10']))->passes());
        $tooMany = new Validator(['guests' => '50'], ['guests' => 'integer|max:10']);
        $this->assertSame('The guests must be no more than 10.', $tooMany->errors()['guests']);
        $this->assertTrue((new Validator(['guests' => '2.5'], ['guests' => 'integer']))->fails());
    }

    public function testInAllowsOnlyListedValues(): void
    {
        $this->assertTrue((new Validator(['type' => 'volunteer'], ['type' => 'required|in:volunteer,partner,give']))->passes());
        $this->assertTrue((new Validator(['type' => 'admin'], ['type' => 'required|in:volunteer,partner,give']))->fails());
    }

    public function testAcceptedIsUsedForConsentBoxes(): void
    {
        $this->assertTrue((new Validator(['consent' => 'on'], ['consent' => 'accepted']))->passes());
        $this->assertTrue((new Validator([], ['consent' => 'accepted']))->fails());
        $this->assertTrue((new Validator(['consent' => 'no'], ['consent' => 'accepted']))->fails());
    }

    public function testDateSlugAndBoolean(): void
    {
        $this->assertTrue((new Validator(['d' => '2026-12-18'], ['d' => 'date']))->passes());
        $this->assertTrue((new Validator(['d' => '2026-02-30'], ['d' => 'date']))->fails());
        $this->assertTrue((new Validator(['s' => 'widows-heart'], ['s' => 'slug']))->passes());
        $this->assertTrue((new Validator(['s' => 'Widows Heart'], ['s' => 'slug']))->fails());
        $this->assertTrue((new Validator(['b' => '1'], ['b' => 'boolean']))->passes());
        $this->assertTrue((new Validator(['b' => 'maybe'], ['b' => 'boolean']))->fails());
    }

    public function testRegexUsesTheArrayForm(): void
    {
        $rules = ['phone' => ['required', 'regex:/^\+?[0-9 ]{7,20}$/']];

        $this->assertTrue((new Validator(['phone' => '+234 000 000 0000'], $rules))->passes());
        $this->assertTrue((new Validator(['phone' => 'call me'], $rules))->fails());
    }

    public function testConfirmed(): void
    {
        $rules = ['password' => 'required|confirmed'];

        $this->assertTrue((new Validator(['password' => 'a', 'password_confirmation' => 'a'], $rules))->passes());
        $this->assertTrue((new Validator(['password' => 'a', 'password_confirmation' => 'b'], $rules))->fails());
    }

    public function testArraysAreRejectedWhereTextIsExpected(): void
    {
        $this->assertTrue((new Validator(['name' => ['a', 'b']], ['name' => 'required|string']))->fails());
    }

    public function testCustomMessages(): void
    {
        $validator = new Validator([], ['email' => 'required|email'], ['email.required' => 'We need your email to reply.']);

        $this->assertSame('We need your email to reply.', $validator->errors()['email']);
    }

    public function testUnknownRuleIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Validator(['a' => 'x'], ['a' => 'shiny']);
    }
}
