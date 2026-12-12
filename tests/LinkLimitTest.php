<?php

namespace Isometriks\Bundle\SpamBundle\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;

class LinkLimitTest extends KernelTestCase
{
    /**
     * @dataProvider provideValidationShouldPass
     */
    public function testValidationShouldPass(string $message, array $formOptions): void
    {
        $form = $this->createBuilder($formOptions)->add('message')->getForm();
        $form->submit(['message' => $message]);

        $this->assertTrue($form->isValid());
        $this->assertCount(0, $form->getErrors());
    }

    public function provideValidationShouldPass()
    {
        return [
            'link_limit_off' => [
                'Visit http://spam.example and https://more-spam.example',
                ['link_limit' => false],
            ],
            'no_links' => [
                'Hello, I have a question about my order. Thanks.',
                ['link_limit' => true],
            ],
            'not_a_link' => [
                'Is version 2.0 out? e.g. the one from example.com',
                ['link_limit' => true],
            ],
            'one_link_allowed' => [
                'My site is https://example.com/about',
                ['link_limit' => true, 'link_limit_max' => 1],
            ],
            'same_link_repeated' => [
                'See https://example.com and again https://example.com.',
                ['link_limit' => true, 'link_limit_max' => 1],
            ],
            'same_link_as_markup_and_text' => [
                '<a href="http://www.example.com/">www.example.com</a> [url=http://example.com]example[/url]',
                ['link_limit' => true, 'link_limit_max' => 1],
            ],
        ];
    }

    /**
     * @dataProvider provideValidationShouldFail
     */
    public function testValidationShouldFail(string $message, array $formOptions, string $expectedMessage = 'Your message contains too many links'): void
    {
        $form = $this->createBuilder($formOptions)->add('message')->getForm();
        $form->submit(['message' => $message]);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors());
        $this->assertEquals($expectedMessage, $form->getErrors()->offsetGet(0)->getMessage());
    }

    public function provideValidationShouldFail()
    {
        return [
            'http_link' => [
                'Cheap watches at http://spam.example/buy',
                ['link_limit' => true],
            ],
            'https_link_uppercase' => [
                'Cheap watches at HTTPS://SPAM.EXAMPLE',
                ['link_limit' => true],
            ],
            'www_link' => [
                'Cheap watches at www.spam.example',
                ['link_limit' => true],
            ],
            'html_link' => [
                'Cheap <a href="https://spam.example">watches</a>',
                ['link_limit' => true],
            ],
            'bbcode_link' => [
                'Cheap [url=https://spam.example]watches[/url]',
                ['link_limit' => true],
            ],
            'two_links_one_allowed' => [
                'https://one.example and https://two.example',
                ['link_limit' => true, 'link_limit_max' => 1],
            ],
            'custom_message' => [
                'http://spam.example',
                ['link_limit' => true, 'link_limit_message' => 'No links please'],
                'No links please',
            ],
        ];
    }

    public function testLinksAreCountedAcrossFieldsAndNestedForms(): void
    {
        $builder = $this->createBuilder(['link_limit' => true, 'link_limit_max' => 1])->add('message');
        $builder->add($builder->create('details', FormType::class)->add('notes'));
        $form = $builder->getForm();

        $form->submit([
            'message' => 'https://one.example',
            'details' => ['notes' => 'https://two.example'],
        ]);

        $this->assertFalse($form->isValid());
    }

    public function testUrlFieldsAreNotCounted(): void
    {
        $form = $this->createBuilder(['link_limit' => true])
            ->add('message')
            ->add('website', UrlType::class)
            ->getForm();

        $form->submit(['message' => 'Hello', 'website' => 'https://example.com']);

        $this->assertTrue($form->isValid());
        $this->assertSame('https://example.com', $form->get('website')->getData());
    }

    public function testLinkInOtherFieldStillFailsNextToUrlField(): void
    {
        $form = $this->createBuilder(['link_limit' => true])
            ->add('message')
            ->add('website', UrlType::class)
            ->getForm();

        $form->submit(['message' => 'http://spam.example', 'website' => 'https://example.com']);

        $this->assertFalse($form->isValid());
    }

    private function createBuilder(array $formOptions): FormBuilderInterface
    {
        return self::getContainer()->get('form.factory.custom')->createBuilder(FormType::class, null, $formOptions);
    }
}
