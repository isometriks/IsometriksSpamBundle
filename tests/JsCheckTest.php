<?php

namespace Isometriks\Bundle\SpamBundle\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;

class JsCheckTest extends KernelTestCase
{
    public function testFieldAndHandlersAreRendered(): void
    {
        $view = $this->createForm(['js_check' => true])->createView();

        $this->assertArrayHasKey('js_check', $view->children);

        $field = $view->children['js_check'];
        $this->assertContains('hidden', $field->vars['block_prefixes']);
        $this->assertSame('', $field->vars['value']);
        $this->assertSame('form[js_check]', $field->vars['full_name']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $field->vars['attr']['data-token']);

        foreach (['onkeydown', 'oninput', 'onpointerdown', 'ontouchstart', 'onclick', 'onsubmit'] as $event) {
            $this->assertStringContainsString("document.getElementById('form_js_check')", $view->vars['attr'][$event]);
        }
    }

    public function testNothingIsRenderedWhenOff(): void
    {
        $view = $this->createForm(['js_check' => false])->createView();

        $this->assertArrayNotHasKey('js_check', $view->children);
        $this->assertArrayNotHasKey('onkeydown', $view->vars['attr']);
    }

    public function testExistingHandlersAreKept(): void
    {
        $view = $this->createForm(['js_check' => true, 'attr' => ['onkeydown' => 'track();']])->createView();

        $this->assertStringStartsWith('track();var e=', $view->vars['attr']['onkeydown']);
    }

    public function testCustomFieldName(): void
    {
        $form = $this->createForm(['js_check' => true, 'js_check_field' => 'verify']);
        $view = $form->createView();

        $this->assertArrayHasKey('verify', $view->children);

        $form->submit(['email' => 'foo@email.com', 'verify' => $view->children['verify']->vars['attr']['data-token']]);
        $this->assertTrue($form->isValid());
    }

    public function testSubmittingTheTokenPasses(): void
    {
        $form = $this->createForm(['js_check' => true]);
        $token = $form->createView()->children['js_check']->vars['attr']['data-token'];

        $form->submit(['email' => 'foo@email.com', 'js_check' => $token]);

        $this->assertTrue($form->isValid());
        $this->assertCount(0, $form->getErrors());
        $this->assertSame([], $form->getExtraData());
        $this->assertSame(['email' => 'foo@email.com'], $form->getData());
    }

    public function testJsCheckOffIgnoresTheField(): void
    {
        $form = $this->createForm(['js_check' => false]);
        $form->submit(['email' => 'foo@email.com']);

        $this->assertTrue($form->isValid());
    }

    /**
     * @dataProvider provideValidationShouldFail
     */
    public function testValidationShouldFail(array $data, array $formOptions, string $expectedMessage = 'Please enable JavaScript to submit this form'): void
    {
        $form = $this->createForm($formOptions);
        $form->submit($data);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors());
        $this->assertEquals($expectedMessage, $form->getErrors()->offsetGet(0)->getMessage());
    }

    public function provideValidationShouldFail()
    {
        return [
            'field_missing' => [
                ['email' => 'foo@email.com'],
                ['js_check' => true],
            ],
            'field_empty' => [
                ['email' => 'foo@email.com', 'js_check' => ''],
                ['js_check' => true],
            ],
            'wrong_value' => [
                ['email' => 'foo@email.com', 'js_check' => '1'],
                ['js_check' => true],
            ],
            'array_value' => [
                ['email' => 'foo@email.com', 'js_check' => ['a']],
                ['js_check' => true],
            ],
            'custom_message' => [
                ['email' => 'foo@email.com'],
                ['js_check' => true, 'js_check_message' => 'JavaScript is required'],
                'JavaScript is required',
            ],
        ];
    }

    public function testTokenOfAnotherFormIsRejected(): void
    {
        $factory = self::getContainer()->get('form.factory.custom');
        $other = $factory->createNamedBuilder('other', FormType::class, null, ['js_check' => true])->getForm();
        $token = $other->createView()->children['js_check']->vars['attr']['data-token'];

        $form = $this->createForm(['js_check' => true]);
        $form->submit(['email' => 'foo@email.com', 'js_check' => $token]);

        $this->assertFalse($form->isValid());
    }

    private function createForm(array $formOptions): FormInterface
    {
        return self::getContainer()->get('form.factory.custom')
            ->createBuilder(FormType::class, null, $formOptions)
            ->add('email')
            ->getForm();
    }
}
