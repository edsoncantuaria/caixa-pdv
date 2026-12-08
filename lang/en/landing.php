<?php

return [
    'meta' => [
        'title' => 'Point Of Sale (P.O.S.): a counter POS for small shops and sole traders',
        'description' => 'Ring up sales at the counter, take Pix, cash and card, issue receipts and check the till with the difference on screen. Open source, runs in the browser and installs as an app.',
    ],

    'common' => [
        'skip' => 'Skip to content',
        'nav_label' => 'Page sections',
        'rail_title' => 'Daily tape',
        'login' => 'Sign in',
        'register' => 'Create my store',
        'register_short' => 'Create store',
        'theme' => 'Toggle light and dark theme',
        'lang_label' => 'PT, versão em português',
        'lang_code' => 'PT',
        'lang_url' => '/',
        'home' => 'Point Of Sale, home page',
        'real_screen' => 'Real screenshot of the system, with sample data.',
    ],

    'nav' => [
        'vende' => 'Sell',
        'cobra' => 'Charge',
        'emite' => 'Receipt',
        'fecha' => 'Close',
        'estoque' => 'Stock',
        'conecta' => 'Connect',
        'limites' => 'Limits',
    ],

    'hero' => [
        'kicker' => 'A POS for corner shops, sole traders (MEI), market stalls, barbers and studios in Brazil',
        'title_1' => 'Ring up the sale.',
        'title_2' => 'Check the till on the spot.',
        'cta_cash' => 'Open the register',
        'lead' => 'Open the shift with the change float, sell by keyboard or touch, take Pix, cash and card in the same sale, and close the day seeing the difference on screen.',
        'cta_secondary' => 'See how charging works',
        'note' => 'Open source (MIT license). Runs in the browser, installs as an app and keeps sales when the internet drops.',
        'img_alt' => 'Point Of Sale quick sale screen: product catalog with search by name or barcode and the cart with the total and the Charge button',
        'caption' => 'Quick sale. Sample store, till #2 open.',
        'points' => [
            ['key' => 'F2', 'title' => 'Search or barcode', 'text' => 'Type the name, use a USB scanner or the phone camera.'],
            ['key' => 'F6', 'title' => 'A quiet cart', 'text' => 'Quantity with plus and minus; discount and customer only when you need them.'],
            ['key' => 'F4', 'title' => 'One button: charge', 'text' => 'The total is large and the button already carries the amount.'],
        ],
        'mobile_title' => 'On the phone, at the market',
        'mobile_text' => 'The same sale fits in your pocket. The app installs on the home screen and, offline, sales wait in a queue on the device and sync without duplicates when the connection returns.',
        'mobile_alt' => 'Quick sale screen on a phone, with search, categories, products in two columns and the charge bar',
    ],

    'cobra' => [
        'title' => 'Pix, cash and card in the same sale.',
        'text' => 'Enter each partial payment, see how much is left and the change to hand back before confirming. Quick banknote values and a number pad for a busy counter.',
        'img_alt' => 'Payment dialog: Pix, cash, debit, credit, voucher and other, payments entered and change due',
        'pix_title' => 'Pix with a QR on screen',
        'pix_text' => 'The system generates the static BR Code and its QR. You confirm receipt in your own bank app. There is no automatic confirmation.',
        'pix_alt' => 'Pix payment dialog with amount, QR code, copy-and-paste code and the Copy code and Confirm received buttons',
    ],

    'emite' => [
        'title' => 'A receipt on the spot, in the format the customer wants.',
        'text' => 'Every sale produces a receipt. Reprints are logged.',
        'list' => [
            'Thermal, 58 or 80 mm',
            'A4 PDF',
            'Public link, no login, ready to send on WhatsApp',
        ],
        'img_alt' => '80 mm thermal receipt with items, subtotal, total, payment methods and the notice Internal sales receipt, not a tax document',
        'notice_title' => 'Internal receipt',
        'notice_text' => 'Every receipt states it is not a tax document. The system does not issue NFC-e, SAT or NF-e.',
    ],

    'fecha' => [
        'title' => 'Close the shift with the difference on screen.',
        'text' => 'You count what is in the drawer, the system shows the expected amount and the difference per payment method. If it does not match, a note is required. Once closed, the shift is locked in the history.',
        'steps' => [
            ['title' => 'Open', 'text' => 'Change float and the shift operator.'],
            ['title' => 'Move cash', 'text' => 'Cash out and cash in always carry a reason.'],
            ['title' => 'Count', 'text' => 'Counted against expected, method by method, with a banknote and coin calculator.'],
            ['title' => 'Close', 'text' => 'A note for the difference and a history that cannot be edited.'],
        ],
        'conf_alt' => 'Count screen: expected, counted and difference per payment method, with a R$ 4.00 shortfall in cash',
        'tape_alt' => 'Shift closing tape with opening float, sales, count per payment method, total difference and note',
        'example' => 'Sample shift, with made-up values.',
    ],

    'estoque' => [
        'title' => 'Stock goes down by itself and warns you before it runs out.',
        'text' => 'Each sale deducts from stock and cancelling the sale puts it back. Set a minimum per product and see everything that is low in one list.',
        'img_alt' => 'Stock list with products, code, price, level bar, quantity, minimum and a Low tag',
        'adjust_title' => 'In, out or stocktake',
        'adjust_text' => 'Goods arrived? Log the entry right from the list. Counted the shelf? Do a stocktake. Import and export everything as CSV.',
        'adjust_alt' => 'Adjust stock dialog with the types In, Out and Stocktake and the quantity field',
    ],

    'conecta' => [
        'title' => 'Works on its own. Connects when you grow.',
        'text' => 'Everything the counter does also exists as an API. Scoped tokens, idempotency by header and webhooks signed with HMAC-SHA256, with retries and a delivery log.',
        'rows' => [
            ['k' => 'Printer', 'v' => 'Browser printing to any system printer, or an ESC/POS driver for 58 and 80 mm with cash drawer kick.'],
            ['k' => 'Scanner', 'v' => 'USB scanner (acts as a keyboard) or the phone camera.'],
            ['k' => 'Events', 'v' => 'sale.created, sale.cancelled, cash.closed and stock.low, by webhook.'],
            ['k' => 'ERP and tax', 'v' => 'Documented extension points. No ERP or tax issuer integration comes ready.'],
        ],
        'docs' => 'API v1 documentation',
        'webhook_label' => 'Webhook, X-POS-Signature header',
    ],

    'limites' => [
        'title' => 'What it does not do.',
        'text' => 'Better to know before you create an account.',
        'rows' => [
            ['k' => 'Tax documents', 'v' => 'Does not issue NFC-e, SAT or NF-e. The receipt is an internal record. If you need a tax invoice, use a separate issuer.'],
            ['k' => 'Pix', 'v' => 'Generates the QR of a static BR Code. It does not confirm payment by itself: you check your bank app.'],
            ['k' => 'Printer and drawer', 'v' => 'The ESC/POS driver generates the real commands and has automated tests, but has not yet been validated on a physical printer or drawer. Test it on your own equipment before relying on it.'],
            ['k' => 'App language', 'v' => 'After sign-in, the system interface is in Brazilian Portuguese, in Brazilian reais.'],
        ],
        'own_title' => 'Your data is yours',
        'own_text' => 'Import products by CSV, export sales and stock as CSV or PDF, download everything as JSON, back up the database and delete the account whenever you want.',
    ],

    'demo' => [
        'title' => 'Sample sale · tap and watch the total rise',
        'foot' => 'That is how selling feels: one tap, the total answers.',
        'reset' => 'Reset',
        'chips' => [
            ['id' => 1, 'name' => 'Filtered coffee', 'price' => 'R$ 6,50'],
            ['id' => 6, 'name' => 'Cheese bread', 'price' => 'R$ 7,00'],
            ['id' => 11, 'name' => 'Brigadeiro', 'price' => 'R$ 4,50'],
        ],
    ],

    'quick' => [
        'como' => 'How it works',
        'como_sub' => 'What it does — in 4 lines',
        'fechar' => 'Close the till',
        'fechar_sub' => 'Counting with the difference on screen',
        'estoque' => 'Stock',
        'estoque_sub' => 'Deducts itself at every sale',
        'planos' => 'Pricing',
        'planos_sub' => 'No invented price',
    ],

    'como' => [
        'title' => 'How it works',
        'lines' => [
            ['key' => 'Charge', 'text' => 'Pix, cash and card in the same sale, with change on screen.', 'label' => 'See the sale'],
            ['key' => 'Receipt', 'text' => '58/80 mm thermal receipt, A4 PDF and a WhatsApp link.', 'label' => 'See a receipt'],
            ['key' => 'Close', 'text' => 'Count the drawer and the difference shows up at once.', 'label' => 'See the closing'],
            ['key' => 'Stock', 'text' => 'Sales deduct stock by themselves and warn what is running out.', 'label' => 'See the stock'],
        ],
    ],

    'cta' => [
        'title' => 'Open the till today.',
        'lines' => [
            ['k' => 'Step 1', 'v' => 'Create the owner account'],
            ['k' => 'Step 2', 'v' => 'Add the first product'],
            ['k' => 'Step 3', 'v' => 'Enter the change float'],
        ],
        'total_k' => 'First sale',
        'total_v' => 'today',
        'note' => 'The first-steps guide takes you from one step to the next.',
    ],

    'planos' => [
        'title' => 'How to get it',
        'text' => 'P.O.S. is in pilot. No public price is made up here: pricing and format (self-hosted use, setup, adjustments) are agreed on request.',
        'primary' => 'Talk to Edson',
        'secondary' => 'Try the demo',
        'note' => 'Plan config in site/config.json (no published price).',
    ],

    'footer' => [
        'text' => 'The screens on this page are real screenshots of the system with sample data.',
        'license' => 'Open source, MIT license.',
        'by' => 'by',
    ],
];
