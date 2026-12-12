<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider;

/**
 * Keeps the time a form was rendered in a signed token that travels in a
 * hidden field, so no session is needed.
 */
class SignedTimeTokenProvider
{
    private string $secret;

    public function __construct(?string $secret)
    {
        $this->secret = (string) $secret;
    }

    public function createToken(string $formName): string
    {
        // Rounded down, so a token is never dated in the future
        $time = (string) (int) floor(microtime(true) * 1000);

        return $time.'.'.$this->sign($formName, $time);
    }

    /**
     * @param mixed $token The submitted value
     */
    public function isTokenValid($token, string $formName, array $options): bool
    {
        if (!\is_string($token)) {
            return false;
        }

        $parts = explode('.', $token);

        if (2 !== \count($parts) || !ctype_digit($parts[0])) {
            return false;
        }

        [$time, $signature] = $parts;

        if (!hash_equals($this->sign($formName, $time), $signature)) {
            return false;
        }

        $elapsed = microtime(true) * 1000 - (float) $time;

        if (null !== $options['min'] && $elapsed < $options['min'] * 1000) {
            return false;
        }

        if (null !== $options['max'] && $elapsed >= $options['max'] * 1000) {
            return false;
        }

        return true;
    }

    private function sign(string $formName, string $time): string
    {
        if ('' === $this->secret) {
            throw new \LogicException('A non-empty secret is required to sign the timed spam field. Set "framework.secret" or "isometriks_spam.timed.secret".');
        }

        return hash_hmac('sha256', $formName.'|'.$time, $this->secret);
    }
}
