<?php

// Phase one uses the fake gateway only. Paystack is added in phase two.
// Online giving stays off until FEATURE_DONATIONS=true (config/features.php).
return [
    'gateway' => 'fake',
    'currency' => 'NGN',

    // Smallest gift accepted, in kobo (10000 = ₦100). A guard against typing mistakes, not a policy.
    'min_amount' => 10000,

    // Signs the fake gateway's pretend webhooks. Not a real key.
    'fake_secret' => 'fake-webhook-secret',
];
