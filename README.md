# Symfony SpamBundle

Please feel free to send pull requests. I would like to incorporate a bunch of
spam methods into this project.

### Requirements

* PHP 7.4 or newer
* Symfony 5.4, 6.x, 7.x or 8.x

### Installation

Install via Composer:

```shell
$ composer require isometriks/spam-bundle
```

If you're not using Symfony Flex, add the bundle to your `config/bundles.php` file:

```php
// config/bundles.php

return [
    // ...
    Isometriks\Bundle\SpamBundle\IsometriksSpamBundle::class => ['all' => true],
];
```

Currently we have:

### Timed Spam Prevention

Requires forms to be sent after a certain amount of time. Most bots won't wait
to submit your forms, so requiring an amount of time between render and submit
can help deter these bots.

*A side affect of this spam prevention is that you won't be able to refresh
a page to resubmit data UNLESS the view is rendered again `$form->createView()`
This is because the event listener removes the start time of the form and
when it can't find it, will cause the form to be invalid. You could set your
min time to 0 to just make use of this feature*

*Also note that this spam protection will also apply this limit to forms that
are not filled in correctly and need to be resubmitted. A high minimum time 
could affect those users who only need to fix one field quickly*

Configuration:

```YAML
# config/packages/isometriks_spam.yaml

# Copying this config is not necessary. These are defaults, only copy 
# what you'd like to change. 
isometriks_spam:
    timed:
        min: 7 # seconds
        max: 3600
        global: false
        # message also takes translator strings.
        message: You're doing that too quickly.
```

Usage:

```php
$this->createForm(MyType:class, null, [
    'timed_spam' => true, // Just this line is required to enable this feature, the rest is to override settings
    'timed_spam_min' => 3,
    'timed_spam_max' => 40,
    'timed_spam_message' => 'Please wait 3 seconds before submitting',
]);
```

Or

```php
public function configureOptions(OptionsResolver $resolver)
{
    $resolver->setDefaults([
        'timed_spam' => true,
        // ...
    ]);
}
```

#### Without a session

By default the time a form was rendered is kept in the session, so every
visitor who sees a protected form gets a session. To avoid that (for example
on cached pages), keep the time in a signed hidden field instead:

```yaml
isometriks_spam:
    timed:
        storage: field   # default: session
        field: form_time # name of the hidden field
        # Used to sign the field. Defaults to the framework secret (APP_SECRET)
        # and must not be empty.
        secret: '%kernel.secret%'
```

The usage on the form stays the same. The field name can be changed per form
with the `timed_spam_field` option. Two things differ from session storage:

* The hidden field has to be rendered. It is when you use `form(form)`,
  `form_end(form)` or `form_rest(form)`.
* A token can be submitted more than once until `max` seconds have passed,
  so keep a `max` when you use this storage.

### Honeypot Spam Prevention

A honeypot is a way to trick bots into filling out a field that should not
be filled out. It is hidden and can be named something usual so that any
bots / crawlers will think it is a real field.

If the field is filled out, then the form is invalid. You can optionally
choose to use a class name to hide the form element as well in case the
bot tries to check the style attribute.

```yml
# Copying this config is not necessary. These are defaults, only copy 
# what you'd like to change. 
isometriks_spam:
    honeypot:
        field: email_address
        use_class: false
        hide_class: hidden
        style: 'display:none' # inline style used when use_class is false
        global: false
        message: Form fields are invalid
```

Usage:

```php
// Only honeypot = true is required to enable, the rest are to override settings
$this->createForm(MyType::class, null, [
    'honeypot' => true,
    'honeypot_field' => 'email_address',
    'honeypot_use_class' => false,
    'honeypot_hide_class' => 'hidden',
    'honeypot_style' => 'display:none',
    'honeypot_message' => 'Form fields are invalid',
]);
```

Or

