<?php

namespace Isometriks\Bundle\SpamBundle\Tests;

use Isometriks\Bundle\SpamBundle\Tests\fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;

/**
 * Timed spam prevention with "storage: field". No request or session is set
 * up here on purpose: this storage must work without them.
 */
class SignedTimedSpamTest extends KernelTestCase
{
    private const SECRET = 'foo';

    protected function setUp(): void
    {
        TestKernel::$bundleConfig = ['timed' => ['storage' => 'field']];
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        TestKernel::$bundleConfig = [];
    }

    public function testTokenFieldIsRendered(): void
    {
        $view = $this->createForm(['timed_spam' => true])->createView();

        $this->assertArrayHasKey('form_time', $view->children);
        $this->assertContains('hidden', $view->children['form_time']->vars['block_prefixes']);
        $this->assertMatchesRegularExpression('/^\d{13}\.[0-9a-f]{64}$/', $view->children['form_time']->vars['value']);
    }

    public function testNothingIsRenderedWhenOff(): void
    {
        $view = $this->createForm(['timed_spam' => false])->createView();

        $this->assertArrayNotHasKey('form_time', $view->children);
    }

    public function testRenderedTokenPassesWithoutMinimum(): void
    {
        $form = $this->createForm(['timed_spam' => true, 'timed_spam_min' => 0]);
        $token = $form->createView()->children['form_time']->vars['value'];

        $form->submit(['email' => 'foo@email.com', 'form_time' => $token]);

        $this->assertTrue($form->isValid());
        $this->assertSame([], $form->getExtraData());
        $this->assertSame(['email' => 'foo@email.com'], $form->getData());
    }

    public function testRenderedTokenFailsWhenSubmittedTooQuickly(): void
    {
        $form = $this->createForm(['timed_spam' => true, 'timed_spam_min' => 5]);
        $token = $form->createView()->children['form_time']->vars['value'];

        $form->submit(['email' => 'foo@email.com', 'form_time' => $token]);

        $this->assertFalse($form->isValid());
        $this->assertEquals('You are doing that too quickly', $form->getErrors()->offsetGet(0)->getMessage());
    }

    public function testCustomFieldName(): void
    {
        $form = $this->createForm(['timed_spam' => true, 'timed_spam_min' => 0, 'timed_spam_field' => 'started']);
        $view = $form->createView();

        $this->assertArrayHasKey('started', $view->children);

        $form->submit(['email' => 'foo@email.com', 'started' => $view->children['started']->vars['value']]);
        $this->assertTrue($form->isValid());
    }

    /**
     * @dataProvider provideValidationShouldPass
     */
    public function testValidationShouldPass(int $secondsAgo, array $formOptions): void
    {
        $form = $this->createForm($formOptions);
        $form->submit(['email' => 'foo@email.com', 'form_time' => $this->createToken('form', $secondsAgo)]);

        $this->assertTrue($form->isValid());
        $this->assertCount(0, $form->getErrors());
    }

    public function provideValidationShouldPass()
    {
        return [
            'after_min' => [10, ['timed_spam' => true, 'timed_spam_min' => 5]],
            'between_min_and_max' => [10, ['timed_spam' => true, 'timed_spam_min' => 5, 'timed_spam_max' => 3600]],
            'no_min_no_max' => [100000, ['timed_spam' => true, 'timed_spam_min' => null, 'timed_spam_max' => null]],
        ];
    }

    /**
     * The token is built when the test runs, not when the data provider is
     * read, so its age does not depend on how long the suite has been going.
     *
     * @dataProvider provideValidationShouldFail
     */
    public function testValidationShouldFail(callable $createToken, array $formOptions = [], string $expectedMessage = 'You are doing that too quickly'): void
    {
        $token = $createToken();
        $form = $this->createForm($formOptions + ['timed_spam' => true, 'timed_spam_min' => 5, 'timed_spam_max' => 3600]);
        $form->submit(null === $token ? ['email' => 'foo@email.com'] : ['email' => 'foo@email.com', 'form_time' => $token]);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors());
        $this->assertEquals($expectedMessage, $form->getErrors()->offsetGet(0)->getMessage());
    }

    public function provideValidationShouldFail()
    {
        return [
            'before_min' => [function () { return $this->createToken('form', 0); }],
            'after_max' => [function () { return $this->createToken('form', 7200); }],
            'max_0' => [
                function () { return $this->createToken('form', 0); },
                ['timed_spam_min' => 0, 'timed_spam_max' => 0],
            ],
            'field_missing' => [static function () { return null; }],
            'field_empty' => [static function () { return ''; }],
            'not_a_token' => [static function () { return 'garbage'; }],
            'array_value' => [static function () { return ['a']; }],
            'time_changed' => [function () {
                // Signed as brand new, then backdated to get past the minimum
                [$time, $signature] = explode('.', $this->createToken('form', 0));

                return ($time - 60000).'.'.$signature;
            }],
            'signature_changed' => [function () {
                [$time, $signature] = explode('.', $this->createToken('form', 60));

                return $time.'.'.strrev($signature);
            }],
            'signed_with_other_secret' => [function () { return $this->createToken('form', 60, 'not-the-secret'); }],
            'token_of_another_form' => [function () { return $this->createToken('other', 60); }],
            'custom_message' => [
                function () { return $this->createToken('form', 0); },
                ['timed_spam_message' => 'Please slow down'],
                'Please slow down',
            ],
        ];
    }

    public function testEmptySecretIsRefused(): void
    {
        TestKernel::$bundleConfig = ['timed' => ['storage' => 'field', 'secret' => '']];

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A non-empty secret is required');

        $this->createForm(['timed_spam' => true])->createView();
    }

    private function createForm(array $formOptions): FormInterface
    {
        return self::getContainer()->get('form.factory.custom')
            ->createBuilder(FormType::class, null, $formOptions)
            ->add('email')
            ->getForm();
    }

    private function createToken(string $formName, int $secondsAgo, string $secret = self::SECRET): string
    {
        $time = (string) ((int) floor(microtime(true) * 1000) - $secondsAgo * 1000);

        return $time.'.'.hash_hmac('sha256', $formName.'|'.$time, $secret);
    }
}
