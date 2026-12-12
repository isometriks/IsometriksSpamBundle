<?php

namespace Isometriks\Bundle\SpamBundle\Tests;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeRateLimitExtension;
use Isometriks\Bundle\SpamBundle\Tests\fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class RateLimitTest extends KernelTestCase
{
    private string $ip;

    protected function setUp(): void
    {
        TestKernel::$bundleConfig = ['rate_limit' => ['limit' => 2, 'interval' => '1 minute']];

        // A fresh address per test, so tests never share a counter
        $this->ip = '10.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(1, 254);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        TestKernel::$bundleConfig = [];
    }

    public function testSubmissionsOverTheLimitFail(): void
    {
        $this->setClientIp($this->ip);

        $this->assertTrue($this->submit(['rate_limit' => true])->isValid());
        $this->assertTrue($this->submit(['rate_limit' => true])->isValid());

        $form = $this->submit(['rate_limit' => true]);
        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors());
        $this->assertEquals('Too many submissions, please try again later', $form->getErrors()->offsetGet(0)->getMessage());
    }

    public function testCustomMessage(): void
    {
        $this->setClientIp($this->ip);
        $options = ['rate_limit' => true, 'rate_limit_message' => 'Slow down'];

        $this->submit($options);
        $this->submit($options);

        $this->assertEquals('Slow down', $this->submit($options)->getErrors()->offsetGet(0)->getMessage());
    }

    public function testEachAddressHasItsOwnLimit(): void
    {
        $this->setClientIp($this->ip);
        $this->submit(['rate_limit' => true]);
        $this->submit(['rate_limit' => true]);
        $this->assertFalse($this->submit(['rate_limit' => true])->isValid());

        $this->setClientIp('192.0.2.'.random_int(1, 254));
        $this->assertTrue($this->submit(['rate_limit' => true])->isValid());
    }

    public function testEachFormHasItsOwnLimit(): void
    {
        $this->setClientIp($this->ip);
        $this->submit(['rate_limit' => true]);
        $this->submit(['rate_limit' => true]);
        $this->assertFalse($this->submit(['rate_limit' => true])->isValid());

        $this->assertTrue($this->submit(['rate_limit' => true], 'newsletter')->isValid());
    }

    public function testFormsWithoutTheOptionAreNotLimited(): void
    {
        $this->setClientIp($this->ip);

        for ($i = 0; $i < 5; ++$i) {
            $this->assertTrue($this->submit(['rate_limit' => false])->isValid());
        }
    }

    public function testNothingIsLimitedWithoutARequest(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->assertTrue($this->submit(['rate_limit' => true])->isValid());
        }
    }

    public function testOptionExplainsTheMissingComponent(): void
    {
        // What the bundle registers when symfony/rate-limiter is not installed
        $extension = new FormTypeRateLimitExtension(null, new RequestStack(), null, 'validators', [
            'global' => false,
            'message' => 'Too many submissions, please try again later',
        ]);

        $extension->buildForm($this->createMock(FormBuilderInterface::class), ['rate_limit' => false]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('composer require symfony/rate-limiter');

        $extension->buildForm($this->createMock(FormBuilderInterface::class), ['rate_limit' => true]);
    }

    private function setClientIp(string $ip): void
    {
        $requestStack = self::getContainer()->get('request_stack');

        while (null !== $requestStack->pop()) {
        }

        $requestStack->push(Request::create('/', 'POST', [], [], [], ['REMOTE_ADDR' => $ip]));
    }

    private function submit(array $formOptions, string $name = 'contact'): FormInterface
    {
        $form = self::getContainer()->get('form.factory.custom')
            ->createNamedBuilder($name, FormType::class, null, $formOptions)
            ->add('email')
            ->getForm();

        $form->submit(['email' => 'foo@email.com']);

        return $form;
    }
}
