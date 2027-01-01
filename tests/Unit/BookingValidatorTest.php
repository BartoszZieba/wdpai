<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Tutor;
use App\Validation\BookingValidator;
use PHPUnit\Framework\TestCase;

final class BookingValidatorTest extends TestCase
{
    private function tutor(): Tutor
    {
        return new Tutor(
            id: 1,
            name: 'Michał K.',
            initials: 'MK',
            headline: 'Korepetytor',
            level: 'Rozszerzenie',
            price: 110,
            rating: 4.9,
            reviewsCount: 23,
            lessons: 120,
            experience: 5,
            nextSlot: 'czw. 29.10 18:00',
            bio: 'Bio',
            education: 'Studia matematyczne',
            status: 'active',
            topics: ['Geometria analityczna'],
            slots: ['czw. 29.10 18:00'],
            reviews: [],
        );
    }

    public function testNormalizeTrimsStringsAndConsent(): void
    {
        $validator = new BookingValidator();

        $this->assertSame([
            'name' => 'Ola Nowak',
            'email' => 'ola@example.com',
            'slot' => 'czw. 29.10 18:00',
            'note' => 'Wektory',
            'consent' => '1',
        ], $validator->normalize([
            'name' => '  Ola Nowak ',
            'email' => ' ola@example.com ',
            'slot' => 'czw. 29.10 18:00',
            'note' => ' Wektory ',
            'consent' => '1',
        ]));
    }

    public function testValidDataPasses(): void
    {
        $validator = new BookingValidator();
        $data = [
            'name' => 'Ola Nowak',
            'email' => 'ola@example.com',
            'slot' => 'czw. 29.10 18:00',
            'note' => 'Mam problem z wektorami.',
            'consent' => '1',
        ];

        $this->assertSame([], $validator->validate($data, $this->tutor()));
    }

    public function testInvalidDataReturnsAllRelevantErrors(): void
    {
        $validator = new BookingValidator();
        $data = [
            'name' => 'O',
            'email' => 'nie-email',
            'slot' => 'sob. 31.10 10:00',
            'note' => str_repeat('a', 301),
            'consent' => '',
        ];

        $errors = $validator->validate($data, $this->tutor());

        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('slot', $errors);
        $this->assertArrayHasKey('note', $errors);
        $this->assertArrayHasKey('consent', $errors);
    }

    public function testRequiredFieldsAndNoteLimitBoundary(): void
    {
        $validator = new BookingValidator();
        $errors = $validator->validate([
            'name' => '',
            'email' => '',
            'slot' => '',
            'note' => str_repeat('a', 300),
            'consent' => '1',
        ], $this->tutor());

        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('slot', $errors);
        $this->assertArrayNotHasKey('note', $errors);
    }
}
