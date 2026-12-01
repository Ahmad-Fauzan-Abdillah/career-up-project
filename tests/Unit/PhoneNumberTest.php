<?php

namespace Tests\Unit;

use App\Models\Application;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PhoneNumberTest extends TestCase
{
    public function test_common_indonesian_phone_formats_are_normalized(): void
    {
        foreach ([
            '0813-3504-4009',
            '+62 813-3504-4009',
            '813-3504-4009',
        ] as $phone) {
            $this->assertSame('81335044009', PhoneNumber::national($phone));
            $this->assertSame('6281335044009', PhoneNumber::normalize($phone));
            $this->assertSame('6281335044009', (new User(['phone' => $phone]))->getAttributes()['phone']);
            $this->assertSame('6281335044009', (new Application(['phone' => $phone]))->getAttributes()['phone']);
        }
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $validator = Validator::make(
            ['phone' => PhoneNumber::national('123')],
            ['phone' => ['required', 'regex:'.PhoneNumber::VALIDATION_PATTERN]],
        );

        $this->assertFalse($validator->passes());
    }

    public function test_legacy_phone_is_formatted_for_display_without_changing_its_stored_value(): void
    {
        $user = new User;
        $user->setRawAttributes(['phone' => '081335044009'], true);

        $this->assertSame('+62 813-3504-4009', $user->phone_display);
        $this->assertSame('081335044009', $user->getRawOriginal('phone'));
    }
}
