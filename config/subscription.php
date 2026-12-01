<?php

$monthlyPrice = 49000;
$annualPrice = 490000;
$monthlyMonths = 1;
$annualMonths = 12;
$monthlyPremiumLimit = 2;
$annualSavings = ($monthlyPrice * 12) - $annualPrice;
$annualEquivalentMonths = (int) round($annualPrice / $monthlyPrice);
$annualMonthlyEquivalent = (int) (round(($annualPrice / $annualMonths) / 100) * 100);
$freeMonths = (int) round($annualSavings / $monthlyPrice);

return [
    'plans' => [
        'bulanan' => [
            'label' => 'Paket Bulanan',
            'price' => $monthlyPrice,
            'months' => $monthlyMonths,
            'premium_limit' => $monthlyPremiumLimit,
            'badge' => null,
            'monthly_equivalent' => null,
            'benefits' => [
                ['text' => "Akses pelatihan premium selama {$monthlyMonths} bulan", 'included' => true],
                ['text' => "Maksimal {$monthlyPremiumLimit} pelatihan premium selama masa langganan", 'included' => true],
                ['text' => 'Sertifikat digital untuk pelatihan yang diselesaikan', 'included' => true],
                ['text' => "Hemat {$freeMonths} bulan (setara {$annualEquivalentMonths} bulan)", 'included' => false],
            ],
        ],
        'tahunan' => [
            'label' => 'Paket Tahunan',
            'price' => $annualPrice,
            'months' => $annualMonths,
            'premium_limit' => null,
            'badge' => 'Paling hemat',
            'monthly_equivalent' => $annualMonthlyEquivalent,
            'benefits' => [
                ['text' => "Akses pelatihan premium selama {$annualMonths} bulan", 'included' => true],
                ['text' => 'Pelatihan premium tanpa batas jumlah', 'included' => true],
                ['text' => 'Sertifikat digital untuk pelatihan yang diselesaikan', 'included' => true],
                ['text' => 'Hemat '.\App\Support\Rupiah::format($annualSavings).", setara {$annualEquivalentMonths} bulan (gratis {$freeMonths} bulan)", 'included' => true],
            ],
        ],
    ],
];
