<?php

namespace Isometriks\Bundle\SpamBundle\Tests;

use Isometriks\Bundle\SpamBundle\Tests\fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;

/**
 * How the honeypot is rendered, and forms with several honeypot fields.
 */
class HoneyPotFieldsTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        TestKernel::$bundleConfig = [];
    }

    public function testDefaultFieldIsRendered(): void
    {
        $view = $this->createForm(['honeypot' => true])->createView();

        $this->assertArrayHasKey('email_address', $view->children);
        $this->assertSame([
            'aria-hidden' => 'true',
            'aria-label' => 'email_address',
            'autocomplete' => 'off',
            'tabindex' => '-1',
            'style' => 'display:none',
        ], $view->children['email_address']->vars['attr']);
    }

    public function testCustomStyle(): void
    {
        $style = 'position:absolute;left:-9999px';
        $view = $this->createForm(['honeypot' => true, 'honeypot_style' => $style])->createView();

        $this->assertSame($style, $view->children['email_address']->vars['attr']['style']);
    }

    public function testClassReplacesStyle(): void
    {
        $view = $this->createForm(['honeypot' => true, 'honeypot_use_class' => true, 'honeypot_hide_class' => 'd-none'])->createView();

        $attr = $view->children['email_address']->vars['attr'];
        $this->assertSame('d-none', $attr['class']);
        $this->assertArrayNotHasKey('style', $attr);
    }

    public function testSeveralFieldsAreRendered(): void
    {
        $view = $this->createForm(['honeypot' => true, 'honeypot_field' => ['email_address', 'website']])->createView();

        $this->assertArrayHasKey('email_address', $view->children);
        $this->assertArrayHasKey('website', $view->children);
        $this->assertSame('email_address', $view->children['email_address']->vars['attr']['aria-label']);
        $this->assertSame('website', $view->children['website']->vars['attr']['aria-label']);
    }

    public function testFieldNameAlreadyInTheFormIsRefused(): void
    {
        $form = $this->createForm(['honeypot' => true, 'honeypot_field' => ['email_address', 'email']]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Honeypot field "email" is already in use.');

        $form->createView();
    }

    /**
     * @dataProvider provideSeveralFields
     */
    public function testSeveralFields(array $data, bool $expectedValid): void
    {
        $form = $this->createForm(['honeypot' => true, 'honeypot_field' => ['email_address', 'website']]);
        $form->submit($data);

        $this->assertSame($expectedValid, $form->isValid());
        $this->assertCount($expectedValid ? 0 : 1, $form->getErrors());
        $this->assertSame([], $form->getExtraData());
    }

    public function provideSeveralFields()
    {
        return [
            'all_empty' => [['email' => 'foo@email.com', 'email_address' => '', 'website' => ''], true],
            'first_filled' => [['email' => 'foo@email.com', 'email_address' => 'bot@spam.example', 'website' => ''], false],
            'second_filled' => [['email' => 'foo@email.com', 'email_address' => '', 'website' => 'spam.example'], false],
            'both_filled' => [['email' => 'foo@email.com', 'email_address' => 'bot@spam.example', 'website' => 'spam.example'], false],
            'second_missing' => [['email' => 'foo@email.com', 'email_address' => ''], false],
        ];
    }

    public function testSeveralFieldsFromBundleConfig(): void
    {
        TestKernel::$bundleConfig = ['honeypot' => ['field' => ['nickname', 'website'], 'global' => true, 'style' => 'opacity:0']];

        $form = $this->createForm([]);
        $view = $form->createView();

        $this->assertArrayHasKey('nickname', $view->children);
        $this->assertArrayHasKey('website', $view->children);
        $this->assertSame('opacity:0', $view->children['nickname']->vars['attr']['style']);

        $form->submit(['email' => 'foo@email.com', 'nickname' => '', 'website' => 'spam.example']);
        $this->assertFalse($form->isValid());
    }

    public function testSingleFieldFromBundleConfig(): void
    {
        TestKernel::$bundleConfig = ['honeypot' => ['field' => 'nickname', 'global' => true]];

        $form = $this->createForm([]);

        $this->assertSame('nickname', $form->getConfig()->getOption('honeypot_field'));

        $form->submit(['email' => 'foo@email.com', 'nickname' => '']);
        $this->assertTrue($form->isValid());
    }

    private function createForm(array $formOptions): FormInterface
    {
        return self::getContainer()->get('form.factory.custom')
            ->createBuilder(FormType::class, null, $formOptions)
            ->add('email')
            ->getForm();
    }
}
