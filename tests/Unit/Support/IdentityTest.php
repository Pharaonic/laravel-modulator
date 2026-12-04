<?php

declare(strict_types=1);

use Pharaonic\Laravel\Modulator\Support\Identity;

test('it accepts studly identities', function (string $id) {
    $this->assertTrue(Identity::isValid($id));
    $this->assertSame($id, Identity::assert($id));
})->with([
    'single' => ['Shop'],
    'nested' => ['Commerce/Checkout'],
    'deep' => ['Commerce/Checkout/Payments/Stripe'],
    'digits' => ['Shop2'],
]);

test('it rejects traversal and invalid names', function (string $id) {
    $this->assertFalse(Identity::isValid($id));

    $this->expectException(InvalidArgumentException::class);
    Identity::assert($id);
})->with([
    'empty' => [''],
    'parent traversal' => ['..'],
    'nested traversal' => ['Shop/../..'],
    'absolute' => ['/etc'],
    'windows absolute' => ['C:\\Windows'],
    'backslash' => ['Shop\\Orders'],
    'trailing slash' => ['Shop/'],
    'double slash' => ['Shop//Orders'],
    'lowercase' => ['shop'],
    'option injection' => ['Shop --force'],
    'shell injection' => ['Shop;rm -rf /'],
    'reserved segment' => ['Shop/Modules/Orders'],
    'too deep' => [implode('/', array_fill(0, Identity::MAX_DEPTH + 1, 'A'))],
]);

test('it keeps the 1x slug algorithm', function () {
    $this->assertSame('shop', Identity::slug('Shop'));
    $this->assertSame('order-items', Identity::slug('OrderItems'));
    $this->assertSame('commerce-checkout', Identity::slug('Commerce/Checkout'));
});

test('it lists ancestors nearest first', function () {
    $this->assertSame(['A/B', 'A'], Identity::ancestors('A/B/C'));
    $this->assertSame([], Identity::ancestors('A'));
    $this->assertSame('A\\B\\C', Identity::namespace('A/B/C'));
    $this->assertSame('C', Identity::name('A/B/C'));
});
