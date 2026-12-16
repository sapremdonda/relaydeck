<?php

use App\Support\Money;

test('rupees use lakh grouping and drop empty paise', function (int $paise, string $expected) {
    expect(Money::format($paise, 'INR'))->toBe($expected);
})->with([
    [99900, '₹999'],
    [149900, '₹1,499'],
    [123456789, '₹12,34,567.89'],
    [50, '₹0.50'],
]);

test('other currencies use western grouping', function () {
    expect(Money::format(123456789, 'USD'))->toBe('$1,234,567.89')
        ->and(Money::format(1000, 'JPY'))->toBe('JPY 10');
});