```php
public function configureOptions(OptionsResolver $resolver)
{
    $resolver->setDefaults([
        'honeypot' => true,
        // ...
    ]);
}
```

#### Several honeypot fields, or a different way to hide them

Some bots skip fields hidden with `display:none`. You can add more than one
honeypot field by giving a list of names, and change the inline style that
hides them:

```yaml
isometriks_spam:
    honeypot:
        field: [email_address, website]
        style: 'position:absolute;left:-9999px'
```

Or per form with `'honeypot_field' => ['email_address', 'website']` and
`'honeypot_style' => '...'`. The form is invalid if any of the fields is
filled in or missing.

*A field that is moved off screen instead of hidden can be filled in by a
browser's autofill, which would block a real visitor. If you do this, pick
field names a browser will not recognise.*

### Link Limit

Most contact form spam is there to post links. This rejects a submission that
contains more links than you allow. It is not on by default: enable it per
form, or for every form with `global: true`.

```yaml
# Copying this config is not necessary. These are defaults, only copy
# what you'd like to change.
isometriks_spam:
    link_limit:
        max: 0 # how many different links a submission may contain
        global: false
        message: Your message contains too many links
```

Usage:

```php
// Only link_limit = true is required to enable, the rest are to override settings
$this->createForm(MyType::class, null, [
    'link_limit' => true,
    'link_limit_max' => 1,
    'link_limit_message' => 'Please do not post links',
]);
```

A link is anything starting with `http://`, `https://`, `ftp://` or `www.`,
which also covers `<a href="...">` and `[url=...]` markup. All submitted
fields are checked together, the same address counts once however often it is
repeated, and `UrlType` fields are not counted.

### JavaScript Check

Many bots post forms without running JavaScript. This adds an empty hidden
field which a small inline script fills in as soon as the visitor types in,
clicks or submits the form. If it arrives empty the form is invalid.

**Visitors with JavaScript turned off can not submit a form that uses this.**

```yaml
# Copying this config is not necessary. These are defaults, only copy
# what you'd like to change.
isometriks_spam:
    js_check:
        field: js_check
        global: false
        message: Please enable JavaScript to submit this form
```

Usage:

```php
// Only js_check = true is required to enable, the rest are to override settings
$this->createForm(MyType::class, null, [
    'js_check' => true,
    'js_check_field' => 'js_check',
    'js_check_message' => 'Please enable JavaScript to submit this form',
]);
```

The script is added as event attributes (`onkeydown` and so on) on the form,
so the form has to be rendered with `form_start(form)` / `form(form)`, or with
`form_widget(form)` inside your own `<form>` tag. Two limits to know about:

* A Content Security Policy that forbids inline event handlers blocks it.
* If you submit the form from your own JavaScript without the visitor
  touching it, copy the field's `data-token` attribute into its value first.

### Rate Limit

Limits how many times one IP address can submit a form in a period of time.
Each form name has its own counter, and every submission counts, valid or not.

This needs the RateLimiter component:

```shell
$ composer require symfony/rate-limiter
```

```yaml
# Copying this config is not necessary. These are defaults, only copy
# what you'd like to change.
isometriks_spam:
    rate_limit:
        limit: 5
        interval: 10 minutes
        global: false
        message: Too many submissions, please try again later
```

Usage:

```php
// Only rate_limit = true is required to enable
$this->createForm(MyType::class, null, [
    'rate_limit' => true,
    'rate_limit_message' => 'Too many submissions, please try again later',
]);
```

The counters are kept in the `cache.app` pool. If your app is behind a proxy
or load balancer, configure
[trusted proxies](https://symfony.com/doc/current/deployment/proxies.html),
otherwise every visitor appears to come from the proxy's address and shares
one limit.

### Twig Form Error Message Rendering

Form errors come from the form itself, so if you want to display the errors
you'll need to make sure this is in your template.

```twig
{% if form.vars.errors is not empty %}
    {{ form_errors(form) }}
{% endif %}
```
