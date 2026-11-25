<?php

return [
    /*
     * VAT (PPN) rate in percent. Since 2025 most goods use 12% x DPP 11/12, which is effectively 11%.
     * Selling prices are treated as VAT-inclusive; the receipt never shows the tax.
     */
    'ppn_rate' => (int) env('POS_PPN_RATE', 11),

    /*
     * Discount choices offered in dropdowns, in basis points (2500 = 25%). Any other value
     * can still be typed in ("Isi sendiri").
     */
    'discounts' => [
        'general' => [0, 2500, 3000, 3500],
        'customer' => [4000, 4200, 4500],
    ],

    /*
     * The "Bulatkan" button rounds unit prices up to a multiple of this amount.
     */
    'rounding' => 1000,
];
